<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Server {

    public static function info(): WP_REST_Response {
        global $wpdb;
        return ClaudeWP_Response::success( [
            'php_version'     => phpversion(),
            'wp_version'      => get_bloginfo( 'version' ),
            'mysql_version'   => $wpdb->get_var( 'SELECT VERSION()' ),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
            'os'              => php_uname(),
            'memory_limit'    => ini_get( 'memory_limit' ),
            'max_upload'      => ini_get( 'upload_max_filesize' ),
            'max_post'        => ini_get( 'post_max_size' ),
            'max_exec_time'   => ini_get( 'max_execution_time' ),
            'abspath'         => ABSPATH,
            'wp_content_dir'  => WP_CONTENT_DIR,
            'wp_debug'        => defined( 'WP_DEBUG' ) && WP_DEBUG,
            'multisite'       => is_multisite(),
            'home_url'        => home_url(),
            'site_url'        => site_url(),
            'active_plugins'  => get_option( 'active_plugins' ),
            'active_theme'    => get_stylesheet(),
            'timezone'        => get_option( 'timezone_string' ),
            'elementor'       => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
            'elementor_pro'   => defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : null,
        ] );
    }

    public static function cron(): WP_REST_Response {
        $crons = _get_cron_array() ?: [];
        $jobs  = [];
        foreach ( $crons as $timestamp => $hooks ) {
            foreach ( $hooks as $hook => $events ) {
                foreach ( $events as $event ) {
                    $jobs[] = [
                        'hook'     => $hook,
                        'schedule' => $event['schedule'] ?? 'single',
                        'interval' => $event['interval'] ?? null,
                        'next_run' => date( 'Y-m-d H:i:s', $timestamp ),
                        'args'     => $event['args'],
                    ];
                }
            }
        }
        return ClaudeWP_Response::success( [ 'jobs' => $jobs, 'count' => count( $jobs ) ] );
    }

    public static function phpinfo(): WP_REST_Response {
        $exts = [ 'Core', 'date', 'pcre', 'gd', 'curl', 'mbstring', 'openssl', 'zip', 'json', 'pdo', 'mysqli', 'xml', 'intl', 'imagick' ];
        $loaded = [];
        foreach ( $exts as $ext ) {
            $loaded[ $ext ] = extension_loaded( $ext );
        }
        return ClaudeWP_Response::success( [
            'extensions' => $loaded,
            'all_loaded' => get_loaded_extensions(),
            'ini'        => [
                'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
                'post_max_size'       => ini_get( 'post_max_size' ),
                'max_execution_time'  => ini_get( 'max_execution_time' ),
                'memory_limit'        => ini_get( 'memory_limit' ),
                'display_errors'      => ini_get( 'display_errors' ),
                'error_log'           => ini_get( 'error_log' ),
                'disable_functions'   => ini_get( 'disable_functions' ),
            ],
        ] );
    }
}
