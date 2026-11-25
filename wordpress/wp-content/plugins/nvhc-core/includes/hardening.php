<?php
/**
 * Baseline hardening [R 21]. Defence in depth for the demo; production adds web-server rules
 * (e.g. deny readme.html/license.txt, xmlrpc.php) and host-level protections.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

// 1. No user enumeration via REST for visitors who are not logged in (block editor still uses /users/me).
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}
);

// 2. No author enumeration via ?author=N or author archives (the demo has no public author pages).
add_filter(
	'redirect_canonical',
	function ( $redirect ) {
		return isset( $_GET['author'] ) ? false : $redirect; // phpcs:ignore WordPress.Security.NonceVerification
	}
);
add_action(
	'template_redirect',
	function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	1
);
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

// 3. XML-RPC off (not used; common brute-force target). Refuse the endpoint outright: WordPress still
//    registers system.* introspection methods after the xmlrpc_methods filter runs.
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	exit( 'XML-RPC is disabled.' );
}
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', fn() => array() );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

// 4. No version disclosure in page source.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'pre_option_elementor_meta_generator_tag', fn() => '1' ); // '1' disables Elementor's generator tag.
