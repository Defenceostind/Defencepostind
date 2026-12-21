<?php
/**
 * DefencePostInd Social Channels & Optional Live API Follower Counts
 *
 * Links-only social configuration with automatic @handle extraction and
 * optional free official API integration (YouTube Data API v3 & Meta Graph API).
 * Never displays fake hardcoded follower numbers.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve stored optional Social API settings (keys never exposed to frontend).
 *
 * @return array{youtube_api_key:string, meta_access_token:string, ig_business_id:string}
 */
function defencepostind_social_get_api_settings() {
	$defaults = array(
		'youtube_api_key'   => '',
		'meta_access_token' => '',
		'ig_business_id'    => '',
	);
	$saved = get_option( 'dpi_social_api_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

/**
 * Format an integer count compactly (e.g. 14200 -> 14.2K, 1200000 -> 1.2M).
 *
 * @param int $count Raw integer count.
 * @return string
 */
function defencepostind_format_social_count( $count ) {
	$n = (int) $count;
	if ( $n >= 1000000 ) {
		$v = number_format( $n / 1000000, 1, '.', '' );
		return rtrim( rtrim( $v, '0' ), '.' ) . 'M';
	}
	if ( $n >= 1000 ) {
		$v = number_format( $n / 1000, 1, '.', '' );
		return rtrim( rtrim( $v, '0' ), '.' ) . 'K';
	}
	return number_format_i18n( $n );
}

/**
 * Extract a clean @handle or page slug from a social profile URL.
 *
 * @param string $network 'twitter' | 'youtube' | 'facebook' | 'instagram'.
 * @param string $url     Full profile URL.
 * @return string Empty string if URL is only the root domain.
 */
function defencepostind_social_extract_handle( $network, $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$path = trim( $path, '/' );
	if ( '' === $path ) {
		return '';
	}

	$segments = array_values( array_filter( explode( '/', $path ) ) );
	if ( empty( $segments ) ) {
		return '';
	}

	if ( 'youtube' === $network ) {
		if ( 0 === strpos( $segments[0], '@' ) ) {
			return $segments[0];
		}
		if ( in_array( strtolower( $segments[0] ), array( 'c', 'user' ), true ) && ! empty( $segments[1] ) ) {
			return '@' . ltrim( $segments[1], '@' );
		}
		if ( 'channel' === strtolower( $segments[0] ) ) {
			return '';
		}
		return '@' . ltrim( $segments[0], '@' );
	}

	if ( 'facebook' === $network ) {
		$first = $segments[0];
		if ( in_array( strtolower( $first ), array( 'profile.php', 'pages', 'groups', 'people' ), true ) ) {
			return ! empty( $segments[1] ) ? $segments[1] : '';
		}
		return $first;
	}

	// X/Twitter & Instagram
	$first = ltrim( $segments[0], '@' );
	if ( in_array( strtolower( $first ), array( 'home', 'explore', 'p', 'reel', 'reels', 'stories' ), true ) ) {
		return '';
	}
	return '@' . $first;
}

/**
 * Fetch live YouTube subscriber count via official YouTube Data API v3.
 *
 * @param string $url     YouTube channel URL.
 * @param string $api_key YouTube Data API v3 key.
 * @return int|null
 */
function defencepostind_social_fetch_youtube_count( $url, $api_key ) {
	$api_key = trim( (string) $api_key );
	$url     = trim( (string) $url );
	if ( '' === $api_key || '' === $url ) {
		return null;
	}

	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	if ( '' === $path ) {
		return null;
	}

	$args = array(
		'part' => 'statistics',
		'key'  => $api_key,
	);

	if ( preg_match( '#^channel/(UC[A-Za-z0-9_\-]+)#', $path, $m ) ) {
		$args['id'] = $m[1];
	} elseif ( preg_match( '#^@([A-Za-z0-9._\-]+)#', $path, $m ) ) {
		$args['forHandle'] = $m[1];
	} elseif ( preg_match( '#^user/([A-Za-z0-9._\-]+)#', $path, $m ) ) {
		$args['forUsername'] = $m[1];
	} else {
		$first = explode( '/', $path )[0];
		if ( '' !== $first ) {
			$args['forHandle'] = ltrim( $first, '@' );
		} else {
			return null;
		}
	}

	$endpoint = add_query_arg( $args, 'https://www.googleapis.com/youtube/v3/channels' );
	$resp     = wp_remote_get( $endpoint, array( 'timeout' => 6 ) );
	if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
		return null;
	}

	$json = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( isset( $json['items'][0]['statistics']['subscriberCount'] ) && is_numeric( $json['items'][0]['statistics']['subscriberCount'] ) ) {
		return (int) $json['items'][0]['statistics']['subscriberCount'];
	}
	return null;
}

/**
 * Fetch live Facebook & linked Instagram Business follower counts via official Meta Graph API.
 *
 * @param string $fb_url   Facebook page URL.
 * @param string $token    Meta Page Access Token.
 * @param string $ig_id    Optional Instagram Business Account ID.
 * @return array{facebook:int|null, instagram:int|null}
 */
function defencepostind_social_fetch_meta_counts( $fb_url, $token, $ig_id = '' ) {
	$result = array(
		'facebook'  => null,
		'instagram' => null,
	);
	$token  = trim( (string) $token );
	if ( '' === $token ) {
		return $result;
	}

	$fb_slug = defencepostind_social_extract_handle( 'facebook', $fb_url );
	if ( '' !== $fb_slug ) {
		$fb_endpoint = add_query_arg(
			array(
				'fields'       => 'followers_count,fan_count,instagram_business_account{followers_count}',
				'access_token' => $token,
			),
			'https://graph.facebook.com/v20.0/' . rawurlencode( $fb_slug )
		);
		$resp = wp_remote_get( $fb_endpoint, array( 'timeout' => 6 ) );
		if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
			$json = json_decode( wp_remote_retrieve_body( $resp ), true );
			if ( is_array( $json ) ) {
				if ( isset( $json['followers_count'] ) && is_numeric( $json['followers_count'] ) ) {
					$result['facebook'] = (int) $json['followers_count'];
				} elseif ( isset( $json['fan_count'] ) && is_numeric( $json['fan_count'] ) ) {
					$result['facebook'] = (int) $json['fan_count'];
				}
				if ( isset( $json['instagram_business_account']['followers_count'] ) && is_numeric( $json['instagram_business_account']['followers_count'] ) ) {
					$result['instagram'] = (int) $json['instagram_business_account']['followers_count'];
				}
			}
		}
	}

	$ig_id = trim( (string) $ig_id );
	if ( null === $result['instagram'] && '' !== $ig_id ) {
		$ig_endpoint = add_query_arg(
			array(
				'fields'       => 'followers_count',
				'access_token' => $token,
			),
			'https://graph.facebook.com/v20.0/' . rawurlencode( $ig_id )
		);
		$resp = wp_remote_get( $ig_endpoint, array( 'timeout' => 6 ) );
		if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
			$json = json_decode( wp_remote_retrieve_body( $resp ), true );
			if ( isset( $json['followers_count'] ) && is_numeric( $json['followers_count'] ) ) {
				$result['instagram'] = (int) $json['followers_count'];
			}
		}
	}

	return $result;
}

/**
 * Clear cached live social counts.
 */
function defencepostind_social_clear_counts_cache() {
	delete_transient( 'dpi_social_counts_cache' );
}

/**
 * Get cached (6h) live social counts for any configured official APIs.
 *
 * @param bool $force_refresh Bypass cache and fetch now.
 * @return array<string, int|null>
 */
function defencepostind_social_get_live_counts( $force_refresh = false ) {
	$api = defencepostind_social_get_api_settings();
	if ( '' === trim( $api['youtube_api_key'] ) && '' === trim( $api['meta_access_token'] ) ) {
		return array(
			'twitter'   => null,
			'youtube'   => null,
			'facebook'  => null,
			'instagram' => null,
		);
	}

	if ( ! $force_refresh ) {
		$cached = get_transient( 'dpi_social_counts_cache' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}

	$yt_url = trim( (string) get_theme_mod( 'dpi_social_youtube', '' ) );
	$fb_url = trim( (string) get_theme_mod( 'dpi_social_facebook', '' ) );

	$yt_count = defencepostind_social_fetch_youtube_count( $yt_url, $api['youtube_api_key'] );
	$meta     = defencepostind_social_fetch_meta_counts( $fb_url, $api['meta_access_token'], $api['ig_business_id'] );

	$counts = array(
		'twitter'   => null,
		'youtube'   => $yt_count,
		'facebook'  => $meta['facebook'],
		'instagram' => $meta['instagram'],
	);

	// Preserve last known values per platform if a transient API call fails.
	$stale = get_option( 'dpi_social_counts_stale', array() );
	if ( is_array( $stale ) ) {
		foreach ( array( 'youtube', 'facebook', 'instagram' ) as $k ) {
			if ( null === $counts[ $k ] && isset( $stale[ $k ] ) && is_numeric( $stale[ $k ] ) ) {
				$counts[ $k ] = (int) $stale[ $k ];
			}
		}
	}

	set_transient( 'dpi_social_counts_cache', $counts, 6 * HOUR_IN_SECONDS );
	update_option( 'dpi_social_counts_stale', $counts, false );

	return $counts;
}

/**
 * Build frontend social tiles automatically from configured URLs + optional live API counts.
 *
 * @return array<int, array{key:string, url:string, primary:string, secondary:string, icon:string, bg:string, hasLiveCount:bool}>
 */
function defencepostind_get_social_tiles() {
	$counts = defencepostind_social_get_live_counts( false );

	$networks = array(
		'twitter'   => array(
			'name'    => 'X / Twitter',
			'default' => 'https://twitter.com',
			'action'  => 'Follow on X',
			'metric'  => 'Followers',
			'icon'    => 'twitter',
			'bg'      => 'dpi-social-bg-tw',
		),
		'youtube'   => array(
			'name'    => 'YouTube',
			'default' => 'https://youtube.com',
			'action'  => 'Subscribe',
			'metric'  => 'Subscribers',
			'icon'    => 'youtube',
			'bg'      => 'bg-[#FF0000]',
		),
		'facebook'  => array(
			'name'    => 'Facebook',
			'default' => 'https://facebook.com',
			'action'  => 'Follow Page',
			'metric'  => 'Followers',
			'icon'    => 'facebook',
			'bg'      => 'bg-[#1877F2]',
		),
		'instagram' => array(
			'name'    => 'Instagram',
			'default' => 'https://instagram.com',
			'action'  => 'Follow',
			'metric'  => 'Followers',
			'icon'    => 'instagram',
			'bg'      => 'bg-gradient-to-tr from-amber-500 to-rose-600',
		),
	);

	$tiles = array();
	foreach ( $networks as $key => $info ) {
		$url = trim( (string) get_theme_mod( 'dpi_social_' . $key, $info['default'] ) );
		if ( '' === $url ) {
			continue;
		}
		$handle = defencepostind_social_extract_handle( $key, $url );
		$live   = isset( $counts[ $key ] ) && is_numeric( $counts[ $key ] ) && (int) $counts[ $key ] > 0 ? (int) $counts[ $key ] : null;

		if ( null !== $live ) {
			$primary   = defencepostind_format_social_count( $live );
			$secondary = $info['name'] . ' · ' . $info['metric'];
		} else {
			$primary   = $info['name'];
			$secondary = '' !== $handle ? $handle : $info['action'];
		}

		$tiles[] = array(
			'key'          => $key,
			'url'          => $url,
			'primary'      => $primary,
			'secondary'    => $secondary,
			'icon'         => $info['icon'],
			'bg'           => $info['bg'],
			'hasLiveCount' => null !== $live,
		);
	}

	return $tiles;
}

/**
 * Admin POST action: Force-sync live social API counts immediately.
 */
function defencepostind_handle_social_refresh() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_social_refresh' );

	defencepostind_social_clear_counts_cache();
	defencepostind_social_get_live_counts( true );
	do_action( 'litespeed_purge_all' );

	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=social_refreshed&dpi_tab=social' ) );
	exit;
}
add_action( 'admin_post_dpi_social_refresh', 'defencepostind_handle_social_refresh' );
