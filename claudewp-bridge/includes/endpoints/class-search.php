<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Search {

    public static function search( WP_REST_Request $r ): WP_REST_Response {
        $query  = sanitize_text_field( $r->get_param( 'query' ) ?: '' );
        $type   = $r->get_param( 'type' ) ?: 'any';
        $limit  = min( (int) ( $r->get_param( 'limit' ) ?? 20 ), 100 );

        if ( ! $query ) return ClaudeWP_Response::error( 'query required' );

        $args = [
            's'              => $query,
            'post_type'      => $type,
            'post_status'    => 'any',
            'posts_per_page' => $limit,
        ];

        $wp_query = new WP_Query( $args );
        $results  = [];
        foreach ( $wp_query->posts as $p ) {
            $results[] = [
                'id'       => $p->ID,
                'title'    => $p->post_title,
                'type'     => $p->post_type,
                'status'   => $p->post_status,
                'url'      => get_permalink( $p->ID ),
                'excerpt'  => wp_trim_words( $p->post_excerpt ?: $p->post_content, 30 ),
                'modified' => $p->post_modified,
            ];
        }

        return ClaudeWP_Response::success( [
            'query'   => $query,
            'results' => $results,
            'total'   => $wp_query->found_posts,
        ] );
    }
}
