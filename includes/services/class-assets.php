<?php
/**
 * Enqueue scripts and styles.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

use SBP\Security\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class Assets
 */
final class Assets {

	/**
	 * Init hooks.
	 */
	public function init(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
		add_action( 'wp_head', array( $this, 'output_design_css' ), 100 );
	}

	/**
	 * Enqueue frontend assets (callable from shortcode if needed).
	 */
	public static function enqueue_frontend_assets(): void {
		$instance = new self();
		$instance->do_enqueue_frontend();
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_frontend(): void {
		if ( ! $this->should_load_frontend() ) {
			return;
		}
		$this->do_enqueue_frontend();
	}

	/**
	 * Register and enqueue frontend scripts/styles.
	 */
	private function do_enqueue_frontend(): void {

		wp_enqueue_style(
			'font-awesome',
			'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
			array(),
			'6.5.1'
		);

		wp_enqueue_style(
			'sbp-frontend',
			SBP_PLUGIN_URL . 'assets/css/frontend.css',
			array( 'font-awesome' ),
			SBP_VERSION
		);

		wp_enqueue_script(
			'sbp-frontend',
			SBP_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			SBP_VERSION,
			true
		);

		$settings = Settings::get();
		wp_localize_script(
			'sbp-frontend',
			'sbpFrontend',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'restUrl'           => rest_url( 'service-booking-pro/v1/' ),
				'nonce'             => Security::create_nonce(),
				'recaptchaEnabled'  => (bool) $settings['recaptcha_enabled'],
				'recaptchaSiteKey'  => $settings['recaptcha_site_key'] ?? '',
				'showPackagePrices' => (bool) $settings['show_package_prices'],
				'showExtraPrices'   => (bool) $settings['show_extra_prices'],
				'currency'          => Settings::get_value( 'default_currency', 'USD' ),
				'i18n'              => array(
					'step1'           => __( 'Select Services', 'service-booking-pro' ),
					'step2'           => __( 'Your Request', 'service-booking-pro' ),
					'step3'           => __( 'Your Details', 'service-booking-pro' ),
					'continue'        => __( 'Continue', 'service-booking-pro' ),
					'back'            => __( 'Back', 'service-booking-pro' ),
					'submit'          => __( 'Submit Booking', 'service-booking-pro' ),
					'validation'      => __( 'Please select at least one package or extra service to continue.', 'service-booking-pro' ),
					'loading'         => __( 'Loading...', 'service-booking-pro' ),
					'getQuote'        => __( 'Get a Quote', 'service-booking-pro' ),
					'getDiscount'     => __( 'Get a Discount', 'service-booking-pro' ),
					'selectedPackages'=> __( 'Selected Packages', 'service-booking-pro' ),
					'extraServices'   => __( 'Extra Services', 'service-booking-pro' ),
					'packagesTotal'   => __( 'Packages Total', 'service-booking-pro' ),
					'extrasTotal'     => __( 'Extra Services Total', 'service-booking-pro' ),
					'subtotal'        => __( 'Subtotal', 'service-booking-pro' ),
					'extraDiscount'   => __( 'Extra Service Discount', 'service-booking-pro' ),
					'packageDiscount' => __( 'Package Discount', 'service-booking-pro' ),
					'finalTotal'      => __( 'Final Total', 'service-booking-pro' ),
				),
			)
		);

		if ( ! empty( $settings['recaptcha_enabled'] ) && ! empty( $settings['recaptcha_site_key'] ) ) {
			wp_enqueue_script(
				'google-recaptcha',
				'https://www.google.com/recaptcha/api.js?render=explicit',
				array(),
				null,
				true
			);
		}
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin( string $hook ): void {
		if ( strpos( $hook, 'service-booking-pro' ) === false && strpos( $hook, 'sbp-' ) === false ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1' );

		wp_enqueue_style(
			'sbp-admin',
			SBP_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wp-color-picker' ),
			SBP_VERSION
		);

		wp_enqueue_script(
			'sbp-admin',
			SBP_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ),
			SBP_VERSION,
			true
		);

		wp_localize_script(
			'sbp-admin',
			'sbpAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'sbp_admin_nonce' ),
				'i18n'    => array(
					'confirmDelete' => __( 'Are you sure you want to delete this item?', 'service-booking-pro' ),
					'saved'         => __( 'Settings saved.', 'service-booking-pro' ),
					'error'         => __( 'An error occurred.', 'service-booking-pro' ),
				),
			)
		);
	}

	/**
	 * Output dynamic design CSS variables.
	 */
	public function output_design_css(): void {
		if ( ! $this->should_load_frontend() ) {
			return;
		}

		$design = Settings::get_design();
		$css    = ':root {';
		$map    = array(
			'--sbp-font-family'       => $design['font_family'],
			'--sbp-font-size'         => $design['font_size'],
			'--sbp-border-radius'     => $design['border_radius'],
			'--sbp-spacing'           => $design['spacing'],
			'--sbp-primary'           => $design['primary_color'],
			'--sbp-secondary'         => $design['secondary_color'],
			'--sbp-button-bg'         => $design['button_bg'],
			'--sbp-button-text'       => $design['button_text'],
			'--sbp-button-hover'      => $design['button_hover_bg'],
			'--sbp-tab-active-bg'     => $design['tab_active_bg'],
			'--sbp-tab-active-text'   => $design['tab_active_text'],
			'--sbp-card-bg'           => $design['card_bg'],
			'--sbp-card-border'       => $design['card_border'],
			'--sbp-summary-bg'        => $design['summary_bg'],
			'--sbp-progress-active'   => $design['progress_active'],
			'--sbp-progress-inactive' => $design['progress_inactive'],
			'--sbp-form-border'       => $design['form_border'],
		);

		foreach ( $map as $var => $val ) {
			$css .= esc_attr( $var ) . ':' . esc_attr( (string) $val ) . ';';
		}
		$css .= '}';

		echo '<style id="sbp-design-vars">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Check if frontend assets should load.
	 */
	private function should_load_frontend(): bool {
		global $post;
		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'service_booking_pro' ) ) {
			return true;
		}
		return (bool) apply_filters( 'sbp_load_frontend_assets', false );
	}
}
