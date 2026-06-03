<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Taxonomies {

    public static function list_terms( WP_REST_Request $r ): WP_REST_Response {
        $taxonomy = $r->get_param( 'taxonomy' ) ?: 'category';
        $args = [
            'taxonomy'   => $taxonomy,
            'hide_empty' => (bool) $r->get_param( 'hide_empty' ),
            'number'     => min( (int) ( $r->get_param( 'per_page' ) ?? 100 ), 500 ),
            'offset'     => (int) ( $r->get_param( 'offset' ) ?? 0 ),
        ];
        if ( $r->get_param( 'parent' ) !== null ) $args['parent'] = (int) $r->get_param( 'parent' );
        if ( $r->get_param( 'search' ) )          $args['search'] = sanitize_text_field( $r->get_param( 'search' ) );

        $terms = get_terms( $args );
        if ( is_wp_error( $terms ) ) return ClaudeWP_Response::error( $terms->get_error_message() );

        $result = array_map( function ( $t ) {
            return [
                'id'          => $t->term_id,
                'name'        => $t->name,
                'slug'        => $t->slug,
                'taxonomy'    => $t->taxonomy,
                'count'       => $t->count,
                'parent'      => $t->parent,
                'description' => $t->description,
            ];
        }, $terms );

        return ClaudeWP_Response::success( [ 'terms' => $result, 'total' => count( $result ), 'taxonomy' => $taxonomy ] );
    }

    public static function create_term( WP_REST_Request $r ): WP_REST_Response {
        $name     = sanitize_text_field( $r->get_param( 'name' ) ?: '' );
        $taxonomy = $r->get_param( 'taxonomy' ) ?: 'category';
        if ( ! $name ) return ClaudeWP_Response::error( 'name required' );

        $args = [];
        if ( $r->get_param( 'slug' ) )        $args['slug']        = sanitize_title( $r->get_param( 'slug' ) );
        if ( $r->get_param( 'description' ) ) $args['description'] = sanitize_text_field( $r->get_param( 'description' ) );
        if ( $r->get_param( 'parent' ) )      $args['parent']      = (int) $r->get_param( 'parent' );

        $result = wp_insert_term( $name, $taxonomy, $args );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );

        ClaudeWP_Logger::log( 'term_create', "Created term {$result['term_id']}: {$name}" );
        return ClaudeWP_Response::success( [ 'term_id' => $result['term_id'], 'term_taxonomy_id' => $result['term_taxonomy_id'] ], 'Term created', 201 );
    }

    public static function update_term( WP_REST_Request $r ): WP_REST_Response {
        $id       = (int) $r->get_param( 'id' );
        $taxonomy = $r->get_param( 'taxonomy' ) ?: 'category';
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );

        $args = [];
        if ( $r->get_param( 'name' ) )        $args['name']        = sanitize_text_field( $r->get_param( 'name' ) );
        if ( $r->get_param( 'slug' ) )        $args['slug']        = sanitize_title( $r->get_param( 'slug' ) );
        if ( $r->get_param( 'description' ) ) $args['description'] = sanitize_text_field( $r->get_param( 'description' ) );
        if ( $r->get_param( 'parent' ) )      $args['parent']      = (int) $r->get_param( 'parent' );

        $result = wp_update_term( $id, $taxonomy, $args );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );

        ClaudeWP_Logger::log( 'term_update', "Updated term {$id}" );
        return ClaudeWP_Response::success( [ 'term_id' => $result['term_id'] ] );
    }

    public static function delete_term( WP_REST_Request $r ): WP_REST_Response {
        $id       = (int) $r->get_param( 'id' );
        $taxonomy = $r->get_param( 'taxonomy' ) ?: 'category';
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );

        $result = wp_delete_term( $id, $taxonomy );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );
        if ( $result === false ) return ClaudeWP_Response::error( "Failed to delete term {$id}" );

        ClaudeWP_Logger::log( 'term_delete', "Deleted term {$id} from {$taxonomy}" );
        return ClaudeWP_Response::success( [ 'deleted' => $id ] );
    }
}
