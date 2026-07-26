<?php
/**
 * Frontend AJAX handlers.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Ajax {

    public static function init(): void {
        add_action( 'wp_ajax_sbp_submit',        [ __CLASS__, 'handle_submit' ] );
        add_action( 'wp_ajax_nopriv_sbp_submit', [ __CLASS__, 'handle_submit' ] );
        /* Public endpoint — returns live currency data, bypasses page/CDN cache */
        add_action( 'wp_ajax_sbp_get_currency',        [ __CLASS__, 'get_currency' ] );
        add_action( 'wp_ajax_nopriv_sbp_get_currency', [ __CLASS__, 'get_currency' ] );
        /* Live form config (categories, pricing, etc.) — bypasses page/CDN cache */
        add_action( 'wp_ajax_sbp_get_config',        [ __CLASS__, 'get_config' ] );
        add_action( 'wp_ajax_nopriv_sbp_get_config', [ __CLASS__, 'get_config' ] );
    }

    /**
     * Return the live frontend form configuration.
     * No authentication needed — same public read-only data already baked into
     * the page. Served via admin-ajax.php so it is never page-cached, ensuring
     * category/package/pricing edits appear immediately on the frontend.
     */
    public static function get_config(): void {
        $cur = SBP_Settings::get_active_currency();
        wp_send_json_success( [
            /* Fresh CSRF nonce — the one baked into a page-cached HTML copy
               expires after ~24h; this endpoint is never page-cached. */
            'nonce'        => wp_create_nonce( 'sbp_frontend_nonce' ),
            'categories'   => SBP_Settings::get_active_categories(),
            'pricing'      => SBP_Settings::get_pricing(),
            'formFields'   => array_values( array_filter(
                SBP_Settings::get_form_fields(),
                static fn( array $f ): bool => ! empty( $f['visible'] )
            ) ),
            'summaryOrder' => SBP_Settings::get_summary_order(),
            'designCss'    => SBP_Shortcode::build_vars_css(),
            'stickySidebar' => (int) SBP_Settings::get( 'sticky_sidebar', 0 ),
            'redirect'      => [
                'url'   => (string) SBP_Settings::get( 'redirect_url', '' ),
                'delay' => (int) SBP_Settings::get( 'redirect_delay', 0 ),
            ],
            'showBundleDetails' => (int) SBP_Settings::get( 'show_bundle_details', 1 ),
            'currency'     => [
                'symbol'   => $cur['symbol']   ?? '$',
                'position' => $cur['position'] ?? 'before',
                'code'     => $cur['code']     ?? 'USD',
                'space'    => (int) SBP_Settings::get( 'price_space', 0 ),
            ],
        ] );
    }

    /**
     * Return the currently active currency settings.
     * No authentication needed — this is public read-only data.
     * By going through admin-ajax.php it bypasses any full-page cache.
     */
    public static function get_currency(): void {
        $cur = SBP_Settings::get_active_currency();
        wp_send_json_success( [
            'symbol'   => $cur['symbol']   ?? '$',
            'position' => $cur['position'] ?? 'before',
            'code'     => $cur['code']     ?? 'USD',
        ] );
    }

    public static function handle_submit(): void {
        // 1. CSRF check.
        $nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) );
        if ( ! wp_verify_nonce( $nonce, 'sbp_frontend_nonce' ) ) {
            wp_send_json_error(
                [ 'message' => __( 'Security check failed. Please refresh and try again.', 'service-booking-pro' ) ], 403 );
        }

        // 2. Rate limit: max 5 submissions per IP per 10 minutes.
        if ( ! self::rate_limit_ok() ) {
            wp_send_json_error(
                [ 'message' => __( 'Too many submissions. Please wait a few minutes.', 'service-booking-pro' ) ], 429 );
        }

        // 3. Optional reCAPTCHA.
        $sec = SBP_Settings::get_security();
        if ( ! empty( $sec['recaptcha_enabled'] ) && ! empty( $sec['recaptcha_secret'] ) ) {
            $token = sanitize_text_field( wp_unslash( $_POST['recaptcha_token'] ?? '' ) );
            if ( ! self::verify_recaptcha( $token, $sec['recaptcha_secret'] ) ) {
                wp_send_json_error(
                    [ 'message' => __( 'reCAPTCHA verification failed.', 'service-booking-pro' ) ], 403 );
            }
        }

        // 4. Build sanitised data array (JSON blobs decoded inside SBP_Submission).
        $data = [
            'form_data'         => wp_unslash( $_POST['form_data']         ?? '' ),
            'selected_services' => wp_unslash( $_POST['selected_services'] ?? '' ),
            'packages_total'    => (float) ( $_POST['packages_total'] ?? 0 ),
            'extras_total'      => (float) ( $_POST['extras_total']   ?? 0 ),
            'subtotal'          => (float) ( $_POST['subtotal']        ?? 0 ),
            'discount'          => (float) ( $_POST['discount']        ?? 0 ),
            'total'             => (float) ( $_POST['total']           ?? 0 ),
            'submission_type'   => sanitize_text_field( wp_unslash( $_POST['submission_type'] ?? 'quote' ) ),
        ];

        // 5. Process.
        $result = SBP_Submission::process( $data );

        if ( is_wp_error( $result ) ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( sprintf( '[SBP_Ajax] %s: %s', $result->get_error_code(), $result->get_error_message() ) );
            }
            $status = 'validation' === $result->get_error_code() ? 422 : 500;
            wp_send_json_error( [ 'message' => $result->get_error_message() ], $status );
        }

        wp_send_json_success( [
            'message'       => __( 'Your request has been submitted successfully!', 'service-booking-pro' ),
            'submission_id' => $result['submission_id'],
        ] );
    }

    // ── Helpers ───────────────────────────────────────────────────

    private static function rate_limit_ok(): bool {
        $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $key = 'sbp_rl_' . md5( $ip );
        $hit = (int) get_transient( $key );
        if ( $hit >= 5 ) { return false; }
        set_transient( $key, $hit + 1, 10 * MINUTE_IN_SECONDS );
        return true;
    }

    private static function verify_recaptcha( string $token, string $secret ): bool {
        if ( '' === $token ) { return false; }
        $resp = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
            'timeout' => 10,
            'body'    => [
                'secret'   => $secret,
                'response' => $token,
                'remoteip' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
            ],
        ] );
        if ( is_wp_error( $resp ) ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( '[SBP_Ajax] reCAPTCHA request failed: ' . $resp->get_error_message() );
            }
            return false;
        }
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        return is_array( $body ) && ! empty( $body['success'] );
    }
}
