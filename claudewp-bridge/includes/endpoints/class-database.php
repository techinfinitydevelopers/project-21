<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Database {

    public static function run_query( WP_REST_Request $r ): WP_REST_Response {
        global $wpdb;
        $sql  = trim( $r->get_param( 'sql' ) );
        if ( ! $sql ) return ClaudeWP_Response::error( 'sql param required' );

        $type = strtoupper( strtok( $sql, " \t\n\r" ) );
        ClaudeWP_Logger::log( 'db_query', 'SQL executed', [ 'sql' => substr( $sql, 0, 200 ), 'type' => $type ] );

        if ( $type === 'SELECT' ) {
            $results = $wpdb->get_results( $sql, ARRAY_A );
            if ( $wpdb->last_error ) return ClaudeWP_Response::error( $wpdb->last_error );
            return ClaudeWP_Response::success( [ 'rows' => $results, 'count' => count( $results ) ] );
        } else {
            $result = $wpdb->query( $sql );
            if ( $wpdb->last_error ) return ClaudeWP_Response::error( $wpdb->last_error );
            return ClaudeWP_Response::success( [ 'affected_rows' => $result ] );
        }
    }

    public static function list_tables( WP_REST_Request $r ): WP_REST_Response {
        global $wpdb;
        $tables = $wpdb->get_col( 'SHOW TABLES' );
        return ClaudeWP_Response::success( [ 'tables' => $tables, 'count' => count( $tables ) ] );
    }

    public static function describe_table( WP_REST_Request $r ): WP_REST_Response {
        global $wpdb;
        $table = sanitize_key( $r->get_param( 'table' ) );
        if ( ! $table ) return ClaudeWP_Response::error( 'table param required' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $cols = $wpdb->get_results( "DESCRIBE `{$table}`", ARRAY_A );
        if ( ! $cols ) return ClaudeWP_Response::error( "Table not found: {$table}", 404 );
        return ClaudeWP_Response::success( [ 'table' => $table, 'columns' => $cols ] );
    }

    public static function export_table( WP_REST_Request $r ): WP_REST_Response {
        global $wpdb;
        $table = sanitize_key( $r->get_param( 'table' ) );
        $limit = min( (int) ( $r->get_param( 'limit' ) ?? 500 ), 5000 );
        $offset = max( 0, (int) ( $r->get_param( 'offset' ) ?? 0 ) );
        if ( ! $table ) return ClaudeWP_Response::error( 'table param required' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( "SELECT * FROM `{$table}` LIMIT {$limit} OFFSET {$offset}", ARRAY_A );
        return ClaudeWP_Response::success( [ 'table' => $table, 'rows' => $rows, 'count' => count( $rows ), 'limit' => $limit, 'offset' => $offset ] );
    }
}
