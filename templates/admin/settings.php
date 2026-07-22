<?php
/**
 * Settings page with tabs.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Services\Settings;
use SBP\Admin\Crud_Handler;

$tabs = array(
	'general'       => __( 'General', 'service-booking-pro' ),
	'services'      => __( 'Service Categories', 'service-booking-pro' ),
	'design'        => __( 'Design', 'service-booking-pro' ),
	'form'          => __( 'Form Builder', 'service-booking-pro' ),
	'pricing'       => __( 'Pricing', 'service-booking-pro' ),
	'currencies'    => __( 'Currencies', 'service-booking-pro' ),
	'email'         => __( 'Email Templates', 'service-booking-pro' ),
	'security'      => __( 'Security', 'service-booking-pro' ),
	'order_layout'  => __( 'Order Summary Layout', 'service-booking-pro' ),
);

$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $tabs[ $current_tab ] ) ) {
	$current_tab = 'general';
}

$settings = Settings::get();
$design   = Settings::get_design();
$emails   = Settings::get_email_templates();
?>
<div class="wrap sbp-admin-wrap sbp-settings">
	<h1><?php esc_html_e( 'Settings', 'service-booking-pro' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'service-booking-pro' ); ?></p></div>
	<?php endif; ?>

	<nav class="nav-tab-wrapper sbp-nav-tabs">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-settings&tab=' . $key ) ); ?>" class="nav-tab <?php echo $current_tab === $key ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="sbp-tab-content">
		<?php if ( in_array( $current_tab, array( 'general', 'pricing', 'design', 'email', 'security' ), true ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'sbp_save_settings', 'sbp_settings_nonce' ); ?>
				<input type="hidden" name="action" value="sbp_save_settings" />
				<input type="hidden" name="sbp_tab" value="<?php echo esc_attr( $current_tab ); ?>" />

				<?php if ( 'general' === $current_tab ) : ?>
					<table class="form-table">
						<tr>
							<th><label for="admin_email"><?php esc_html_e( 'Admin Email', 'service-booking-pro' ); ?></label></th>
							<td><input type="email" class="regular-text" id="admin_email" name="admin_email" value="<?php echo esc_attr( $settings['admin_email'] ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="default_currency"><?php esc_html_e( 'Active Currency', 'service-booking-pro' ); ?></label></th>
							<td><input type="text" class="regular-text" id="default_currency" name="default_currency" value="<?php echo esc_attr( $settings['default_currency'] ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="shortcode_display"><?php esc_html_e( 'Shortcode Display', 'service-booking-pro' ); ?></label></th>
							<td>
								<select id="shortcode_display" name="shortcode_display">
									<option value="full" <?php selected( $settings['shortcode_display'], 'full' ); ?>><?php esc_html_e( 'Full Wizard', 'service-booking-pro' ); ?></option>
									<option value="compact" <?php selected( $settings['shortcode_display'], 'compact' ); ?>><?php esc_html_e( 'Compact', 'service-booking-pro' ); ?></option>
								</select>
								<p class="description"><code>[service_booking_pro]</code></p>
							</td>
						</tr>
					</table>
				<?php elseif ( 'pricing' === $current_tab ) : ?>
					<table class="form-table">
						<tr><th><?php esc_html_e( 'Show Package Prices', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="show_package_prices" value="1" <?php checked( $settings['show_package_prices'] ); ?> /> <?php esc_html_e( 'Enabled', 'service-booking-pro' ); ?></label></td></tr>
						<tr><th><?php esc_html_e( 'Show Extra Service Prices', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="show_extra_prices" value="1" <?php checked( $settings['show_extra_prices'] ); ?> /> <?php esc_html_e( 'Enabled', 'service-booking-pro' ); ?></label></td></tr>
						<tr><th colspan="2"><h2><?php esc_html_e( 'Extra Service Discount', 'service-booking-pro' ); ?></h2></th></tr>
						<tr><th><?php esc_html_e( 'Enable', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="extra_discount_enabled" value="1" <?php checked( $settings['extra_discount_enabled'] ); ?> /></label></td></tr>
						<tr><th><?php esc_html_e( 'Type', 'service-booking-pro' ); ?></th><td><select name="extra_discount_type"><option value="percentage" <?php selected( $settings['extra_discount_type'], 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'service-booking-pro' ); ?></option><option value="fixed" <?php selected( $settings['extra_discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'service-booking-pro' ); ?></option></select></td></tr>
						<tr><th><?php esc_html_e( 'Value', 'service-booking-pro' ); ?></th><td><input type="number" step="0.01" name="extra_discount_value" value="<?php echo esc_attr( (string) $settings['extra_discount_value'] ); ?>" /></td></tr>
						<tr><th colspan="2"><h2><?php esc_html_e( 'Package Discount (Optional)', 'service-booking-pro' ); ?></h2></th></tr>
						<tr><th><?php esc_html_e( 'Enable', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="package_discount_enabled" value="1" <?php checked( $settings['package_discount_enabled'] ); ?> /></label></td></tr>
						<tr><th><?php esc_html_e( 'Type', 'service-booking-pro' ); ?></th><td><select name="package_discount_type"><option value="percentage" <?php selected( $settings['package_discount_type'], 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'service-booking-pro' ); ?></option><option value="fixed" <?php selected( $settings['package_discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'service-booking-pro' ); ?></option></select></td></tr>
						<tr><th><?php esc_html_e( 'Value', 'service-booking-pro' ); ?></th><td><input type="number" step="0.01" name="package_discount_value" value="<?php echo esc_attr( (string) $settings['package_discount_value'] ); ?>" /></td></tr>
						<tr><th colspan="2"><h2><?php esc_html_e( 'Tax Settings (Future Ready)', 'service-booking-pro' ); ?></h2></th></tr>
						<tr><th><?php esc_html_e( 'Enable Tax', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="tax_enabled" value="1" <?php checked( $settings['tax_enabled'] ?? 0 ); ?> disabled /></label></td></tr>
					</table>
				<?php elseif ( 'design' === $current_tab ) : ?>
					<table class="form-table sbp-design-table">
						<?php
						$design_fields = array(
							'font_family' => array( 'text', __( 'Font Family', 'service-booking-pro' ) ),
							'font_size'   => array( 'text', __( 'Font Size', 'service-booking-pro' ) ),
							'border_radius' => array( 'text', __( 'Border Radius', 'service-booking-pro' ) ),
							'spacing'     => array( 'text', __( 'Spacing', 'service-booking-pro' ) ),
							'primary_color' => array( 'color', __( 'Primary Color', 'service-booking-pro' ) ),
							'secondary_color' => array( 'color', __( 'Secondary Color', 'service-booking-pro' ) ),
							'button_bg' => array( 'color', __( 'Button Background', 'service-booking-pro' ) ),
							'button_text' => array( 'color', __( 'Button Text', 'service-booking-pro' ) ),
							'button_hover_bg' => array( 'color', __( 'Button Hover', 'service-booking-pro' ) ),
							'tab_active_bg' => array( 'color', __( 'Active Tab Background', 'service-booking-pro' ) ),
							'tab_active_text' => array( 'color', __( 'Active Tab Text', 'service-booking-pro' ) ),
							'card_bg' => array( 'color', __( 'Package Card Background', 'service-booking-pro' ) ),
							'card_border' => array( 'color', __( 'Package Card Border', 'service-booking-pro' ) ),
							'summary_bg' => array( 'color', __( 'Summary Box Background', 'service-booking-pro' ) ),
							'progress_active' => array( 'color', __( 'Progress Bar Active', 'service-booking-pro' ) ),
							'progress_inactive' => array( 'color', __( 'Progress Bar Inactive', 'service-booking-pro' ) ),
							'form_border' => array( 'color', __( 'Form Field Border', 'service-booking-pro' ) ),
						);
						foreach ( $design_fields as $key => $field ) :
							?>
							<tr>
								<th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[1] ); ?></label></th>
								<td>
									<?php if ( 'color' === $field[0] ) : ?>
										<input type="text" class="sbp-color-picker" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $design[ $key ] ?? '' ); ?>" />
									<?php else : ?>
										<input type="text" class="regular-text" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $design[ $key ] ?? '' ); ?>" />
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php elseif ( 'email' === $current_tab ) : ?>
					<h2><?php esc_html_e( 'Client Confirmation Email', 'service-booking-pro' ); ?></h2>
					<p class="description">{customer_name} {order_summary} {total} {discount} {submission_id}</p>
					<table class="form-table">
						<tr><th><?php esc_html_e( 'Subject', 'service-booking-pro' ); ?></th><td><input type="text" class="large-text" name="client_subject" value="<?php echo esc_attr( $emails['client']['subject'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'Body', 'service-booking-pro' ); ?></th><td><textarea class="large-text" rows="8" name="client_body"><?php echo esc_textarea( $emails['client']['body'] ); ?></textarea></td></tr>
					</table>
					<h2><?php esc_html_e( 'Admin Notification Email', 'service-booking-pro' ); ?></h2>
					<p class="description">{all_booking_data} {submission_id}</p>
					<table class="form-table">
						<tr><th><?php esc_html_e( 'Subject', 'service-booking-pro' ); ?></th><td><input type="text" class="large-text" name="admin_subject" value="<?php echo esc_attr( $emails['admin']['subject'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'Body', 'service-booking-pro' ); ?></th><td><textarea class="large-text" rows="8" name="admin_body"><?php echo esc_textarea( $emails['admin']['body'] ); ?></textarea></td></tr>
					</table>
				<?php elseif ( 'security' === $current_tab ) : ?>
					<table class="form-table">
						<tr><th><?php esc_html_e( 'Enable reCAPTCHA', 'service-booking-pro' ); ?></th><td><label><input type="checkbox" name="recaptcha_enabled" value="1" <?php checked( $settings['recaptcha_enabled'] ); ?> /></label></td></tr>
						<tr><th><?php esc_html_e( 'Site Key', 'service-booking-pro' ); ?></th><td><input type="text" class="large-text" name="recaptcha_site_key" value="<?php echo esc_attr( $settings['recaptcha_site_key'] ?? '' ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'Secret Key', 'service-booking-pro' ); ?></th><td><input type="password" class="large-text" name="recaptcha_secret_key" value="<?php echo esc_attr( $settings['recaptcha_secret_key'] ?? '' ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'Rate Limit (per hour)', 'service-booking-pro' ); ?></th><td><input type="number" name="rate_limit_per_hour" value="<?php echo esc_attr( (string) ( $settings['rate_limit_per_hour'] ?? 10 ) ); ?>" min="0" /></td></tr>
						<tr><th><?php esc_html_e( 'Nonce Verification', 'service-booking-pro' ); ?></th><td><p><?php esc_html_e( 'Enabled on all AJAX requests.', 'service-booking-pro' ); ?></p></td></tr>
					</table>
				<?php endif; ?>

				<?php submit_button( __( 'Save Settings', 'service-booking-pro' ) ); ?>
			</form>
		<?php else : ?>
			<?php include SBP_PLUGIN_DIR . 'templates/admin/settings-' . $current_tab . '.php'; ?>
		<?php endif; ?>
	</div>
</div>
