<?php
/**
 * Uninstall cleanup — removes the submissions table, all plugin options and
 * transients. Runs only when the plugin is deleted from the admin, never on
 * deactivation.
 *
 * @package ServiceBookingPro
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

global $wpdb;

// Drop the submissions table (contains client PII — must not survive deletion).
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sbp_submissions" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery

// Delete all plugin options.
$sbp_options = [
	'sbp_db_version',
	'sbp_admin_email',
	'sbp_active_currency',
	'sbp_price_space',
	'sbp_sticky_sidebar',
	'sbp_redirect_url',
	'sbp_redirect_delay',
	'sbp_show_bundle_details',
	'sbp_service_categories',
	'sbp_currencies',
	'sbp_form_fields',
	'sbp_design',
	'sbp_pricing',
	'sbp_step1_summary_enabled',
	'sbp_summary_order',
	'sbp_email_client',
	'sbp_email_admin',
	'sbp_recaptcha_enabled',
	'sbp_recaptcha_site_key',
	'sbp_recaptcha_secret',
];
foreach ( $sbp_options as $sbp_option ) {
	delete_option( $sbp_option );
}

// Delete plugin transients, including per-IP rate-limit entries (sbp_rl_*).
delete_transient( 'sbp_active_categories' );
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '\_transient\_sbp\_%'
	    OR option_name LIKE '\_transient\_timeout\_sbp\_%'"
); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
