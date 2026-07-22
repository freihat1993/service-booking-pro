<?php
/**
 * Service catalog data access.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * Class Catalog_Repository
 */
final class Catalog_Repository {

	/**
	 * Get active service categories.
	 *
	 * @return array<int, object>
	 */
	public static function get_categories(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_service_categories';
		return $wpdb->get_results(
			"SELECT * FROM {$table} WHERE status = 1 ORDER BY sort_order ASC, id ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		) ?: array();
	}

	/**
	 * Get packages for category.
	 *
	 * @param int $category_id Category ID.
	 * @return array<int, object>
	 */
	public static function get_packages( int $category_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_packages';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE category_id = %d AND status = 1 ORDER BY sort_order ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$category_id
			)
		) ?: array();
	}

	/**
	 * Get extra groups for category.
	 *
	 * @param int $category_id Category ID.
	 * @return array<int, object>
	 */
	public static function get_extra_groups( int $category_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_extra_groups';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE category_id = %d AND status = 1 ORDER BY sort_order ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$category_id
			)
		) ?: array();
	}

	/**
	 * Get extra categories for group.
	 *
	 * @param int $group_id Group ID.
	 * @return array<int, object>
	 */
	public static function get_extra_categories( int $group_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_extra_categories';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE group_id = %d AND status = 1 ORDER BY sort_order ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$group_id
			)
		) ?: array();
	}

	/**
	 * Get sub-services for extra category.
	 *
	 * @param int $extra_category_id Extra category ID.
	 * @return array<int, object>
	 */
	public static function get_extra_services( int $extra_category_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_extra_services';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE extra_category_id = %d AND status = 1 ORDER BY sort_order ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$extra_category_id
			)
		) ?: array();
	}

	/**
	 * Get full catalog tree for frontend.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_catalog_tree(): array {
		$tree = array();

		foreach ( self::get_categories() as $category ) {
			$cat_data = array(
				'id'       => (int) $category->id,
				'name'     => $category->name,
				'icon'     => $category->icon,
				'packages' => array(),
				'extras'   => array(),
			);

			foreach ( self::get_packages( (int) $category->id ) as $pkg ) {
				$features = array();
				if ( ! empty( $pkg->features ) ) {
					$decoded = json_decode( $pkg->features, true );
					$features = is_array( $decoded ) ? $decoded : array_filter( explode( "\n", (string) $pkg->features ) );
				}
				$cat_data['packages'][] = array(
					'id'          => (int) $pkg->id,
					'name'        => $pkg->name,
					'icon'        => $pkg->icon,
					'price'       => (float) $pkg->price,
					'badge'       => $pkg->badge,
					'description' => $pkg->description,
					'features'    => $features,
				);
			}

			foreach ( self::get_extra_groups( (int) $category->id ) as $group ) {
				$group_data = array(
					'id'         => (int) $group->id,
					'name'       => $group->name,
					'icon'       => $group->icon,
					'categories' => array(),
				);

				foreach ( self::get_extra_categories( (int) $group->id ) as $ec ) {
					$ec_data = array(
						'id'         => (int) $ec->id,
						'name'       => $ec->name,
						'show_title' => (bool) $ec->show_title,
						'services'   => array(),
					);

					foreach ( self::get_extra_services( (int) $ec->id ) as $svc ) {
						$ec_data['services'][] = array(
							'id'    => (int) $svc->id,
							'name'  => $svc->name,
							'price' => (float) $svc->price,
							'type'  => $svc->type,
						);
					}

					$group_data['categories'][] = $ec_data;
				}

				$cat_data['extras'][] = $group_data;
			}

			$tree[] = $cat_data;
		}

		return $tree;
	}

	/**
	 * Get form fields for step 3.
	 *
	 * @return array<int, object>
	 */
	public static function get_form_fields(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_form_fields';
		return $wpdb->get_results(
			"SELECT * FROM {$table} WHERE status = 1 AND is_visible = 1 ORDER BY sort_order ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		) ?: array();
	}

	/**
	 * Get order summary sections.
	 *
	 * @return array<int, object>
	 */
	public static function get_order_sections(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'sbp_order_sections';
		return $wpdb->get_results(
			"SELECT * FROM {$table} WHERE is_visible = 1 ORDER BY sort_order ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		) ?: array();
	}
}
