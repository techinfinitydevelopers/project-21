<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Menus {

    public static function list_menus(): WP_REST_Response {
        $menus    = wp_get_nav_menus();
        $locations = get_nav_menu_locations();
        $result   = [];
        foreach ( $menus as $menu ) {
            $locs = [];
            foreach ( $locations as $loc => $id ) {
                if ( $id === $menu->term_id ) $locs[] = $loc;
            }
            $result[] = [
                'id'        => $menu->term_id,
                'name'      => $menu->name,
                'slug'      => $menu->slug,
                'count'     => $menu->count,
                'locations' => $locs,
            ];
        }
        return ClaudeWP_Response::success( [ 'menus' => $result, 'locations' => array_keys( get_registered_nav_menus() ) ] );
    }

    public static function get_menu( WP_REST_Request $r ): WP_REST_Response {
        $id = $r->get_param( 'id' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );

        $items = wp_get_nav_menu_items( $id );
        if ( $items === false ) return ClaudeWP_Response::error( "Menu not found: {$id}", 404 );

        $formatted = [];
        foreach ( $items as $item ) {
            $formatted[] = [
                'id'        => $item->ID,
                'title'     => $item->title,
                'url'       => $item->url,
                'target'    => $item->target,
                'parent'    => $item->menu_item_parent,
                'order'     => $item->menu_order,
                'type'      => $item->type,
                'object'    => $item->object,
                'object_id' => $item->object_id,
                'classes'   => implode( ' ', $item->classes ),
            ];
        }
        return ClaudeWP_Response::success( [ 'id' => $id, 'items' => $formatted ] );
    }

    public static function update_menu( WP_REST_Request $r ): WP_REST_Response {
        $menu_id = (int) $r->get_param( 'menu_id' );
        $item_id = (int) $r->get_param( 'item_id' );
        $args    = $r->get_param( 'args' ) ?: [];

        if ( ! $menu_id ) return ClaudeWP_Response::error( 'menu_id required' );

        $safe_args = [];
        $allowed   = [ 'menu-item-title', 'menu-item-url', 'menu-item-status', 'menu-item-target',
                        'menu-item-classes', 'menu-item-xfn', 'menu-item-description', 'menu-item-parent-id', 'menu-item-position' ];
        foreach ( $allowed as $key ) {
            if ( isset( $args[ $key ] ) ) $safe_args[ $key ] = sanitize_text_field( $args[ $key ] );
        }

        $result = wp_update_nav_menu_item( $menu_id, $item_id, $safe_args );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );

        ClaudeWP_Logger::log( 'menu_update', "Updated item {$result} in menu {$menu_id}" );
        return ClaudeWP_Response::success( [ 'menu_id' => $menu_id, 'item_id' => $result ] );
    }
}
