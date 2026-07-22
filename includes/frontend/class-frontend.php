<?php
/**
 * Frontend shortcode and templates.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Frontend;

use SBP\Services\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Class Frontend
 */
final class Frontend {

	/**
	 * Init hooks.
	 */
	public function init(): void {
		add_shortcode( 'service_booking_pro', array( $this, 'render_shortcode' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Add body classes for RTL and plugin scope.
	 *
	 * @param array<string> $classes Body classes.
	 * @return array<string>
	 */
	public function body_class( array $classes ): array {
		if ( is_singular() && has_shortcode( (string) get_post()->post_content, 'service_booking_pro' ) ) {
			$classes[] = 'sbp-booking-page';
			if ( is_rtl() ) {
				$classes[] = 'sbp-rtl';
			}
		}
		return $classes;
	}

	/**
	 * Render booking wizard shortcode.
	 *
	 * @param array<string, string> $atts Shortcode attributes.
	 */
	public function render_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'class' => '',
			),
			$atts,
			'service_booking_pro'
		);

		Assets::enqueue_frontend_assets();

		ob_start();
		include SBP_PLUGIN_DIR . 'templates/frontend/wizard.php';
		return (string) ob_get_clean();
	}
}
