<?php
/**
 * Autoloader for Service Booking Pro.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP;

defined( 'ABSPATH' ) || exit;

/**
 * Class Autoloader
 */
final class Autoloader {

	/**
	 * Namespace to directory map.
	 *
	 * @var array<string, string>
	 */
	private static array $map = array(
		'SBP\\' => 'includes/',
	);

	/**
	 * Register autoloader.
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload class file.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( string $class ): void {
		if ( strpos( $class, 'SBP\\' ) !== 0 ) {
			return;
		}

		$relative = substr( $class, 4 );
		$parts    = explode( '\\', $relative );
		$class_name = array_pop( $parts );
		$file_name  = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

		$subdir = '';
		if ( ! empty( $parts ) ) {
			$subdir = strtolower( implode( '/', $parts ) ) . '/';
		}

		$file = SBP_PLUGIN_DIR . 'includes/' . $subdir . $file_name;

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
