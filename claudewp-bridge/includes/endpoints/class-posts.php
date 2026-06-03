<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Posts {

    public static function list_posts( WP_REST_Request $r ): WP_REST_Response {
        $args = [
            'post_type'      => $r->get_param( 'post_type' ) ?: 'any',
            'post_status'    => $r->get_param( 'status' )    ?: 'any',
            'posts_per_page' => min( (int) ( $r->get_param( 'per_page' ) ?? 20 ), 200 ),
            'paged'          => max( 1, (int) ( $r->get_param( 'page' ) ?? 1 ) ),
        ];
        if ( $r->get_param( 'search' ) ) $args['s'] = sanitize_text_field( $r->get_param( 'search' ) );

        $query = new WP_Query( $args );
        $posts = [];
        foreach ( $query->posts as $p ) {
            $posts[] = [
                'id'         => $p->ID,
                'title'      => $p->post_title,
                'status'     => $p->post_status,
                'type'       => $p->post_type,
                'slug'       => $p->post_name,
                'url'        => get_permalink( $p->ID ),
                'date'       => $p->post_date,
                'modified'   => $p->post_modified,
                'author'     => $p->post_author,
                'elementor'  => (bool) get_post_meta( $p->ID, '_elementor_edit_mode', true ),
            ];
        }
        return ClaudeWP_Response::success( [
            'posts'       => $posts,
            'total'       => $query->found_posts,
            'total_pages' => $query->max_num_pages,
        ] );
    }

    public static function get_post_data( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );
        $p = get_post( $id );
        if ( ! $p ) return ClaudeWP_Response::error( "Post not found: {$id}", 404 );

        return ClaudeWP_Response::success( [
            'id'             => $p->ID,
            'title'          => $p->post_title,
            'content'        => $p->post_content,
            'excerpt'        => $p->post_excerpt,
            'status'         => $p->post_status,
            'type'           => $p->post_type,
            'slug'           => $p->post_name,
            'url'            => get_permalink( $p->ID ),
            'date'           => $p->post_date,
            'modified'       => $p->post_modified,
            'author'         => $p->post_author,
            'template'       => get_post_meta( $p->ID, '_wp_page_template', true ),
            'meta'           => get_post_meta( $p->ID ),
            'elementor_data' => get_post_meta( $p->ID, '_elementor_data', true ),
            'edit_mode'      => get_post_meta( $p->ID, '_elementor_edit_mode', true ),
        ] );
    }

    public static function create_post( WP_REST_Request $r ): WP_REST_Response {
        $args = [
            'post_title'   => sanitize_text_field( $r->get_param( 'title' ) ?: 'Untitled' ),
            'post_content' => wp_kses_post( $r->get_param( 'content' ) ?: '' ),
            'post_excerpt' => sanitize_text_field( $r->get_param( 'excerpt' ) ?: '' ),
            'post_status'  => $r->get_param( 'status' )    ?: 'draft',
            'post_type'    => $r->get_param( 'post_type' ) ?: 'post',
            'post_author'  => (int) ( $r->get_param( 'author' ) ?: get_current_user_id() ),
        ];
        if ( $r->get_param( 'slug' ) ) $args['post_name'] = sanitize_title( $r->get_param( 'slug' ) );

        $id = wp_insert_post( $args, true );
        if ( is_wp_error( $id ) ) return ClaudeWP_Response::error( $id->get_error_message() );

        if ( $r->get_param( 'template' ) ) update_post_meta( $id, '_wp_page_template', $r->get_param( 'template' ) );
        if ( $r->get_param( 'elementor' ) ) update_post_meta( $id, '_elementor_edit_mode', 'builder' );

        $meta = $r->get_param( 'meta' );
        if ( is_array( $meta ) ) {
            foreach ( $meta as $key => $val ) update_post_meta( $id, sanitize_key( $key ), $val );
        }

        ClaudeWP_Logger::log( 'post_create', "Created post {$id}" );
        return ClaudeWP_Response::success( [ 'id' => $id, 'url' => get_permalink( $id ), 'edit_url' => admin_url( "post.php?post={$id}&action=edit" ) ], 'Post created', 201 );
    }

    public static function update_post( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id || ! get_post( $id ) ) return ClaudeWP_Response::error( 'Post not found', 404 );

        $data = [ 'ID' => $id ];
        if ( $r->get_param( 'title' )   !== null ) $data['post_title']   = sanitize_text_field( $r->get_param( 'title' ) );
        if ( $r->get_param( 'content' ) !== null ) $data['post_content'] = wp_kses_post( $r->get_param( 'content' ) );
        if ( $r->get_param( 'excerpt' ) !== null ) $data['post_excerpt'] = sanitize_text_field( $r->get_param( 'excerpt' ) );
        if ( $r->get_param( 'status' )  !== null ) $data['post_status']  = $r->get_param( 'status' );
        if ( $r->get_param( 'slug' )    !== null ) $data['post_name']    = sanitize_title( $r->get_param( 'slug' ) );

        $result = wp_update_post( $data, true );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );

        if ( $r->get_param( 'template' ) ) update_post_meta( $id, '_wp_page_template', $r->get_param( 'template' ) );

        $meta = $r->get_param( 'meta' );
        if ( is_array( $meta ) ) {
            foreach ( $meta as $key => $val ) update_post_meta( $id, sanitize_key( $key ), $val );
        }

        ClaudeWP_Logger::log( 'post_update', "Updated post {$id}" );
        return ClaudeWP_Response::success( [ 'id' => $id ] );
    }

    public static function delete_post( WP_REST_Request $r ): WP_REST_Response {
        $id    = (int) $r->get_param( 'id' );
        $force = (bool) $r->get_param( 'force' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );

        $result = $force ? wp_delete_post( $id, true ) : wp_trash_post( $id );
        if ( ! $result ) return ClaudeWP_Response::error( "Failed to delete post {$id}" );

        ClaudeWP_Logger::log( 'post_delete', ( $force ? 'Permanently deleted' : 'Trashed' ) . " post {$id}" );
        return ClaudeWP_Response::success( [ 'id' => $id, 'permanently_deleted' => $force ] );
    }

    public static function update_meta( WP_REST_Request $r ): WP_REST_Response {
        $id   = (int) $r->get_param( 'id' );
        $meta = $r->get_param( 'meta' );
        if ( ! $id )           return ClaudeWP_Response::error( 'id required' );
        if ( ! is_array( $meta ) ) return ClaudeWP_Response::error( 'meta must be an object of key:value pairs' );

        foreach ( $meta as $key => $val ) {
            update_post_meta( $id, sanitize_key( $key ), $val );
        }
        ClaudeWP_Logger::log( 'post_meta', "Updated meta for post {$id}", [ 'keys' => array_keys( $meta ) ] );
        return ClaudeWP_Response::success( [ 'id' => $id, 'keys_updated' => array_keys( $meta ) ] );
    }
}
