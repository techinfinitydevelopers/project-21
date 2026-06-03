<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Elementor {

    public static function get_data( WP_REST_Request $r ): WP_REST_Response {
        $post_id = (int) $r->get_param( 'post_id' );
        if ( ! $post_id ) return ClaudeWP_Response::error( 'post_id required' );

        $raw  = get_post_meta( $post_id, '_elementor_data', true );
        $data = $raw ? json_decode( $raw, true ) : null;

        return ClaudeWP_Response::success( [
            'post_id'    => $post_id,
            'edit_mode'  => get_post_meta( $post_id, '_elementor_edit_mode', true ),
            'version'    => get_post_meta( $post_id, '_elementor_version', true ),
            'data'       => $data,
            'raw_length' => strlen( $raw ?? '' ),
        ] );
    }

    public static function set_data( WP_REST_Request $r ): WP_REST_Response {
        $post_id = (int) $r->get_param( 'post_id' );
        $data    = $r->get_param( 'data' );

        if ( ! $post_id || $data === null ) return ClaudeWP_Response::error( 'post_id and data required' );

        $json = is_string( $data ) ? $data : wp_json_encode( $data );
        if ( json_decode( $json ) === null ) return ClaudeWP_Response::error( 'Invalid JSON in data param' );

        update_post_meta( $post_id, '_elementor_data',     wp_slash( $json ) );
        update_post_meta( $post_id, '_elementor_edit_mode','builder' );
        update_post_meta( $post_id, '_elementor_version',  defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
        update_post_meta( $post_id, '_elementor_css',      '' );

        self::clear_cache();
        wp_update_post( [ 'ID' => $post_id ] );

        ClaudeWP_Logger::log( 'elementor_set', "Updated page {$post_id}" );
        return ClaudeWP_Response::success( [ 'post_id' => $post_id, 'updated' => true ] );
    }

    public static function flush_cache( WP_REST_Request $r ): WP_REST_Response {
        if ( ! class_exists( '\Elementor\Plugin' ) ) {
            return ClaudeWP_Response::error( 'Elementor not active' );
        }
        self::clear_cache();
        return ClaudeWP_Response::success( [ 'flushed' => true ] );
    }

    public static function get_globals( WP_REST_Request $r ): WP_REST_Response {
        return ClaudeWP_Response::success( [
            'active_kit' => get_option( 'elementor_active_kit' ),
            'colors'     => get_option( 'elementor_scheme_color', [] ),
            'typography' => get_option( 'elementor_scheme_typography', [] ),
            'pro_active' => defined( 'ELEMENTOR_PRO_VERSION' ),
        ] );
    }

    /**
     * Build a full Elementor page from array of HTML strings.
     * POST body: { title, status, template, sections: ["<html>", ...] }
     */
    public static function build_page( WP_REST_Request $r ): WP_REST_Response {
        $title    = sanitize_text_field( $r->get_param( 'title' ) ?: 'New Page' );
        $status   = $r->get_param( 'status' )   ?: 'publish';
        $template = $r->get_param( 'template' ) ?: 'elementor_header_footer';
        $sections = $r->get_param( 'sections' );

        if ( empty( $sections ) ) return ClaudeWP_Response::error( 'sections[] required' );

        $post_id = wp_insert_post( [
            'post_title'  => $title,
            'post_status' => $status,
            'post_type'   => 'page',
            'post_content'=> '',
        ] );
        if ( is_wp_error( $post_id ) ) return ClaudeWP_Response::error( $post_id->get_error_message() );

        update_post_meta( $post_id, '_wp_page_template', $template );

        $html_list = array_map( function ( $s ) {
            return is_array( $s ) ? ( $s['html'] ?? '' ) : (string) $s;
        }, $sections );

        $el_sections = self::build_sections( $html_list );
        $json        = wp_json_encode( $el_sections );

        update_post_meta( $post_id, '_elementor_data',      wp_slash( $json ) );
        update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
        update_post_meta( $post_id, '_elementor_version',   defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
        update_post_meta( $post_id, '_elementor_css',       '' );

        self::clear_cache();
        wp_update_post( [ 'ID' => $post_id ] );

        ClaudeWP_Logger::log( 'elementor_build', "Built page {$post_id}", [ 'sections' => count( $el_sections ) ] );

        return ClaudeWP_Response::success( [
            'post_id'        => $post_id,
            'title'          => $title,
            'sections_count' => count( $el_sections ),
            'url'            => get_permalink( $post_id ),
            'edit_url'       => admin_url( "post.php?post={$post_id}&action=elementor" ),
        ] );
    }

    // ── helpers ──────────────────────────────────────────────────────────

    private static function build_sections( array $html_list ): array {
        $out = [];
        foreach ( $html_list as $i => $html ) {
            $h     = substr( md5( $html . $i ), 0, 7 );
            $out[] = [
                'id'       => 'cw-s' . $h,
                'elType'   => 'section',
                'isInner'  => false,
                'settings' => [ 'stretch_section' => 'section-stretched' ],
                'elements' => [ [
                    'id'       => 'cw-c' . $h,
                    'elType'   => 'column',
                    'settings' => [ '_column_size' => 100, '_inline_size' => null ],
                    'elements' => [ [
                        'id'         => 'cw-w' . $h,
                        'elType'     => 'widget',
                        'widgetType' => 'html',
                        'settings'   => [ 'html' => $html ],
                        'elements'   => [],
                    ] ],
                ] ],
            ];
        }
        return $out;
    }

    private static function clear_cache() {
        if ( class_exists( '\Elementor\Plugin' ) ) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
        wp_cache_flush();
    }
}
