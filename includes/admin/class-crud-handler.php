<?php
/**
 * Admin CRUD operations for catalog entities.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Crud_Handler
 */
final class Crud_Handler {

	/**
	 * Entity to table map.
	 *
	 * @return array<string, string>
	 */
	private static function tables(): array {
		global $wpdb;
		return array(
			'category'        => $wpdb->prefix . 'sbp_service_categories',
			'package'         => $wpdb->prefix . 'sbp_packages',
			'extra_group'     => $wpdb->prefix . 'sbp_extra_groups',
			'extra_category'  => $wpdb->prefix . 'sbp_extra_categories',
			'extra_service'   => $wpdb->prefix . 'sbp_extra_services',
			'currency'        => $wpdb->prefix . 'sbp_currencies',
			'form_field'      => $wpdb->prefix . 'sbp_form_fields',
			'order_section'   => $wpdb->prefix . 'sbp_order_sections',
		);
	}

	/**
	 * Save entity.
	 *
	 * @param string               $type Entity type.
	 * @param array<string, mixed> $data Row data.
	 * @return int Insert/update ID.
	 */
	public static function save( string $type, array $data ): int {
		global $wpdb;
		$tables = self::tables();

		if ( ! isset( $tables[ $type ] ) ) {
			return 0;
		}

		$table = $tables[ $type ];
		$id    = absint( $data['id'] ?? 0 );
		$row   = self::map_fields( $type, $data );

		if ( $id ) {
			$wpdb->update( $table, $row['data'], array( 'id' => $id ), $row['format'], array( '%d' ) );
			return $id;
		}

		$wpdb->insert( $table, $row['data'], $row['format'] );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete entity.
	 *
	 * @param string $type Entity type.
	 * @param int    $id   Row ID.
	 */
	public static function delete( string $type, int $id ): void {
		global $wpdb;
		$tables = self::tables();
		if ( ! isset( $tables[ $type ] ) || ! $id ) {
			return;
		}
		$wpdb->delete( $tables[ $type ], array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Update sort order.
	 *
	 * @param string    $type Entity type.
	 * @param array<int> $ids Ordered IDs.
	 */
	public static function update_sort( string $type, array $ids ): void {
		global $wpdb;
		$tables = self::tables();
		if ( ! isset( $tables[ $type ] ) ) {
			return;
		}
		$table = $tables[ $type ];
		foreach ( $ids as $order => $id ) {
			$wpdb->update(
				$table,
				array( 'sort_order' => $order ),
				array( 'id' => absint( $id ) ),
				array( '%d' ),
				array( '%d' )
			);
		}
	}

	/**
	 * Map POST data to DB columns per entity.
	 *
	 * @param string               $type Entity type.
	 * @param array<string, mixed> $data Input.
	 * @return array{data: array, format: array}
	 */
	private static function map_fields( string $type, array $data ): array {
		switch ( $type ) {
			case 'category':
				return array(
					'data'   => array(
						'name'       => sanitize_text_field( $data['name'] ?? '' ),
						'icon'       => esc_url_raw( $data['icon'] ?? '' ),
						'sort_order' => absint( $data['sort_order'] ?? 0 ),
						'status'     => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%s', '%s', '%d', '%d' ),
				);
			case 'package':
				$features = $data['features'] ?? '';
				if ( is_array( $features ) ) {
					$features = wp_json_encode( array_map( 'sanitize_text_field', $features ) );
				} else {
					$lines    = array_filter( array_map( 'trim', explode( "\n", (string) $features ) ) );
					$features = wp_json_encode( array_map( 'sanitize_text_field', $lines ) );
				}
				return array(
					'data'   => array(
						'category_id' => absint( $data['category_id'] ?? 0 ),
						'name'        => sanitize_text_field( $data['name'] ?? '' ),
						'icon'        => esc_url_raw( $data['icon'] ?? '' ),
						'price'       => (float) ( $data['price'] ?? 0 ),
						'badge'       => sanitize_text_field( $data['badge'] ?? '' ),
						'description' => sanitize_textarea_field( $data['description'] ?? '' ),
						'features'    => $features,
						'sort_order'  => absint( $data['sort_order'] ?? 0 ),
						'status'      => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%d', '%d' ),
				);
			case 'extra_group':
				return array(
					'data'   => array(
						'category_id' => absint( $data['category_id'] ?? 0 ),
						'name'        => sanitize_text_field( $data['name'] ?? '' ),
						'icon'        => esc_url_raw( $data['icon'] ?? '' ),
						'sort_order'  => absint( $data['sort_order'] ?? 0 ),
						'status'      => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%d', '%s', '%s', '%d', '%d' ),
				);
			case 'extra_category':
				return array(
					'data'   => array(
						'group_id'   => absint( $data['group_id'] ?? 0 ),
						'name'       => sanitize_text_field( $data['name'] ?? '' ),
						'show_title' => absint( $data['show_title'] ?? 1 ),
						'sort_order' => absint( $data['sort_order'] ?? 0 ),
						'status'     => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%d', '%s', '%d', '%d', '%d' ),
				);
			case 'extra_service':
				return array(
					'data'   => array(
						'extra_category_id' => absint( $data['extra_category_id'] ?? 0 ),
						'name'              => sanitize_text_field( $data['name'] ?? '' ),
						'price'             => (float) ( $data['price'] ?? 0 ),
						'type'              => in_array( $data['type'] ?? '', array( 'checkbox', 'quantity' ), true ) ? $data['type'] : 'checkbox',
						'sort_order'        => absint( $data['sort_order'] ?? 0 ),
						'status'            => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%d', '%s', '%f', '%s', '%d', '%d' ),
				);
			case 'currency':
				return array(
					'data'   => array(
						'code'       => strtoupper( sanitize_text_field( $data['code'] ?? '' ) ),
						'symbol'     => sanitize_text_field( $data['symbol'] ?? '' ),
						'label'      => sanitize_text_field( $data['label'] ?? '' ),
						'position'   => in_array( $data['position'] ?? '', array( 'before', 'after' ), true ) ? $data['position'] : 'before',
						'is_default' => absint( $data['is_default'] ?? 0 ),
						'sort_order' => absint( $data['sort_order'] ?? 0 ),
						'status'     => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%s', '%s', '%s', '%s', '%d', '%d', '%d' ),
				);
			case 'form_field':
				return array(
					'data'   => array(
						'field_key'        => sanitize_key( $data['field_key'] ?? uniqid( 'field_' ) ),
						'field_type'       => sanitize_text_field( $data['field_type'] ?? 'text' ),
						'label'            => sanitize_text_field( $data['label'] ?? '' ),
						'placeholder'      => sanitize_text_field( $data['placeholder'] ?? '' ),
						'default_value'    => sanitize_textarea_field( $data['default_value'] ?? '' ),
						'options'          => isset( $data['options'] ) ? wp_json_encode( $data['options'] ) : '',
						'width'            => sanitize_text_field( $data['width'] ?? 'full' ),
						'is_required'      => absint( $data['is_required'] ?? 0 ),
						'is_visible'       => absint( $data['is_visible'] ?? 1 ),
						'validation_rules' => isset( $data['validation_rules'] ) ? wp_json_encode( $data['validation_rules'] ) : '',
						'html_content'     => wp_kses_post( $data['html_content'] ?? '' ),
						'sort_order'       => absint( $data['sort_order'] ?? 0 ),
						'status'           => absint( $data['status'] ?? 1 ),
					),
					'format' => array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%d' ),
				);
			case 'order_section':
				return array(
					'data'   => array(
						'section_key' => sanitize_key( $data['section_key'] ?? '' ),
						'label'       => sanitize_text_field( $data['label'] ?? '' ),
						'is_visible'  => absint( $data['is_visible'] ?? 1 ),
						'sort_order'  => absint( $data['sort_order'] ?? 0 ),
					),
					'format' => array( '%s', '%s', '%d', '%d' ),
				);
			default:
				return array( 'data' => array(), 'format' => array() );
		}
	}

	/**
	 * Get all rows for entity type.
	 *
	 * @param string $type Entity type.
	 * @return array<int, object>
	 */
	public static function get_all( string $type ): array {
		global $wpdb;
		$tables = self::tables();
		if ( ! isset( $tables[ $type ] ) ) {
			return array();
		}
		$table = $tables[ $type ];
		$order = in_array( $type, array( 'currency', 'order_section' ), true ) ? 'sort_order ASC' : 'sort_order ASC, id ASC';
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY {$order}" ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
