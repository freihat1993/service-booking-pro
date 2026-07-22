<?php
/**
 * Security: nonce, rate limiting, reCAPTCHA.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Security;

use SBP\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Security
 */
final class Security {

	public const NONCE_ACTION = 'sbp_booking_nonce';

	/**
	 * Verify AJAX nonce.
	 */
	public static function verify_nonce(): bool {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * Create nonce for frontend.
	 */
	public static function create_nonce(): string {
		return wp_create_nonce( self::NONCE_ACTION );
	}

	/**
	 * Rate limit check by IP.
	 */
	public static function check_rate_limit(): bool {
		$limit = (int) Settings::get_value( 'rate_limit_per_hour', 10 );
		if ( $limit <= 0 ) {
			return true;
		}

		$ip  = self::get_client_ip();
		$key = 'sbp_rate_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Verify Google reCAPTCHA if enabled.
	 *
	 * @param string $token Response token.
	 */
	public static function verify_recaptcha( string $token ): bool {
		if ( ! Settings::get_value( 'recaptcha_enabled' ) ) {
			return true;
		}

		$secret = Settings::get_value( 'recaptcha_secret_key', '' );
		if ( empty( $secret ) || empty( $token ) ) {
			return false;
		}

		$response = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'body' => array(
					'secret'   => $secret,
					'response' => $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return ! empty( $body['success'] );
	}

	/**
	 * Get client IP.
	 */
	public static function get_client_ip(): string {
		$keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		foreach ( $keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				if ( strpos( $ip, ',' ) !== false ) {
					$ip = trim( explode( ',', $ip )[0] );
				}
				return $ip;
			}
		}
		return '';
	}
}
