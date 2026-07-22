<?php
/**
 * Single booking view template.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Repositories\Booking_Repository;
use SBP\Services\Currency;

$view_id = absint( $_GET['view'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$booking = Booking_Repository::get( $view_id );

if ( ! $booking ) {
	echo '<div class="wrap"><p>' . esc_html__( 'Booking not found.', 'service-booking-pro' ) . '</p></div>';
	return;
}

$customer = json_decode( (string) $booking->customer_data, true );
$packages = json_decode( (string) $booking->packages_data, true );
$extras   = json_decode( (string) $booking->extras_data, true );
?>
<div class="wrap sbp-admin-wrap">
	<h1><?php printf( esc_html__( 'Booking #%d', 'service-booking-pro' ), (int) $booking->id ); ?></h1>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-bookings' ) ); ?>">&larr; <?php esc_html_e( 'Back to list', 'service-booking-pro' ); ?></a></p>

	<div class="sbp-view-grid">
		<div class="sbp-card">
			<h2><?php esc_html_e( 'Customer Information', 'service-booking-pro' ); ?></h2>
			<?php if ( is_array( $customer ) ) : ?>
				<ul>
					<?php foreach ( $customer as $key => $val ) : ?>
						<li><strong><?php echo esc_html( ucwords( str_replace( '_', ' ', $key ) ) ); ?>:</strong> <?php echo esc_html( is_array( $val ) ? implode( ', ', $val ) : (string) $val ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="sbp-card">
			<h2><?php esc_html_e( 'Selected Packages', 'service-booking-pro' ); ?></h2>
			<?php if ( is_array( $packages ) && $packages ) : ?>
				<ul>
					<?php foreach ( $packages as $pkg ) : ?>
						<li><?php echo esc_html( ( $pkg['category_name'] ?? '' ) . ' — ' . ( $pkg['name'] ?? '' ) . ' — ' . Currency::format( (float) ( $pkg['price'] ?? 0 ) ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'None', 'service-booking-pro' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="sbp-card">
			<h2><?php esc_html_e( 'Extra Services', 'service-booking-pro' ); ?></h2>
			<?php if ( is_array( $extras ) && $extras ) : ?>
				<ul>
					<?php foreach ( $extras as $extra ) : ?>
						<li>
							<?php
							echo esc_html(
								sprintf(
									'%s ×%d — %s',
									$extra['name'] ?? '',
									(int) ( $extra['quantity'] ?? 1 ),
									Currency::format( (float) ( $extra['price'] ?? 0 ) * (int) ( $extra['quantity'] ?? 1 ) )
								)
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'None', 'service-booking-pro' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="sbp-card">
			<h2><?php esc_html_e( 'Pricing', 'service-booking-pro' ); ?></h2>
			<table class="widefat">
				<tr><td><?php esc_html_e( 'Packages Total', 'service-booking-pro' ); ?></td><td><?php echo esc_html( Currency::format( (float) $booking->packages_total ) ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Extras Total', 'service-booking-pro' ); ?></td><td><?php echo esc_html( Currency::format( (float) $booking->extras_total ) ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Subtotal', 'service-booking-pro' ); ?></td><td><?php echo esc_html( Currency::format( (float) $booking->subtotal ) ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Extra Discount', 'service-booking-pro' ); ?></td><td><?php echo esc_html( Currency::format( (float) $booking->extra_discount ) ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Package Discount', 'service-booking-pro' ); ?></td><td><?php echo esc_html( Currency::format( (float) $booking->package_discount ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Final Total', 'service-booking-pro' ); ?></th><th><?php echo esc_html( Currency::format( (float) $booking->final_total ) ); ?></th></tr>
			</table>
			<p><strong><?php esc_html_e( 'Status:', 'service-booking-pro' ); ?></strong> <?php echo esc_html( (string) $booking->status ); ?></p>
			<p><strong><?php esc_html_e( 'Date:', 'service-booking-pro' ); ?></strong> <?php echo esc_html( (string) $booking->created_at ); ?></p>
		</div>
	</div>
</div>
