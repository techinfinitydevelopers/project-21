<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Files {

    private static function resolve( string $path ): string {
        $abspath = realpath( ABSPATH );
        $clean   = $abspath . DIRECTORY_SEPARATOR . ltrim( str_replace( '..', '', $path ), '/\\' );
        $real    = realpath( $clean );

        if ( $real !== false ) {
            if ( strpos( $real, $abspath ) !== 0 ) return ''; // traversal attempt
            return $real;
        }
        // Path doesn't exist yet (write target) — sanitize manually
        $safe = $abspath . DIRECTORY_SEPARATOR . ltrim( str_replace( ['..', "\0"], '', $path ), '/\\' );
        if ( strpos( realpath( dirname( $safe ) ) ?: '', $abspath ) !== 0 ) return '';
        return $safe;
    }

    public static function list_files( WP_REST_Request $r ): WP_REST_Response {
        $path = $r->get_param( 'path' ) ?? '/';
        $full = self::resolve( $path );

        if ( empty( $full ) || ! is_dir( $full ) ) {
            return ClaudeWP_Response::error( "Not a valid directory: {$path}" );
        }

        $items = [];
        foreach ( scandir( $full ) as $item ) {
            if ( $item === '.' || $item === '..' ) continue;
            $fp      = $full . DIRECTORY_SEPARATOR . $item;
            $items[] = [
                'name'     => $item,
                'type'     => is_dir( $fp ) ? 'dir' : 'file',
                'size'     => is_file( $fp ) ? filesize( $fp ) : null,
                'modified' => date( 'Y-m-d H:i:s', filemtime( $fp ) ),
                'writable' => is_writable( $fp ),
            ];
        }
        return ClaudeWP_Response::success( [ 'path' => $path, 'items' => $items, 'count' => count( $items ) ] );
    }

    public static function read_file( WP_REST_Request $r ): WP_REST_Response {
        $path = $r->get_param( 'path' );
        if ( ! $path ) return ClaudeWP_Response::error( 'path param required' );

        $full = self::resolve( $path );
        if ( empty( $full ) )           return ClaudeWP_Response::error( 'Invalid or unsafe path' );
        if ( ! file_exists( $full ) )   return ClaudeWP_Response::error( "File not found: {$path}", 404 );
        if ( ! is_readable( $full ) )   return ClaudeWP_Response::error( "File not readable: {$path}", 403 );

        $content = file_get_contents( $full );
        return ClaudeWP_Response::success( [
            'path'     => $path,
            'content'  => $content,
            'size'     => strlen( $content ),
            'encoding' => mb_detect_encoding( $content ) ?: 'unknown',
        ] );
    }

    public static function write_file( WP_REST_Request $r ): WP_REST_Response {
        $path    = $r->get_param( 'path' );
        $content = $r->get_param( 'content' );
        $append  = (bool) $r->get_param( 'append' );

        if ( ! $path || $content === null ) return ClaudeWP_Response::error( 'path and content required' );

        $full = self::resolve( $path );
        if ( empty( $full ) ) return ClaudeWP_Response::error( 'Invalid or unsafe path' );

        wp_mkdir_p( dirname( $full ) );

        $result = file_put_contents( $full, $content, $append ? FILE_APPEND : 0 );
        if ( $result === false ) return ClaudeWP_Response::error( "Failed to write: {$path}" );

        ClaudeWP_Logger::log( 'file_write', "Wrote {$path}", [ 'bytes' => $result ] );
        return ClaudeWP_Response::success( [ 'path' => $path, 'bytes_written' => $result ] );
    }

    public static function delete_file( WP_REST_Request $r ): WP_REST_Response {
        $path = $r->get_param( 'path' );
        $full = self::resolve( $path );
        if ( empty( $full ) )          return ClaudeWP_Response::error( 'Invalid or unsafe path' );
        if ( ! file_exists( $full ) )  return ClaudeWP_Response::error( "Not found: {$path}", 404 );

        if ( is_dir( $full ) ) {
            self::rmdir_recursive( $full );
        } else {
            unlink( $full );
        }
        ClaudeWP_Logger::log( 'file_delete', "Deleted {$path}" );
        return ClaudeWP_Response::success( [ 'deleted' => $path ] );
    }

    private static function rmdir_recursive( string $dir ) {
        foreach ( scandir( $dir ) as $item ) {
            if ( $item === '.' || $item === '..' ) continue;
            $fp = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir( $fp ) ? self::rmdir_recursive( $fp ) : unlink( $fp );
        }
        rmdir( $dir );
    }

    public static function move_file( WP_REST_Request $r ): WP_REST_Response {
        $from = self::resolve( $r->get_param( 'from' ) ?? '' );
        $to   = self::resolve( $r->get_param( 'to' )   ?? '' );
        if ( ! $from || ! $to )       return ClaudeWP_Response::error( 'from and to params required' );
        if ( ! file_exists( $from ) ) return ClaudeWP_Response::error( 'Source not found', 404 );
        wp_mkdir_p( dirname( $to ) );
        if ( ! rename( $from, $to ) ) return ClaudeWP_Response::error( 'Move failed' );
        return ClaudeWP_Response::success( [ 'from' => $from, 'to' => $to ] );
    }

    public static function make_dir( WP_REST_Request $r ): WP_REST_Response {
        $path = self::resolve( $r->get_param( 'path' ) ?? '' );
        if ( empty( $path ) )       return ClaudeWP_Response::error( 'Invalid path' );
        if ( ! wp_mkdir_p( $path ) ) return ClaudeWP_Response::error( 'Failed to create directory' );
        return ClaudeWP_Response::success( [ 'created' => $path ] );
    }

    public static function upload_file( WP_REST_Request $r ): WP_REST_Response {
        $path = $r->get_param( 'path' );
        $b64  = $r->get_param( 'base64' );
        if ( ! $path || ! $b64 ) return ClaudeWP_Response::error( 'path and base64 required' );

        $content = base64_decode( $b64, true );
        if ( $content === false ) return ClaudeWP_Response::error( 'Invalid base64 data' );

        $full = self::resolve( $path );
        if ( empty( $full ) ) return ClaudeWP_Response::error( 'Invalid or unsafe path' );

        wp_mkdir_p( dirname( $full ) );
        file_put_contents( $full, $content );
        ClaudeWP_Logger::log( 'file_upload', "Uploaded {$path}", [ 'bytes' => strlen( $content ) ] );
        return ClaudeWP_Response::success( [ 'uploaded' => $path, 'bytes' => strlen( $content ) ] );
    }
}
