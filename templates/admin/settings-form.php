<?php
/**
 * Form builder tab.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Admin\Crud_Handler;

$fields = Crud_Handler::get_all( 'form_field' );
$types  = array( 'text', 'email', 'phone', 'textarea', 'select', 'radio', 'checkbox', 'file', 'date', 'hidden', 'html' );
?>
<div class="sbp-form-builder" data-nonce="<?php echo esc_attr( wp_create_nonce( 'sbp_admin_nonce' ) ); ?>">
	<h2><?php esc_html_e( 'Form Builder', 'service-booking-pro' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Drag fields to reorder. Toggle required and visibility.', 'service-booking-pro' ); ?></p>

	<ul class="sbp-sortable sbp-form-fields-list" data-entity="form_field">
		<?php foreach ( $fields as $field ) : ?>
			<li class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $field->id ); ?>">
				<span class="dashicons dashicons-menu"></span>
				<strong><?php echo esc_html( $field->label ); ?></strong>
				<em>(<?php echo esc_html( $field->field_type ); ?>)</em>
				<?php echo (int) $field->is_required ? ' *' : ''; ?>
				<?php echo (int) $field->is_visible ? '' : ' [' . esc_html__( 'Hidden', 'service-booking-pro' ) . ']'; ?>
				<button type="button" class="button-link-delete sbp-delete" data-type="form_field" data-id="<?php echo esc_attr( (string) $field->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button>
			</li>
		<?php endforeach; ?>
	</ul>

	<form class="sbp-inline-form sbp-add-form" data-entity="form_field">
		<select name="field_type" required>
			<?php foreach ( $types as $t ) : ?>
				<option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( ucfirst( $t ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="text" name="field_key" placeholder="<? esc_attr_e( 'Field key', 'service-booking-pro' ); ?>" />
		<input type="text" name="label" required placeholder="<? esc_attr_e( 'Label', 'service-booking-pro' ); ?>" />
		<input type="text" name="placeholder" placeholder="<? esc_attr_e( 'Placeholder', 'service-booking-pro' ); ?>" />
		<select name="width">
			<option value="full"><?php esc_html_e( 'Full width', 'service-booking-pro' ); ?></option>
			<option value="half"><?php esc_html_e( 'Half width', 'service-booking-pro' ); ?></option>
		</select>
		<label><input type="checkbox" name="is_required" value="1" /> <?php esc_html_e( 'Required', 'service-booking-pro' ); ?></label>
		<label><input type="checkbox" name="is_visible" value="1" checked /> <?php esc_html_e( 'Visible', 'service-booking-pro' ); ?></label>
		<textarea name="options" placeholder="<? esc_attr_e( 'Options for select/radio (one per line)', 'service-booking-pro' ); ?>"></textarea>
		<textarea name="html_content" placeholder="<? esc_attr_e( 'HTML block content', 'service-booking-pro' ); ?>"></textarea>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Field', 'service-booking-pro' ); ?></button>
	</form>
</div>
