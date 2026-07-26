<?php
/**
 * Plugin settings manager — all get/set via WP Options API.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Settings {

    public static function init(): void {}

    // ── Generic ───────────────────────────────────────────────────

    public static function get( string $key, mixed $default = null ): mixed {
        $v = get_option( 'sbp_' . $key, $default );
        return false !== $v ? $v : $default;
    }

    public static function set( string $key, mixed $value ): bool {
        return update_option( 'sbp_' . $key, $value );
    }

    // ── Service Categories ────────────────────────────────────────

    public static function get_categories(): array {
        $cats = get_option( 'sbp_service_categories', [] );
        return self::normalize_categories( is_array( $cats ) ? $cats : [] );
    }

    /**
     * Ensure every category exposes a sub_categories[] array.
     * Legacy data (packages/extra_groups directly on the category) is wrapped
     * into a single default sub-category so pre-existing data keeps working.
     *
     * @param array<int,mixed> $cats
     * @return array<int,mixed>
     */
    private static function normalize_categories( array $cats ): array {
        foreach ( $cats as &$cat ) {
            if ( ! is_array( $cat ) ) { continue; }
            if ( empty( $cat['sub_categories'] ) || ! is_array( $cat['sub_categories'] ) ) {
                $subs = [];
                if ( ! empty( $cat['packages'] ) || ! empty( $cat['extra_groups'] ) ) {
                    $subs[] = [
                        'id'           => ( $cat['id'] ?? uniqid( 'cat_' ) ) . '_main',
                        'name'         => $cat['name'] ?? '',
                        'icon'         => '',
                        'active'       => 1,
                        'show_title'   => 0,
                        'packages'     => is_array( $cat['packages'] ?? null ) ? $cat['packages'] : [],
                        'extra_groups' => is_array( $cat['extra_groups'] ?? null ) ? $cat['extra_groups'] : [],
                    ];
                }
                $cat['sub_categories'] = $subs;
            }
            if ( empty( $cat['bundles'] ) || ! is_array( $cat['bundles'] ) ) { $cat['bundles'] = []; }
            if ( ! empty( $cat['bundles'] ) && is_array( $cat['bundles'] ) ) {
                $bfirst = reset( $cat['bundles'] );
                if ( is_array( $bfirst ) && ! isset( $bfirst['subbundles'] ) ) {
                    $cat['bundles'] = [ [ 'id' => ( $cat['id'] ?? uniqid( 'bg_' ) ) . '_bg', 'name' => '', 'subbundles' => array_values( $cat['bundles'] ) ] ];
                }
            }
            foreach ( (array) ( $cat['sub_categories'] ?? [] ) as &$sub ) {
                if ( ! is_array( $sub ) ) { continue; }
                $pkgs = $sub['packages'] ?? [];
                if ( is_array( $pkgs ) && ! empty( $pkgs ) ) {
                    $first = reset( $pkgs );
                    if ( is_array( $first ) && ! isset( $first['subpackages'] ) ) {
                        $sub['packages'] = [ [ 'id' => ( $sub['id'] ?? uniqid( 'pg_' ) ) . '_pg', 'name' => '', 'subpackages' => array_values( $pkgs ) ] ];
                    }
                } else {
                    $sub['packages'] = is_array( $pkgs ) ? $pkgs : [];
                }
            }
            unset( $sub );
            unset( $cat['packages'], $cat['extra_groups'] );
        }
        unset( $cat );
        return $cats;
    }

    public static function save_categories( array $cats ): void {
        update_option( 'sbp_service_categories', $cats );
        delete_transient( 'sbp_active_categories' );
    }

    public static function get_active_categories(): array {
        $cached = get_transient( 'sbp_active_categories' );
        if ( false !== $cached ) { return (array) $cached; }
        $active = array_values( array_filter( self::get_categories(), fn( array $c ): bool => ! empty( $c['active'] ) ) );
        set_transient( 'sbp_active_categories', $active, HOUR_IN_SECONDS );
        return $active;
    }

    // ── Currencies ────────────────────────────────────────────────

    public static function get_currencies(): array {
        $c = get_option( 'sbp_currencies', [] );
        if ( empty( $c ) || ! is_array( $c ) ) {
            return [
                [ 'code' => 'USD', 'symbol' => '$',   'label' => 'US Dollar',      'position' => 'before', 'default' => 1 ],
                [ 'code' => 'EUR', 'symbol' => '€',   'label' => 'Euro',            'position' => 'before', 'default' => 0 ],
                [ 'code' => 'GBP', 'symbol' => '£',   'label' => 'British Pound',   'position' => 'before', 'default' => 0 ],
                [ 'code' => 'AED', 'symbol' => 'AED', 'label' => 'UAE Dirham',      'position' => 'after',  'default' => 0 ],
                [ 'code' => 'SAR', 'symbol' => 'SAR', 'label' => 'Saudi Riyal',     'position' => 'after',  'default' => 0 ],
                [ 'code' => 'JOD', 'symbol' => 'JOD', 'label' => 'Jordanian Dinar', 'position' => 'after',  'default' => 0 ],
            ];
        }
        return $c;
    }

    /**
     * Get the active currency object.
     * Uses a static per-request cache so it's only read from DB once per page load.
     *
     * @return array{code:string,symbol:string,label:string,position:string,default:int}
     */
    public static function get_active_currency(): array {
        static $cache = null;
        if ( null !== $cache ) { return $cache; }

        /* Case-insensitive code match so 'eur' and 'EUR' both work */
        $code = strtoupper( trim( (string) self::get( 'active_currency', 'USD' ) ) );
        foreach ( self::get_currencies() as $cur ) {
            if ( is_array( $cur ) && strtoupper( (string) ( $cur['code'] ?? '' ) ) === $code ) {
                $cache = $cur;
                return $cache;
            }
        }
        /* Fallback to first currency in list, or hardcoded USD */
        $currencies = self::get_currencies();
        $cache = ( ! empty( $currencies[0] ) && is_array( $currencies[0] ) )
            ? $currencies[0]
            : [ 'code' => 'USD', 'symbol' => '$', 'label' => 'US Dollar', 'position' => 'before', 'default' => 1 ];
        return $cache;
    }

    /**
     * Reset the active-currency static cache.
     * Must be called after update_option( 'sbp_active_currency', ... ) or
     * after saving currencies so the new value is picked up in the same request.
     */
    public static function reset_currency_cache(): void {
        // PHP closures can't unset statics in another method's scope,
        // so we flag via a known option-update side-channel.
        wp_cache_delete( 'sbp_active_currency', 'options' );
    }

    public static function format_price( mixed $amount ): string {
        $cur = self::get_active_currency();
        $sym = $cur['symbol'] ?? '$';
        $fmt = number_format( (float) $amount, 2 );
        $sp  = self::get( 'price_space', 0 ) ? ' ' : '';
        return ( 'after' === ( $cur['position'] ?? 'before' ) ) ? $fmt . $sp . $sym : $sym . $sp . $fmt;
    }

    // ── Design ────────────────────────────────────────────────────

    public static function get_design(): array {
        return wp_parse_args( (array) get_option( 'sbp_design', [] ), [
            'font_name' => 'inherit', 'font_size' => 15,
            'hover_color' => '#1d4ed8', 'primary_color' => '#2563eb',
            'secondary_color' => '#f1f5f9', 'accent_color' => '#10b981',
            'text_color' => '#0f172a', 'border_color' => '#e2e8f0',
            'bg_color' => '#ffffff', 'tab_active_bg' => '#2563eb',
            'tab_active_text' => '#ffffff', 'btn_bg' => '#2563eb',
            'btn_text' => '#ffffff', 'btn_hover_bg' => '#1d4ed8',
            'custom_btn_bg' => '#10b981', 'custom_btn_hover' => '#059669',
        ] );
    }

    // ── Form Fields ───────────────────────────────────────────────

    public static function get_form_fields(): array {
        $f = get_option( 'sbp_form_fields', [] );
        if ( empty( $f ) || ! is_array( $f ) ) {
            return [
                [ 'id' => 'field_name',    'label' => __( 'Full Name',      'service-booking-pro' ), 'type' => 'text',     'required' => 1, 'visible' => 1, 'options' => '' ],
                [ 'id' => 'field_email',   'label' => __( 'Email Address',  'service-booking-pro' ), 'type' => 'email',    'required' => 1, 'visible' => 1, 'options' => '' ],
                [ 'id' => 'field_phone',   'label' => __( 'Phone Number',   'service-booking-pro' ), 'type' => 'phone',    'required' => 0, 'visible' => 1, 'options' => '' ],
                [ 'id' => 'field_message', 'label' => __( 'Message',        'service-booking-pro' ), 'type' => 'textarea', 'required' => 0, 'visible' => 1, 'options' => '' ],
            ];
        }
        return $f;
    }

    // ── Pricing ───────────────────────────────────────────────────

    public static function get_pricing(): array {
        return wp_parse_args( (array) get_option( 'sbp_pricing', [] ), [
            'show_subservice_prices' => 1, 'show_package_prices' => 1,
            'discount_enabled' => 0, 'discount_type' => 'percentage',
            'discount_value' => 10, 'discount_label' => __( 'Discount', 'service-booking-pro' ),
        ] );
    }

    // ── Email Templates ───────────────────────────────────────────

    public static function get_email_template( string $type = 'client' ): array {
        $defaults = [
            'client' => [
                'subject' => __( 'Your Booking Request – {client_name}', 'service-booking-pro' ),
                'body'    => '<p>' . __( 'Dear {client_name},', 'service-booking-pro' ) . '</p><p>' . __( 'Thank you for your booking request.', 'service-booking-pro' ) . '</p>{services}<p><strong>' . __( 'Total: {total}', 'service-booking-pro' ) . '</strong></p>',
            ],
            'admin'  => [
                'subject' => __( 'New Booking from {client_name}', 'service-booking-pro' ),
                'body'    => '<p><strong>' . __( 'Client:', 'service-booking-pro' ) . '</strong> {client_name} ({client_email})</p>{services}<p><strong>' . __( 'Total: {total}', 'service-booking-pro' ) . '</strong></p>{form_data}',
            ],
        ];
        $key = in_array( $type, [ 'client', 'admin' ], true ) ? $type : 'client';
        return wp_parse_args( (array) get_option( 'sbp_email_' . $key, [] ), $defaults[ $key ] );
    }

    // ── Summary Order ─────────────────────────────────────────────

    public static function get_summary_order(): array {
        $saved = get_option( 'sbp_summary_order', [] );
        if ( ! empty( $saved ) && is_array( $saved ) ) { return $saved; }
        return [
            [ 'id' => 'packages', 'label' => __( 'Selected Packages', 'service-booking-pro' ), 'active' => 1 ],
            [ 'id' => 'extras',   'label' => __( 'Extra Services',    'service-booking-pro' ), 'active' => 1 ],
            [ 'id' => 'totals',   'label' => __( 'Totals',            'service-booking-pro' ), 'active' => 1 ],
        ];
    }

    // ── Security ──────────────────────────────────────────────────

    public static function get_security(): array {
        return [
            'recaptcha_enabled'  => (int)    get_option( 'sbp_recaptcha_enabled',  0 ),
            'recaptcha_site_key' => (string) get_option( 'sbp_recaptcha_site_key', '' ),
            'recaptcha_secret'   => (string) get_option( 'sbp_recaptcha_secret',   '' ),
        ];
    }

    // ── Step 1 Summary ────────────────────────────────────────────

    public static function get_step1_summary_enabled(): int {
        return (int) get_option( 'sbp_step1_summary_enabled', 1 );
    }
}
