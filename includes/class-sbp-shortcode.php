<?php
/**
 * Frontend shortcode: [service_booking_pro]
 *
 * Renders the shadow-DOM host element plus <template> tags carrying
 * the plugin CSS and design-variable overrides.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Shortcode {

    public static function init(): void {
        add_shortcode( 'service_booking_pro', [ __CLASS__, 'render' ] );
        add_action( 'wp_enqueue_scripts',     [ __CLASS__, 'enqueue' ] );
    }

    // ── Enqueue ───────────────────────────────────────────────────

    public static function enqueue(): void {
        global $post;
        // Only enqueue on pages that actually contain the shortcode.
        if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'service_booking_pro' ) ) {
            return;
        }
        self::do_enqueue();
    }

    public static function do_enqueue(): void {
        /*
         * Font Awesome loaded in the page <head> — served from the bundled
         * copy (assets/fonts + assets/webfonts), no third-party CDN request.
         * @font-face rules from the light DOM ARE accessible to shadow-DOM
         * elements for font rendering — so FA icons work inside the shadow root
         * once we declare the correct class bindings in frontend.css.
         */
        wp_enqueue_style(
            'sbp-font-awesome',
            SBP_PLUGIN_URL . 'assets/fonts/font-awesome.min.css',
            [],
            SBP_VERSION
        );

        wp_enqueue_script(
            'sbp-frontend',
            SBP_PLUGIN_URL . 'assets/js/frontend.js',
            [ 'jquery' ],
            SBP_VERSION,
            true   // load in footer
        );

        $currency = SBP_Settings::get_active_currency();
        $security = SBP_Settings::get_security();

        wp_localize_script( 'sbp-frontend', 'sbpData', [
            'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
            'nonce'            => wp_create_nonce( 'sbp_frontend_nonce' ),
            'categories'       => SBP_Settings::get_active_categories(),
            'pricingSettings'  => SBP_Settings::get_pricing(),
            'currencySymbol'   => $currency['symbol']   ?? '$',
            'currencyPosition' => $currency['position'] ?? 'before',
            'currencyCode'     => $currency['code']     ?? 'USD',
            'currencySpace'    => (int) SBP_Settings::get( 'price_space', 0 ),
            'stickySidebar'    => (int) SBP_Settings::get( 'sticky_sidebar', 0 ),
            'formFields'       => array_values( array_filter(
                SBP_Settings::get_form_fields(),
                static fn( array $f ): bool => ! empty( $f['visible'] )
            ) ),
            'summaryOrder'      => SBP_Settings::get_summary_order(),
            'recaptchaEnabled'  => (int) $security['recaptcha_enabled'],
            'recaptchaSiteKey'  => $security['recaptcha_site_key'],
            'showStep1Summary'  => SBP_Settings::get_step1_summary_enabled(),
            'i18n'              => [
                'errorMsg' => __( 'An error occurred. Please try again.', 'service-booking-pro' ),
                'required' => __( 'This field is required.',              'service-booking-pro' ),
            ],
        ] );

        // Google reCAPTCHA — only when enabled and key is configured.
        if ( ! empty( $security['recaptcha_enabled'] ) && ! empty( $security['recaptcha_site_key'] ) ) {
            wp_enqueue_script( 'google-recaptcha', 'https://www.google.com/recaptcha/api.js', [], null, true );
        }
    }

    // ── CSS helpers ───────────────────────────────────────────────

    /**
     * Read the frontend CSS file contents.
     * Uses static caching so multiple shortcodes on one page share the same string.
     */
    private static function get_css(): string {
        static $css = null;
        if ( null === $css ) {
            $file = SBP_PLUGIN_DIR . 'assets/css/frontend.css';
            $css  = file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore
        }
        return $css;
    }

    /**
     * Build CSS custom-property declarations from Design settings.
     * These are injected into the shadow DOM as a separate <style> block
     * so they override the defaults in frontend.css without modifying the file.
     */
    public static function build_vars_css(): string {
        $d = SBP_Settings::get_design();

        $fn = esc_attr( $d['font_name']        ?? 'inherit' );
        $fs = absint(   $d['font_size']         ?? 15 ) ?: 15;
        $p  = esc_attr( $d['primary_color']     ?? '#2563eb' );
        $a  = esc_attr( $d['accent_color']      ?? '#10b981' );
        $t  = esc_attr( $d['text_color']        ?? '#0f172a' );
        $bd = esc_attr( $d['border_color']      ?? '#e2e8f0' );
        $bg = esc_attr( $d['bg_color']          ?? '#ffffff' );
        $tb = esc_attr( $d['tab_active_bg']     ?? '#2563eb' );
        $tt = esc_attr( $d['tab_active_text']   ?? '#ffffff' );
        $bb = esc_attr( $d['btn_bg']            ?? '#2563eb' );
        $bt = esc_attr( $d['btn_text']          ?? '#ffffff' );
        $bh = esc_attr( $d['btn_hover_bg']      ?? '#1d4ed8' );
        $cb = esc_attr( $d['custom_btn_bg']     ?? '#10b981' );
        $ch = esc_attr( $d['custom_btn_hover']  ?? '#059669' );

        return ":host,.sbp-wrapper{
--sbp-font:{$fn};--sbp-size:{$fs}px;
--sbp-p:{$p};--sbp-a:{$a};--sbp-t:{$t};--sbp-t2:#64748b;
--sbp-bd:{$bd};--sbp-bg:{$bg};--sbp-sf:#f8fafc;--sbp-pl:#eff6ff;
--sbp-tabbg:{$tb};--sbp-tabtt:{$tt};
--sbp-bb:{$bb};--sbp-bt:{$bt};--sbp-bh:{$bh};
--sbp-custombg:{$cb};--sbp-customhover:{$ch};
--sbp-r:14px;--sbp-rmd:10px;--sbp-rsm:7px;
--sbp-dur:180ms;--sbp-e:cubic-bezier(.4,0,.2,1);}";
    }

    // ── Render ────────────────────────────────────────────────────

    /**
     * Shortcode callback.
     *
     * Outputs:
     *  1. The shadow-DOM host <div>.
     *  2. A <template> with full plugin CSS (injected into shadow root by JS).
     *  3. A <template> with design-variable overrides.
     *
     * @param array<string,mixed>|string $atts Shortcode attributes (unused).
     * @return string
     */
    public static function render( array|string $atts = [] ): string {
        // Ensure scripts/styles are enqueued even when shortcode is in a widget.
        self::do_enqueue();

        $css      = self::get_css();
        $vars_css = self::build_vars_css();

        ob_start();
        ?>
<!-- Service Booking Pro — shadow-DOM host -->
<div id="sbp-form-host" role="main" aria-label="<?php esc_attr_e( 'Service Booking Form', 'service-booking-pro' ); ?>"></div>

<!-- Plugin CSS template — cloned into shadow root by frontend.js -->
<template id="sbp-css-tpl"><style><?php
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $css;
?></style></template>

<!-- Design variable overrides template -->
<template id="sbp-vars-tpl"><style><?php
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $vars_css;
?></style></template>
        <?php
        return (string) ob_get_clean();
    }
}
