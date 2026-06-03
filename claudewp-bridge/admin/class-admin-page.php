<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Admin {

    public static function add_menu() {
        add_options_page(
            'ClaudeWP Bridge',
            'ClaudeWP Bridge',
            'manage_options',
            'claudewp-bridge',
            [ self::class, 'render' ]
        );
    }

    public static function enqueue( $hook ) {
        if ( $hook !== 'settings_page_claudewp-bridge' ) return;
        wp_enqueue_style(  'claudewp-admin', CLAUDEWP_URL . 'admin/assets/admin.css', [], CLAUDEWP_VERSION );
        wp_enqueue_script( 'claudewp-admin', CLAUDEWP_URL . 'admin/assets/admin.js',  [ 'jquery' ], CLAUDEWP_VERSION, true );
        wp_localize_script( 'claudewp-admin', 'CWPB', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'claudewp_nonce' ),
        ] );
    }

    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        if ( isset( $_POST['claudewp_save'] ) ) {
            check_admin_referer( 'claudewp_settings' );
            $token = sanitize_text_field( $_POST['claudewp_api_token'] ?? '' );
            if ( ! empty( $token ) ) update_option( 'claudewp_api_token', $token );
            update_option( 'claudewp_log_enabled', isset( $_POST['claudewp_log_enabled'] ) ? 1 : 0 );
            echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
        }

        if ( isset( $_POST['claudewp_regen'] ) ) {
            check_admin_referer( 'claudewp_settings' );
            update_option( 'claudewp_api_token', wp_generate_password( 48, false ) );
            echo '<div class="notice notice-success is-dismissible"><p>New token generated.</p></div>';
        }

        if ( isset( $_POST['claudewp_clear_log'] ) ) {
            check_admin_referer( 'claudewp_settings' );
            ClaudeWP_Logger::clear_logs();
            echo '<div class="notice notice-success is-dismissible"><p>Log cleared.</p></div>';
        }

        $token   = get_option( 'claudewp_api_token', '' );
        $logging = get_option( 'claudewp_log_enabled', 1 );
        $base    = rest_url( CLAUDEWP_ROUTE );
        $logs    = ClaudeWP_Logger::get_logs( 20 );

        include CLAUDEWP_DIR . 'admin/views/settings.php';
    }
}
