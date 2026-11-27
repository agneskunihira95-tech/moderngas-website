<?php
/**
 * Light hardening done at theme level (Task 4).
 * Core hardening (DISALLOW_FILE_EDIT, salts, etc.) goes in wp-config.php – see README.
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Hide the WordPress version from page source and feeds.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Disable XML-RPC (common brute-force target; not needed for this site).
add_filter( 'xmlrpc_enabled', '__return_false' );

// Remove legacy discovery links.
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

// Do not reveal whether the username or the password was wrong.
add_filter(
	'login_errors',
	function () {
		return __( 'Invalid login details.', 'moderngas' );
	}
);

// Block user enumeration via /?author=1 for visitors.
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

// Hide the users list from the public REST API.
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Basic security headers.
add_action(
	'send_headers',
	function () {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	}
);
