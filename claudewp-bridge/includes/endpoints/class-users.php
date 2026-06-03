<?php
defined( 'ABSPATH' ) || exit;

class ClaudeWP_Users {

    public static function list_users( WP_REST_Request $r ): WP_REST_Response {
        $args = [
            'number' => min( (int) ( $r->get_param( 'per_page' ) ?? 50 ), 200 ),
            'offset' => (int) ( $r->get_param( 'offset' ) ?? 0 ),
        ];
        if ( $r->get_param( 'role' ) )   $args['role']   = sanitize_text_field( $r->get_param( 'role' ) );
        if ( $r->get_param( 'search' ) ) $args['search'] = '*' . sanitize_text_field( $r->get_param( 'search' ) ) . '*';

        $query = new WP_User_Query( $args );
        $users = [];
        foreach ( $query->get_results() as $u ) {
            $users[] = self::format_user( $u );
        }
        return ClaudeWP_Response::success( [ 'users' => $users, 'total' => $query->get_total() ] );
    }

    public static function get_user( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );
        $u = get_user_by( 'id', $id );
        if ( ! $u ) return ClaudeWP_Response::error( "User not found: {$id}", 404 );
        return ClaudeWP_Response::success( self::format_user( $u, true ) );
    }

    public static function create_user( WP_REST_Request $r ): WP_REST_Response {
        $username = sanitize_user( $r->get_param( 'username' ) ?: '' );
        $email    = sanitize_email( $r->get_param( 'email' )   ?: '' );
        $password = $r->get_param( 'password' ) ?: wp_generate_password();
        $role     = $r->get_param( 'role' ) ?: 'subscriber';

        if ( ! $username || ! $email ) return ClaudeWP_Response::error( 'username and email required' );

        $id = wp_create_user( $username, $password, $email );
        if ( is_wp_error( $id ) ) return ClaudeWP_Response::error( $id->get_error_message() );

        $u = new WP_User( $id );
        $u->set_role( $role );

        if ( $r->get_param( 'first_name' ) ) update_user_meta( $id, 'first_name', sanitize_text_field( $r->get_param( 'first_name' ) ) );
        if ( $r->get_param( 'last_name' ) )  update_user_meta( $id, 'last_name',  sanitize_text_field( $r->get_param( 'last_name' ) ) );

        ClaudeWP_Logger::log( 'user_create', "Created user {$id}: {$username}" );
        return ClaudeWP_Response::success( [ 'id' => $id, 'username' => $username, 'email' => $email, 'role' => $role ], 'User created', 201 );
    }

    public static function update_user( WP_REST_Request $r ): WP_REST_Response {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id || ! get_user_by( 'id', $id ) ) return ClaudeWP_Response::error( 'User not found', 404 );

        $data = [ 'ID' => $id ];
        if ( $r->get_param( 'email' ) )       $data['user_email']   = sanitize_email( $r->get_param( 'email' ) );
        if ( $r->get_param( 'password' ) )    $data['user_pass']    = $r->get_param( 'password' );
        if ( $r->get_param( 'display_name' ) ) $data['display_name'] = sanitize_text_field( $r->get_param( 'display_name' ) );
        if ( $r->get_param( 'first_name' ) )  $data['first_name']   = sanitize_text_field( $r->get_param( 'first_name' ) );
        if ( $r->get_param( 'last_name' ) )   $data['last_name']    = sanitize_text_field( $r->get_param( 'last_name' ) );

        $result = wp_update_user( $data );
        if ( is_wp_error( $result ) ) return ClaudeWP_Response::error( $result->get_error_message() );

        if ( $r->get_param( 'role' ) ) {
            $u = new WP_User( $id );
            $u->set_role( $r->get_param( 'role' ) );
        }

        ClaudeWP_Logger::log( 'user_update', "Updated user {$id}" );
        return ClaudeWP_Response::success( [ 'id' => $id ] );
    }

    public static function delete_user( WP_REST_Request $r ): WP_REST_Response {
        $id         = (int) $r->get_param( 'id' );
        $reassign   = (int) ( $r->get_param( 'reassign' ) ?? 0 ) ?: null;
        if ( ! $id ) return ClaudeWP_Response::error( 'id required' );
        if ( ! get_user_by( 'id', $id ) ) return ClaudeWP_Response::error( "User not found: {$id}", 404 );

        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user( $id, $reassign );
        ClaudeWP_Logger::log( 'user_delete', "Deleted user {$id}" );
        return ClaudeWP_Response::success( [ 'deleted' => $id ] );
    }

    private static function format_user( WP_User $u, bool $full = false ): array {
        $data = [
            'id'           => $u->ID,
            'username'     => $u->user_login,
            'email'        => $u->user_email,
            'display_name' => $u->display_name,
            'roles'        => $u->roles,
            'registered'   => $u->user_registered,
        ];
        if ( $full ) {
            $data['first_name'] = get_user_meta( $u->ID, 'first_name', true );
            $data['last_name']  = get_user_meta( $u->ID, 'last_name', true );
            $data['caps']       = $u->allcaps;
        }
        return $data;
    }
}
