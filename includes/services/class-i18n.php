<?php
/**
 * Internationalization.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class I18n
 */
final class I18n {

	/**
	 * Load text domain.
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load plugin translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'service-booking-pro',
			false,
			dirname( SBP_PLUGIN_BASENAME ) . '/languages'
		);
	}
}
