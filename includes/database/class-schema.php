<?php
/**
 * Database table definitions.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Schema
 */
final class Schema {

	/**
	 * Get dbDelta SQL statements.
	 *
	 * @return array<string, string> Table name => CREATE SQL.
	 */
	public static function get_tables(): array {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		return array(
			'sbp_service_categories' => "CREATE TABLE {$prefix}sbp_service_categories (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(255) NOT NULL,
				icon varchar(500) DEFAULT '',
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY status (status),
				KEY sort_order (sort_order)
			) $charset;",

			'sbp_packages' => "CREATE TABLE {$prefix}sbp_packages (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				category_id bigint(20) unsigned NOT NULL,
				name varchar(255) NOT NULL,
				icon varchar(500) DEFAULT '',
				price decimal(12,2) NOT NULL DEFAULT 0.00,
				badge varchar(100) DEFAULT '',
				description text,
				features longtext,
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY category_id (category_id),
				KEY status (status)
			) $charset;",

			'sbp_extra_groups' => "CREATE TABLE {$prefix}sbp_extra_groups (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				category_id bigint(20) unsigned NOT NULL,
				name varchar(255) NOT NULL,
				icon varchar(500) DEFAULT '',
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY category_id (category_id)
			) $charset;",

			'sbp_extra_categories' => "CREATE TABLE {$prefix}sbp_extra_categories (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				group_id bigint(20) unsigned NOT NULL,
				name varchar(255) NOT NULL,
				show_title tinyint(1) NOT NULL DEFAULT 1,
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id),
				KEY group_id (group_id)
			) $charset;",

			'sbp_extra_services' => "CREATE TABLE {$prefix}sbp_extra_services (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				extra_category_id bigint(20) unsigned NOT NULL,
				name varchar(255) NOT NULL,
				price decimal(12,2) NOT NULL DEFAULT 0.00,
				type varchar(20) NOT NULL DEFAULT 'checkbox',
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id),
				KEY extra_category_id (extra_category_id)
			) $charset;",

			'sbp_currencies' => "CREATE TABLE {$prefix}sbp_currencies (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				code varchar(10) NOT NULL,
				symbol varchar(20) NOT NULL,
				label varchar(100) NOT NULL,
				position varchar(10) NOT NULL DEFAULT 'before',
				is_default tinyint(1) NOT NULL DEFAULT 0,
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id),
				UNIQUE KEY code (code)
			) $charset;",

			'sbp_form_fields' => "CREATE TABLE {$prefix}sbp_form_fields (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				field_key varchar(100) NOT NULL,
				field_type varchar(50) NOT NULL,
				label varchar(255) NOT NULL,
				placeholder varchar(255) DEFAULT '',
				default_value text,
				options longtext,
				width varchar(20) DEFAULT 'full',
				is_required tinyint(1) NOT NULL DEFAULT 0,
				is_visible tinyint(1) NOT NULL DEFAULT 1,
				validation_rules longtext,
				html_content longtext,
				sort_order int(11) NOT NULL DEFAULT 0,
				status tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id),
				UNIQUE KEY field_key (field_key)
			) $charset;",

			'sbp_bookings' => "CREATE TABLE {$prefix}sbp_bookings (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				customer_data longtext NOT NULL,
				packages_data longtext,
				extras_data longtext,
				action_type varchar(50) DEFAULT 'quote',
				packages_total decimal(12,2) NOT NULL DEFAULT 0.00,
				extras_total decimal(12,2) NOT NULL DEFAULT 0.00,
				subtotal decimal(12,2) NOT NULL DEFAULT 0.00,
				extra_discount decimal(12,2) NOT NULL DEFAULT 0.00,
				package_discount decimal(12,2) NOT NULL DEFAULT 0.00,
				final_total decimal(12,2) NOT NULL DEFAULT 0.00,
				currency_code varchar(10) DEFAULT 'USD',
				status varchar(50) NOT NULL DEFAULT 'pending',
				ip_address varchar(45) DEFAULT '',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY status (status),
				KEY created_at (created_at)
			) $charset;",

			'sbp_order_sections' => "CREATE TABLE {$prefix}sbp_order_sections (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				section_key varchar(100) NOT NULL,
				label varchar(255) NOT NULL,
				is_visible tinyint(1) NOT NULL DEFAULT 1,
				sort_order int(11) NOT NULL DEFAULT 0,
				PRIMARY KEY (id),
				UNIQUE KEY section_key (section_key)
			) $charset;",
		);
	}
}
