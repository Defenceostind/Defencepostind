<?php
/**
 * DefencePostInd Theme Functions & Setup
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPI_THEME_VERSION', '2.14.5' );

/**
 * Send hardened HTTP security headers (safe for Google OAuth, AdSense, embeds & WP Customizer).
 */
function defencepostind_send_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(self), payment=()' );
	if ( ! is_customize_preview() ) {
		header( 'X-Frame-Options: SAMEORIGIN' );
	}
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}
}
add_action( 'send_headers', 'defencepostind_send_security_headers', 10 );

/**
 * Tightened Login, XML-RPC & Enumeration Hardening (v2.14.5).
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Block obvious bot probe usernames & rate-limit repeated failed logins per IP.
 *
 * @param WP_User|WP_Error|null $user     Authenticated user or error.
 * @param string                $username Submitted username/email.
 * @return WP_User|WP_Error|null
 */
function defencepostind_harden_login_authenticate( $user, $username ) {
	if ( '' === trim( (string) $username ) ) {
		return $user;
	}

	$probe_names = array( 'adminof', 'wordpress support', 'administrator', 'root', 'wp-admin', 'test', 'guest' );
	if ( in_array( strtolower( trim( (string) $username ) ), $probe_names, true ) ) {
		return new WP_Error( 'dpi_login_blocked', __( 'Invalid login credentials.', 'defencepostind' ) );
	}

	$raw_ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] )
		? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) )
		: ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	if ( '' !== $raw_ip ) {
		$key  = 'dpi_lf_' . md5( $raw_ip );
		$hits = (int) get_transient( $key );
		if ( $hits >= 4 ) {
			return new WP_Error(
				'dpi_too_many_attempts',
				__( 'Too many failed login attempts from your IP. Please wait 30 minutes or sign in with Google.', 'defencepostind' )
			);
		}
	}

	return $user;
}
add_filter( 'authenticate', 'defencepostind_harden_login_authenticate', 1, 2 );

/**
 * Record failed login attempts per IP for strict 30-minute lockout.
 */
function defencepostind_record_failed_login_ip() {
	$raw_ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] )
		? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) )
		: ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	if ( '' === $raw_ip ) {
		return;
	}
	$key  = 'dpi_lf_' . md5( $raw_ip );
	$hits = (int) get_transient( $key );
	set_transient( $key, $hits + 1, 30 * MINUTE_IN_SECONDS );
}
add_action( 'wp_login_failed', 'defencepostind_record_failed_login_ip' );

/**
 * Archive Page Query Filters: Category (?dpi_cat=), Sort (?dpi_sort=oldest|views), Keyword (?dpi_q=).
 *
 * @param WP_Query $query Main WP_Query instance.
 */
function defencepostind_archive_filter_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_archive() ) {
		return;
	}

	if ( isset( $_GET['dpi_cat'] ) && '' !== trim( (string) $_GET['dpi_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cat_slug = sanitize_title( wp_unslash( $_GET['dpi_cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $cat_slug ) {
			$query->set( 'category_name', $cat_slug );
		}
	}

	if ( isset( $_GET['dpi_q'] ) && '' !== trim( (string) $_GET['dpi_q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$kw = sanitize_text_field( wp_unslash( $_GET['dpi_q'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $kw ) {
			$query->set( 's', $kw );
		}
	}

	if ( isset( $_GET['dpi_sort'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sort = sanitize_key( wp_unslash( $_GET['dpi_sort'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'oldest' === $sort ) {
			$query->set( 'orderby', 'date' );
			$query->set( 'order', 'ASC' );
		} elseif ( 'views' === $sort ) {
			$query->set(
				'meta_query',
				array(
					'relation'          => 'OR',
					'dpi_views_exists'  => array(
						'key'     => '_dpi_views',
						'compare' => 'EXISTS',
						'type'    => 'NUMERIC',
					),
					'dpi_views_missing' => array(
						'key'     => '_dpi_views',
						'compare' => 'NOT EXISTS',
					),
				)
			);
			$query->set(
				'orderby',
				array(
					'dpi_views_exists' => 'DESC',
					'date'             => 'DESC',
				)
			);
		}
	}
}
add_action( 'pre_get_posts', 'defencepostind_archive_filter_query' );

/**
 * Core theme setup.
 */
function defencepostind_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 320,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Navbar Menu', 'defencepostind' ),
			'footer'  => __( 'Footer Editorial Links', 'defencepostind' ),
		)
	);
}
add_action( 'after_setup_theme', 'defencepostind_setup' );

/**
 * Enqueue compiled Tailwind CSS and deferred vanilla JS (Google Fonts loaded non-blocking in wp_head).
 */
function defencepostind_assets() {
	wp_enqueue_style(
		'defencepostind-tailwind',
		get_template_directory_uri() . '/assets/css/theme.css',
		array(),
		DPI_THEME_VERSION
	);

	wp_enqueue_style(
		'defencepostind-style',
		get_stylesheet_uri(),
		array( 'defencepostind-tailwind' ),
		DPI_THEME_VERSION
	);

	wp_enqueue_script(
		'defencepostind-script',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		DPI_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( function_exists( 'defencepostind_stocks_get_settings' ) ) {
		$dpi_stk_cfg = defencepostind_stocks_get_settings();
		wp_localize_script(
			'defencepostind-script',
			'dpiStocksConfig',
			array(
				'restUrl'       => esc_url_raw( rest_url( 'dpi-stocks/v1/quotes' ) ),
				'mode'          => $dpi_stk_cfg['mode'],
				'defaultRegion' => $dpi_stk_cfg['default_region'],
				'cacheMinutes'  => (int) $dpi_stk_cfg['cache_minutes'],
			)
		);
	}

	if ( function_exists( 'defencepostind_poll_get_active_id' ) ) {
		wp_localize_script(
			'defencepostind-script',
			'dpiPollConfig',
			array(
				'activeUrl' => esc_url_raw( rest_url( 'dpi-polls/v1/active' ) ),
				'voteUrl'   => esc_url_raw( rest_url( 'dpi-polls/v1/vote' ) ),
				'restNonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			)
		);
	}

	if ( function_exists( 'defencepostind_nl_get_settings' ) ) {
		wp_localize_script(
			'defencepostind-script',
			'dpiNewsletterConfig',
			array(
				'subscribeUrl' => esc_url_raw( rest_url( 'dpi-newsletter/v1/subscribe' ) ),
			)
		);
	}

	if ( is_singular( 'post' ) ) {
		wp_localize_script(
			'defencepostind-script',
			'dpiViewConfig',
			array(
				'hitUrl' => esc_url_raw( rest_url( 'dpi-views/v1/hit' ) ),
				'postId' => (int) get_queried_object_id(),
			)
		);
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'defencepostind_assets', 99 );

/**
 * Remove unnecessary WP emoji scripts on frontend to save main-thread time & requests.
 */
function defencepostind_cleanup_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'defencepostind_cleanup_head' );

/**
 * Remove Website URL field from comment forms globally (reduces spam & keeps UI clean).
 */
function defencepostind_remove_comment_website_field( $fields ) {
	unset( $fields['url'] );
	return $fields;
}
add_filter( 'comment_form_default_fields', 'defencepostind_remove_comment_website_field' );

/**
 * Head optimizations: pre-paint dark mode, meta description, non-blocking Google Fonts, LCP hero preload.
 */
function defencepostind_inline_theme_init() {
	// 1. Dynamic SEO meta description (skip if a dedicated SEO plugin handles it).
	if ( ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' ) ) {
		$desc = '';
		if ( is_singular() ) {
			$desc = wp_strip_all_tags( get_the_excerpt() );
		} elseif ( is_category() || is_tag() ) {
			$desc = wp_strip_all_tags( term_description() );
		}
		if ( empty( $desc ) ) {
			$desc = "India's authoritative defence and national security platform delivering tactical intelligence, aerospace analysis, weapon system reviews, defence quizzes, and strategic geopolitical dispatches.";
		}
		echo '<meta name="description" content="' . esc_attr( wp_trim_words( $desc, 28, '...' ) ) . '">' . "\n";
	}

	// 2. Non-blocking Google Fonts with preconnect.
	$fonts_url = 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Lora:ital,wght@0,400;0,600;0,700;1,400&display=swap';
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<link rel="preload" as="style" href="' . esc_url( $fonts_url ) . '">' . "\n";
	echo '<link rel="stylesheet" href="' . esc_url( $fonts_url ) . '" media="print" onload="this.media=\'all\'">' . "\n";
	echo '<noscript><link rel="stylesheet" href="' . esc_url( $fonts_url ) . '"></noscript>' . "\n";

	// 3. Preload LCP Hero image on homepage for instant discovery.
	if ( ( is_home() || is_front_page() ) && ! is_paged() ) {
		$sticky = get_option( 'sticky_posts' );
		$lcp    = get_posts(
			array(
				'post__in'            => ! empty( $sticky ) && is_array( $sticky ) ? $sticky : array(),
				'posts_per_page'      => 1,
				'ignore_sticky_posts' => 1,
				'post_status'         => 'publish',
				'fields'              => 'ids',
			)
		);
		if ( ! empty( $lcp ) ) {
			$lcp_img = defencepostind_post_image_url( $lcp[0], 'full' );
			echo '<link rel="preload" as="image" href="' . esc_url( $lcp_img ) . '" fetchpriority="high">' . "\n";
		}
	}

	// 4. Pre-paint dark/light mode sync across all pages, bfcache (Back/Forward), and open tabs.
	echo "<script data-no-optimize=\"1\" data-no-defer=\"1\">(function(){var K='newsgo_theme';function rc(){try{var m=document.cookie.match(/(?:^|;\\s*)dpi_theme=(dark|light)(?:;|$)/);return m?m[1]:'';}catch(e){return '';}}function gp(){var t='';try{t=localStorage.getItem(K)||'';}catch(e){}if(t!=='dark'&&t!=='light'){t=rc();}return t;}function ap(m){var d=(m==='dark')||((m!=='light')&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.classList.toggle('dark',d);document.documentElement.style.colorScheme=d?'dark':'light';return d;}function sy(){return ap(gp());}window.__dpiSyncTheme=sy;window.__dpiSetTheme=function(d){var v=d?'dark':'light';ap(v);try{localStorage.setItem(K,v);}catch(e){}try{document.cookie='dpi_theme='+v+'; path=/; max-age=31536000; SameSite=Lax';}catch(e){}};sy();window.addEventListener('pageshow',sy);window.addEventListener('storage',function(e){if(!e||!e.key||e.key===K){sy();}});document.addEventListener('visibilitychange',function(){if(!document.hidden){sy();}});window.addEventListener('focus',sy);})();</script>\n";
}
add_action( 'wp_head', 'defencepostind_inline_theme_init', 1 );

/**
 * Register widget areas (Sidebar for quiz/poll/ad widgets + Header Ad Slot).
 */
function defencepostind_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Primary Sidebar', 'defencepostind' ),
			'id'            => 'primary-sidebar',
			'description'   => __( 'Add Quiz widgets, Polls, Newsletter forms, or Ad blocks here.', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="dpi-sidebar-widget shadow-sm %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widget-title text-[#111827] dark:text-white tracking-tight">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'name'          => __( 'Header Leaderboard Ad Slot', 'defencepostind' ),
			'id'            => 'header-ad-slot',
			'description'   => __( 'Optional custom HTML / AdSense banner for the Header Ad Space tab.', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="w-full %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<span class="screen-reader-text">',
			'after_title'   => '</span>',
		)
	);
}
add_action( 'widgets_init', 'defencepostind_widgets_init' );

/**
 * Auto-create the 8 DefencePostInd categories on theme activation if missing.
 */
function defencepostind_create_default_categories() {
	$desks = defencepostind_default_desks();
	foreach ( $desks as $slug => $meta ) {
		if ( ! term_exists( $slug, 'category' ) ) {
			wp_insert_term(
				$meta['label'],
				'category',
				array( 'slug' => $slug )
			);
		}
	}
}
add_action( 'after_switch_theme', 'defencepostind_create_default_categories' );

/**
 * Sanitize checkbox Customizer setting.
 */
function defencepostind_sanitize_checkbox( $val ) {
	return ! empty( $val ) ? 1 : 0;
}

/**
 * Customizer panel & controls for Hero, Sidebar, Community, Poll, Stocks & Expo.
 */
function defencepostind_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'defencepostind_panel',
		array(
			'title'       => __( 'DefencePostInd Settings', 'defencepostind' ),
			'description' => __( 'Manage Hero Slider, Sidebar cards, Social Community counts/links, Readiness Poll, Defense Stocks, and Defense Expo without editing code.', 'defencepostind' ),
			'priority'    => 30,
		)
	);

	$sections = array(
		'defencepostind_settings'    => __( 'Hero Slider & General', 'defencepostind' ),
		'defencepostind_sidebar'     => __( 'Sidebar Cards & Community', 'defencepostind' ),
		'defencepostind_engagement'  => __( 'Sidebar Poll & Newsletter', 'defencepostind' ),
		'defencepostind_header_desk' => __( 'Header Stocks & Defense Expo', 'defencepostind' ),
	);
	foreach ( $sections as $sec_id => $sec_title ) {
		$wp_customize->add_section(
			$sec_id,
			array(
				'title' => $sec_title,
				'panel' => 'defencepostind_panel',
			)
		);
	}

	$default_stocks = "HAL (NSE) | ₹4,820.50 | +2.85%\nBEL (NSE) | ₹318.40 | +1.92%\nMAZDOCK | ₹5,145.00 | +3.40%\nBDL (NSE) | ₹1,495.20 | +2.10%\nLMT (US) | $586.40 | +0.88%";

	// Format: key => array( section, label, default, type, description )
	$controls = array(
		// 1. Hero Slider & General
		'dpi_defcon_label'          => array( 'defencepostind_settings', 'DEFCON Status Label', 'DEFCON: NORMAL', 'text', '' ),
		'dpi_hero_show'             => array( 'defencepostind_settings', 'Show Hero Slider on Homepage', 1, 'checkbox', '' ),
		'dpi_hero_count'            => array( 'defencepostind_settings', 'Max Hero Slides (1-6)', 4, 'number', 'Sticky posts appear first; if none are sticky, latest posts are shown.' ),
		'dpi_hero_badge'            => array( 'defencepostind_settings', 'Hero Top Badge Label', 'Featured Strategic Report', 'text', '' ),
		'dpi_hero_author_subtitle'  => array( 'defencepostind_settings', 'Hero Author Subtitle', 'DefencePostInd Editorial Desk', 'text', '' ),
		'dpi_ad_cta_url'            => array( 'defencepostind_settings', 'Book Ad Slot Contact URL', '', 'url', 'Leave blank to link to /contact/.' ),

		// 2. Sidebar Cards & Community
		'dpi_show_community'        => array( 'defencepostind_sidebar', 'Show Strategic Community Card', 1, 'checkbox', '' ),
		'dpi_community_badge'       => array( 'defencepostind_sidebar', 'Community Readers Badge', '500K+ READERS', 'text', '' ),
		'dpi_social_twitter'        => array( 'defencepostind_sidebar', 'X / Twitter URL', 'https://twitter.com', 'url', 'Leave blank to hide this social tile.' ),
		'dpi_social_twitter_count'  => array( 'defencepostind_sidebar', 'X / Twitter Count', '140K', 'text', '' ),
		'dpi_social_twitter_label'  => array( 'defencepostind_sidebar', 'X / Twitter Subtitle', 'X / Intel Wire', 'text', '' ),
		'dpi_social_youtube'        => array( 'defencepostind_sidebar', 'YouTube URL', 'https://youtube.com', 'url', 'Leave blank to hide this social tile.' ),
		'dpi_social_youtube_count'  => array( 'defencepostind_sidebar', 'YouTube Count', '280K', 'text', '' ),
		'dpi_social_youtube_label'  => array( 'defencepostind_sidebar', 'YouTube Subtitle', 'Warfare Docs', 'text', '' ),
		'dpi_social_facebook'       => array( 'defencepostind_sidebar', 'Facebook URL', 'https://facebook.com', 'url', 'Leave blank to hide this social tile.' ),
		'dpi_social_facebook_count' => array( 'defencepostind_sidebar', 'Facebook Count', '95K', 'text', '' ),
		'dpi_social_facebook_label' => array( 'defencepostind_sidebar', 'Facebook Subtitle', 'Veterans Desk', 'text', '' ),
		'dpi_social_instagram'      => array( 'defencepostind_sidebar', 'Instagram URL', 'https://instagram.com', 'url', 'Leave blank to hide this social tile.' ),
		'dpi_social_instagram_count'=> array( 'defencepostind_sidebar', 'Instagram Count', '115K', 'text', '' ),
		'dpi_social_instagram_label'=> array( 'defencepostind_sidebar', 'Instagram Subtitle', 'Visual Feed', 'text', '' ),
		'dpi_show_top_dossiers'     => array( 'defencepostind_sidebar', 'Show Top Strategic Dossiers Card', 1, 'checkbox', '' ),
		'dpi_top_dossiers_count'    => array( 'defencepostind_sidebar', 'Top Dossiers Count (1-10)', 5, 'number', '' ),
		'dpi_show_newsletter'       => array( 'defencepostind_sidebar', 'Show Daily Dispatch Newsletter Card', 1, 'checkbox', '' ),
		'dpi_show_poll'             => array( 'defencepostind_sidebar', 'Show Strategic Readiness Poll Card', 1, 'checkbox', '' ),
		'dpi_show_tags'             => array( 'defencepostind_sidebar', 'Show Key Weapon Systems & Tags Card', 1, 'checkbox', '' ),

		// 3. Sidebar Poll & Newsletter
		'dpi_nl_heading'            => array( 'defencepostind_engagement', 'Newsletter Heading', 'Receive the daily 06:00 Military & Aerospace intelligence briefing.', 'text', '' ),
		'dpi_nl_subtext'            => array( 'defencepostind_engagement', 'Newsletter Description', 'Join 85,000+ defense officials, strategists, aerospace engineers, and industry leaders worldwide.', 'textarea', '' ),
		'dpi_poll_question'         => array( 'defencepostind_engagement', 'Poll Question', 'Which next-generation platform is most critical for multi-domain deterrence by 2030?', 'textarea', '' ),
		'dpi_poll_opt_1'            => array( 'defencepostind_engagement', 'Poll Option 1', 'AMCA 5.5-Gen Stealth Multi-Role Combat Fighter', 'text', 'Leave any option blank to hide it.' ),
		'dpi_poll_votes_1'          => array( 'defencepostind_engagement', 'Poll Option 1 Starting Votes', 4120, 'number', '' ),
		'dpi_poll_opt_2'            => array( 'defencepostind_engagement', 'Poll Option 2', 'Project 75-Alpha Indigenous Nuclear Attack Submarines (SSN)', 'text', '' ),
		'dpi_poll_votes_2'          => array( 'defencepostind_engagement', 'Poll Option 2 Starting Votes', 2780, 'number', '' ),
		'dpi_poll_opt_3'            => array( 'defencepostind_engagement', 'Poll Option 3', 'Long-Range Directed Energy Weapons (Laser/Microwave DEWs)', 'text', '' ),
		'dpi_poll_votes_3'          => array( 'defencepostind_engagement', 'Poll Option 3 Starting Votes', 1240, 'number', '' ),
		'dpi_poll_opt_4'            => array( 'defencepostind_engagement', 'Poll Option 4', 'Multi-Tier National Air Defense & BMD Shield (Project Kusha)', 'text', '' ),
		'dpi_poll_votes_4'          => array( 'defencepostind_engagement', 'Poll Option 4 Starting Votes', 800, 'number', '' ),

		// 4. Header Stocks & Defense Expo
		'dpi_stocks_lines'          => array( 'defencepostind_header_desk', 'Defense Stocks (one per line)', $default_stocks, 'textarea', 'Format: Name | Price | Change (e.g. HAL (NSE) | ₹4,820.50 | +2.85%). Negative changes like -1.10% show in red.' ),
		'dpi_expo_badge'            => array( 'defencepostind_header_desk', 'Defense Expo Badge', 'Strategic Partner', 'text', '' ),
		'dpi_expo_title'            => array( 'defencepostind_header_desk', 'Defense Expo Title', 'DefExpo & Aero India Strategic Industry Summit 2026', 'text', '' ),
		'dpi_expo_desc'             => array( 'defencepostind_header_desk', 'Defense Expo Summary', 'Showcasing next-generation indigenous aerospace platforms, unmanned systems, and naval technologies.', 'textarea', '' ),
		'dpi_expo_cta_label'        => array( 'defencepostind_header_desk', 'Defense Expo Button Label', 'Read Special Dossier', 'text', '' ),
		'dpi_expo_cta_url'          => array( 'defencepostind_header_desk', 'Defense Expo Button URL', '', 'url', 'Leave blank to link to your latest article.' ),
	);

	foreach ( $controls as $key => $cfg ) {
		$type     = $cfg[3];
		$sanitize = 'sanitize_text_field';
		if ( 'url' === $type ) {
			$sanitize = 'esc_url_raw';
		} elseif ( 'checkbox' === $type ) {
			$sanitize = 'defencepostind_sanitize_checkbox';
		} elseif ( 'number' === $type ) {
			$sanitize = 'absint';
		} elseif ( 'textarea' === $type ) {
			$sanitize = 'sanitize_textarea_field';
		}

		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg[2],
				'sanitize_callback' => $sanitize,
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'       => $cfg[1],
				'description' => $cfg[4],
				'section'     => $cfg[0],
				'type'        => $type,
			)
		);
	}
}
add_action( 'customize_register', 'defencepostind_customize_register' );

/**
 * Default 8 Defense Desks registry matching Navbar.tsx & newsUtils.ts.
 */
function defencepostind_default_desks() {
	return array(
		'aerospace'         => array(
			'label'      => 'Aerospace & Air Power',
			'nav_label'  => 'Aerospace',
			'short'      => 'Air Power',
			'footer'     => 'Aerospace & Combat Jets',
			'icon'       => 'plane',
			'badge'      => 'bg-sky-600 text-white',
			'color'      => 'text-sky-500 dark:text-sky-400',
			'photo'      => 'stealth-fighter-amca.jpg',
			'class_tag'  => 'TECHNICAL DOSSIER',
		),
		'naval'             => array(
			'label'      => 'Naval & Maritime',
			'nav_label'  => 'Naval Power',
			'short'      => 'Naval',
			'footer'     => 'Naval Power & Subs',
			'icon'       => 'anchor',
			'badge'      => 'bg-blue-700 text-white',
			'color'      => 'text-blue-500 dark:text-blue-400',
			'photo'      => 'naval-submarine-stealth.jpg',
			'class_tag'  => 'STRATEGIC BRIEF',
		),
		'land-forces'       => array(
			'label'      => 'Land Forces & Armor',
			'nav_label'  => 'Land Forces',
			'short'      => 'Armor',
			'footer'     => 'Land Forces & Armor',
			'icon'       => 'shield',
			'badge'      => 'bg-emerald-700 text-white',
			'color'      => 'text-emerald-500 dark:text-emerald-400',
			'photo'      => 'mountain-light-tank.jpg',
			'class_tag'  => 'TECHNICAL DOSSIER',
		),
		'strategic-affairs' => array(
			'label'      => 'Geopolitics & Strategy',
			'nav_label'  => 'Geopolitics',
			'short'      => 'Strategy',
			'footer'     => 'Strategic Geopolitics',
			'icon'       => 'globe',
			'badge'      => 'bg-rose-600 text-white',
			'color'      => 'text-rose-500 dark:text-rose-400',
			'photo'      => 'air-defense-missile.jpg',
			'class_tag'  => 'STRATEGIC BRIEF',
		),
		'defence-tech'      => array(
			'label'      => 'Defense Tech & Cyber',
			'nav_label'  => 'Defense Tech & EW',
			'short'      => 'Tech/EW',
			'footer'     => 'Defense Tech & EW',
			'icon'       => 'cpu',
			'badge'      => 'bg-purple-600 text-white',
			'color'      => 'text-purple-500 dark:text-purple-400',
			'photo'      => 'tactical-drone-tech.jpg',
			'class_tag'  => 'TECHNICAL DOSSIER',
		),
		'procurement'       => array(
			'label'      => 'Procurement & Industry',
			'nav_label'  => 'Procurement & Deals',
			'short'      => 'Deals',
			'footer'     => 'Deals & Procurement',
			'icon'       => 'factory',
			'badge'      => 'bg-amber-600 text-white',
			'color'      => 'text-amber-500 dark:text-amber-400',
			'photo'      => 'aircraft-carrier-fleet.jpg',
			'class_tag'  => 'PROCUREMENT REPORT',
		),
		'space-defence'     => array(
			'label'      => 'Space Defense',
			'nav_label'  => 'Space Defense',
			'short'      => 'Space',
			'footer'     => 'Space Defense',
			'icon'       => 'satellite',
			'badge'      => 'bg-indigo-600 text-white',
			'color'      => 'text-indigo-500 dark:text-indigo-400',
			'photo'      => 'military-satellite-orbit.jpg',
			'class_tag'  => 'STRATEGIC BRIEF',
		),
	);
}

/**
 * Get category badge, classification & fallback photo metadata for a post.
 */
function defencepostind_get_post_category_meta( $post_id = null ) {
	$cats  = get_the_category( $post_id );
	$desks = defencepostind_default_desks();

	if ( ! empty( $cats ) ) {
		$primary = $cats[0];
		$slug    = $primary->slug;
		if ( isset( $desks[ $slug ] ) ) {
			return array(
				'name'      => $primary->name,
				'slug'      => $slug,
				'url'       => get_category_link( $primary->term_id ),
				'badge'     => $desks[ $slug ]['badge'],
				'photo'     => $desks[ $slug ]['photo'],
				'class_tag' => $desks[ $slug ]['class_tag'],
			);
		}
		return array(
			'name'      => $primary->name,
			'slug'      => $slug,
			'url'       => get_category_link( $primary->term_id ),
			'badge'     => 'bg-orange-600 text-white',
			'photo'     => 'stealth-fighter-amca.jpg',
			'class_tag' => 'STRATEGIC BRIEF',
		);
	}

	return array(
		'name'      => __( 'Strategic Brief', 'defencepostind' ),
		'slug'      => 'strategic-affairs',
		'url'       => home_url( '/' ),
		'badge'     => 'bg-orange-600 text-white',
		'photo'     => 'stealth-fighter-amca.jpg',
		'class_tag' => 'STRATEGIC BRIEF',
	);
}

/**
 * Get post featured image URL or matching bundled domain photo fallback.
 */
function defencepostind_post_image_url( $post_id = null, $size = 'large' ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$thumb   = get_the_post_thumbnail_url( $post_id, $size );
	if ( $thumb ) {
		return $thumb;
	}
	$cat = defencepostind_get_post_category_meta( $post_id );
	return get_template_directory_uri() . '/assets/images/photos/' . $cat['photo'];
}

/**
 * Estimate reading time from post content.
 */
function defencepostind_read_time( $post_id = null ) {
	$content = get_post_field( 'post_content', $post_id ? $post_id : get_the_ID() );
	$words   = str_word_count( wp_strip_all_tags( (string) $content ) );
	$minutes = max( 1, (int) ceil( $words / 210 ) );
	return sprintf( '%d min read', $minutes );
}

/**
 * LiteSpeed-cache-safe real post view counter via REST API (`POST /wp-json/dpi-views/v1/hit`).
 * Filters known crawlers and deduplicates per visitor IP hash for 30 minutes per article.
 */
function defencepostind_register_views_rest() {
	register_rest_route(
		'dpi-views/v1',
		'/hit',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				$post_id = absint( $request->get_param( 'post_id' ) );
				if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
					return new WP_REST_Response( array( 'ok' => false ), 400 );
				}

				$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
				if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|mediapartners|lighthouse|headless|curl|wget|python/i', $ua ) ) {
					$views = (int) get_post_meta( $post_id, '_dpi_views', true );
					$resp  = new WP_REST_Response( array( 'ok' => true, 'views' => $views, 'counted' => false ), 200 );
					$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
					$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
					return $resp;
				}

				$ip = '';
				if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
				} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
					$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
					$ip    = trim( $parts[0] );
				} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
					$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
				}

				$dedup_key = 'dpi_vw_' . $post_id . '_' . substr( hash( 'sha256', $ip . '|' . wp_salt( 'nonce' ) ), 0, 14 );
				$views     = (int) get_post_meta( $post_id, '_dpi_views', true );
				$counted   = false;

				if ( ! get_transient( $dedup_key ) ) {
					++$views;
					update_post_meta( $post_id, '_dpi_views', $views );
					set_transient( $dedup_key, 1, 30 * MINUTE_IN_SECONDS );
					$counted = true;
				}

				$resp = new WP_REST_Response(
					array(
						'ok'      => true,
						'views'   => $views,
						'counted' => $counted,
					),
					200
				);
				$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
				return $resp;
			},
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_register_views_rest' );

function defencepostind_get_views_raw( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return max( 0, (int) get_post_meta( $post_id, '_dpi_views', true ) );
}

function defencepostind_get_views( $post_id = null ) {
	$views = defencepostind_get_views_raw( $post_id );
	if ( $views >= 1000000 ) {
		return number_format( $views / 1000000, 1 ) . 'M';
	}
	if ( $views >= 1000 ) {
		return number_format( $views / 1000, 1 ) . 'K';
	}
	return (string) $views;
}

/**
 * Relative time helper matching DefencePostInd's "2h ago" / date format.
 */
function defencepostind_time_ago( $post_id = null ) {
	$timestamp = get_post_time( 'U', true, $post_id );
	$diff      = time() - $timestamp;
	if ( $diff < 7 * DAY_IN_SECONDS ) {
		return human_time_diff( $timestamp, time() ) . ' ago';
	}
	return get_the_date( 'M j, Y', $post_id );
}

/**
 * Inline Lucide-style SVG icons (zero external icon-font bloat).
 */
function defencepostind_icon( $name, $class = 'w-4 h-4' ) {
	$icons = array(
		'clock'       => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'search'      => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'moon'        => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
		'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
		'shuffle'     => '<path d="M2 18h1.4c1.3 0 2.5-.6 3.3-1.7l6.1-8.6c.7-1.1 2-1.7 3.3-1.7H22"/><path d="m18 2 4 4-4 4"/><path d="M2 6h1.9c1.5 0 2.9.9 3.6 2.2"/><path d="M22 18h-5.9c-1.3 0-2.6-.7-3.3-1.8l-.5-.8"/><path d="m18 14 4 4-4 4"/>',
		'bookmark'    => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/>',
		'heart'       => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
		'flame'       => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
		'list'        => '<line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>',
		'grid'        => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
		'chev-left'   => '<path d="m15 18-6-6 6-6"/>',
		'chev-right'  => '<path d="m9 18 6-6-6-6"/>',
		'arrow-up'    => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
		'arrow-ne'    => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
		'arrow-left'  => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
		'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'eye'         => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
		'message'     => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
		'shield'      => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
		'radio'       => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
		'trending'    => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
		'tag'         => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
		'share'       => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>',
		'megaphone'   => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
		'zap'         => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
		'sparkles'    => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
		'x'           => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'facebook'    => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
		'twitter'     => '<path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/>',
		'youtube'     => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
		'instagram'   => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>',
		'ext'         => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		'award'       => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
		'archive'     => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
		'radar'       => '<path d="M19.07 4.93A10 10 0 0 0 6.99 3.34"/><path d="M4 6h.01"/><path d="M2.29 9.62A10 10 0 1 0 21.31 8.35"/><path d="M16.24 7.76A6 6 0 1 0 8.23 16.67"/><path d="M12 18h.01"/><path d="M17.99 11.66A6 6 0 0 1 15.77 16.67"/><circle cx="12" cy="12" r="2"/><path d="m13.41 10.59 5.66-5.66"/>',
		'plane'       => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
		'anchor'      => '<path d="M12 22V8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/><circle cx="12" cy="5" r="3"/>',
		'globe'       => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		'cpu'         => '<rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/>',
		'factory'     => '<path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M17 18h1"/><path d="M12 18h1"/><path d="M7 18h1"/>',
		'satellite'   => '<path d="M13 7 9 3 5 7l4 4"/><path d="m17 11 4 4-4 4-4-4"/><path d="m8 12 4 4 6-6-4-4Z"/><path d="m16 8 3-3"/><path d="M9 21a6 6 0 0 0-6-6"/>',
		'crosshair'   => '<circle cx="12" cy="12" r="10"/><line x1="22" x2="18" y1="12" y2="12"/><line x1="6" x2="2" y1="12" y2="12"/><line x1="12" x2="12" y1="6" y2="2"/><line x1="12" x2="12" y1="22" y2="18"/>',
		'cloud-sun'   => '<path d="M12 2v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="M20 12h2"/><path d="m19.07 4.93-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/>',
		'mail'        => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'bar-chart'   => '<line x1="18" x2="18" y1="20" y2="10"/><line x1="12" x2="12" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="14"/>',
		'check'       => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
		'map-pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
		'info'        => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'send'        => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
		'file-text'   => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="%s" aria-hidden="true">%s</svg>',
		esc_attr( $class ),
		$icons[ $name ]
	);
}

/**
 * Load Defence Quiz Arena, Unified Google Auth & Tactical Command Dashboard modules.
 */
require_once get_template_directory() . '/inc/google-auth.php';
require_once get_template_directory() . '/inc/ads-control.php';
require_once get_template_directory() . '/inc/inline-ads.php';
require_once get_template_directory() . '/inc/quiz-arena.php';
require_once get_template_directory() . '/inc/quiz-live.php';
require_once get_template_directory() . '/inc/polls.php';
require_once get_template_directory() . '/inc/newsletter.php';
require_once get_template_directory() . '/inc/defense-stocks.php';
require_once get_template_directory() . '/inc/social-counts.php';
require_once get_template_directory() . '/inc/contact-form.php';
require_once get_template_directory() . '/inc/seo-social.php';
require_once get_template_directory() . '/inc/admin-dashboard.php';

/**
 * Interactive Right-Edge Support Button (Buy Me a Coffee) settings.
 *
 * @return array{enabled:bool,url:string,label:string}
 */
function defencepostind_support_get_settings() {
	$enabled = (int) get_theme_mod( 'dpi_support_enabled', 1 );
	$url     = trim( (string) get_theme_mod( 'dpi_support_url', 'https://buymeacoffee.com/defencepostind' ) );
	$label   = trim( (string) get_theme_mod( 'dpi_support_label', 'Support' ) );
	if ( '' === $label ) {
		$label = 'Support';
	}
	return array(
		'enabled' => ( 1 === $enabled ),
		'url'     => $url,
		'label'   => $label,
	);
}

/**
 * Render the right-edge docked interactive Support button on all public pages.
 */
function defencepostind_render_support_dock() {
	if ( is_admin() ) {
		return;
	}
	$cfg = defencepostind_support_get_settings();
	if ( empty( $cfg['enabled'] ) || '' === $cfg['url'] ) {
		return;
	}
	?>
	<div id="dpi-support-dock" class="dpi-support-dock" role="complementary" aria-label="<?php esc_attr_e( 'Support DefencePostInd', 'defencepostind' ); ?>">
		<div id="dpi-support-speech" class="dpi-sup-speech" aria-live="polite" aria-hidden="true"></div>

		<a id="dpi-support-pill"
			class="dpi-support-pill"
			href="<?php echo esc_url( $cfg['url'] ); ?>"
			target="_blank"
			rel="noopener noreferrer"
			title="<?php esc_attr_e( 'Support DefencePostInd on Buy Me a Coffee', 'defencepostind' ); ?>">
			<span class="dpi-sup-avatar" aria-hidden="true">
				<span class="dpi-sup-zzz" aria-hidden="true"><i>z</i><i>z</i><i>Z</i></span>
				<span class="dpi-sup-hearts" aria-hidden="true"><i>&#10084;</i><i>&#10022;</i></span>
				<span class="dpi-sup-face">
					<span class="dpi-sup-eyes">
						<span class="dpi-sup-eye"></span>
						<span class="dpi-sup-eye"></span>
					</span>
					<span class="dpi-sup-cheeks"><i></i><i></i></span>
					<span class="dpi-sup-mouth"></span>
				</span>
			</span>
			<span class="dpi-sup-label-wrap">
				<svg class="dpi-sup-coffee" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M17 8h1a4 4 0 1 1 0 8h-1"/>
					<path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
					<line class="dpi-sup-steam" x1="6" x2="6" y1="2" y2="4"/>
					<line class="dpi-sup-steam" x1="10" x2="10" y1="2" y2="4"/>
					<line class="dpi-sup-steam" x1="14" x2="14" y1="2" y2="4"/>
				</svg>
				<span class="dpi-sup-text"><?php echo esc_html( $cfg['label'] ); ?></span>
			</span>
		</a>
	</div>
	<?php
}
add_action( 'wp_footer', 'defencepostind_render_support_dock', 20 );

/**
 * Key Weapon Systems & Tags sidebar settings (Trending / Auto / Curated + Auto-Tag on Publish).
 *
 * @return array{mode:string,limit:int,curated:string[],auto_tag_on_publish:bool}
 */
function defencepostind_weapon_tags_get_settings() {
	$defaults = array(
		'mode'                => 'trending',
		'limit'               => 14,
		'curated'             => array( 'AMCA', 'Stealth Fighter', 'P75I', 'Zorawar', 'Project Kusha', 'S-400', 'BrahMos', 'DRDO', 'ISRO', 'MARCOS' ),
		'auto_tag_on_publish' => true,
	);
	$saved = get_option( 'dpi_weapon_tags_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$allowed_modes = array( 'trending', 'auto', 'curated' );
	$mode          = ( isset( $saved['mode'] ) && in_array( $saved['mode'], $allowed_modes, true ) ) ? $saved['mode'] : $defaults['mode'];
	$limit         = isset( $saved['limit'] ) ? max( 4, min( 30, absint( $saved['limit'] ) ) ) : $defaults['limit'];
	$auto_pub      = isset( $saved['auto_tag_on_publish'] ) ? (bool) $saved['auto_tag_on_publish'] : $defaults['auto_tag_on_publish'];

	$curated = $defaults['curated'];
	if ( isset( $saved['curated'] ) && is_array( $saved['curated'] ) ) {
		$clean = array();
		foreach ( $saved['curated'] as $item ) {
			$name = trim( ltrim( sanitize_text_field( (string) $item ), '#' ) );
			if ( '' !== $name && ! in_array( $name, $clean, true ) ) {
				$clean[] = $name;
			}
		}
		$curated = $clean;
	}

	return array(
		'mode'                => $mode,
		'limit'               => $limit,
		'curated'             => $curated,
		'auto_tag_on_publish' => $auto_pub,
	);
}

/**
 * Extract domain-authentic weapon systems, agencies & defence topics from post text.
 *
 * @param string $text Source text (title + excerpt + lead content).
 * @param int    $max  Maximum tags to return.
 * @return string[]
 */
function defencepostind_extract_weapon_tags_from_text( $text, $max = 5 ) {
	$text = wp_strip_all_tags( (string) $text );
	if ( '' === trim( $text ) ) {
		return array();
	}

	// Pattern => Canonical Display Tag Name.
	$catalog = array(
		'/\bAMCA\b/i'                           => 'AMCA',
		'/\bTejas\s*Mk[-\s]?2\b/i'              => 'Tejas Mk2',
		'/\bTejas\b/i'                          => 'Tejas',
		'/\bTEDBF\b/i'                          => 'TEDBF',
		'/\bRafale\b/i'                         => 'Rafale',
		'/\bZorawar\b/i'                        => 'Zorawar',
		'/\bArjun\b/i'                          => 'Arjun MBT',
		'/\bPrachand\b|\bLCH\b/i'               => 'Prachand LCH',
		'/\bApache\b/i'                         => 'Apache',
		'/\bBrahMos\b/i'                        => 'BrahMos',
		'/\bProject\s*75[-\s]?I(?:ndia)?\b|\bP[-\s]?75I\b/i' => 'P75I',
		'/\bProject\s*Kusha\b/i'                => 'Project Kusha',
		'/\bS[-\s]?400\b/i'                     => 'S-400',
		'/\bAkash[-\s]?Prime\b/i'               => 'Akash-Prime',
		'/\bAkash\b/i'                          => 'Akash',
		'/\bPinaka\b/i'                         => 'Pinaka',
		'/\bAgni[-\s]?[IVX56]+\b|\bAgni\b/i'    => 'Agni Missile',
		'/\bPralay\b/i'                         => 'Pralay',
		'/\bNirbhay\b/i'                        => 'Nirbhay',
		'/\bAstra\b/i'                          => 'Astra',
		'/\bRudram\b/i'                         => 'Rudram',
		'/\bBarak[-\s]?8\b/i'                   => 'Barak-8',
		'/\bDirected\s+Energy\s+Weapons?\b|\bDEW\b/i' => 'DEW',
		'/\bSwarm\s+Drones?\b/i'                => 'Swarm Drones',
		'/\bMQ[-\s]?9B\b|\bPredator\b/i'        => 'MQ-9B',
		'/\bGhatak\b/i'                         => 'Ghatak UCAV',
		'/\bTapas\b/i'                          => 'Tapas UAV',
		'/\bC4ISR\b/i'                          => 'C4ISR',
		'/\bMARCOS\b/i'                         => 'MARCOS',
		'/\bPara\s*SF\b/i'                      => 'Para SF',
		'/\bGarud\b/i'                          => 'Garud',
		'/\bStealth\s+Fighter\b/i'              => 'Stealth Fighter',
		'/\bAir[-\s]?Independent\s+Propulsion\b|\bAIP\b/i' => 'AIP',
		'/\bHypersonic\b/i'                     => 'Hypersonic',
		'/\bAir\s+Defen[cs]e\b/i'               => 'Air Defense',
		'/\bDefen[cs]e\s+Exports?\b/i'          => 'Defense Exports',
		'/\bSubmarine\b/i'                      => 'Submarine',
		'/\bLight\s+Tank\b/i'                   => 'Light Tank',
		'/\bAircraft\s+Carrier\b/i'             => 'Aircraft Carrier',
		'/\bElectronic\s+Warfare\b/i'           => 'Electronic Warfare',
		'/\bCyber\s+Warfare\b/i'                => 'Cyber Warfare',
		'/\bLadakh\b/i'                         => 'Ladakh',
		'/\bIndo[-\s]?Pacific\b/i'              => 'Indo-Pacific',
		'/\bDRDO\b/i'                           => 'DRDO',
		'/\bISRO\b/i'                           => 'ISRO',
		'/\bHAL\b/i'                            => 'HAL',
		'/\bADA\b/i'                            => 'ADA',
		'/\bBEL\b/i'                            => 'BEL',
		'/\bBDL\b/i'                            => 'BDL',
	);

	$found = array();
	foreach ( $catalog as $pattern => $label ) {
		if ( preg_match( $pattern, $text ) ) {
			if ( 'Tejas' === $label && in_array( 'Tejas Mk2', $found, true ) ) {
				continue;
			}
			if ( 'Akash' === $label && in_array( 'Akash-Prime', $found, true ) ) {
				continue;
			}
			if ( ! in_array( $label, $found, true ) ) {
				$found[] = $label;
			}
		}
	}

	// Dynamic detection for military satellites (GSAT-7R), naval ships (INS Vikrant), aircraft models (Su-30MKI, F-35, J-20).
	$dynamic_patterns = array(
		'/\bGSAT-[0-9]+[A-Z]?\b/',
		'/\bINS\s+[A-Z][a-z]{2,14}\b/',
		'/\b(?:Su|MiG|F|J|B|Tu)-[0-9]{2,3}[A-Z]{0,4}\b/',
	);
	foreach ( $dynamic_patterns as $dp ) {
		if ( preg_match_all( $dp, $text, $m ) && ! empty( $m[0] ) ) {
			foreach ( $m[0] as $hit ) {
				$hit = trim( $hit );
				if ( '' !== $hit && ! in_array( $hit, $found, true ) ) {
					$found[] = $hit;
				}
			}
		}
	}

	return array_slice( $found, 0, max( 1, absint( $max ) ) );
}

/**
 * Automatically extract & attach weapon system tags to a post (append-only, never deletes manual tags).
 *
 * @param int $post_id Post ID.
 * @return string[] Tags attached.
 */
function defencepostind_auto_tag_post( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type ) {
		return array();
	}
	$snippet = $post->post_title . ' ' . $post->post_excerpt . ' ' . mb_substr( wp_strip_all_tags( (string) $post->post_content ), 0, 500 );
	$tags    = defencepostind_extract_weapon_tags_from_text( $snippet, 5 );
	if ( ! empty( $tags ) ) {
		wp_set_post_tags( $post_id, $tags, true );
	}
	return $tags;
}

/**
 * Auto-tag newly published posts when enabled in Dashboard (only if post has fewer than 2 tags).
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function defencepostind_auto_tag_on_publish( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return;
	}
	$cfg = defencepostind_weapon_tags_get_settings();
	if ( empty( $cfg['auto_tag_on_publish'] ) ) {
		return;
	}
	$existing = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
	if ( ! is_wp_error( $existing ) && count( $existing ) >= 2 ) {
		return;
	}
	defencepostind_auto_tag_post( $post_id );
}
add_action( 'save_post_post', 'defencepostind_auto_tag_on_publish', 20, 2 );

/**
 * Resolve normalized sidebar Weapon System tags ready for rendering.
 *
 * @return array<int, array{name:string,url:string,count:int}>
 */
function defencepostind_get_sidebar_weapon_tags() {
	$cfg   = defencepostind_weapon_tags_get_settings();
	$items = array();

	// Mode 1: Curated / Hand-Picked Weapon Tags.
	if ( 'curated' === $cfg['mode'] && ! empty( $cfg['curated'] ) ) {
		foreach ( $cfg['curated'] as $label ) {
			$term = get_term_by( 'name', $label, 'post_tag' );
			if ( ! $term || is_wp_error( $term ) ) {
				$term = get_term_by( 'slug', sanitize_title( $label ), 'post_tag' );
			}
			if ( $term && ! is_wp_error( $term ) && (int) $term->count > 0 ) {
				$url   = get_tag_link( $term->term_id );
				$count = (int) $term->count;
			} else {
				$url   = add_query_arg( 's', $label, home_url( '/' ) );
				$count = 0;
			}
			$items[] = array(
				'name'  => $label,
				'url'   => is_string( $url ) ? $url : home_url( '/' ),
				'count' => $count,
			);
		}
		return $items;
	}

	// Mode 2: Auto from Top-Read & Trending Posts (uses attached tags + auto-extracts weapon systems from top posts).
	if ( 'trending' === $cfg['mode'] ) {
		$top_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'meta_key'       => '_dpi_views',
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
			)
		);
		if ( count( $top_posts ) < 10 ) {
			$recent_extra = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 15,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);
			$seen_ids = array();
			foreach ( $top_posts as $tp ) {
				$seen_ids[ $tp->ID ] = true;
			}
			foreach ( $recent_extra as $rp ) {
				if ( empty( $seen_ids[ $rp->ID ] ) ) {
					$top_posts[]         = $rp;
					$seen_ids[ $rp->ID ] = true;
				}
			}
		}

		$scored = array();
		foreach ( $top_posts as $idx => $p ) {
			$views     = max( 1, (int) get_post_meta( $p->ID, '_dpi_views', true ) );
			$weight    = $views + max( 1, 20 - $idx );
			$post_tags = wp_get_post_tags( $p->ID );

			if ( ! empty( $post_tags ) && ! is_wp_error( $post_tags ) ) {
				foreach ( $post_tags as $pt ) {
					$key = strtolower( $pt->name );
					if ( ! isset( $scored[ $key ] ) ) {
						$scored[ $key ] = array(
							'name'  => $pt->name,
							'url'   => get_tag_link( $pt->term_id ),
							'count' => (int) $pt->count,
							'score' => 0,
						);
					}
					$scored[ $key ]['score'] += $weight;
				}
			} else {
				$extracted = defencepostind_extract_weapon_tags_from_text( $p->post_title . ' ' . $p->post_excerpt, 4 );
				foreach ( $extracted as $ename ) {
					$key = strtolower( $ename );
					if ( ! isset( $scored[ $key ] ) ) {
						$term = get_term_by( 'name', $ename, 'post_tag' );
						$has_term = ( $term && ! is_wp_error( $term ) && (int) $term->count > 0 );
						$scored[ $key ] = array(
							'name'  => $ename,
							'url'   => $has_term ? get_tag_link( $term->term_id ) : add_query_arg( 's', $ename, home_url( '/' ) ),
							'count' => $has_term ? (int) $term->count : 0,
							'score' => 0,
						);
					}
					$scored[ $key ]['score'] += $weight;
				}
			}
		}

		if ( ! empty( $scored ) ) {
			uasort(
				$scored,
				function ( $a, $b ) {
					return (int) $b['score'] <=> (int) $a['score'];
				}
			);
			foreach ( array_slice( array_values( $scored ), 0, $cfg['limit'] ) as $row ) {
				$items[] = array(
					'name'  => $row['name'],
					'url'   => is_string( $row['url'] ) ? $row['url'] : home_url( '/' ),
					'count' => (int) $row['count'],
				);
			}
			return $items;
		}
	}

	// Mode 3: Auto — Most Used WordPress Post Tags.
	$wp_tags = get_tags(
		array(
			'number'     => $cfg['limit'],
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
		)
	);

	if ( ! empty( $wp_tags ) && ! is_wp_error( $wp_tags ) ) {
		foreach ( $wp_tags as $t ) {
			$url = get_tag_link( $t->term_id );
			$items[] = array(
				'name'  => $t->name,
				'url'   => is_string( $url ) ? $url : home_url( '/' ),
				'count' => (int) $t->count,
			);
		}
		return $items;
	}

	foreach ( array( 'AMCA', 'Stealth Fighter', 'P75I', 'Zorawar', 'Project Kusha', 'S-400', 'BrahMos', 'DRDO', 'ISRO', 'MARCOS' ) as $ftag ) {
		$items[] = array(
			'name'  => $ftag,
			'url'   => add_query_arg( 's', $ftag, home_url( '/' ) ),
			'count' => 0,
		);
	}
	return $items;
}

/**
 * Enqueue Pre-Publish Category Guard in the Block Editor for blog posts.
 * Warns writers before publishing a post as "Uncategorized" with Cancel / Publish choice.
 */
function defencepostind_enqueue_category_guard_editor() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'post' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_script(
		'dpi-category-guard',
		get_template_directory_uri() . '/assets/js/dpi-category-guard.js',
		array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-editor', 'wp-edit-post' ),
		DPI_THEME_VERSION,
		true
	);
	wp_localize_script(
		'dpi-category-guard',
		'dpiCatGuardConfig',
		array(
			'uncatId'        => (int) get_option( 'default_category', 1 ),
			'canFeatureHero' => current_user_can( 'edit_others_posts' ),
			'heroMax'        => max( 1, min( 6, absint( get_theme_mod( 'dpi_hero_count', 4 ) ) ) ),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'defencepostind_enqueue_category_guard_editor' );

/**
 * Fetch the exact posts shown in the Homepage Hero Slider (sticky first up to dpi_hero_count, else latest N).
 *
 * @return WP_Post[]
 */
function defencepostind_get_hero_posts() {
	if ( ! get_theme_mod( 'dpi_hero_show', 1 ) ) {
		return array();
	}
	$hero_max   = max( 1, min( 6, absint( get_theme_mod( 'dpi_hero_count', 4 ) ) ) );
	$sticky     = get_option( 'sticky_posts' );
	$hero_posts = array();

	if ( ! empty( $sticky ) && is_array( $sticky ) ) {
		$hero_posts = get_posts(
			array(
				'post__in'            => $sticky,
				'posts_per_page'      => $hero_max,
				'ignore_sticky_posts' => 1,
				'post_status'         => 'publish',
			)
		);
	}
	if ( empty( $hero_posts ) ) {
		$hero_posts = get_posts(
			array(
				'posts_per_page'      => $hero_max,
				'ignore_sticky_posts' => 1,
				'post_status'         => 'publish',
			)
		);
	}
	return is_array( $hero_posts ) ? $hero_posts : array();
}

/**
 * Keep Homepage main feed clean: ignore sticky pinning & avoid duplicating Hero Slider posts on Page 1.
 *
 * @param WP_Query $query Main WP_Query instance.
 */
function defencepostind_home_dedupe_hero_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) {
		return;
	}
	$query->set( 'ignore_sticky_posts', 1 );

	if ( ! $query->is_paged() ) {
		$hero_posts = defencepostind_get_hero_posts();
		if ( ! empty( $hero_posts ) ) {
			$hero_ids = wp_list_pluck( $hero_posts, 'ID' );
			$counts   = wp_count_posts( 'post' );
			$pub_cnt  = isset( $counts->publish ) ? (int) $counts->publish : 0;
			if ( $pub_cnt > count( $hero_ids ) ) {
				$query->set( 'post__not_in', $hero_ids );
			}
		}
	}
}
add_action( 'pre_get_posts', 'defencepostind_home_dedupe_hero_query', 20 );

/**
 * Automatically cap sticky_posts to the newest dpi_hero_count (default 4) so old sticky posts never pile up.
 *
 * @param mixed $old_val Old sticky_posts option.
 * @param mixed $new_val New sticky_posts option.
 */
function defencepostind_cap_sticky_posts( $old_val, $new_val ) {
	static $running = false;
	if ( $running || ! is_array( $new_val ) ) {
		return;
	}
	$hero_max = max( 1, min( 6, absint( get_theme_mod( 'dpi_hero_count', 4 ) ) ) );
	$ids      = array_values( array_unique( array_filter( array_map( 'absint', $new_val ) ) ) );
	if ( count( $ids ) <= $hero_max ) {
		return;
	}

	// Keep the most recently added IDs + newest published dates up to $hero_max.
	$added      = array_diff( $ids, is_array( $old_val ) ? array_map( 'absint', $old_val ) : array() );
	$ordered    = get_posts(
		array(
			'post__in'            => $ids,
			'posts_per_page'      => count( $ids ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'post_status'         => 'any',
			'ignore_sticky_posts' => 1,
			'fields'              => 'ids',
		)
	);
	$kept = array_values( array_unique( array_merge( $added, is_array( $ordered ) ? $ordered : $ids ) ) );
	$kept = array_slice( $kept, 0, $hero_max );

	$running = true;
	update_option( 'sticky_posts', $kept );
	$running = false;
}
add_action( 'update_option_sticky_posts', 'defencepostind_cap_sticky_posts', 10, 2 );
