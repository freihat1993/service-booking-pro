<?php
/**
 * AJAX handlers for frontend and admin.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Ajax;

use SBP\Repositories\Catalog_Repository;
use SBP\Security\Security;
use SBP\Services\Booking_Processor;
use SBP\Services\Discount;
use SBP\Services\Currency;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax_Handler
 */
final class Ajax_Handler {

	/**
	 * Register AJAX actions.
	 */
	public function init(): void {
		$actions = array(
			'sbp_get_catalog'       => 'get_catalog',
			'sbp_calculate_pricing' => 'calculate_pricing',
			'sbp_get_summary'       => 'get_summary',
			'sbp_submit_booking'    => 'submit_booking',
			'sbp_validate_step1'    => 'validate_step1',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, $method ) );
		}

		// Admin AJAX.
		add_action( 'wp_ajax_sbp_admin_save', array( $this, 'admin_save' ) );
		add_action( 'wp_ajax_sbp_admin_delete', array( $this, 'admin_delete' ) );
		add_action( 'wp_ajax_sbp_admin_sort', array( $this, 'admin_sort' ) );
	}

	/**
	 * Send JSON success response.
	 *
	 * @param mixed $data Response data.
	 */
	private function json_success( $data ): void {
		wp_send_json_success( $data );
	}

	/**
	 * Send JSON error.
	 *
	 * @param string $message Error message.
	 * @param int    $code    HTTP-like code.
	 */
	private function json_error( string $message, int $code = 400 ): void {
		wp_send_json_error( array( 'message' => $message ), $code );
	}

	/**
	 * Verify frontend nonce.
	 */
	private function verify(): void {
		if ( ! Security::verify_nonce() ) {
			$this->json_error( __( 'Security check failed.', 'service-booking-pro' ), 403 );
		}
	}

	/**
	 * Get booking state from POST.
	 *
	 * @return array<string, mixed>
	 */
	private function get_state(): array {
		$raw = isset( $_POST['booking_state'] ) ? wp_unslash( $_POST['booking_state'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( is_string( $raw ) ) {
			$decoded = json_decode( $raw, true );
			return is_array( $decoded ) ? $decoded : array();
		}
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Get catalog for wizard.
	 */
	public function get_catalog(): void {
		$this->verify();
		$this->json_success(
			array(
				'catalog'  => Catalog_Repository::get_catalog_tree(),
				'fields'   => Catalog_Repository::get_form_fields(),
				'sections' => Catalog_Repository::get_order_sections(),
				'currency' => Currency::get_default(),
			)
		);
	}

	/**
	 * Calculate pricing via discount engine.
	 */
	public function calculate_pricing(): void {
		$this->verify();
		$pricing = Discount::calculate( $this->get_state() );
		$formatted = array();
		foreach ( $pricing as $key => $val ) {
			$formatted[ $key ] = $val;
			$formatted[ $key . '_formatted' ] = Currency::format( (float) $val );
		}
		$this->json_success( $formatted );
	}

	/**
	 * Build order summary HTML/data.
	 */
	public function get_summary(): void {
		$this->verify();
		$state   = $this->get_state();
		$pricing = Discount::calculate( $state );

		$this->json_success(
			array(
				'state'   => $state,
				'pricing' => $pricing,
				'formatted' => array(
					'packages_total'   => Currency::format( $pricing['packages_total'] ),
					'extras_total'     => Currency::format( $pricing['extras_total'] ),
					'subtotal'         => Currency::format( $pricing['subtotal'] ),
					'extra_discount'   => Currency::format( $pricing['extra_discount'] ),
					'package_discount' => Currency::format( $pricing['package_discount'] ),
					'final_total'      => Currency::format( $pricing['final_total'] ),
				),
			)
		);
	}

	/**
	 * Validate step 1 continue.
	 */
	public function validate_step1(): void {
		$this->verify();
		$state = $this->get_state();

		$has_package = ! empty( $state['packages'] );
		$has_extras  = ! empty( $state['extras'] );

		if ( ! $has_package && ! $has_extras ) {
			$this->json_error( __( 'Please select at least one package or extra service to continue.', 'service-booking-pro' ) );
		}

		$this->json_success( array( 'valid' => true ) );
	}

	/**
	 * Submit booking form.
	 */
	public function submit_booking(): void {
		$this->verify();

		$customer_raw = isset( $_POST['customer'] ) ? wp_unslash( $_POST['customer'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$customer     = is_string( $customer_raw ) ? json_decode( $customer_raw, true ) : $customer_raw;

		$result = Booking_Processor::process(
			array(
				'booking_state'   => $this->get_state(),
				'customer'        => is_array( $customer ) ? $customer : array(),
				'action_type'     => sanitize_text_field( wp_unslash( $_POST['action_type'] ?? 'quote' ) ),
				'currency'        => sanitize_text_field( wp_unslash( $_POST['currency'] ?? 'USD' ) ),
				'recaptcha_token' => sanitize_text_field( wp_unslash( $_POST['recaptcha_token'] ?? '' ) ),
			)
		);

		if ( ! $result['success'] ) {
			$this->json_error( $result['message'] ?? __( 'Submission failed.', 'service-booking-pro' ) );
		}

		$this->json_success( $result );
	}

	/**
	 * Admin generic save handler.
	 */
	public function admin_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			$this->json_error( __( 'Unauthorized.', 'service-booking-pro' ), 403 );
		}

		check_ajax_referer( 'sbp_admin_nonce', 'nonce' );

		$type = sanitize_text_field( wp_unslash( $_POST['entity_type'] ?? '' ) );
		$data = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( ! is_array( $data ) ) {
			$this->json_error( __( 'Invalid data.', 'service-booking-pro' ) );
		}

		$id = \SBP\Admin\Crud_Handler::save( $type, $data );
		$this->json_success( array( 'id' => $id ) );
	}

	/**
	 * Admin delete handler.
	 */
	public function admin_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			$this->json_error( __( 'Unauthorized.', 'service-booking-pro' ), 403 );
		}

		check_ajax_referer( 'sbp_admin_nonce', 'nonce' );

		$type = sanitize_text_field( wp_unslash( $_POST['entity_type'] ?? '' ) );
		$id   = absint( $_POST['id'] ?? 0 );

		\SBP\Admin\Crud_Handler::delete( $type, $id );
		$this->json_success( array( 'deleted' => true ) );
	}

	/**
	 * Admin sort order handler.
	 */
	public function admin_sort(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			$this->json_error( __( 'Unauthorized.', 'service-booking-pro' ), 403 );
		}

		check_ajax_referer( 'sbp_admin_nonce', 'nonce' );

		$type = sanitize_text_field( wp_unslash( $_POST['entity_type'] ?? '' ) );
		$ids  = isset( $_POST['order'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['order'] ) ) : array();

		\SBP\Admin\Crud_Handler::update_sort( $type, $ids );
		$this->json_success( array( 'sorted' => true ) );
	}
}
