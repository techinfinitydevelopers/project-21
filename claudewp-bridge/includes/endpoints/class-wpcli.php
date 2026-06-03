<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_WPCLI {

    private static $blocked = [
        'db drop', 'site delete', 'user delete', 'theme delete',
        'plugin delete', 'core update-db --force', 'eval',
    ];

    public static function run( WP_REST_Request $r ): WP_REST_Response {
        $cmd = trim( $r->get_param( 'command' ) );
        if ( ! $cmd ) return ClaudeWP_Response::error( 'command required' );

        foreach ( self::$blocked as $bad ) {
            if ( stripos( $cmd, $bad ) !== false ) {
                return ClaudeWP_Response::error( "Command blocked for safety: {$bad}" );
            }
        }

        $wp_bin = self::find_wpcli();
        if ( ! $wp_bin ) {
            return ClaudeWP_Response::error( 'WP-CLI not found on this server' );
        }

        $full_cmd = escapeshellcmd( $wp_bin ) . ' ' . $cmd
            . ' --path=' . escapeshellarg( ABSPATH )
            . ' --allow-root 2>&1';

        $output = shell_exec( $full_cmd );
        ClaudeWP_Logger::log( 'wpcli', "Ran: {$cmd}", [ 'output_length' => strlen( $output ?? '' ) ] );

        return ClaudeWP_Response::success( [
            'command' => $cmd,
            'output'  => $output,
        ] );
    }

    private static function find_wpcli(): ?string {
        $paths = [ '/usr/local/bin/wp', '/usr/bin/wp', '/bin/wp', ABSPATH . '../wp' ];
        foreach ( $paths as $p ) {
            if ( file_exists( $p ) && is_executable( $p ) ) return $p;
        }
        // Try PATH
        $which = trim( shell_exec( 'which wp 2>/dev/null' ) ?? '' );
        return $which ?: null;
    }
}
