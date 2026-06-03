<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Settings {

    private static $allowed = [
        'blogname', 'blogdescription', 'admin_email',
        'posts_per_page', 'date_format', 'time_format',
        'timezone_string', 'permalink_structure',
        'default_comment_status', 'default_ping_status',
        'blog_public', 'comment_moderation', 'uploads_path',
    ];

    public static function get(): WP_REST_Response {
        $data = [];
        foreach ( self::$allowed as $key ) {
            $data[ $key ] = get_option( $key );
        }
        $data['siteurl'] = get_site_url();
        $data['home']    = get_home_url();
        return ClaudeWP_Response::success( $data );
    }

    public static function set( WP_REST_Request $r ): WP_REST_Response {
        $key   = $r->get_param( 'key' );
        $value = $r->get_param( 'value' );
        if ( ! $key ) return ClaudeWP_Response::error( 'key required' );
        if ( ! in_array( $key, self::$allowed, true ) ) {
            return ClaudeWP_Response::error( "Key '{$key}' is not in allowed settings list", 403 );
        }

        update_option( $key, sanitize_text_field( $value ) );

        // Flush rewrite rules if permalink changed
        if ( $key === 'permalink_structure' ) flush_rewrite_rules();

        ClaudeWP_Logger::log( 'settings_set', "Updated setting: {$key}" );
        return ClaudeWP_Response::success( [ 'key' => $key, 'updated' => true ] );
    }
}
