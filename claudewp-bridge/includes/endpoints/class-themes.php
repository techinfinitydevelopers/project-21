<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Themes {

    public static function list_themes(): WP_REST_Response {
        $themes  = wp_get_themes();
        $current = get_stylesheet();
        $result  = [];
        foreach ( $themes as $slug => $theme ) {
            $result[] = [
                'slug'        => $slug,
                'name'        => $theme->get( 'Name' ),
                'version'     => $theme->get( 'Version' ),
                'author'      => $theme->get( 'Author' ),
                'description' => $theme->get( 'Description' ),
                'active'      => $slug === $current,
                'template'    => $theme->get_template(),
                'screenshot'  => $theme->get_screenshot( 'url' ),
            ];
        }
        return ClaudeWP_Response::success( [ 'themes' => $result, 'active' => $current ] );
    }

    public static function activate( WP_REST_Request $r ): WP_REST_Response {
        $stylesheet = sanitize_text_field( $r->get_param( 'stylesheet' ) );
        if ( ! $stylesheet ) return ClaudeWP_Response::error( 'stylesheet required' );
        if ( ! wp_get_theme( $stylesheet )->exists() ) return ClaudeWP_Response::error( "Theme not found: {$stylesheet}", 404 );

        switch_theme( $stylesheet );
        ClaudeWP_Logger::log( 'theme_activate', "Activated: {$stylesheet}" );
        return ClaudeWP_Response::success( [ 'activated' => $stylesheet ] );
    }

    public static function get_mods(): WP_REST_Response {
        $mods = get_theme_mods();
        return ClaudeWP_Response::success( [
            'theme' => get_stylesheet(),
            'mods'  => $mods ?: [],
        ] );
    }

    public static function set_mod( WP_REST_Request $r ): WP_REST_Response {
        $key   = sanitize_key( $r->get_param( 'key' ) );
        $value = $r->get_param( 'value' );
        if ( ! $key ) return ClaudeWP_Response::error( 'key required' );

        set_theme_mod( $key, $value );
        ClaudeWP_Logger::log( 'theme_mod', "Set theme mod: {$key}" );
        return ClaudeWP_Response::success( [ 'key' => $key, 'updated' => true ] );
    }
}
