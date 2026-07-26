<?php
/**
 * Admin panel controller.
 * Menus, asset enqueue, settings save (POST + AJAX), submission management.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Admin {

    const CAPABILITY  = 'manage_options';
    const SAVE_ACTION = 'sbp_save_settings';

    // ── Boot ──────────────────────────────────────────────────────

    public static function init(): void {
        add_action( 'admin_menu',            [ __CLASS__, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
        add_action( 'admin_post_' . self::SAVE_ACTION,      [ __CLASS__, 'handle_save' ] );
        add_action( 'wp_ajax_sbp_ajax_save',                [ __CLASS__, 'ajax_save' ] );
        add_action( 'wp_ajax_sbp_save_tab',                 [ __CLASS__, 'ajax_save_tab' ] ); // unified for all tabs
        add_action( 'wp_ajax_sbp_admin_delete_submission',  [ __CLASS__, 'ajax_delete_submission' ] );
        add_action( 'wp_ajax_sbp_send_test_email',          [ __CLASS__, 'ajax_test_email' ] );
        add_action( 'admin_notices',                        [ __CLASS__, 'admin_notices' ] );
    }

    // ── Menus ─────────────────────────────────────────────────────

    public static function register_menus(): void {
        // Top-level menu now opens Service Categories first.
        add_menu_page(
            __( 'Service Booking Pro', 'service-booking-pro' ),
            __( 'Service Booking Pro', 'service-booking-pro' ),
            self::CAPABILITY, 'sbp-categories',
            [ __CLASS__, 'page_categories' ],
            'dashicons-calendar-alt', 30
        );
        add_submenu_page( 'sbp-categories',
            __( 'Service Categories', 'service-booking-pro' ),
            __( 'Service Categories', 'service-booking-pro' ),
            self::CAPABILITY, 'sbp-categories', [ __CLASS__, 'page_categories' ] );
        add_submenu_page( 'sbp-categories',
            __( 'Submissions', 'service-booking-pro' ),
            __( 'Submissions', 'service-booking-pro' ),
            self::CAPABILITY, 'service-booking-pro', [ __CLASS__, 'page_submissions' ] );
        add_submenu_page( 'sbp-categories',
            __( 'Settings', 'service-booking-pro' ),
            __( 'Settings', 'service-booking-pro' ),
            self::CAPABILITY, 'sbp-settings', [ __CLASS__, 'page_settings' ] );
    }

    // ── Asset enqueue ─────────────────────────────────────────────

    public static function enqueue( string $hook ): void {
        if ( ! self::is_plugin_page( $hook ) ) { return; }

        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style(
            'sbp-font-awesome-admin',
            SBP_PLUGIN_URL . 'assets/fonts/font-awesome.min.css',
            [], SBP_VERSION
        );
        wp_enqueue_style( 'sbp-admin', SBP_PLUGIN_URL . 'admin/css/admin.css',
            [ 'wp-color-picker' ], SBP_VERSION );

        wp_enqueue_media();
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'sbp-admin', SBP_PLUGIN_URL . 'admin/js/admin.js',
            [ 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ], SBP_VERSION, true );

        wp_localize_script( 'sbp-admin', 'sbpAdminData', [
            'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
            'adminNonce'       => wp_create_nonce( 'sbp_admin_nonce' ),
            'categories'       => SBP_Settings::get_categories(),
            'currencies'       => SBP_Settings::get_currencies(),
            'formFields'       => SBP_Settings::get_form_fields(),
            'design'           => SBP_Settings::get_design(),
            'pricing'          => SBP_Settings::get_pricing(),
            'summaryOrder'     => SBP_Settings::get_summary_order(),
            'securitySettings' => SBP_Settings::get_security(),
            'emailClient'      => SBP_Settings::get_email_template( 'client' ),
            'emailAdmin'       => SBP_Settings::get_email_template( 'admin' ),
            'pluginUrl'        => SBP_PLUGIN_URL,
            'i18n'             => [
                'confirmDelete' => __( 'Are you sure you want to delete this?', 'service-booking-pro' ),
                'saved'         => __( 'Settings saved.', 'service-booking-pro' ),
                'error'         => __( 'Error saving settings.', 'service-booking-pro' ),
                'selectIcon'    => __( 'Select Icon', 'service-booking-pro' ),
            ],
        ] );
    }

    // ── Admin pages ───────────────────────────────────────────────

    public static function page_submissions(): void {
        self::require_cap();
        $action = sanitize_key( $_GET['action'] ?? '' );
        $id     = absint( $_GET['id'] ?? 0 );
        if ( 'view' === $action && $id > 0 ) {
            $row = SBP_DB::get_submission( $id );
            if ( $row ) { require SBP_PLUGIN_DIR . 'admin/views/submission-detail.php'; return; }
        }
        $submissions = SBP_DB::get_submissions( [ 'limit' => 50 ] );
        require SBP_PLUGIN_DIR . 'admin/views/submissions-list.php';
    }

    public static function page_settings(): void {
        self::require_cap();
        require SBP_PLUGIN_DIR . 'admin/views/settings.php';
    }

    public static function page_categories(): void {
        self::require_cap();
        echo '<div class="sbp-admin-wrap wrap">';
        echo '<h1 class="sbp-admin-page-title"><i class="fas fa-layer-group" aria-hidden="true"></i> '
            . esc_html__( 'Service Categories', 'service-booking-pro' ) . '</h1>';
        require SBP_PLUGIN_DIR . 'admin/views/settings-tabs/service_categories.php';
        echo '</div>';
    }

    // ── Admin notices ─────────────────────────────────────────────

    public static function admin_notices(): void {
        $screen = get_current_screen();
        if ( ! $screen || ! str_contains( (string) $screen->id, 'sbp' ) ) { return; }
        if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) {
            echo '<div class="notice notice-success is-dismissible"><p>'
               . esc_html__( 'Settings saved successfully.', 'service-booking-pro' )
               . '</p></div>';
        }
    }

    // ── AJAX save — unified handler for ALL tabs ──────────────────
    // Replaces the admin-post.php form POST for non-JSON tabs.
    // JSON tabs (categories, builder, etc.) still use sbp_ajax_save.

    public static function ajax_save_tab(): void {
        self::require_cap_ajax();
        check_ajax_referer( 'sbp_admin_nonce', 'nonce' );

        $tab = sanitize_key( $_POST['sbp_tab'] ?? '' );

        if ( empty( $tab ) ) {
            wp_send_json_error( [ 'message' => __( 'Missing tab parameter.', 'service-booking-pro' ) ], 400 );
        }

        try {
            $json_tabs = [ 'service_categories', 'form_builder', 'currencies', 'summary_order' ];
            if ( in_array( $tab, $json_tabs, true ) ) {
                self::save_json_tab( $tab, $_POST );
            } else {
                self::save_tab( $tab, $_POST );
            }
        } catch ( \Throwable $e ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( '[SBP_Admin] ajax_save_tab exception on tab "' . $tab . '": ' . $e->getMessage() );
            }
            wp_send_json_error( [
                'message' => __( 'Save failed due to a server error. Check error logs.', 'service-booking-pro' ),
                'debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG ? $e->getMessage() : '',
            ], 500 );
        }

        wp_send_json_success( [ 'message' => __( 'Settings saved successfully.', 'service-booking-pro' ) ] );
    }

    // ── POST save (kept as fallback) ──────────────────────────────

    public static function handle_save(): void {
        self::require_cap();
        check_admin_referer( 'sbp_save_settings', 'sbp_nonce' );
        $tab = sanitize_key( $_POST['sbp_tab'] ?? 'general' );
        self::save_tab( $tab, $_POST );
        wp_safe_redirect( add_query_arg(
            [ 'page' => 'sbp-settings', 'tab' => $tab, 'updated' => '1' ],
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    // ── AJAX save (no reload) ─────────────────────────────────────

    public static function ajax_save(): void {
        self::require_cap_ajax();
        check_ajax_referer( 'sbp_admin_nonce', 'nonce' );
        $tab = sanitize_key( $_POST['tab'] ?? '' );
        $json_tabs = [ 'service_categories', 'form_builder', 'currencies', 'summary_order' ];
        if ( ! in_array( $tab, $json_tabs, true ) ) {
            wp_send_json_error( [ 'message' => __( 'Unknown tab.', 'service-booking-pro' ) ], 400 );
        }
        self::save_json_tab( $tab, $_POST );
        wp_send_json_success( [ 'message' => __( 'Settings saved.', 'service-booking-pro' ) ] );
    }

    // ── AJAX delete submission ────────────────────────────────────

    public static function ajax_delete_submission(): void {
        self::require_cap_ajax();
        check_ajax_referer( 'sbp_admin_nonce', 'nonce' );
        $id = absint( $_POST['id'] ?? 0 );
        if ( $id <= 0 ) {
            wp_send_json_error( [ 'message' => __( 'Invalid ID.', 'service-booking-pro' ) ], 400 );
        }
        SBP_DB::delete_submission( $id )
            ? wp_send_json_success()
            : wp_send_json_error( [ 'message' => __( 'Could not delete submission.', 'service-booking-pro' ) ], 500 );
    }

    // ── AJAX: send test email ─────────────────────────────────────

    public static function ajax_test_email(): void {
        self::require_cap_ajax();
        check_ajax_referer( 'sbp_admin_nonce', 'nonce' );

        $user = wp_get_current_user();
        $to   = sanitize_email( $user->user_email ?: get_option( 'admin_email', '' ) );

        if ( ! is_email( $to ) ) {
            wp_send_json_error( [ 'message' => __( 'No valid email found for your account.', 'service-booking-pro' ) ] );
        }

        $error_msg = '';
        $fail_cb   = static function ( \WP_Error $e ) use ( &$error_msg ): void {
            $error_msg = $e->get_error_message();
        };
        add_action( 'wp_mail_failed', $fail_cb );

        $sent = wp_mail(
            $to,
            '[Service Booking Pro] Test Email — ' . get_bloginfo( 'name' ),
            '<p>This is a test email from <strong>Service Booking Pro</strong>.</p><p>If you can read this, <code>wp_mail()</code> is working correctly.</p><p>Sent: ' . esc_html( gmdate( 'Y-m-d H:i:s' ) ) . ' UTC</p>',
            [
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . sanitize_text_field( get_bloginfo( 'name' ) ) . ' <' . sanitize_email( get_option( 'admin_email', '' ) ) . '>',
            ]
        );

        remove_action( 'wp_mail_failed', $fail_cb );

        if ( $sent ) {
            wp_send_json_success( [
                'message' => sprintf(
                    /* translators: %s email address */
                    __( 'Test email sent to %s — check your inbox (and spam folder).', 'service-booking-pro' ),
                    $to
                ),
            ] );
        } else {
            wp_send_json_error( [
                'message' => sprintf(
                    /* translators: %s: PHPMailer error */
                    __( 'wp_mail() failed. Error: %s — Install WP Mail SMTP plugin and configure an SMTP provider.', 'service-booking-pro' ),
                    $error_msg ?: __( '(no error captured — check server PHP error log)', 'service-booking-pro' )
                ),
            ] );
        }
    }

    // ── Tab save dispatcher ───────────────────────────────────────

    private static function save_tab( string $tab, array $post ): void {
        switch ( $tab ) {
            case 'general':
                update_option( 'sbp_admin_email',     sanitize_email( wp_unslash( (string) ( $post['admin_email'] ?? '' ) ) ) );
                update_option( 'sbp_active_currency', strtoupper( sanitize_text_field( wp_unslash( (string) ( $post['active_currency'] ?? 'USD' ) ) ) ) );
                update_option( 'sbp_price_space', isset( $post['price_space'] ) ? 1 : 0 );
                update_option( 'sbp_sticky_sidebar', isset( $post['sticky_sidebar'] ) ? 1 : 0 );
                update_option( 'sbp_redirect_url',   esc_url_raw( wp_unslash( (string) ( $post['redirect_url'] ?? '' ) ) ) );
                update_option( 'sbp_redirect_delay', max( 0, min( 60, absint( $post['redirect_delay'] ?? 0 ) ) ) );
                update_option( 'sbp_show_bundle_details', isset( $post['show_bundle_details'] ) ? 1 : 0 );
                SBP_Settings::reset_currency_cache(); // bust static cache for same-request reads
                break;
            case 'design':
                $color_defaults = [
                    'hover_color' => '#1d4ed8', 'primary_color' => '#2563eb',
                    'secondary_color' => '#f1f5f9', 'accent_color' => '#10b981',
                    'text_color' => '#0f172a', 'border_color' => '#e2e8f0',
                    'bg_color' => '#ffffff', 'tab_active_bg' => '#2563eb',
                    'tab_active_text' => '#ffffff', 'btn_bg' => '#2563eb',
                    'btn_text' => '#ffffff', 'btn_hover_bg' => '#1d4ed8',
                    'custom_btn_bg' => '#10b981', 'custom_btn_hover' => '#059669',
                ];
                $design = [
                    'font_name' => sanitize_text_field( wp_unslash( $post['font_name'] ?? 'inherit' ) ),
                    'font_size' => max( 8, min( 40, absint( $post['font_size'] ?? 15 ) ) ),
                ];
                foreach ( $color_defaults as $k => $fallback ) {
                    // Strict hex validation — anything else falls back to the shipped default.
                    $design[ $k ] = sanitize_hex_color( wp_unslash( $post[ $k ] ?? '' ) ) ?: $fallback;
                }
                update_option( 'sbp_design', $design );
                break;
            case 'pricing':
                update_option( 'sbp_pricing', [
                    'show_subservice_prices' => isset( $post['show_subservice_prices'] ) ? 1 : 0,
                    'show_package_prices'    => isset( $post['show_package_prices'] )    ? 1 : 0,
                    'discount_enabled'       => isset( $post['discount_enabled'] )       ? 1 : 0,
                    'discount_type'          => in_array( $post['discount_type'] ?? '', [ 'percentage', 'fixed' ], true ) ? $post['discount_type'] : 'percentage',
                    'discount_value'         => max( 0, (float) ( $post['discount_value'] ?? 0 ) ),
                    'discount_label'         => sanitize_text_field( wp_unslash( $post['discount_label'] ?? '' ) ),
                ] );
                update_option( 'sbp_step1_summary_enabled', isset( $post['step1_summary_enabled'] ) ? 1 : 0 );
                break;
            case 'email_templates':
                update_option( 'sbp_email_client', [
                    'subject' => sanitize_text_field( wp_unslash( $post['client_subject'] ?? '' ) ),
                    'body'    => wp_kses_post( wp_unslash( $post['client_body'] ?? '' ) ),
                ] );
                update_option( 'sbp_email_admin', [
                    'subject' => sanitize_text_field( wp_unslash( $post['admin_subject'] ?? '' ) ),
                    'body'    => wp_kses_post( wp_unslash( $post['admin_body'] ?? '' ) ),
                ] );
                break;
            case 'security':
                update_option( 'sbp_recaptcha_enabled',  isset( $post['recaptcha_enabled'] ) ? 1 : 0 );
                update_option( 'sbp_recaptcha_site_key', sanitize_text_field( wp_unslash( $post['recaptcha_site_key'] ?? '' ) ) );
                update_option( 'sbp_recaptcha_secret',   sanitize_text_field( wp_unslash( $post['recaptcha_secret']   ?? '' ) ) );
                break;
        }
    }

    private static function save_json_tab( string $tab, array $post ): void {
        $decode = static function( string $key, array $post ): array {
            $raw = wp_unslash( $post[ $key ] ?? '[]' );
            $dec = json_decode( $raw, true );
            return is_array( $dec ) ? $dec : [];
        };

        switch ( $tab ) {
            case 'service_categories':
                SBP_Settings::save_categories( self::sanitize_categories( $decode( 'categories', $post ) ) );
                break;
            case 'form_builder':
                update_option( 'sbp_form_fields',   self::sanitize_form_fields( $decode( 'form_fields', $post ) ) );
                break;
            case 'currencies':
                update_option( 'sbp_currencies',    self::sanitize_currencies( $decode( 'currencies', $post ) ) );
                break;
            case 'summary_order':
                update_option( 'sbp_summary_order', self::sanitize_summary_order( $decode( 'summary_order', $post ) ) );
                break;
        }
    }

    // ── Deep sanitisers ───────────────────────────────────────────

    private static function sanitize_categories( array $raw ): array {
        $out = [];
        foreach ( $raw as $cat ) {
            if ( ! is_array( $cat ) ) { continue; }
            $c = [
                'id'         => sanitize_key( $cat['id']   ?? uniqid( 'cat_' ) ),
                'name'       => sanitize_text_field( $cat['name']  ?? '' ),
                'icon'       => sanitize_text_field( $cat['icon']  ?? '' ),
                'active'     => empty( $cat['active'] )     ? 0 : 1,
                'show_title' => empty( $cat['show_title'] ) ? 0 : 1,
                'sub_categories' => [],
                'bundles'    => self::sanitize_bundle_groups( (array) ( $cat['bundles'] ?? [] ) ),
            ];

            // Backward-compat: packages/extra_groups posted directly on the
            // category are wrapped into a single default sub-category.
            $subs = $cat['sub_categories'] ?? null;
            if ( ! is_array( $subs ) || empty( $subs ) ) {
                if ( ! empty( $cat['packages'] ) || ! empty( $cat['extra_groups'] ) ) {
                    $subs = [ [
                        'id'           => $c['id'] . '_main',
                        'name'         => $c['name'],
                        'icon'         => '',
                        'active'       => 1,
                        'show_title'   => 0,
                        'packages'     => $cat['packages'] ?? [],
                        'extra_groups' => $cat['extra_groups'] ?? [],
                    ] ];
                } else {
                    $subs = [];
                }
            }

            foreach ( $subs as $sub ) {
                if ( ! is_array( $sub ) ) { continue; }
                $c['sub_categories'][] = [
                    'id'           => sanitize_key( $sub['id']   ?? uniqid( 'subcat_' ) ),
                    'name'         => sanitize_text_field( $sub['name']  ?? '' ),
                    'icon'         => sanitize_text_field( $sub['icon']  ?? '' ),
                    'active'       => empty( $sub['active'] )     ? 0 : 1,
                    'show_title'   => empty( $sub['show_title'] ) ? 0 : 1,
                    'packages'     => self::sanitize_package_groups( (array) ( $sub['packages'] ?? [] ) ),
                    'extra_groups' => self::sanitize_extra_groups( (array) ( $sub['extra_groups'] ?? [] ) ),
                ];
            }
            $out[] = $c;
        }
        return $out;
    }

    private static function sanitize_bundle_groups( array $raw ): array {
        $out = [];
        foreach ( $raw as $g ) {
            if ( ! is_array( $g ) ) { continue; }
            $out[] = [
                'id'         => sanitize_key( $g['id'] ?? uniqid( 'bg_' ) ),
                'name'       => sanitize_text_field( $g['name'] ?? '' ),
                'subbundles' => self::sanitize_packages( (array) ( $g['subbundles'] ?? [] ) ),
            ];
        }
        return $out;
    }

    private static function sanitize_package_groups( array $raw ): array {
        $out = [];
        foreach ( $raw as $g ) {
            if ( ! is_array( $g ) ) { continue; }
            $out[] = [
                'id'          => sanitize_key( $g['id'] ?? uniqid( 'pg_' ) ),
                'name'        => sanitize_text_field( $g['name'] ?? '' ),
                'subpackages' => self::sanitize_packages( (array) ( $g['subpackages'] ?? [] ) ),
            ];
        }
        return $out;
    }

    private static function sanitize_packages( array $raw ): array {
        $out = [];
        foreach ( $raw as $p ) {
            if ( ! is_array( $p ) ) { continue; }
            $out[] = [
                'id'          => sanitize_key( $p['id'] ?? uniqid( 'pkg_' ) ),
                'name'        => sanitize_text_field( $p['name']        ?? '' ),
                'price'       => max( 0.0, round( (float) ( $p['price'] ?? 0 ), 2 ) ),
                'price_monthly'    => max( 0.0, round( (float) ( $p['price_monthly'] ?? 0 ), 2 ) ),
                'price_recurring'  => max( 0.0, round( (float) ( $p['price_recurring'] ?? ( $p['price_annual'] ?? 0 ) ), 2 ) ),
                'recurring_suffix' => in_array( $p['recurring_suffix'] ?? '', [ '/mo', '/yr' ], true ) ? $p['recurring_suffix'] : ( ( ! empty( $p['price_annual'] ) && empty( $p['price_monthly'] ) ) ? '/yr' : '/mo' ),
                'price_mode' => ( ( $p['price_mode'] ?? '' ) === 'save' ) ? 'save' : 'default',
                'price_orig' => max( 0.0, round( (float) ( $p['price_orig'] ?? 0 ), 2 ) ),
                'price_monthly_mode' => ( ( $p['price_monthly_mode'] ?? '' ) === 'save' ) ? 'save' : 'default',
                'price_monthly_orig' => max( 0.0, round( (float) ( $p['price_monthly_orig'] ?? 0 ), 2 ) ),
                'price_recurring_mode' => ( ( $p['price_recurring_mode'] ?? '' ) === 'save' ) ? 'save' : 'default',
                'price_recurring_orig' => max( 0.0, round( (float) ( $p['price_recurring_orig'] ?? 0 ), 2 ) ),
                'badge'       => sanitize_text_field( $p['badge']       ?? '' ),
                'description' => sanitize_text_field( $p['description'] ?? '' ),
                'features'    => sanitize_textarea_field( $p['features']  ?? '' ),
                'subitems'    => self::sanitize_subitems( (array) ( $p['subitems'] ?? [] ) ),
                'active'      => empty( $p['active'] ) ? 0 : 1,
            ];
        }
        return $out;
    }

    private static function sanitize_subitems( array $raw ): array {
        $out = [];
        foreach ( $raw as $si ) {
            if ( ! is_array( $si ) ) { continue; }
            $name = sanitize_text_field( $si['name'] ?? '' );
            if ( '' === $name ) { continue; }
            $out[] = [
                'name'  => $name,
                'price' => max( 0.0, round( (float) ( $si['price'] ?? 0 ), 2 ) ),
            ];
        }
        return $out;
    }

    private static function sanitize_extra_groups( array $raw ): array {
        $out = [];
        foreach ( $raw as $g ) {
            if ( ! is_array( $g ) ) { continue; }
            $grp = [
                'id'         => sanitize_key( $g['id']   ?? uniqid( 'grp_' ) ),
                'name'       => sanitize_text_field( $g['name']  ?? '' ),
                'icon'       => sanitize_text_field( $g['icon']  ?? '' ),
                'type'       => sanitize_key( $g['type']  ?? '' ),
                'active'     => empty( $g['active'] )     ? 0 : 1,
                'show_title' => isset( $g['show_title'] ) ? (int) $g['show_title'] : 1,
                'service_categories' => [],
            ];
            foreach ( (array) ( $g['service_categories'] ?? [] ) as $sc ) {
                if ( ! is_array( $sc ) ) { continue; }
                $scat = [
                    'id'         => sanitize_key( $sc['id']   ?? uniqid( 'sc_' ) ),
                    'name'       => sanitize_text_field( $sc['name']  ?? '' ),
                    'active'     => empty( $sc['active'] )     ? 0 : 1,
                    'show_title' => isset( $sc['show_title'] ) ? (int) $sc['show_title'] : 1,
                    'subservices' => [],
                ];
                foreach ( (array) ( $sc['subservices'] ?? [] ) as $ss ) {
                    if ( ! is_array( $ss ) ) { continue; }
                    $scat['subservices'][] = [
                        'id'    => sanitize_key( $ss['id']   ?? uniqid( 'ss_' ) ),
                        'name'  => sanitize_text_field( $ss['name']  ?? '' ),
                        'price' => max( 0.0, round( (float) ( $ss['price'] ?? 0 ), 2 ) ),
                        'price_monthly'    => max( 0.0, round( (float) ( $ss['price_monthly'] ?? 0 ), 2 ) ),
                        'price_recurring'  => max( 0.0, round( (float) ( $ss['price_recurring'] ?? ( $ss['price_annual'] ?? 0 ) ), 2 ) ),
                        'recurring_suffix' => in_array( $ss['recurring_suffix'] ?? '', [ '/mo', '/yr', 'none' ], true ) ? $ss['recurring_suffix'] : ( ( ! empty( $ss['price_annual'] ) && empty( $ss['price_monthly'] ) ) ? '/yr' : '/mo' ),
                        'type'  => in_array( $ss['type'] ?? '', [ 'checkbox', 'quantity' ], true ) ? $ss['type'] : 'checkbox',
                        'price_label'           => in_array( $ss['price_label'] ?? '', [ 'One-Off', 'Per Hour', 'Per Word' ], true ) ? $ss['price_label'] : 'One-Off',
                        'price_monthly_label'   => in_array( $ss['price_monthly_label'] ?? '', [ 'Monthly', 'Half Day', 'Per Page' ], true ) ? $ss['price_monthly_label'] : 'Monthly',
                        'price_recurring_label' => in_array( $ss['price_recurring_label'] ?? '', [ 'Annual', 'Full Day', 'bulk' ], true ) ? $ss['price_recurring_label'] : 'Annual',
                        'description' => sanitize_textarea_field( $ss['description'] ?? '' ),
                    ];
                }
                $grp['service_categories'][] = $scat;
            }
            $out[] = $grp;
        }
        return $out;
    }

    private static function sanitize_form_fields( array $raw ): array {
        $allowed = [ 'text','email','phone','textarea','select','number','date','checkbox' ];
        $out = [];
        foreach ( $raw as $f ) {
            if ( ! is_array( $f ) ) { continue; }
            $out[] = [
                'id'       => sanitize_key( $f['id']     ?? uniqid( 'field_' ) ),
                'label'    => sanitize_text_field( $f['label']   ?? '' ),
                'type'     => in_array( $f['type'] ?? '', $allowed, true ) ? $f['type'] : 'text',
                'required' => empty( $f['required'] ) ? 0 : 1,
                'visible'  => empty( $f['visible'] )  ? 0 : 1,
                'options'  => sanitize_text_field( $f['options'] ?? '' ),
            ];
        }
        return $out;
    }

    private static function sanitize_currencies( array $raw ): array {
        $out = [];
        foreach ( $raw as $c ) {
            if ( ! is_array( $c ) ) { continue; }
            /*
             * Currency symbol may contain Unicode characters (€, £, ¥, ₹, د.إ, ₩, etc.).
             * sanitize_text_field() can corrupt multi-byte sequences on some server configs.
             * We strip HTML tags manually and trim instead.
             */
            $symbol = trim( wp_strip_all_tags( (string) ( $c['symbol'] ?? '' ) ) );
            $out[] = [
                'code'     => strtoupper( sanitize_text_field( (string) ( $c['code']  ?? '' ) ) ),
                'symbol'   => $symbol ?: '$',
                'label'    => sanitize_text_field( (string) ( $c['label'] ?? '' ) ),
                'position' => in_array( $c['position'] ?? '', [ 'before', 'after' ], true ) ? $c['position'] : 'before',
                'default'  => empty( $c['default'] ) ? 0 : 1,
            ];
        }
        return $out;
    }

    private static function sanitize_summary_order( array $raw ): array {
        $out = [];
        foreach ( $raw as $i ) {
            if ( ! is_array( $i ) ) { continue; }
            $out[] = [
                'id'     => sanitize_key( $i['id']    ?? uniqid( 'sec_' ) ),
                'label'  => sanitize_text_field( $i['label']  ?? '' ),
                'active' => empty( $i['active'] ) ? 0 : 1,
            ];
        }
        return $out;
    }

    // ── Guards ────────────────────────────────────────────────────

    private static function require_cap(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions.', 'service-booking-pro' ), 403 );
        }
    }

    private static function require_cap_ajax(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'service-booking-pro' ) ], 403 );
        }
    }

    private static function is_plugin_page( string $hook ): bool {
        return str_contains( $hook, 'service-booking-pro' ) || str_contains( $hook, 'sbp-settings' ) || str_contains( $hook, 'sbp-categories' );
    }
}
