<?php
/**
 * Database layer — table creation, upgrades and CRUD.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_DB {

    const TABLE_SUBMISSIONS = 'sbp_submissions';
    const ALLOWED_STATUSES  = [ 'new', 'read', 'archived' ];
    const ALLOWED_TYPES     = [ 'quote', 'discount' ];

    /** @var array<string,string> wpdb format strings per column */
    private static array $formats = [
        'created_at' => '%s', 'client_name' => '%s', 'client_email' => '%s',
        'form_data' => '%s', 'selected_services' => '%s',
        'packages_total' => '%f', 'extras_total' => '%f',
        'discount_amount' => '%f', 'total' => '%f',
        'submission_type' => '%s', 'status' => '%s',
    ];

    // ── Schema ────────────────────────────────────────────────────

    public static function install(): void {
        self::create_tables();
        update_option( 'sbp_db_version', SBP_DB_VERSION );
    }

    public static function maybe_upgrade(): void {
        if ( version_compare( (string) get_option( 'sbp_db_version', '0' ), SBP_DB_VERSION, '<' ) ) {
            self::create_tables();
            update_option( 'sbp_db_version', SBP_DB_VERSION );
        }
    }

    private static function create_tables(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $t = $wpdb->prefix . self::TABLE_SUBMISSIONS;
        dbDelta( "CREATE TABLE {$t} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            client_name VARCHAR(255) NOT NULL DEFAULT '',
            client_email VARCHAR(255) NOT NULL DEFAULT '',
            form_data LONGTEXT NOT NULL,
            selected_services LONGTEXT NOT NULL,
            packages_total DECIMAL(12,2) NOT NULL DEFAULT '0.00',
            extras_total DECIMAL(12,2) NOT NULL DEFAULT '0.00',
            discount_amount DECIMAL(12,2) NOT NULL DEFAULT '0.00',
            total DECIMAL(12,2) NOT NULL DEFAULT '0.00',
            submission_type VARCHAR(50) NOT NULL DEFAULT 'quote',
            status VARCHAR(50) NOT NULL DEFAULT 'new',
            PRIMARY KEY (id),
            KEY client_email (client_email),
            KEY created_at (created_at)
        ) {$wpdb->get_charset_collate()};" );
        if ( ! empty( $wpdb->last_error ) && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( '[SBP_DB] dbDelta error: ' . $wpdb->last_error );
        }
    }

    // ── Write ─────────────────────────────────────────────────────

    public static function insert_submission( array $data ): int|false {
        global $wpdb;
        $row = wp_parse_args( $data, [
            'created_at' => current_time( 'mysql' ),
            'client_name' => '', 'client_email' => '',
            'form_data' => '{}', 'selected_services' => '{}',
            'packages_total' => 0.0, 'extras_total' => 0.0,
            'discount_amount' => 0.0, 'total' => 0.0,
            'submission_type' => 'quote', 'status' => 'new',
        ] );
        foreach ( [ 'form_data', 'selected_services' ] as $k ) {
            if ( is_array( $row[ $k ] ) ) {
                $row[ $k ] = wp_json_encode( $row[ $k ] ) ?: '{}';
            }
        }
        if ( ! in_array( $row['submission_type'], self::ALLOWED_TYPES, true ) ) { $row['submission_type'] = 'quote'; }
        if ( ! in_array( $row['status'], self::ALLOWED_STATUSES, true ) )       { $row['status'] = 'new'; }
        foreach ( [ 'packages_total','extras_total','discount_amount','total' ] as $k ) {
            $row[ $k ] = round( (float) $row[ $k ], 2 );
        }
        $result = $wpdb->insert( $wpdb->prefix . self::TABLE_SUBMISSIONS, $row, self::$formats );
        if ( false === $result ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( '[SBP_DB] Insert failed: ' . $wpdb->last_error );
            }
            return false;
        }
        return (int) $wpdb->insert_id;
    }

    public static function delete_submission( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( $wpdb->prefix . self::TABLE_SUBMISSIONS, [ 'id' => $id ], [ '%d' ] );
    }

    // ── Read ──────────────────────────────────────────────────────

    public static function get_submissions( array $args = [] ): array {
        global $wpdb;
        $args    = wp_parse_args( $args, [ 'orderby' => 'created_at', 'order' => 'DESC', 'limit' => 50, 'offset' => 0 ] );
        $allowed = [ 'id','created_at','client_name','total','status' ];
        $orderby = in_array( $args['orderby'], $allowed, true ) ? $args['orderby'] : 'created_at';
        $order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
        $limit   = max( 1, absint( $args['limit'] ) );
        $offset  = max( 0, absint( $args['offset'] ) );
        $t       = $wpdb->prefix . self::TABLE_SUBMISSIONS;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d", $limit, $offset ) ) ?: [];
    }

    public static function get_submission( int $id ): ?object {
        global $wpdb;
        $t = $wpdb->prefix . self::TABLE_SUBMISSIONS;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) );
        return ( $row instanceof stdClass ) ? $row : null;
    }

    public static function count_submissions(): int {
        global $wpdb;
        $t = $wpdb->prefix . self::TABLE_SUBMISSIONS;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
    }

    public static function table(): string {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUBMISSIONS;
    }
}
