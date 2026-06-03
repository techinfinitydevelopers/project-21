<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Remove options
delete_option( 'claudewp_api_token' );
delete_option( 'claudewp_log_enabled' );

// Drop log table
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}claudewp_log" );
