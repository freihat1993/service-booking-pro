<?php
/**
 * Process booking submissions.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

use SBP\Repositories\Booking_Repository;
use SBP\Security\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class Booking_Processor
 */
final class Booking_Processor {

	/**
	 * Process and save booking.
	 *
	 * @param array<string, mixed> $payload Submission payload.
	 * @return array{success: bool, message?: string, booking_id?: int}
	 */
	public static function process( array $payload ): array {
		if ( ! Security::check_rate_limit() ) {
			return array(
				'success' => false,
				'message' => __( 'Too many submissions. Please try again later.', 'service-booking-pro' ),
			);
		}

		$recaptcha = sanitize_text_field( $payload['recaptcha_token'] ?? '' );
		if ( ! Security::verify_recaptcha( $recaptcha ) ) {
			return array(
				'success' => false,
				'message' => __( 'reCAPTCHA verification failed.', 'service-booking-pro' ),
			);
		}

		$state    = $payload['booking_state'] ?? array();
		$customer = $payload['customer'] ?? array();
		$pricing  = Discount::calculate( $state );

		$data = array(
			'customer_data'    => self::sanitize_customer( $customer ),
			'packages_data'    => $state['packages'] ?? array(),
			'extras_data'      => $state['extras'] ?? array(),
			'action_type'      => sanitize_text_field( $payload['action_type'] ?? 'quote' ),
			'packages_total'   => $pricing['packages_total'],
			'extras_total'     => $pricing['extras_total'],
			'subtotal'         => $pricing['subtotal'],
			'extra_discount'   => $pricing['extra_discount'],
			'package_discount' => $pricing['package_discount'],
			'final_total'      => $pricing['final_total'],
			'currency_code'    => sanitize_text_field( $payload['currency'] ?? Settings::get_value( 'default_currency', 'USD' ) ),
			'status'           => 'pending',
			'ip_address'       => Security::get_client_ip(),
		);

		$booking_id = Booking_Repository::insert( $data );

		if ( ! $booking_id ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to save booking. Please try again.', 'service-booking-pro' ),
			);
		}

		$email_data = array_merge( $data, array( 'id' => $booking_id ) );
		Email::send_booking_emails( $booking_id, $email_data );

		return array(
			'success'    => true,
			'booking_id' => $booking_id,
			'message'    => __( 'Your booking has been submitted successfully!', 'service-booking-pro' ),
		);
	}

	/**
	 * Sanitize customer form data.
	 *
	 * @param array<string, mixed> $customer Raw customer data.
	 * @return array<string, mixed>
	 */
	private static function sanitize_customer( array $customer ): array {
		$clean = array();
		foreach ( $customer as $key => $value ) {
			$key = sanitize_key( $key );
			if ( is_array( $value ) ) {
				$clean[ $key ] = array_map( 'sanitize_text_field', $value );
			} elseif ( is_email( $value ) ) {
				$clean[ $key ] = sanitize_email( $value );
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		return $clean;
	}
}
