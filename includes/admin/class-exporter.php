<?php
/**
 * Export bookings to CSV / Excel-compatible CSV.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Admin;

use SBP\Repositories\Booking_Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Class Exporter
 */
final class Exporter {

	/**
	 * Export bookings.
	 *
	 * @param string $type csv|excel.
	 */
	public static function export( string $type ): void {
		$result = Booking_Repository::list( array( 'per_page' => 10000, 'page' => 1 ) );
		$rows   = $result['items'];

		$filename = 'sbp-bookings-' . gmdate( 'Y-m-d' ) . ( 'excel' === $type ? '.xls' : '.csv' );
		$mime     = 'excel' === $type ? 'application/vnd.ms-excel' : 'text/csv';

		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			return;
		}

		fputcsv(
			$out,
			array(
				'ID',
				'Customer',
				'Email',
				'Packages Total',
				'Extras Total',
				'Subtotal',
				'Extra Discount',
				'Package Discount',
				'Final Total',
				'Status',
				'Action',
				'Date',
			)
		);

		foreach ( $rows as $row ) {
			$customer = json_decode( (string) $row->customer_data, true );
			fputcsv(
				$out,
				array(
					$row->id,
					is_array( $customer ) ? ( $customer['name'] ?? '' ) : '',
					is_array( $customer ) ? ( $customer['email'] ?? '' ) : '',
					$row->packages_total,
					$row->extras_total,
					$row->subtotal,
					$row->extra_discount,
					$row->package_discount,
					$row->final_total,
					$row->status,
					$row->action_type,
					$row->created_at,
				)
			);
		}

		fclose( $out );
	}
}
