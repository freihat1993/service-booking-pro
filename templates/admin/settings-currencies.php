<?php
/**
 * Currencies tab.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Admin\Crud_Handler;

$currencies = Crud_Handler::get_all( 'currency' );
?>
<div class="sbp-crud-manager" data-nonce="<?php echo esc_attr( wp_create_nonce( 'sbp_admin_nonce' ) ); ?>">
	<h2><?php esc_html_e( 'Currencies', 'service-booking-pro' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Code', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Symbol', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Label', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Position', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody class="sbp-sortable" data-entity="currency">
			<?php foreach ( $currencies as $c ) : ?>
				<tr class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $c->id ); ?>">
					<td><?php echo esc_html( $c->code ); ?></td>
					<td><?php echo esc_html( $c->symbol ); ?></td>
					<td><?php echo esc_html( $c->label ); ?></td>
					<td><?php echo esc_html( $c->position ); ?></td>
					<td><?php echo (int) $c->is_default ? '✓' : ''; ?></td>
					<td><button type="button" class="button-link-delete sbp-delete" data-type="currency" data-id="<?php echo esc_attr( (string) $c->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<form class="sbp-inline-form sbp-add-form" data-entity="currency">
		<input type="text" name="code" maxlength="10" required placeholder="USD" />
		<input type="text" name="symbol" required placeholder="$" />
		<input type="text" name="label" required placeholder="<? esc_attr_e( 'US Dollar', 'service-booking-pro' ); ?>" />
		<select name="position">
			<option value="before"><?php esc_html_e( 'Before', 'service-booking-pro' ); ?></option>
			<option value="after"><?php esc_html_e( 'After', 'service-booking-pro' ); ?></option>
		</select>
		<label><input type="checkbox" name="is_default" value="1" /> <?php esc_html_e( 'Default', 'service-booking-pro' ); ?></label>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Currency', 'service-booking-pro' ); ?></button>
	</form>
</div>
