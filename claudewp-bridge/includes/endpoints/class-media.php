<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Media {

    public static function list_media( WP_REST_Request $r ): WP_REST_Response {
        $query = new WP_Query( [
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => min( (int) ( $r->get_param( 'per_page' ) ?? 20 ), 100 ),
            'paged'          => max( 1, (int) ( $r->get_param( 'page' ) ?? 1 ) ),
            'post_mime_type' => $r->get_param( 'mime_type' ) ?: '',
        ] );

        $items = [];
        foreach ( $query->posts as $p ) {
            $items[] = self::format_attachment( $p->ID );
        }
        return ClaudeWP_Response::success( [ 'media' => $items, 'total' => $query->found_posts ] );
    }

    public static function get_media( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );
        $p = get_post( $id );
        if ( ! $p || $p->post_type !== 'attachment' ) return ClaudeWP_Response::error( "Media not found: {$id}", 404 );
        return ClaudeWP_Response::success( self::format_attachment( $id ) );
    }

    public static function upload( WP_REST_Request $r ): WP_REST_Response {
        $filename = sanitize_file_name( $r->get_param( 'filename' ) ?: 'upload.bin' );
        $b64      = $r->get_param( 'base64' );
        $title    = sanitize_text_field( $r->get_param( 'title' ) ?: pathinfo( $filename, PATHINFO_FILENAME ) );

        if ( ! $b64 ) return ClaudeWP_Response::error( 'base64 required' );

        $content = base64_decode( $b64, true );
        if ( $content === false ) return ClaudeWP_Response::error( 'Invalid base64' );

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $upload = wp_upload_bits( $filename, null, $content );
        if ( ! empty( $upload['error'] ) ) return ClaudeWP_Response::error( $upload['error'] );

        $filetype   = wp_check_filetype( $filename );
        $attachment = [
            'post_mime_type' => $filetype['type'],
            'post_title'     => $title,
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $id = wp_insert_attachment( $attachment, $upload['file'] );
        if ( is_wp_error( $id ) ) return ClaudeWP_Response::error( $id->get_error_message() );

        $meta = wp_generate_attachment_metadata( $id, $upload['file'] );
        wp_update_attachment_metadata( $id, $meta );

        ClaudeWP_Logger::log( 'media_upload', "Uploaded {$filename}", [ 'id' => $id ] );
        return ClaudeWP_Response::success( self::format_attachment( $id ), 'Uploaded', 201 );
    }

    public static function delete_media( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );
        $result = wp_delete_attachment( $id, true );
        if ( ! $result ) return ClaudeWP_Response::error( "Failed to delete media {$id}" );
        ClaudeWP_Logger::log( 'media_delete', "Deleted attachment {$id}" );
        return ClaudeWP_Response::success( [ 'deleted' => $id ] );
    }

    private static function format_attachment( int $id ): array {
        $p    = get_post( $id );
        $meta = wp_get_attachment_metadata( $id );
        return [
            'id'        => $id,
            'title'     => $p->post_title,
            'filename'  => basename( get_attached_file( $id ) ),
            'url'       => wp_get_attachment_url( $id ),
            'mime_type' => $p->post_mime_type,
            'alt'       => get_post_meta( $id, '_wp_attachment_image_alt', true ),
            'sizes'     => is_array( $meta ) ? array_keys( $meta['sizes'] ?? [] ) : [],
            'width'     => $meta['width']  ?? null,
            'height'    => $meta['height'] ?? null,
            'filesize'  => $meta['filesize'] ?? null,
            'date'      => $p->post_date,
        ];
    }
}
