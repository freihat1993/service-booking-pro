<?php
/**
 * Uninstall Service Booking Pro
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$tables = array(
	'sbp_service_categories',
	'sbp_packages',
	'sbp_extra_groups',
	'sbp_extra_categories',
	'sbp_extra_services',
	'sbp_currencies',
	'sbp_form_fields',
	'sbp_bookings',
	'sbp_order_sections',
);

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

delete_option( 'sbp_settings' );
delete_option( 'sbp_design_settings' );
delete_option( 'sbp_email_templates' );
delete_option( 'sbp_db_version' );
