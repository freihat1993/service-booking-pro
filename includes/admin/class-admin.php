<?php
/**
 * Admin menu and pages.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin
 */
final class Admin {

	/**
	 * Init admin.
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_init', array( $this, 'handle_exports' ) );
		add_action( 'admin_post_sbp_save_settings', array( $this, 'save_settings' ) );
	}

	/**
	 * Register admin menus.
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'Service Booking Pro', 'service-booking-pro' ),
			__( 'Service Booking Pro', 'service-booking-pro' ),
			'manage_options',
			'service-booking-pro',
			array( $this, 'render_dashboard' ),
			'dashicons-calendar-alt',
			26
		);

		add_submenu_page(
			'service-booking-pro',
			__( 'Dashboard', 'service-booking-pro' ),
			__( 'Dashboard', 'service-booking-pro' ),
			'manage_options',
			'service-booking-pro',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'service-booking-pro',
			__( 'Booking Submissions', 'service-booking-pro' ),
			__( 'Booking Submissions', 'service-booking-pro' ),
			'manage_options',
			'sbp-bookings',
			array( $this, 'render_bookings' )
		);

		add_submenu_page(
			'service-booking-pro',
			__( 'Settings', 'service-booking-pro' ),
			__( 'Settings', 'service-booking-pro' ),
			'manage_options',
			'sbp-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Dashboard page.
	 */
	public function render_dashboard(): void {
		include SBP_PLUGIN_DIR . 'templates/admin/dashboard.php';
	}

	/**
	 * Bookings list page.
	 */
	public function render_bookings(): void {
		$list_table = new Bookings_List_Table();
		$list_table->prepare_items();

		$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $view_id ) {
			include SBP_PLUGIN_DIR . 'templates/admin/booking-view.php';
			return;
		}

		include SBP_PLUGIN_DIR . 'templates/admin/bookings.php';
	}

	/**
	 * Settings page with tabs.
	 */
	public function render_settings(): void {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		include SBP_PLUGIN_DIR . 'templates/admin/settings.php';
	}

	/**
	 * Handle CSV/Excel export.
	 */
	public function handle_exports(): void {
		if ( ! isset( $_GET['sbp_export'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		check_admin_referer( 'sbp_export', 'nonce' );

		$type = sanitize_key( wp_unslash( $_GET['sbp_export'] ) );
		Exporter::export( $type );
		exit;
	}

	/**
	 * Save settings form POST.
	 */
	public function save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'service-booking-pro' ) );
		}

		check_admin_referer( 'sbp_save_settings', 'sbp_settings_nonce' );

		$tab = sanitize_key( wp_unslash( $_POST['sbp_tab'] ?? 'general' ) );

		Settings_Saver::save_tab( $tab, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$redirect = add_query_arg(
			array(
				'page'    => 'sbp-settings',
				'tab'     => $tab,
				'updated' => '1',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}
}
