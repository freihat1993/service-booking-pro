<?php
/**
 * Database installer using dbDelta.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Installer
 */
final class Installer {

	/**
	 * Install or upgrade tables.
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		foreach ( Schema::get_tables() as $sql ) {
			dbDelta( $sql );
		}

		self::seed_order_sections();
		update_option( 'sbp_db_version', SBP_VERSION );
	}

	/**
	 * Seed default order summary sections.
	 */
	private static function seed_order_sections(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_order_sections';
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $count > 0 ) {
			return;
		}

		$sections = array(
			array( 'packages', __( 'Selected Packages', 'service-booking-pro' ), 1, 0 ),
			array( 'extras', __( 'Extra Services', 'service-booking-pro' ), 1, 1 ),
			array( 'pricing', __( 'Pricing Summary', 'service-booking-pro' ), 1, 2 ),
		);

		foreach ( $sections as $section ) {
			$wpdb->insert(
				$table,
				array(
					'section_key' => $section[0],
					'label'       => $section[1],
					'is_visible'  => $section[2],
					'sort_order'  => $section[3],
				),
				array( '%s', '%s', '%d', '%d' )
			);
		}
	}
}
