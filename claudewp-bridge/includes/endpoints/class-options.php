<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Options {

    private static $protected = [
        'claudewp_api_token', 'auth_key', 'secure_auth_key', 'logged_in_key',
        'nonce_key', 'auth_salt', 'secure_auth_salt', 'logged_in_salt', 'nonce_salt',
    ];

    public static function get_option( WP_REST_Request $r ): WP_REST_Response {
        $key = $r->get_param( 'key' );
        if ( ! $key ) return ClaudeWP_Response::error( 'key required' );
        if ( in_array( $key, self::$protected, true ) ) return ClaudeWP_Response::error( 'Option is protected', 403 );

        $value = get_option( $key );
        return ClaudeWP_Response::success( [ 'key' => $key, 'value' => $value, 'exists' => $value !== false ] );
    }

    public static function set_option( WP_REST_Request $r ): WP_REST_Response {
        $key   = $r->get_param( 'key' );
        $value = $r->get_param( 'value' );
        if ( ! $key ) return ClaudeWP_Response::error( 'key required' );
        if ( in_array( $key, self::$protected, true ) ) return ClaudeWP_Response::error( 'Option is protected', 403 );

        $autoload = $r->get_param( 'autoload' ) !== false ? 'yes' : 'no';
        update_option( $key, $value, $autoload );
        ClaudeWP_Logger::log( 'option_set', "Set option: {$key}" );
        return ClaudeWP_Response::success( [ 'key' => $key, 'updated' => true ] );
    }

    public static function delete_option( WP_REST_Request $r ): WP_REST_Response {
        $key = $r->get_param( 'key' );
        if ( ! $key ) return ClaudeWP_Response::error( 'key required' );
        if ( in_array( $key, self::$protected, true ) ) return ClaudeWP_Response::error( 'Option is protected', 403 );

        $result = delete_option( $key );
        ClaudeWP_Logger::log( 'option_delete', "Deleted option: {$key}" );
        return ClaudeWP_Response::success( [ 'key' => $key, 'deleted' => $result ] );
    }

    public static function list_options( WP_REST_Request $r ): WP_REST_Response {
        global $wpdb;
        $search = sanitize_text_field( $r->get_param( 'search' ) ?: '' );
        $limit  = min( (int) ( $r->get_param( 'limit' ) ?? 100 ), 500 );

        $sql = $wpdb->prepare(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name NOT LIKE %s",
            '%transient%'
        );
        if ( $search ) {
            $sql .= $wpdb->prepare( ' AND option_name LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
        }
        $sql .= $wpdb->prepare( ' ORDER BY option_name ASC LIMIT %d', $limit );

        $rows = $wpdb->get_results( $sql, ARRAY_A ) ?: [];

        // Filter protected
        $protected = self::$protected;
        $rows = array_filter( $rows, function( $row ) use ( $protected ) {
            return ! in_array( $row['option_name'], $protected, true );
        } );
        return ClaudeWP_Response::success( [ 'options' => array_values( $rows ), 'count' => count( $rows ) ] );
    }
}
