<?php

/**
 * REST API: block anonymous user enumeration.
 *
 * WordPress exposes every author's login slug and display name at
 * /wp-json/wp/v2/users (and at ?rest_route=/wp/v2/users), which bots scrape
 * for username lists to brute-force against the login form. Anonymous
 * requests to that route now get a 401 instead of the user list.
 *
 * Logged-in requests are left untouched so the block editor and other
 * authenticated REST clients keep working.
 */
function albion_block_rest_users( $result ) {
    if ( ! empty( $result ) ) {
        return $result;
    }

    $route = '';
    if ( isset( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
        $route = (string) $GLOBALS['wp']->query_vars['rest_route'];
    } elseif ( isset( $_SERVER['REQUEST_URI'] ) ) {
        $path = (string) parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH );
        $pos  = strpos( $path, '/wp-json/' );
        if ( false !== $pos ) {
            $route = substr( $path, $pos + strlen( '/wp-json/' ) );
        }
    }

    if ( ! is_user_logged_in() && 0 === strpos( ltrim( $route, '/' ), 'wp/v2/users' ) ) {
        return new WP_Error( 'rest_forbidden', 'Authentication required.', array( 'status' => 401 ) );
    }

    return $result;
}
add_filter( 'rest_authentication_errors', 'albion_block_rest_users', 20 );
