<?php
/**
 * Plugin Name: ClaudeWP Bridge
 * Plugin URI:  https://techinfinity.io
 * Description: Full-access REST API bridge for Claude Code — files, DB, Elementor, themes, plugins, users, media, and more.
 * Version:     1.0.0
 * Author:      Techinfinity
 * Author URI:  https://techinfinity.io
 * License:     GPL-2.0+
 * Text Domain: claudewp-bridge
 */

defined( 'ABSPATH' ) || exit;

define( 'CLAUDEWP_VERSION', '1.0.0' );
define( 'CLAUDEWP_FILE',    __FILE__ );
define( 'CLAUDEWP_DIR',     plugin_dir_path( __FILE__ ) );
define( 'CLAUDEWP_URL',     plugin_dir_url( __FILE__ ) );
define( 'CLAUDEWP_ROUTE',   'claudewp/v1' );

// Load core classes (order matters)
require_once CLAUDEWP_DIR . 'includes/class-response.php';
require_once CLAUDEWP_DIR . 'includes/class-logger.php';
require_once CLAUDEWP_DIR . 'includes/class-auth.php';

// Load all endpoint classes
$endpoint_files = glob( CLAUDEWP_DIR . 'includes/endpoints/*.php' );
if ( is_array( $endpoint_files ) ) {
    foreach ( $endpoint_files as $file ) {
        require_once $file;
    }
}

// Load router + admin
require_once CLAUDEWP_DIR . 'includes/class-router.php';
require_once CLAUDEWP_DIR . 'admin/class-admin-page.php';

// Activation: create log table + generate default token
register_activation_hook( __FILE__, [ 'ClaudeWP_Logger', 'create_table' ] );
register_activation_hook( __FILE__, function () {
    if ( ! get_option( 'claudewp_api_token' ) ) {
        update_option( 'claudewp_api_token', wp_generate_password( 48, false ) );
    }
} );

// Deactivation: flush rewrite rules
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

// Boot
add_action( 'rest_api_init',        [ 'ClaudeWP_Router', 'register_routes' ] );
add_action( 'admin_menu',           [ 'ClaudeWP_Admin',  'add_menu' ] );
add_action( 'admin_enqueue_scripts',[ 'ClaudeWP_Admin',  'enqueue' ] );
