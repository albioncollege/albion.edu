<?php

/**
 * Site security hardening.
 *
 * 1. XML-RPC is disabled outright. Nothing on this site consumes it (no
 *    Jetpack, no mobile app, no pingbacks) and it is both a credential
 *    brute-force surface (system.multicall) and an abuse reflector.
 * 2. Anonymous REST user enumeration: /wp-json/wp/v2/users (and the
 *    ?rest_route=/wp/v2/users form) lists every author's login slug and
 *    display name. Anonymous requests to that route get a 401; logged-in
 *    REST is untouched so the block editor keeps working.
 */

// 1. XML-RPC: refuse the request before WP_XMLRPC_Server is constructed.
//    add_filter( 'xmlrpc_enabled', '__return_false' ) does not remove the
//    built-in system.* methods (they are registered in the server's
//    constructor), so the request itself has to be turned away.
if ( isset( $_SERVER['SCRIPT_FILENAME'] ) && 'xmlrpc.php' === basename( (string) $_SERVER['SCRIPT_FILENAME'] ) ) {
    status_header( 403 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    exit( 'XML-RPC is disabled on this site.' );
}

// 2. Stop anonymous user enumeration through the REST API.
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
