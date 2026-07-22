<?php
/**
 * Admin dashboard template.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;

use SBP\Repositories\Booking_Repository;
use SBP\Admin\Crud_Handler;

$recent = Booking_Repository::list( array( 'per_page' => 5, 'page' => 1 ) );
$categories_count = count( Crud_Handler::get_all( 'category' ) );
?>
<div class="wrap sbp-admin-wrap">
	<h1><?php esc_html_e( 'Service Booking Pro', 'service-booking-pro' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Welcome to your booking dashboard.', 'service-booking-pro' ); ?></p>

	<div class="sbp-dashboard-cards">
		<div class="sbp-card">
			<h3><?php esc_html_e( 'Total Submissions', 'service-booking-pro' ); ?></h3>
			<p class="sbp-stat"><?php echo esc_html( (string) $recent['total'] ); ?></p>
		</div>
		<div class="sbp-card">
			<h3><?php esc_html_e( 'Service Categories', 'service-booking-pro' ); ?></h3>
			<p class="sbp-stat"><?php echo esc_html( (string) $categories_count ); ?></p>
		</div>
		<div class="sbp-card">
			<h3><?php esc_html_e( 'Shortcode', 'service-booking-pro' ); ?></h3>
			<code>[service_booking_pro]</code>
		</div>
	</div>

	<h2><?php esc_html_e( 'Recent Bookings', 'service-booking-pro' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'ID', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Total', 'service-booking-pro' ); ?></th>
				<th><?php esc_html_e( 'Date', 'service-booking-pro' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $recent['items'] ) ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'No bookings yet.', 'service-booking-pro' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $recent['items'] as $booking ) : ?>
					<?php $customer = json_decode( (string) $booking->customer_data, true ); ?>
					<tr>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-bookings&view=' . (int) $booking->id ) ); ?>">
								#<?php echo esc_html( (string) $booking->id ); ?>
							</a>
						</td>
						<td><?php echo esc_html( is_array( $customer ) ? ( $customer['name'] ?? $customer['email'] ?? '—' ) : '—' ); ?></td>
						<td><?php echo esc_html( number_format( (float) $booking->final_total, 2 ) ); ?></td>
						<td><?php echo esc_html( (string) $booking->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>
