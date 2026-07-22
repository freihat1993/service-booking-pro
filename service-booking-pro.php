<?php
/**
 * Plugin Name:       Service Booking Pro
 * Plugin URI:        https://github.com/freihat1993/service-booking-pro
 * Description:       Multi-step service booking wizard with packages, extra services, discounts, and dynamic forms.
 * Version:           1.0.0
 * Author:            Mohammad Freihat
 * Author URI:        https://github.com/freihat1993
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       service-booking-pro
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'SBP_VERSION', '1.0.0' );
define( 'SBP_PLUGIN_FILE', __FILE__ );
define( 'SBP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SBP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SBP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once SBP_PLUGIN_DIR . 'includes/class-autoloader.php';

\SBP\Autoloader::register();

register_activation_hook( __FILE__, array( '\SBP\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\SBP\Deactivator', 'deactivate' ) );

/**
 * Bootstrap the plugin.
 */
function sbp_run(): void {
	\SBP\Plugin::instance()->run();
}

sbp_run();
