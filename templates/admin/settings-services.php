<?php
/**
 * Services management tab (CRUD with sortable lists).
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Admin\Crud_Handler;

$categories = Crud_Handler::get_all( 'category' );
$packages   = Crud_Handler::get_all( 'package' );
$groups     = Crud_Handler::get_all( 'extra_group' );
$extra_cats = Crud_Handler::get_all( 'extra_category' );
$extras     = Crud_Handler::get_all( 'extra_service' );
?>
<div class="sbp-crud-manager" data-nonce="<?php echo esc_attr( wp_create_nonce( 'sbp_admin_nonce' ) ); ?>">
	<section class="sbp-crud-section">
		<h2><?php esc_html_e( 'Service Categories', 'service-booking-pro' ); ?></h2>
		<ul class="sbp-sortable" data-entity="category">
			<?php foreach ( $categories as $item ) : ?>
				<li class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $item->id ); ?>">
					<span class="dashicons dashicons-menu"></span>
					<?php if ( $item->icon ) : ?><img src="<?php echo esc_url( $item->icon ); ?>" alt="" width="24" height="24" /><?php endif; ?>
					<strong><?php echo esc_html( $item->name ); ?></strong>
					<span class="sbp-status"><?php echo (int) $item->status ? esc_html__( 'Active', 'service-booking-pro' ) : esc_html__( 'Inactive', 'service-booking-pro' ); ?></span>
					<button type="button" class="button-link-delete sbp-delete" data-type="category" data-id="<?php echo esc_attr( (string) $item->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<form class="sbp-inline-form sbp-add-form" data-entity="category">
			<input type="text" name="name" placeholder="<? esc_attr_e( 'Category name', 'service-booking-pro' ); ?>" required />
			<input type="url" name="icon" placeholder="<? esc_attr_e( 'Icon URL', 'service-booking-pro' ); ?>" class="sbp-icon-url" />
			<button type="button" class="button sbp-media-upload"><? esc_html_e( 'Select Icon', 'service-booking-pro' ); ?></button>
			<label><input type="checkbox" name="status" value="1" checked /> <? esc_html_e( 'Active', 'service-booking-pro' ); ?></label>
			<button type="submit" class="button button-primary"><? esc_html_e( 'Add Category', 'service-booking-pro' ); ?></button>
		</form>
	</section>

	<section class="sbp-crud-section">
		<h2><?php esc_html_e( 'Packages', 'service-booking-pro' ); ?></h2>
		<ul class="sbp-sortable" data-entity="package">
			<?php foreach ( $packages as $item ) : ?>
				<li class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $item->id ); ?>">
					<strong><?php echo esc_html( $item->name ); ?></strong> — <?php echo esc_html( number_format( (float) $item->price, 2 ) ); ?>
					<button type="button" class="button-link-delete sbp-delete" data-type="package" data-id="<?php echo esc_attr( (string) $item->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<form class="sbp-inline-form sbp-add-form" data-entity="package">
			<select name="category_id" required>
				<option value=""><?php esc_html_e( 'Category', 'service-booking-pro' ); ?></option>
				<?php foreach ( $categories as $cat ) : ?>
					<option value="<?php echo esc_attr( (string) $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="name" placeholder="<? esc_attr_e( 'Package name', 'service-booking-pro' ); ?>" required />
			<input type="url" name="icon" placeholder="<? esc_attr_e( 'Icon URL', 'service-booking-pro' ); ?>" />
			<input type="number" step="0.01" name="price" placeholder="<? esc_attr_e( 'Price', 'service-booking-pro' ); ?>" />
			<input type="text" name="badge" placeholder="<? esc_attr_e( 'Badge', 'service-booking-pro' ); ?>" />
			<textarea name="description" placeholder="<? esc_attr_e( 'Description', 'service-booking-pro' ); ?>"></textarea>
			<textarea name="features" placeholder="<? esc_attr_e( 'Features (one per line)', 'service-booking-pro' ); ?>"></textarea>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Package', 'service-booking-pro' ); ?></button>
		</form>
	</section>

	<section class="sbp-crud-section">
		<h2><?php esc_html_e( 'Extra Service Groups', 'service-booking-pro' ); ?></h2>
		<ul class="sbp-sortable" data-entity="extra_group">
			<?php foreach ( $groups as $item ) : ?>
				<li class="sbp-crud-item" data-id="<?php echo esc_attr( (string) $item->id ); ?>">
					<strong><?php echo esc_html( $item->name ); ?></strong>
					<button type="button" class="button-link-delete sbp-delete" data-type="extra_group" data-id="<?php echo esc_attr( (string) $item->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<form class="sbp-inline-form sbp-add-form" data-entity="extra_group">
			<select name="category_id" required>
				<?php foreach ( $categories as $cat ) : ?>
					<option value="<?php echo esc_attr( (string) $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="name" required placeholder="<? esc_attr_e( 'Group name', 'service-booking-pro' ); ?>" />
			<input type="url" name="icon" placeholder="<? esc_attr_e( 'Icon URL', 'service-booking-pro' ); ?>" />
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Group', 'service-booking-pro' ); ?></button>
		</form>
	</section>

	<section class="sbp-crud-section">
		<h2><?php esc_html_e( 'Extra Categories & Sub-services', 'service-booking-pro' ); ?></h2>
		<form class="sbp-inline-form sbp-add-form" data-entity="extra_category">
			<select name="group_id" required>
				<?php foreach ( $groups as $g ) : ?>
					<option value="<?php echo esc_attr( (string) $g->id ); ?>"><?php echo esc_html( $g->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="name" required placeholder="<? esc_attr_e( 'Category name', 'service-booking-pro' ); ?>" />
			<label><input type="checkbox" name="show_title" value="1" checked /> <?php esc_html_e( 'Show title', 'service-booking-pro' ); ?></label>
			<button type="submit" class="button"><?php esc_html_e( 'Add Extra Category', 'service-booking-pro' ); ?></button>
		</form>
		<form class="sbp-inline-form sbp-add-form" data-entity="extra_service">
			<select name="extra_category_id" required>
				<?php foreach ( $extra_cats as $ec ) : ?>
					<option value="<?php echo esc_attr( (string) $ec->id ); ?>"><?php echo esc_html( $ec->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="name" required placeholder="<? esc_attr_e( 'Sub-service name', 'service-booking-pro' ); ?>" />
			<input type="number" step="0.01" name="price" placeholder="<? esc_attr_e( 'Price', 'service-booking-pro' ); ?>" />
			<select name="type">
				<option value="checkbox"><?php esc_html_e( 'Checkbox', 'service-booking-pro' ); ?></option>
				<option value="quantity"><?php esc_html_e( 'Quantity', 'service-booking-pro' ); ?></option>
			</select>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Sub-service', 'service-booking-pro' ); ?></button>
		</form>
		<ul>
			<?php foreach ( $extras as $ex ) : ?>
				<li><?php echo esc_html( $ex->name ); ?> (<?php echo esc_html( $ex->type ); ?>) — <?php echo esc_html( number_format( (float) $ex->price, 2 ) ); ?>
					<button type="button" class="button-link-delete sbp-delete" data-type="extra_service" data-id="<?php echo esc_attr( (string) $ex->id ); ?>"><?php esc_html_e( 'Delete', 'service-booking-pro' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
</div>
