<?php
/**
 * REST API endpoints.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Api;

use SBP\Repositories\Catalog_Repository;
use SBP\Repositories\Booking_Repository;
use SBP\Services\Discount;
use SBP\Services\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Class Rest_Controller
 */
final class Rest_Controller {

	private const NAMESPACE = 'service-booking-pro/v1';

	/**
	 * Register routes.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/catalog',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_catalog' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/pricing',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'calculate_pricing' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_public_settings' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_bookings' ),
					'permission_callback' => array( $this, 'admin_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_booking' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_booking' ),
				'permission_callback' => array( $this, 'admin_permission' ),
			)
		);
	}

	/**
	 * Admin permission check.
	 */
	public function admin_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /catalog
	 *
	 * @return WP_REST_Response
	 */
	public function get_catalog(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'catalog'  => Catalog_Repository::get_catalog_tree(),
				'fields'   => Catalog_Repository::get_form_fields(),
				'sections' => Catalog_Repository::get_order_sections(),
			),
			200
		);
	}

	/**
	 * POST /pricing
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function calculate_pricing( WP_REST_Request $request ): WP_REST_Response {
		$state   = $request->get_json_params() ?: array();
		$pricing = Discount::calculate( $state );
		return new WP_REST_Response( $pricing, 200 );
	}

	/**
	 * GET /settings (public subset).
	 */
	public function get_public_settings(): WP_REST_Response {
		$settings = Settings::get();
		return new WP_REST_Response(
			array(
				'show_package_prices' => (bool) $settings['show_package_prices'],
				'show_extra_prices'   => (bool) $settings['show_extra_prices'],
				'default_currency'    => $settings['default_currency'],
			),
			200
		);
	}

	/**
	 * GET /bookings
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_bookings( WP_REST_Request $request ): WP_REST_Response {
		$result = Booking_Repository::list(
			array(
				'page'     => (int) $request->get_param( 'page' ),
				'per_page' => (int) $request->get_param( 'per_page' ),
				'search'   => $request->get_param( 'search' ),
				'status'   => $request->get_param( 'status' ),
			)
		);
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * GET /bookings/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_booking( WP_REST_Request $request ): WP_REST_Response {
		$booking = Booking_Repository::get( (int) $request['id'] );
		if ( ! $booking ) {
			return new WP_REST_Response( array( 'message' => 'Not found' ), 404 );
		}
		return new WP_REST_Response( $booking, 200 );
	}

	/**
	 * POST /bookings — REST-ready submission endpoint.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_booking( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params() ?: array();
		$result = \SBP\Services\Booking_Processor::process( $params );
		$status = $result['success'] ? 201 : 400;
		return new WP_REST_Response( $result, $status );
	}
}
