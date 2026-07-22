<?php
/**
 * Plugin deactivation.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 */
final class Deactivator {

	/**
	 * Deactivate plugin.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
