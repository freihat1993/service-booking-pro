<?php
/**
 * Plugin activation.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP;

use SBP\Database\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 */
final class Activator {

	/**
	 * Activate plugin.
	 */
	public static function activate(): void {
		Installer::install();
		self::seed_defaults();
		flush_rewrite_rules();
	}

	/**
	 * Seed default options and currencies.
	 */
	private static function seed_defaults(): void {
		$defaults = array(
			'admin_email'              => get_option( 'admin_email' ),
			'default_currency'         => 'USD',
			'show_package_prices'      => 1,
			'show_extra_prices'        => 1,
			'extra_discount_enabled'   => 0,
			'extra_discount_type'      => 'percentage',
			'extra_discount_value'     => 0,
			'package_discount_enabled' => 0,
			'package_discount_type'    => 'percentage',
			'package_discount_value'   => 0,
			'recaptcha_enabled'        => 0,
			'rate_limit_per_hour'      => 10,
		);

		if ( ! get_option( 'sbp_settings' ) ) {
			add_option( 'sbp_settings', $defaults, '', false );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'sbp_currencies';
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( 0 === $count ) {
			$currencies = array(
				array( 'USD', '$', 'US Dollar', 'before', 1 ),
				array( 'EUR', '€', 'Euro', 'before', 0 ),
				array( 'JOD', 'JD', 'Jordanian Dinar', 'after', 0 ),
				array( 'SAR', 'ر.س', 'Saudi Riyal', 'after', 0 ),
				array( 'AED', 'د.إ', 'UAE Dirham', 'after', 0 ),
			);

			foreach ( $currencies as $index => $row ) {
				$wpdb->insert(
					$table,
					array(
						'code'       => $row[0],
						'symbol'     => $row[1],
						'label'      => $row[2],
						'position'   => $row[3],
						'is_default' => $row[4],
						'sort_order' => $index,
						'status'     => 1,
					),
					array( '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
				);
			}
		}
	}
}
