<?php
/**
 * Order summary layout builder.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Admin\Crud_Handler;

$sections = Crud_Handler::get_all( 'order_section' );
?>
<div class="sbp-order-layout" data-nonce="<?php echo esc_attr( wp_create_nonce( 'sbp_admin_nonce' ) ); ?>">
	<h2><?php esc_html_e( 'Order Summary Layout', 'service-booking-pro' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Drag to reorder sections. Customize labels and visibility.', 'service-booking-pro' ); ?></p>

	<ul class="sbp-sortable" data-entity="order_section">
		<?php foreach ( $sections as $section ) : ?>
			<li class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $section->id ); ?>">
				<span class="dashicons dashicons-menu"></span>
				<code><?php echo esc_html( $section->section_key ); ?></code> —
				<strong><?php echo esc_html( $section->label ); ?></strong>
				<?php echo (int) $section->is_visible ? '' : ' [' . esc_html__( 'Hidden', 'service-booking-pro' ) . ']'; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<form class="sbp-inline-form sbp-add-form" data-entity="order_section">
		<input type="text" name="section_key" required placeholder="<? esc_attr_e( 'Section key', 'service-booking-pro' ); ?>" />
		<input type="text" name="label" required placeholder="<? esc_attr_e( 'Label', 'service-booking-pro' ); ?>" />
		<label><input type="checkbox" name="is_visible" value="1" checked /> <?php esc_html_e( 'Visible', 'service-booking-pro' ); ?></label>
		<button type="submit" class="button"><?php esc_html_e( 'Add Section', 'service-booking-pro' ); ?></button>
	</form>
</div>
