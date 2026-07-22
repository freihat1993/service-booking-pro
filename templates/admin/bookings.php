<?php
/**
 * Bookings list template.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

/** @var \SBP\Admin\Bookings_List_Table $list_table */
?>
<div class="wrap sbp-admin-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Booking Submissions', 'service-booking-pro' ); ?></h1>
	<hr class="wp-header-end">

	<div class="sbp-export-links">
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=sbp-bookings&sbp_export=csv' ), 'sbp_export', 'nonce' ) ); ?>">
			<?php esc_html_e( 'Export CSV', 'service-booking-pro' ); ?>
		</a>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=sbp-bookings&sbp_export=excel' ), 'sbp_export', 'nonce' ) ); ?>">
			<?php esc_html_e( 'Export Excel', 'service-booking-pro' ); ?>
		</a>
	</div>

	<form method="get">
		<input type="hidden" name="page" value="sbp-bookings" />
		<p class="search-box">
			<label class="screen-reader-text" for="sbp-search"><?php esc_html_e( 'Search', 'service-booking-pro' ); ?></label>
			<input type="search" id="sbp-search" name="s" value="<?php echo esc_attr( isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '' ); // phpcs:ignore ?>" />
			<input type="date" name="date_from" value="<?php echo esc_attr( isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : '' ); // phpcs:ignore ?>" />
			<input type="date" name="date_to" value="<?php echo esc_attr( isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : '' ); // phpcs:ignore ?>" />
			<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'service-booking-pro' ); ?>" />
		</p>
		<?php $list_table->display(); ?>
	</form>
</div>
