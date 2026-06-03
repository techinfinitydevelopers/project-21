<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Auth {

    /**
     * Validate Bearer token from Authorization header.
     * Returns true on success, WP_Error on failure.
     */
    public static function validate( WP_REST_Request $request ) {
        $header = $request->get_header( 'authorization' );

        if ( empty( $header ) ) {
            return new WP_Error( 'no_auth', 'Authorization header missing.', [ 'status' => 401 ] );
        }

        if ( ! preg_match( '/^Bearer\s+(.+)$/i', $header, $matches ) ) {
            return new WP_Error( 'bad_auth', 'Invalid Authorization format. Use: Bearer YOUR_TOKEN', [ 'status' => 401 ] );
        }

        $provided = trim( $matches[1] );
        $stored   = get_option( 'claudewp_api_token', '' );

        if ( empty( $stored ) || ! hash_equals( $stored, $provided ) ) {
            ClaudeWP_Logger::log( 'auth_fail', 'Invalid token attempt', [ 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown' ] );
            return new WP_Error( 'forbidden', 'Invalid API token.', [ 'status' => 403 ] );
        }

        ClaudeWP_Logger::log( 'auth_ok', 'Authenticated request', [ 'route' => $request->get_route() ] );
        return true;
    }

    /**
     * Permission callback for all routes.
     */
    public static function permission( WP_REST_Request $request ) {
        $result = self::validate( $request );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        return true;
    }
}
