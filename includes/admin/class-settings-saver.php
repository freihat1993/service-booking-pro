<?php
/**
 * Save admin settings by tab.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Admin;

use SBP\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings_Saver
 */
final class Settings_Saver {

	/**
	 * Save settings for tab.
	 *
	 * @param string               $tab  Tab key.
	 * @param array<string, mixed> $post POST data.
	 */
	public static function save_tab( string $tab, array $post ): void {
		switch ( $tab ) {
			case 'general':
				Settings::update(
					array(
						'admin_email'       => sanitize_email( $post['admin_email'] ?? '' ),
						'default_currency'  => sanitize_text_field( $post['default_currency'] ?? 'USD' ),
						'shortcode_display' => sanitize_text_field( $post['shortcode_display'] ?? 'full' ),
					)
				);
				break;

			case 'pricing':
				Settings::update(
					array(
						'show_package_prices'      => isset( $post['show_package_prices'] ) ? 1 : 0,
						'show_extra_prices'        => isset( $post['show_extra_prices'] ) ? 1 : 0,
						'extra_discount_enabled'   => isset( $post['extra_discount_enabled'] ) ? 1 : 0,
						'extra_discount_type'      => sanitize_text_field( $post['extra_discount_type'] ?? 'percentage' ),
						'extra_discount_value'     => (float) ( $post['extra_discount_value'] ?? 0 ),
						'package_discount_enabled' => isset( $post['package_discount_enabled'] ) ? 1 : 0,
						'package_discount_type'    => sanitize_text_field( $post['package_discount_type'] ?? 'percentage' ),
						'package_discount_value'   => (float) ( $post['package_discount_value'] ?? 0 ),
						'tax_enabled'              => isset( $post['tax_enabled'] ) ? 1 : 0,
						'tax_rate'                 => (float) ( $post['tax_rate'] ?? 0 ),
					)
				);
				break;

			case 'design':
				$design = array();
				$keys   = array(
					'font_family', 'font_size', 'border_radius', 'spacing',
					'primary_color', 'secondary_color', 'button_bg', 'button_text',
					'button_hover_bg', 'tab_active_bg', 'tab_active_text',
					'card_bg', 'card_border', 'summary_bg', 'progress_active',
					'progress_inactive', 'form_border',
				);
				foreach ( $keys as $key ) {
					if ( isset( $post[ $key ] ) ) {
						$design[ $key ] = sanitize_text_field( $post[ $key ] );
					}
				}
				update_option( Settings::DESIGN_KEY, $design, false );
				break;

			case 'email':
				update_option(
					Settings::EMAIL_KEY,
					array(
						'client' => array(
							'subject' => sanitize_text_field( $post['client_subject'] ?? '' ),
							'body'    => sanitize_textarea_field( $post['client_body'] ?? '' ),
						),
						'admin'  => array(
							'subject' => sanitize_text_field( $post['admin_subject'] ?? '' ),
							'body'    => sanitize_textarea_field( $post['admin_body'] ?? '' ),
						),
					),
					false
				);
				break;

			case 'security':
				Settings::update(
					array(
						'recaptcha_enabled'    => isset( $post['recaptcha_enabled'] ) ? 1 : 0,
						'recaptcha_site_key'   => sanitize_text_field( $post['recaptcha_site_key'] ?? '' ),
						'recaptcha_secret_key' => sanitize_text_field( $post['recaptcha_secret_key'] ?? '' ),
						'rate_limit_per_hour'  => absint( $post['rate_limit_per_hour'] ?? 10 ),
					)
				);
				break;
		}
	}
}
