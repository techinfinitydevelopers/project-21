<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Logger {

    private static $table = 'claudewp_log';

    public static function create_table() {
        global $wpdb;
        $table   = $wpdb->prefix . self::$table;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id         BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event      VARCHAR(64)  NOT NULL,
            message    TEXT,
            context    LONGTEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    public static function log( string $event, string $message, array $context = [] ) {
        if ( ! get_option( 'claudewp_log_enabled', 1 ) ) {
            return;
        }
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . self::$table,
            [
                'event'   => $event,
                'message' => $message,
                'context' => wp_json_encode( $context ),
            ],
            [ '%s', '%s', '%s' ]
        );
    }

    public static function get_logs( int $limit = 50 ): array {
        global $wpdb;
        $table = $wpdb->prefix . self::$table;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_results(
            $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ),
            ARRAY_A
        ) ?: [];
    }

    public static function clear_logs() {
        global $wpdb;
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}" . self::$table );
    }
}
