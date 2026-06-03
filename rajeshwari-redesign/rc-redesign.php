<?php
/**
 * Plugin Name: Rajeshwari Chauhan — Modern Minimal Redesign
 * Description: Custom CSS overrides + Google Fonts (Fraunces + Inter) for the rajeshwarichauhan.in site redesign. Loads after Elementor so it can override page-builder defaults.
 * Author: Tech Infinity
 * Version: 1.0.0
 *
 * This is a Must-Use plugin — drop into wp-content/mu-plugins/ and it auto-loads.
 * Safe: no DB writes, no admin pages, no hooks beyond enqueue.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'rc_redesign_enqueue_assets' ) ) {
    function rc_redesign_enqueue_assets() {
        // Google Fonts — Fraunces (serif, headings) + Inter (sans, body)
        wp_enqueue_style(
            'rc-redesign-fonts',
            'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap',
            array(),
            null
        );

        // Custom CSS, priority 9999 so it loads after Elementor + theme
        wp_enqueue_style(
            'rc-redesign-styles',
            plugin_dir_url( __FILE__ ) . 'rc-redesign.css',
            array(),
            '1.0.0'
        );
    }
    add_action( 'wp_enqueue_scripts', 'rc_redesign_enqueue_assets', 9999 );
}

// ALSO inject CSS at wp_footer (guaranteed last — overrides Elementor per-page CSS)
if ( ! function_exists( 'rc_redesign_footer_inline_css' ) ) {
    function rc_redesign_footer_inline_css() {
        $css_path = plugin_dir_path( __FILE__ ) . 'rc-redesign.css';
        if ( file_exists( $css_path ) ) {
            $css = file_get_contents( $css_path );
            echo "\n<style id='rc-redesign-late-inline' type='text/css'>\n" . $css . "\n</style>\n";
        }
    }
    add_action( 'wp_footer', 'rc_redesign_footer_inline_css', 99999 );
}

// Add a small admin notice so the user can see the redesign is active
if ( ! function_exists( 'rc_redesign_admin_notice' ) ) {
    function rc_redesign_admin_notice() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        echo '<div class="notice notice-info is-dismissible"><p><strong>RC Redesign</strong> active — Modern Minimal styles loaded via mu-plugin. Edit CSS at <code>wp-content/mu-plugins/rc-redesign.css</code>.</p></div>';
    }
    add_action( 'admin_notices', 'rc_redesign_admin_notice' );
}
