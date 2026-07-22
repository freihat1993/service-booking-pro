<?php
/**
 * Email notifications.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class Email
 */
final class Email {

	/**
	 * Send booking emails.
	 *
	 * @param int                  $booking_id Booking ID.
	 * @param array<string, mixed> $booking    Booking record data.
	 */
	public static function send_booking_emails( int $booking_id, array $booking ): void {
		$templates = Settings::get_email_templates();
		$customer  = $booking['customer_data'] ?? array();
		$email     = is_array( $customer ) ? ( $customer['email'] ?? '' ) : '';

		$tags = self::build_tags( $booking_id, $booking );

		$admin_email = Settings::get_value( 'admin_email', get_option( 'admin_email' ) );
		$admin_body  = self::replace_tags( $templates['admin']['body'], $tags );
		$admin_subj  = self::replace_tags( $templates['admin']['subject'], $tags );

		wp_mail( $admin_email, $admin_subj, $admin_body );

		if ( is_email( $email ) ) {
			$client_body = self::replace_tags( $templates['client']['body'], $tags );
			$client_subj = self::replace_tags( $templates['client']['subject'], $tags );
			wp_mail( $email, $client_subj, $client_body );
		}
	}

	/**
	 * Build template tags.
	 *
	 * @param int                  $booking_id ID.
	 * @param array<string, mixed> $booking    Data.
	 * @return array<string, string>
	 */
	private static function build_tags( int $booking_id, array $booking ): array {
		$customer = $booking['customer_data'] ?? array();
		$name     = '';
		if ( is_array( $customer ) ) {
			$name = $customer['name'] ?? $customer['full_name'] ?? $customer['customer_name'] ?? '';
		}

		$summary = self::format_order_summary( $booking );

		return array(
			'{customer_name}'    => $name,
			'{order_summary}'    => $summary,
			'{total}'            => Currency::format( (float) ( $booking['final_total'] ?? 0 ), $booking['currency_code'] ?? null ),
			'{discount}'         => Currency::format(
				(float) ( $booking['extra_discount'] ?? 0 ) + (float) ( $booking['package_discount'] ?? 0 ),
				$booking['currency_code'] ?? null
			),
			'{submission_id}'    => (string) $booking_id,
			'{all_booking_data}' => wp_json_encode( $booking, JSON_PRETTY_PRINT ),
		);
	}

	/**
	 * Replace tags in template.
	 *
	 * @param string               $template Template.
	 * @param array<string, string> $tags    Tags.
	 */
	private static function replace_tags( string $template, array $tags ): string {
		return str_replace( array_keys( $tags ), array_values( $tags ), $template );
	}

	/**
	 * Format order summary for email.
	 *
	 * @param array<string, mixed> $booking Booking.
	 */
	private static function format_order_summary( array $booking ): string {
		$lines = array();

		if ( ! empty( $booking['packages_data'] ) && is_array( $booking['packages_data'] ) ) {
			$lines[] = __( 'Packages:', 'service-booking-pro' );
			foreach ( $booking['packages_data'] as $pkg ) {
				$lines[] = sprintf(
					'%s — %s — %s',
					$pkg['category_name'] ?? '',
					$pkg['name'] ?? '',
					Currency::format( (float) ( $pkg['price'] ?? 0 ) )
				);
			}
		}

		if ( ! empty( $booking['extras_data'] ) && is_array( $booking['extras_data'] ) ) {
			$lines[] = __( 'Extra Services:', 'service-booking-pro' );
			foreach ( $booking['extras_data'] as $extra ) {
				$qty = (int) ( $extra['quantity'] ?? 1 );
				$lines[] = sprintf(
					'%s ×%d — %s',
					$extra['name'] ?? '',
					$qty,
					Currency::format( (float) ( $extra['price'] ?? 0 ) * $qty )
				);
			}
		}

		return implode( "\n", $lines );
	}
}
