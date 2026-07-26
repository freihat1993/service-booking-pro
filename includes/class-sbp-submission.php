<?php
/**
 * Form submission processor — validates, saves, triggers emails.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Submission {

    /**
     * Process a booking submission from SBP_Ajax.
     *
     * @param array<string,mixed> $post_data Pre-sanitised data from AJAX handler.
     * @return array{submission_id:int}|WP_Error
     */
    public static function process( array $post_data ): array|WP_Error {

        // 1. Decode JSON payloads.
        $form_data = self::decode_json( (string) ( $post_data['form_data'] ?? '' ), 'form_data' );
        if ( is_wp_error( $form_data ) ) { return $form_data; }

        $selected = self::decode_json( (string) ( $post_data['selected_services'] ?? '' ), 'selected_services' );
        if ( is_wp_error( $selected ) ) { return $selected; }

        // 2. Determine submission type first — the discount depends on it.
        $type = in_array( $post_data['submission_type'] ?? '', SBP_DB::ALLOWED_TYPES, true )
            ? (string) $post_data['submission_type']
            : 'quote';

        // 2b. Recompute every price and total server-side from saved settings.
        //     Client-sent prices and totals are never trusted — items whose id
        //     is unknown are dropped, prices come from the settings, and the
        //     discount is recalculated from the Pricing tab configuration.
        $verified = self::verify_services( $selected, $type );
        $selected = $verified['services'];
        $totals   = $verified['totals'];

        $client_total = round( (float) ( $post_data['total'] ?? 0 ), 2 );
        if ( abs( $client_total - $totals['total'] ) > 0.01 && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( sprintf( '[SBP_Submission] Client total %.2f != server total %.2f — server value used.', $client_total, $totals['total'] ) );
        }

        // 3. Validate required fields server-side.
        $err = self::validate( $form_data );
        if ( is_wp_error( $err ) ) { return $err; }

        // 4. Deep-sanitise: keys through sanitize_key, values through sanitize_text_field.
        $clean = [];
        foreach ( $form_data as $k => $v ) {
            $clean_key = sanitize_key( (string) $k );
            if ( '' !== $clean_key ) {
                $clean[ $clean_key ] = sanitize_text_field( (string) $v );
            }
        }

        // 5. Extract client identifiers.
        $client_name  = self::pick( $clean, [ 'field_name',  'name'  ] );
        $client_email = self::pick( $clean, [ 'field_email', 'email' ] );

        if ( ! empty( $client_email ) && ! is_email( $client_email ) ) {
            return new WP_Error( 'invalid_email',
                __( 'Please provide a valid email address.', 'service-booking-pro' ) );
        }

        // 7. Persist to database (verified services and totals only).
        $id = SBP_DB::insert_submission( [
            'client_name'       => $client_name,
            'client_email'      => sanitize_email( $client_email ),
            'form_data'         => $clean,
            'selected_services' => $selected,
            'packages_total'    => $totals['packages_total'],
            'extras_total'      => $totals['extras_total'],
            'discount_amount'   => $totals['discount'],
            'total'             => $totals['total'],
            'submission_type'   => $type,
        ] );

        if ( ! $id ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( '[SBP_Submission] DB insert failed for email: ' . $client_email );
            }
            return new WP_Error( 'db_error',
                __( 'Could not save your submission. Please try again.', 'service-booking-pro' ) );
        }

        // 8. Fire extensibility action.
        do_action( 'sbp_after_submission', $id, $clean, $selected, $totals );

        // 9. Send email notifications.
        $summary = self::build_summary( $selected );
        SBP_Email::send_client( $id, $clean, $summary, $totals );
        SBP_Email::send_admin(  $id, $clean, $summary, $totals );

        return [ 'submission_id' => $id ];
    }

    // ── Private helpers ───────────────────────────────────────────

    /**
     * Decode a JSON string field. Returns array or WP_Error.
     */
    private static function decode_json( string $raw, string $field ): array|WP_Error {
        // NOTE: the AJAX handler already wp_unslash()es the value — do not
        // unslash again here or legitimate JSON escape sequences get stripped.
        $raw = trim( $raw );
        if ( '' === $raw ) { return []; }
        $decoded = json_decode( $raw, true );
        if ( JSON_ERROR_NONE !== json_last_error() ) {
            return new WP_Error( 'json_error',
                sprintf(
                    /* translators: %s: field name */
                    __( 'Invalid data in field: %s.', 'service-booking-pro' ),
                    $field
                )
            );
        }
        return is_array( $decoded ) ? $decoded : [];
    }

    /**
     * Verify a client-selected services payload against saved settings.
     *
     * Every item is matched by id against the current categories; unknown ids
     * are dropped, and all prices/totals are recomputed server-side so the
     * client can never influence a stored or emailed amount.
     *
     * @param array<mixed> $selected Decoded selected_services payload.
     * @param string       $type     Submission type ('quote'|'discount').
     * @return array{services: array{packages: array<int,array<string,mixed>>, extras: array<int,array<string,mixed>>}, totals: array<string,float>}
     */
    private static function verify_services( array $selected, string $type ): array {
        $index     = self::price_index();
        $packages  = [];
        $extras    = [];
        $pkg_total = 0.0;
        $ext_total = 0.0;

        foreach ( (array) ( $selected['packages'] ?? [] ) as $p ) {
            if ( ! is_array( $p ) ) { continue; }
            $id = sanitize_key( (string) ( $p['id'] ?? '' ) );
            if ( '' === $id || empty( $index['packages'][ $id ] ) ) { continue; }
            $item   = $index['packages'][ $id ];
            $period = in_array( $p['period'] ?? '', [ 'oneoff', 'monthly', 'recurring' ], true ) ? (string) $p['period'] : 'oneoff';
            $price  = round( self::item_price( $item, $period ), 2 );
            $suffix = self::item_suffix( $item, $period );

            $packages[] = [
                'id'     => $id,
                'name'   => sanitize_text_field( (string) ( $item['name'] ?? '' ) ) . ( '' !== $suffix ? ' (' . $suffix . ')' : '' ),
                'price'  => $price,
                'period' => $period,
            ];
            $pkg_total += $price;
        }

        foreach ( (array) ( $selected['extras'] ?? [] ) as $e ) {
            if ( ! is_array( $e ) ) { continue; }
            $id = sanitize_key( (string) ( $e['id'] ?? '' ) );
            if ( '' === $id || empty( $index['extras'][ $id ] ) ) { continue; }
            $item   = $index['extras'][ $id ];
            $period = in_array( $e['period'] ?? '', [ 'oneoff', 'monthly', 'recurring' ], true ) ? (string) $e['period'] : 'oneoff';
            $qty    = min( 999, max( 1, (int) ( $e['qty'] ?? 1 ) ) );
            $price  = round( self::item_price( $item, $period ), 2 );

            $extras[] = [
                'id'     => $id,
                'name'   => sanitize_text_field( (string) ( $item['name'] ?? '' ) ),
                'price'  => $price,
                'qty'    => $qty,
                'period' => $period,
            ];
            $ext_total += $price * $qty;
        }

        $subtotal = round( $pkg_total + $ext_total, 2 );
        $discount = 0.0;
        if ( 'discount' === $type ) {
            $pricing = SBP_Settings::get_pricing();
            if ( ! empty( $pricing['discount_enabled'] ) ) {
                $dv = max( 0.0, (float) ( $pricing['discount_value'] ?? 0 ) );
                // Mirrors the frontend: percentage rounds via round(x*dv)/100.
                $discount = ( 'percentage' === ( $pricing['discount_type'] ?? 'percentage' ) )
                    ? round( $subtotal * $dv ) / 100
                    : min( $subtotal, $dv );
            }
        }
        $discount = round( $discount, 2 );

        return [
            'services' => [ 'packages' => $packages, 'extras' => $extras ],
            'totals'   => [
                'packages_total' => round( $pkg_total, 2 ),
                'extras_total'   => round( $ext_total, 2 ),
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'total'          => max( 0.0, round( $subtotal - $discount, 2 ) ),
            ],
        ];
    }

    /**
     * Index every purchasable item (bundles, sub-packages, sub-services) from
     * the active categories, keyed by id, for O(1) lookup during verification.
     *
     * @return array{packages: array<string,array<string,mixed>>, extras: array<string,array<string,mixed>>}
     */
    private static function price_index(): array {
        $index = [ 'packages' => [], 'extras' => [] ];
        foreach ( SBP_Settings::get_active_categories() as $cat ) {
            if ( ! is_array( $cat ) ) { continue; }
            foreach ( (array) ( $cat['bundles'] ?? [] ) as $bg ) {
                foreach ( (array) ( is_array( $bg ) ? ( $bg['subbundles'] ?? [] ) : [] ) as $b ) {
                    if ( is_array( $b ) && ! empty( $b['id'] ) ) { $index['packages'][ (string) $b['id'] ] = $b; }
                }
            }
            foreach ( (array) ( $cat['sub_categories'] ?? [] ) as $sub ) {
                if ( ! is_array( $sub ) ) { continue; }
                foreach ( (array) ( $sub['packages'] ?? [] ) as $pg ) {
                    foreach ( (array) ( is_array( $pg ) ? ( $pg['subpackages'] ?? [] ) : [] ) as $p ) {
                        if ( is_array( $p ) && ! empty( $p['id'] ) ) { $index['packages'][ (string) $p['id'] ] = $p; }
                    }
                }
                foreach ( (array) ( $sub['extra_groups'] ?? [] ) as $grp ) {
                    foreach ( (array) ( is_array( $grp ) ? ( $grp['service_categories'] ?? [] ) : [] ) as $sc ) {
                        foreach ( (array) ( is_array( $sc ) ? ( $sc['subservices'] ?? [] ) : [] ) as $ss ) {
                            if ( is_array( $ss ) && ! empty( $ss['id'] ) ) { $index['extras'][ (string) $ss['id'] ] = $ss; }
                        }
                    }
                }
            }
        }
        return $index;
    }

    /**
     * Resolve an item's price for a billing period (mirrors frontend logic).
     */
    private static function item_price( array $item, string $period ): float {
        $oneoff = (float) ( $item['price'] ?? 0 );
        if ( 'monthly' === $period ) {
            $m = (float) ( $item['price_monthly'] ?? 0 );
            return $m > 0 ? $m : $oneoff;
        }
        if ( 'recurring' === $period ) {
            $r = (float) ( $item['price_recurring'] ?? 0 );
            if ( $r <= 0 ) { $r = (float) ( $item['price_annual'] ?? 0 ); }
            return $r > 0 ? $r : $oneoff;
        }
        return $oneoff;
    }

    /**
     * Resolve an item's display suffix for a billing period (mirrors frontend).
     */
    private static function item_suffix( array $item, string $period ): string {
        if ( 'monthly' === $period ) { return '/mo'; }
        if ( 'recurring' !== $period ) { return ''; }
        $suf = (string) ( $item['recurring_suffix'] ?? '' );
        if ( 'none' === $suf ) { return ''; }
        if ( in_array( $suf, [ '/mo', '/yr' ], true ) ) { return $suf; }
        $annual  = (float) ( $item['price_annual'] ?? 0 );
        $monthly = (float) ( $item['price_monthly'] ?? 0 );
        return ( $annual > 0 && $monthly <= 0 ) ? '/yr' : '/mo';
    }

    /**
     * Server-side validation of required form fields.
     */
    private static function validate( array $form_data ): ?WP_Error {
        $errors = [];
        foreach ( SBP_Settings::get_form_fields() as $field ) {
            if ( empty( $field['required'] ) || empty( $field['visible'] ) ) { continue; }
            $key = sanitize_key( (string) ( $field['id'] ?? '' ) );
            $val = trim( (string) ( $form_data[ $key ] ?? '' ) );
            if ( '' === $val ) {
                $errors[] = sprintf(
                    /* translators: %s: field label */
                    __( '%s is required.', 'service-booking-pro' ),
                    esc_html( (string) ( $field['label'] ?? $key ) )
                );
            }
        }
        return empty( $errors ) ? null : new WP_Error( 'validation', implode( ' ', $errors ) );
    }

    /**
     * Return the first non-empty value found under any of the given keys.
     *
     * @param array<string,string> $data
     * @param string[]             $keys
     */
    private static function pick( array $data, array $keys ): string {
        foreach ( $keys as $k ) {
            if ( ! empty( $data[ $k ] ) ) { return $data[ $k ]; }
        }
        return '';
    }

    /**
     * Build a flat label/price summary array for email templates.
     *
     * @param array<mixed> $selected Decoded selected_services payload.
     * @return array<int, array{label:string, price:float}>
     */
    private static function build_summary( array $selected ): array {
        $out = [];
        foreach ( (array) ( $selected['packages'] ?? [] ) as $p ) {
            if ( ! is_array( $p ) ) { continue; }
            $out[] = [
                'label' => sanitize_text_field( (string) ( $p['name']  ?? '' ) ),
                'price' => round( (float) ( $p['price'] ?? 0 ), 2 ),
            ];
        }
        foreach ( (array) ( $selected['extras'] ?? [] ) as $e ) {
            if ( ! is_array( $e ) ) { continue; }
            $qty   = max( 1, (int) ( $e['qty'] ?? 1 ) );
            $label = sanitize_text_field( (string) ( $e['name'] ?? '' ) );
            if ( $qty > 1 ) { $label .= ' × ' . $qty; }
            $out[] = [
                'label' => $label,
                'price' => round( (float) ( $e['price'] ?? 0 ), 2 ) * $qty,
            ];
        }
        return $out;
    }
}
