<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Router {

    public static function register_routes() {
        $perm = [ 'ClaudeWP_Auth', 'permission' ];

        // ── STATUS (no auth) ───────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/status', [
            'methods'             => 'GET',
            'callback'            => function () {
                return ClaudeWP_Response::success( [
                    'plugin'    => 'ClaudeWP Bridge',
                    'version'   => CLAUDEWP_VERSION,
                    'wp'        => get_bloginfo( 'version' ),
                    'php'       => phpversion(),
                    'timestamp' => current_time( 'mysql' ),
                ], 'ClaudeWP Bridge is running.' );
            },
            'permission_callback' => '__return_true',
        ] );

        // ── FILES ──────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/files/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Files', 'list_files' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/read',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Files', 'read_file' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/write',  [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Files', 'write_file' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Files', 'delete_file' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/move',   [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Files', 'move_file' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/mkdir',  [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Files', 'make_dir' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/files/upload', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Files', 'upload_file' ], 'permission_callback' => $perm ] );

        // ── DATABASE ───────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/db/query',    [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Database', 'run_query' ],      'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/db/tables',   [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Database', 'list_tables' ],     'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/db/describe', [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Database', 'describe_table' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/db/export',   [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Database', 'export_table' ],    'permission_callback' => $perm ] );

        // ── OPTIONS ────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/options/get',    [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Options', 'get_option' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/options/set',    [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Options', 'set_option' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/options/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Options', 'delete_option' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/options/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Options', 'list_options' ],  'permission_callback' => $perm ] );

        // ── POSTS ──────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/posts/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Posts', 'list_posts' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/posts/get',    [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Posts', 'get_post_data' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/posts/create', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Posts', 'create_post' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/posts/update', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Posts', 'update_post' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/posts/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Posts', 'delete_post' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/posts/meta',   [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Posts', 'update_meta' ],  'permission_callback' => $perm ] );

        // ── ELEMENTOR ──────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/elementor/get',    [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Elementor', 'get_data' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/elementor/set',    [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Elementor', 'set_data' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/elementor/flush',  [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Elementor', 'flush_cache' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/elementor/global', [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Elementor', 'get_globals' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/elementor/build',  [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Elementor', 'build_page' ],  'permission_callback' => $perm ] );

        // ── THEMES ────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/themes/list',     [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Themes', 'list_themes' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/themes/activate', [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Themes', 'activate' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/themes/mods',     [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Themes', 'get_mods' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/themes/set-mod',  [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Themes', 'set_mod' ],     'permission_callback' => $perm ] );

        // ── PLUGINS ───────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/plugins/list',       [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Plugins', 'list_plugins' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/plugins/activate',   [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Plugins', 'activate' ],      'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/plugins/deactivate', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Plugins', 'deactivate' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/plugins/install',    [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Plugins', 'install' ],       'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/plugins/delete',     [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Plugins', 'delete_plugin' ], 'permission_callback' => $perm ] );

        // ── USERS ─────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/users/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Users', 'list_users' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/users/get',    [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Users', 'get_user' ],     'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/users/create', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Users', 'create_user' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/users/update', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Users', 'update_user' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/users/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Users', 'delete_user' ],  'permission_callback' => $perm ] );

        // ── MEDIA ─────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/media/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Media', 'list_media' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/media/get',    [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Media', 'get_media' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/media/upload', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Media', 'upload' ],       'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/media/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Media', 'delete_media' ], 'permission_callback' => $perm ] );

        // ── MENUS ─────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/menus/list',   [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Menus', 'list_menus' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/menus/get',    [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Menus', 'get_menu' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/menus/update', [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Menus', 'update_menu' ], 'permission_callback' => $perm ] );

        // ── TAXONOMIES ────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/terms/list',   [ 'methods' => 'GET',    'callback' => [ 'ClaudeWP_Taxonomies', 'list_terms' ],   'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/terms/create', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Taxonomies', 'create_term' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/terms/update', [ 'methods' => 'POST',   'callback' => [ 'ClaudeWP_Taxonomies', 'update_term' ],  'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/terms/delete', [ 'methods' => 'DELETE', 'callback' => [ 'ClaudeWP_Taxonomies', 'delete_term' ],  'permission_callback' => $perm ] );

        // ── WP-CLI ────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/cli/run',       [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_WPCLI',  'run' ],    'permission_callback' => $perm ] );

        // ── SERVER ────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/server/info',    [ 'methods' => 'GET', 'callback' => [ 'ClaudeWP_Server', 'info' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/server/cron',    [ 'methods' => 'GET', 'callback' => [ 'ClaudeWP_Server', 'cron' ],    'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/server/phpinfo', [ 'methods' => 'GET', 'callback' => [ 'ClaudeWP_Server', 'phpinfo' ], 'permission_callback' => $perm ] );

        // ── SEARCH ────────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/search', [ 'methods' => 'GET', 'callback' => [ 'ClaudeWP_Search', 'search' ], 'permission_callback' => $perm ] );

        // ── SETTINGS ──────────────────────────────────────
        register_rest_route( CLAUDEWP_ROUTE, '/settings/get', [ 'methods' => 'GET',  'callback' => [ 'ClaudeWP_Settings', 'get' ], 'permission_callback' => $perm ] );
        register_rest_route( CLAUDEWP_ROUTE, '/settings/set', [ 'methods' => 'POST', 'callback' => [ 'ClaudeWP_Settings', 'set' ], 'permission_callback' => $perm ] );
    }
}
