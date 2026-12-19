<?php
/**
 * DefencePostInd Unified 1-Click Google Login Helper
 *
 * Bridges Nextend Social Login (`nextend-facebook-connect`) cleanly into
 * Comments, Defence Polls, and Defence Quizzes while staying 100% compatible
 * with LiteSpeed full-page caching for guests.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether the Nextend Social Login plugin is installed & active.
 *
 * @return bool
 */
function defencepostind_google_plugin_active() {
	return class_exists( 'NextendSocialLogin' );
}

/**
 * Check whether the Google provider is configured & enabled inside Nextend Social Login.
 *
 * @return bool
 */
function defencepostind_google_auth_is_ready() {
	if ( ! class_exists( 'NextendSocialLogin' ) || ! method_exists( 'NextendSocialLogin', 'isProviderEnabled' ) ) {
		return false;
	}
	return (bool) NextendSocialLogin::isProviderEnabled( 'google' );
}

/**
 * Direct WP Admin URL to configure Google OAuth Client ID & Secret.
 *
 * @return string
 */
function defencepostind_google_admin_url() {
	return admin_url( 'admin.php?page=nextend-social-login&view=provider-google' );
}

/**
 * Exact Authorized Redirect URI required in Google Cloud Console for Nextend Social Login.
 *
 * @return string
 */
function defencepostind_google_redirect_uri() {
	$base = ( class_exists( 'NextendSocialLogin' ) && method_exists( 'NextendSocialLogin', 'getLoginUrl' ) )
		? NextendSocialLogin::getLoginUrl()
		: wp_login_url();
	return add_query_arg( 'loginSocial', 'google', $base );
}

/**
 * Current frontend page URL (safe fallback for login/logout redirects).
 *
 * @return string
 */
function defencepostind_current_page_url() {
	if ( is_singular() ) {
		$permalink = get_permalink();
		if ( $permalink ) {
			return $permalink;
		}
	}
	$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	if ( '' === $req_uri || 0 !== strpos( $req_uri, '/' ) ) {
		$req_uri = '/';
	}
	return home_url( $req_uri );
}

/**
 * Build the 1-click Google OAuth login URL (or WP login fallback if Google isn't enabled yet).
 *
 * @param string $redirect Optional URL to return to after signing in.
 * @return string
 */
function defencepostind_google_login_url( $redirect = '' ) {
	$redirect = trim( (string) $redirect );
	if ( '' === $redirect ) {
		$redirect = defencepostind_current_page_url();
	}

	if ( defencepostind_google_auth_is_ready() ) {
		$base = method_exists( 'NextendSocialLogin', 'getLoginUrl' )
			? NextendSocialLogin::getLoginUrl()
			: wp_login_url();
		return add_query_arg(
			array(
				'loginSocial' => 'google',
				'redirect'    => $redirect,
			),
			$base
		);
	}

	return wp_login_url( $redirect );
}

/**
 * Official 4-color Google "G" inline SVG icon (zero external assets).
 *
 * @param int $size Icon width/height in pixels.
 * @return string
 */
function defencepostind_google_svg_icon( $size = 18 ) {
	$s = max( 12, absint( $size ) );
	return '<svg class="dpi-google-svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 48 48" aria-hidden="true">'
		. '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
		. '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
		. '<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>'
		. '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>'
		. '</svg>';
}

/**
 * Render a styled 1-click "Continue with Google" button.
 * Returns empty string if Google provider is not yet enabled in Nextend Social Login.
 *
 * @param string $label       Button text.
 * @param string $redirect    Return URL after login.
 * @param string $extra_class Optional extra CSS class (e.g. 'dpi-google-btn-compact').
 * @return string
 */
function defencepostind_render_google_btn( $label = '', $redirect = '', $extra_class = '' ) {
	if ( ! defencepostind_google_auth_is_ready() ) {
		return '';
	}
	if ( '' === $label ) {
		$label = __( 'Continue with Google', 'defencepostind' );
	}
	$url   = defencepostind_google_login_url( $redirect );
	$cls   = trim( 'dpi-google-btn ' . $extra_class );
	$is_sm = false !== strpos( $cls, 'compact' );

	return sprintf(
		'<a href="%s" class="%s" data-plugin="nsl" data-action="connect" data-provider="google" rel="nofollow">%s<span>%s</span></a>',
		esc_url( $url ),
		esc_attr( $cls ),
		defencepostind_google_svg_icon( $is_sm ? 15 : 18 ),
		esc_html( $label )
	);
}

/**
 * Public-safe current user info for JS payloads (Quizzes, Polls).
 * Note: `restNonce` is ONLY populated when `is_user_logged_in()` so LiteSpeed
 * guest page cache never embeds a user-specific nonce.
 *
 * @param string $redirect Optional redirect URL for login/logout links.
 * @return array<string, mixed>
 */
function defencepostind_current_user_public_info( $redirect = '' ) {
	$redirect     = '' !== $redirect ? $redirect : defencepostind_current_page_url();
	$google_ready = defencepostind_google_auth_is_ready();

	if ( is_user_logged_in() ) {
		$u    = wp_get_current_user();
		$name = trim( (string) $u->display_name );
		if ( '' === $name ) {
			$name = trim( (string) $u->user_login );
		}
		return array(
			'loggedIn'    => true,
			'userId'      => (int) $u->ID,
			'displayName' => $name,
			'avatarUrl'   => esc_url_raw( (string) get_avatar_url( $u->ID, array( 'size' => 64 ) ) ),
			'loginUrl'    => '',
			'logoutUrl'   => esc_url_raw( wp_logout_url( $redirect ) ),
			'googleReady' => $google_ready,
			'restNonce'   => wp_create_nonce( 'wp_rest' ),
		);
	}

	return array(
		'loggedIn'    => false,
		'userId'      => 0,
		'displayName' => '',
		'avatarUrl'   => '',
		'loginUrl'    => esc_url_raw( defencepostind_google_login_url( $redirect ) ),
		'logoutUrl'   => '',
		'googleReady' => $google_ready,
		'restNonce'   => '',
	);
}

/**
 * Keep the reader experience clean: hide the WP Admin toolbar for community Subscribers
 * who sign in via Google (Editors & Admins keep full access).
 */
function defencepostind_hide_subscriber_admin_bar( $show ) {
	if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'defencepostind_hide_subscriber_admin_bar', 20 );

/**
 * Redirect Subscribers away from `/wp-admin/` back to the public site (AJAX/admin-post excluded).
 */
function defencepostind_redirect_subscribers_from_admin() {
	if ( ! is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}
	global $pagenow;
	if ( 'admin-post.php' === $pagenow ) {
		return;
	}
	if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
}
add_action( 'admin_init', 'defencepostind_redirect_subscribers_from_admin', 1 );
