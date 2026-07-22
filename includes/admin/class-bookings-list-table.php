<?php
/**
 * WP_List_Table for bookings.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Admin;

use SBP\Repositories\Booking_Repository;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Bookings_List_Table
 */
final class Bookings_List_Table extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'booking',
				'plural'   => 'bookings',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'cb'          => '<input type="checkbox" />',
			'id'          => __( 'ID', 'service-booking-pro' ),
			'customer'    => __( 'Customer', 'service-booking-pro' ),
			'final_total' => __( 'Total', 'service-booking-pro' ),
			'status'      => __( 'Status', 'service-booking-pro' ),
			'created_at'  => __( 'Date', 'service-booking-pro' ),
		);
	}

	/**
	 * Sortable columns.
	 */
	protected function get_sortable_columns(): array {
		return array(
			'id'         => array( 'id', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * Bulk actions.
	 */
	protected function get_bulk_actions(): array {
		return array(
			'delete' => __( 'Delete', 'service-booking-pro' ),
		);
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row.
	 */
	protected function column_cb( $item ): string {
		return sprintf( '<input type="checkbox" name="booking[]" value="%d" />', (int) $item->id );
	}

	/**
	 * Default column.
	 *
	 * @param object $item Row.
	 * @param string $column_name Column.
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return sprintf(
					'<a href="%s">#%d</a>',
					esc_url( admin_url( 'admin.php?page=sbp-bookings&view=' . (int) $item->id ) ),
					(int) $item->id
				);
			case 'customer':
				$data = json_decode( (string) $item->customer_data, true );
				$name = is_array( $data ) ? ( $data['name'] ?? $data['email'] ?? '—' ) : '—';
				return esc_html( (string) $name );
			case 'final_total':
				return esc_html( number_format( (float) $item->final_total, 2 ) );
			case 'status':
				return esc_html( (string) $item->status );
			case 'created_at':
				return esc_html( (string) $item->created_at );
			default:
				return '';
		}
	}

	/**
	 * Prepare items.
	 */
	public function prepare_items(): void {
		$this->process_bulk_action();

		$per_page = 20;
		$page     = $this->get_pagenum();

		$result = Booking_Repository::list(
			array(
				'per_page'  => $per_page,
				'page'      => $page,
				'search'    => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'date_from' => isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'date_to'   => isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			)
		);

		$this->items = $result['items'];
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * Process bulk delete.
	 */
	private function process_bulk_action(): void {
		if ( 'delete' !== $this->current_action() ) {
			return;
		}

		check_admin_referer( 'bulk-' . $this->_args['plural'] );

		$ids = isset( $_REQUEST['booking'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['booking'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $ids ) {
			Booking_Repository::delete( $ids );
		}
	}
}
