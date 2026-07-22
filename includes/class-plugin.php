<?php
/**
 * Main plugin orchestrator.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP;

use SBP\Admin\Admin;
use SBP\Ajax\Ajax_Handler;
use SBP\Api\Rest_Controller;
use SBP\Frontend\Frontend;
use SBP\Services\Assets;
use SBP\Services\I18n;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Get instance.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Run plugin hooks.
	 */
	public function run(): void {
		( new I18n() )->init();
		( new Assets() )->init();

		if ( is_admin() ) {
			( new Admin() )->init();
		}

		( new Frontend() )->init();
		( new Ajax_Handler() )->init();
		( new Rest_Controller() )->init();
	}
}
