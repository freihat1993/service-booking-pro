<?php
/**
 * Plugin settings helper.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 */
final class Settings {

	public const OPTION_KEY = 'sbp_settings';
	public const DESIGN_KEY = 'sbp_design_settings';
	public const EMAIL_KEY   = 'sbp_email_templates';

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$defaults = array(
			'admin_email'              => get_option( 'admin_email' ),
			'default_currency'         => 'USD',
			'shortcode_display'        => 'full',
			'show_package_prices'      => 1,
			'show_extra_prices'        => 1,
			'extra_discount_enabled'   => 0,
			'extra_discount_type'      => 'percentage',
			'extra_discount_value'     => 0,
			'package_discount_enabled' => 0,
			'package_discount_type'    => 'percentage',
			'package_discount_value'   => 0,
			'recaptcha_enabled'        => 0,
			'recaptcha_site_key'       => '',
			'recaptcha_secret_key'     => '',
			'rate_limit_per_hour'      => 10,
			'tax_enabled'              => 0,
			'tax_rate'                 => 0,
		);

		$stored = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), $defaults );
	}

	/**
	 * Get single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get_value( string $key, $default = null ) {
		$settings = self::get();
		return $settings[ $key ] ?? $default;
	}

	/**
	 * Update settings.
	 *
	 * @param array<string, mixed> $data Settings data.
	 */
	public static function update( array $data ): void {
		$current = self::get();
		update_option( self::OPTION_KEY, array_merge( $current, $data ), false );
	}

	/**
	 * Get design settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_design(): array {
		$defaults = array(
			'font_family'       => 'inherit',
			'font_size'         => '16px',
			'border_radius'     => '8px',
			'spacing'           => '1rem',
			'primary_color'     => '#2563eb',
			'secondary_color'   => '#64748b',
			'button_bg'         => '#2563eb',
			'button_text'       => '#ffffff',
			'button_hover_bg'   => '#1d4ed8',
			'tab_active_bg'     => '#2563eb',
			'tab_active_text'   => '#ffffff',
			'card_bg'           => '#ffffff',
			'card_border'       => '#e2e8f0',
			'summary_bg'        => '#f8fafc',
			'progress_active'   => '#2563eb',
			'progress_inactive' => '#cbd5e1',
			'form_border'       => '#e2e8f0',
		);

		$stored = get_option( self::DESIGN_KEY, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), $defaults );
	}

	/**
	 * Get email templates.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_email_templates(): array {
		$defaults = array(
			'client' => array(
				'subject' => __( 'Your booking confirmation #{submission_id}', 'service-booking-pro' ),
				'body'    => __( "Hello {customer_name},\n\nThank you for your booking.\n\n{order_summary}\n\nTotal: {total}\nDiscount: {discount}\n\nSubmission ID: {submission_id}", 'service-booking-pro' ),
			),
			'admin'  => array(
				'subject' => __( 'New booking submission #{submission_id}', 'service-booking-pro' ),
				'body'    => __( "New booking received.\n\n{all_booking_data}\n\nSubmission ID: {submission_id}", 'service-booking-pro' ),
			),
		);

		$stored = get_option( self::EMAIL_KEY, array() );
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}

		return array(
			'client' => wp_parse_args( $stored['client'] ?? array(), $defaults['client'] ),
			'admin'  => wp_parse_args( $stored['admin'] ?? array(), $defaults['admin'] ),
		);
	}
}
