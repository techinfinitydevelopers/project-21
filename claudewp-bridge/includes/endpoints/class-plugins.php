<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Plugins {

    private static function load() {
        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }

    public static function list_plugins(): WP_REST_Response {
        self::load();
        $all    = get_plugins();
        $active = get_option( 'active_plugins', [] );
        $result = [];
        foreach ( $all as $file => $data ) {
            $result[] = [
                'file'        => $file,
                'name'        => $data['Name'],
                'version'     => $data['Version'],
                'author'      => $data['Author'],
                'active'      => in_array( $file, $active, true ),
                'description' => wp_strip_all_tags( $data['Description'] ),
            ];
        }
        return ClaudeWP_Response::success( [ 'plugins' => $result, 'count' => count( $result ) ] );
    }

    public static function activate( WP_REST_Request $r ): WP_REST_Response {
        self::load();
        $file   = $r->get_param( 'plugin' );
        if ( ! $file ) return ClaudeWP_Response::error( 'plugin param required' );
        $result = activate_plugin( $file );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );
        ClaudeWP_Logger::log( 'plugin_activate', "Activated: {$file}" );
        return ClaudeWP_Response::success( [ 'activated' => $file ] );
    }

    public static function deactivate( WP_REST_Request $r ): WP_REST_Response {
        self::load();
        $file = $r->get_param( 'plugin' );
        if ( ! $file ) return ClaudeWP_Response::error( 'plugin param required' );
        deactivate_plugins( $file );
        ClaudeWP_Logger::log( 'plugin_deactivate', "Deactivated: {$file}" );
        return ClaudeWP_Response::success( [ 'deactivated' => $file ] );
    }

    public static function install( WP_REST_Request $r ): WP_REST_Response {
        $slug = sanitize_text_field( $r->get_param( 'slug' ) );
        if ( ! $slug ) return ClaudeWP_Response::error( 'slug required' );

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        $api = plugins_api( 'plugin_information', [ 'slug' => $slug, 'fields' => [ 'sections' => false ] ] );
        if ( is_wp_error( $api ) ) return ClaudeWP_Response::error( $api->get_error_message() );

        $skin     = new WP_Ajax_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader( $skin );
        $result   = $upgrader->install( $api->download_link );

        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );
        if ( $result === false )       return ClaudeWP_Response::error( 'Install failed: ' . implode( ', ', $skin->get_upgrade_messages() ) );

        ClaudeWP_Logger::log( 'plugin_install', "Installed: {$slug}" );
        return ClaudeWP_Response::success( [ 'installed' => $slug ] );
    }

    public static function delete_plugin( WP_REST_Request $r ): WP_REST_Response {
        self::load();
        if ( ! function_exists( 'delete_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $file   = $r->get_param( 'plugin' );
        if ( ! $file ) return ClaudeWP_Response::error( 'plugin param required' );
        $result = delete_plugins( [ $file ] );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );
        ClaudeWP_Logger::log( 'plugin_delete', "Deleted: {$file}" );
        return ClaudeWP_Response::success( [ 'deleted' => $file ] );
    }
}
