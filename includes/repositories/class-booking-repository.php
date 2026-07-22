<?php
/**
 * Booking data access.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * Class Booking_Repository
 */
final class Booking_Repository {

	/**
	 * Table name.
	 */
	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_bookings';
	}

	/**
	 * Insert booking.
	 *
	 * @param array<string, mixed> $data Booking data.
	 * @return int|false Booking ID.
	 */
	public static function insert( array $data ) {
		global $wpdb;

		$result = $wpdb->insert(
			self::table(),
			array(
				'customer_data'    => wp_json_encode( $data['customer_data'] ?? array() ),
				'packages_data'    => wp_json_encode( $data['packages_data'] ?? array() ),
				'extras_data'      => wp_json_encode( $data['extras_data'] ?? array() ),
				'action_type'      => sanitize_text_field( $data['action_type'] ?? 'quote' ),
				'packages_total'   => (float) ( $data['packages_total'] ?? 0 ),
				'extras_total'     => (float) ( $data['extras_total'] ?? 0 ),
				'subtotal'         => (float) ( $data['subtotal'] ?? 0 ),
				'extra_discount'   => (float) ( $data['extra_discount'] ?? 0 ),
				'package_discount' => (float) ( $data['package_discount'] ?? 0 ),
				'final_total'      => (float) ( $data['final_total'] ?? 0 ),
				'currency_code'    => sanitize_text_field( $data['currency_code'] ?? 'USD' ),
				'status'           => sanitize_text_field( $data['status'] ?? 'pending' ),
				'ip_address'       => sanitize_text_field( $data['ip_address'] ?? '' ),
			),
			array( '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%f', '%f', '%s', '%s', '%s' )
		);

		return $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Get booking by ID.
	 *
	 * @param int $id Booking ID.
	 * @return object|null
	 */
	public static function get( int $id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id
			)
		);
	}

	/**
	 * List bookings with filters.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{items: array, total: int}
	 */
	public static function list( array $args = array() ): array {
		global $wpdb;
		$table   = self::table();
		$where   = array( '1=1' );
		$values  = array();
		$per_page = max( 1, (int) ( $args['per_page'] ?? 20 ) );
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$offset   = ( $page - 1 ) * $per_page;

		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'customer_data LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}

		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$values[] = $args['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$values[] = $args['date_to'] . ' 23:59:59';
		}

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}

		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$list_sql  = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";

		if ( $values ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, ...$values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results(
				$wpdb->prepare( $list_sql, ...array_merge( $values, array( $per_page, $offset ) ) )
			);
		} else {
			$total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $list_sql, $per_page, $offset ) );
		}

		return array(
			'items' => $items ?: array(),
			'total' => $total,
		);
	}

	/**
	 * Delete booking(s).
	 *
	 * @param array<int> $ids Booking IDs.
	 */
	public static function delete( array $ids ): int {
		global $wpdb;
		if ( empty( $ids ) ) {
			return 0;
		}
		$ids = array_map( 'absint', $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . self::table() . " WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				...$ids
			)
		);
	}
}
