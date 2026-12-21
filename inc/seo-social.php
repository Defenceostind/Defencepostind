<?php
/**
 * DefencePostInd SEO, OpenGraph, Twitter Cards & NewsArticle JSON-LD Bridge
 *
 * Enhances Rank Math SEO with guaranteed post/default og:image resolution
 * (including Defence Desk fallback photos for WhatsApp/X/Telegram/LinkedIn)
 * and provides a zero-duplicate automatic fallback if Rank Math is inactive.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default high-res JPEG OpenGraph cover image for non-post pages & fallback.
 *
 * @return string
 */
function defencepostind_default_og_image() {
	return get_template_directory_uri() . '/assets/images/photos/stealth-fighter-amca.jpg';
}

/**
 * Resolve the best OpenGraph / Twitter social preview image for the current request.
 *
 * @return string
 */
function defencepostind_resolve_social_image() {
	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		if ( $post_id && function_exists( 'defencepostind_post_image_url' ) ) {
			$img = defencepostind_post_image_url( $post_id, 'large' );
			if ( is_string( $img ) && '' !== trim( $img ) ) {
				return $img;
			}
		}
	} elseif ( is_singular() ) {
		$post_id = get_queried_object_id();
		if ( $post_id && has_post_thumbnail( $post_id ) ) {
			$img = get_the_post_thumbnail_url( $post_id, 'large' );
			if ( is_string( $img ) && '' !== trim( $img ) ) {
				return $img;
			}
		}
	}

	return defencepostind_default_og_image();
}

/**
 * Rank Math integration: ensure og:image & twitter:image never fall back to blank
 * (especially for dispatches using Defence Desk fallback photos or custom templates).
 *
 * @param string $image Existing Rank Math image URL.
 * @return string
 */
function defencepostind_rank_math_social_image_fallback( $image ) {
	if ( is_string( $image ) && '' !== trim( $image ) ) {
		return $image;
	}
	return defencepostind_resolve_social_image();
}
add_filter( 'rank_math/opengraph/facebook/image', 'defencepostind_rank_math_social_image_fallback', 20 );
add_filter( 'rank_math/opengraph/twitter/image', 'defencepostind_rank_math_social_image_fallback', 20 );

/**
 * Ensure Rank Math JSON-LD NewsArticle / Article schema always has a valid image URL.
 *
 * @param array $data Rank Math JSON-LD graph array.
 * @return array
 */
function defencepostind_rank_math_json_ld_enhance( $data ) {
	if ( ! is_array( $data ) || ! is_singular( 'post' ) ) {
		return $data;
	}

	$resolved_img = defencepostind_resolve_social_image();
	foreach ( $data as $key => $entity ) {
		if ( ! is_array( $entity ) || empty( $entity['@type'] ) ) {
			continue;
		}
		$types = (array) $entity['@type'];
		if ( array_intersect( $types, array( 'Article', 'NewsArticle', 'BlogPosting' ) ) ) {
			if ( empty( $entity['image'] ) && '' !== $resolved_img ) {
				$data[ $key ]['image'] = array(
					'@type' => 'ImageObject',
					'url'   => esc_url_raw( $resolved_img ),
				);
			}
		}
	}

	return $data;
}
add_filter( 'rank_math/json_ld', 'defencepostind_rank_math_json_ld_enhance', 99 );

/**
 * Check whether Rank Math SEO's frontend & modules are actually initialized and active.
 * (Rank Math defines the RankMath class even before the user finishes its setup wizard.)
 *
 * @return bool
 */
function defencepostind_rank_math_is_active_on_frontend() {
	return class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'is_plugin_ready' ) && \RankMath\Helper::is_plugin_ready();
}

/**
 * Ensure /sitemap_index.xml never returns 404 when Rank Math's sitemap module is not yet active:
 * redirect cleanly to WordPress core's native /wp-sitemap.xml (HTTP 302 so Rank Math can take over seamlessly).
 */
function defencepostind_sitemap_index_fallback() {
	if ( is_admin() || defencepostind_rank_math_is_active_on_frontend() ) {
		return;
	}
	$req = isset( $_SERVER['REQUEST_URI'] ) ? strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '';
	if ( '/sitemap_index.xml' === $req ) {
		wp_safe_redirect( home_url( '/wp-sitemap.xml' ), 302 );
		exit;
	}
}
add_action( 'template_redirect', 'defencepostind_sitemap_index_fallback', 1 );

/**
 * Clean theme fallback OpenGraph, Twitter Card & NewsArticle JSON-LD
 * ONLY runs when Rank Math SEO frontend is not active (zero duplicate tags).
 */
function defencepostind_fallback_seo_meta_tags() {
	if ( defencepostind_rank_math_is_active_on_frontend() || is_admin() || is_feed() ) {
		return;
	}

	$site_name = get_bloginfo( 'name' );
	$site_desc = "India's authoritative defence and national security portal delivering tactical OSINT, aerospace & naval analysis, weapon system dossiers, defence stocks, and strategic geopolitical briefings.";
	$title     = wp_get_document_title();
	$url       = function_exists( 'defencepostind_current_page_url' ) ? defencepostind_current_page_url() : home_url( '/' );
	$desc      = $site_desc;
	$og_type   = 'website';
	$img       = defencepostind_resolve_social_image();

	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$og_type = 'article';
		$excerpt = get_the_excerpt( $post_id );
		if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
			$desc = wp_trim_words( wp_strip_all_tags( $excerpt ), 30, '...' );
		}
	} elseif ( is_singular() ) {
		$post_id = get_queried_object_id();
		$excerpt = get_the_excerpt( $post_id );
		if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
			$desc = wp_trim_words( wp_strip_all_tags( $excerpt ), 30, '...' );
		}
	}

	echo "\n<!-- DefencePostInd SEO & Social Fallback -->\n";
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n";

	$graph = array(
		array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => $site_name,
			'url'   => home_url( '/' ),
		),
		array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => $site_name,
			'publisher' => array( '@id' => home_url( '/#organization' ) ),
		),
	);

	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$graph[] = array(
			'@type'            => 'NewsArticle',
			'headline'         => wp_strip_all_tags( get_the_title( $post_id ) ),
			'description'      => $desc,
			'image'            => array( esc_url_raw( $img ) ),
			'datePublished'    => get_the_date( DATE_W3C, $post_id ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post_id ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
			),
			'publisher'        => array( '@id' => home_url( '/#organization' ) ),
			'mainEntityOfPage' => esc_url_raw( $url ),
		);
	}

	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ) ) . "</script>\n";
}
add_action( 'wp_head', 'defencepostind_fallback_seo_meta_tags', 5 );
