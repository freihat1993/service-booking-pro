<?php
/**
 * Plugin Name: Service Booking Pro
 * Plugin URI:  https://github.com/mfreihat/service-booking-pro
 * Description: Multi-step booking/quote form with admin panel and email notifications.
 * Version:     2.11.5
 * Author:      Mohammad Freihat
 * License:     GPL-2.0+
 * Text Domain: service-booking-pro
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Update URI:  false
 *
 * @package ServiceBookingPro
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'SBP_VERSION',     '2.11.5' );
define( 'SBP_PLUGIN_FILE', __FILE__ );
define( 'SBP_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'SBP_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'SBP_DB_VERSION',  '1.0.0' );
define( 'SBP_TEXT_DOMAIN', 'service-booking-pro' );

/**
 * Load all plugin classes in dependency order.
 */
function sbp_autoload(): void {
    $classes = [
        'includes/class-sbp-db.php',
        'includes/class-sbp-settings.php',
        'includes/class-sbp-email.php',
        'includes/class-sbp-submission.php',
        'includes/class-sbp-shortcode.php',
        'includes/class-sbp-ajax.php',
        'includes/class-sbp-dummy-data.php',
        'admin/class-sbp-admin.php',
    ];
    foreach ( $classes as $file ) {
        $path = SBP_PLUGIN_DIR . $file;
        if ( file_exists( $path ) ) {
            require_once $path;
        } elseif ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( '[Service Booking Pro] Missing file: ' . $path );
        }
    }
}
sbp_autoload();

/**
 * Bootstrap on plugins_loaded so all WP APIs are available.
 */
function sbp_init(): void {
    load_plugin_textdomain( SBP_TEXT_DOMAIN, false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    SBP_DB::maybe_upgrade();
    SBP_Settings::init();
    SBP_Shortcode::init();
    SBP_Ajax::init();
    SBP_Dummy_Data::init();
    if ( is_admin() ) {
        SBP_Admin::init();
    }
}
add_action( 'plugins_loaded', 'sbp_init' );

register_activation_hook( __FILE__, [ 'SBP_DB', 'install' ] );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
