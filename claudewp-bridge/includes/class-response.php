<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Response {

    public static function success( $data = [], string $message = 'OK', int $code = 200 ): WP_REST_Response {
        return new WP_REST_Response( [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $code );
    }

    public static function error( string $message, int $code = 400, $data = null ): WP_REST_Response {
        return new WP_REST_Response( [
            'success' => false,
            'message' => $message,
            'data'    => $data,
        ], $code );
    }
}
