<?php
/**
 * Currency formatting and management.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class Currency
 */
final class Currency {

	/**
	 * Get all active currencies.
	 *
	 * @return array<int, object>
	 */
	public static function get_all(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_currencies';

		return $wpdb->get_results(
			"SELECT * FROM {$table} WHERE status = 1 ORDER BY sort_order ASC, id ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		) ?: array();
	}

	/**
	 * Get default currency row.
	 *
	 * @return object|null
	 */
	public static function get_default() {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_currencies';
		$code  = Settings::get_value( 'default_currency', 'USD' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE code = %s AND status = 1 LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$code
			)
		);

		if ( $row ) {
			return $row;
		}

		return $wpdb->get_row(
			"SELECT * FROM {$table} WHERE is_default = 1 AND status = 1 LIMIT 1" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Format amount with currency.
	 *
	 * @param float       $amount Amount.
	 * @param string|null $code   Currency code.
	 */
	public static function format( float $amount, ?string $code = null ): string {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_currencies';
		$code  = $code ?? Settings::get_value( 'default_currency', 'USD' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE code = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$code
			)
		);

		if ( ! $row ) {
			return number_format( $amount, 2 ) . ' ' . $code;
		}

		$formatted = number_format( $amount, 2 );
		return 'before' === $row->position
			? $row->symbol . $formatted
			: $formatted . ' ' . $row->symbol;
	}
}
