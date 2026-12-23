<?php
/**
 * DefencePostInd Tactical Command Center — Unified WordPress Admin Dashboard
 * Full Site Controls (Modules, Stocks, Expo, Poll, Newsletter, Social), Editorial Desk,
 * Quiz & Leaderboard Monitor, Interactive Plugin Command Drawer & System Health.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * H26: Record last login timestamp & login count for every WP / Google Social sign-in.
 */
function defencepostind_record_user_last_login( $user_login, $user ) {
	if ( ! $user instanceof WP_User || empty( $user->ID ) ) {
		return;
	}
	update_user_meta( $user->ID, '_dpi_last_login', current_time( 'mysql', true ) );
	$cnt = (int) get_user_meta( $user->ID, '_dpi_login_count', true );
	update_user_meta( $user->ID, '_dpi_login_count', $cnt + 1 );
}
add_action( 'wp_login', 'defencepostind_record_user_last_login', 10, 2 );

/**
 * Enqueue Command Dashboard CSS & JS only on wp-admin/index.php.
 */
function defencepostind_dashboard_assets( $hook ) {
	if ( 'index.php' !== $hook ) {
		return;
	}
	wp_enqueue_style(
		'defencepostind-admin-dashboard',
		get_template_directory_uri() . '/assets/css/admin-dashboard.css',
		array(),
		DPI_THEME_VERSION
	);
	wp_enqueue_script(
		'defencepostind-admin-dashboard',
		get_template_directory_uri() . '/assets/js/admin-dashboard.js',
		array(),
		DPI_THEME_VERSION,
		true
	);
	if ( function_exists( 'defencepostind_stocks_get_settings' ) ) {
		$stk_cfg = defencepostind_stocks_get_settings();
		wp_localize_script(
			'defencepostind-admin-dashboard',
			'dpiDashStocks',
			array(
				'restUrl'       => esc_url_raw( rest_url( 'dpi-stocks/v1/quotes' ) ),
				'defaultRegion' => $stk_cfg['default_region'],
				'cacheMinutes'  => (int) $stk_cfg['cache_minutes'],
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'defencepostind_dashboard_assets' );

/**
 * Handle Full Live Site Controls Save (all 4 tabs: General, Stocks/Expo, Poll/Newsletter, Social).
 */
function defencepostind_handle_dashboard_controls_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_controls' );

	$section = isset( $_POST['dpi_control_tab'] ) ? sanitize_key( wp_unslash( $_POST['dpi_control_tab'] ) ) : 'general';

	if ( 'general' === $section ) {
		$toggles = array( 'dpi_hero_show', 'dpi_show_community', 'dpi_show_top_dossiers', 'dpi_show_newsletter', 'dpi_show_poll', 'dpi_show_tags' );
		foreach ( $toggles as $key ) {
			set_theme_mod( $key, ! empty( $_POST[ $key ] ) ? 1 : 0 );
		}
	} elseif ( 'stocks' === $section ) {
		if ( function_exists( 'defencepostind_stocks_get_settings' ) && function_exists( 'defencepostind_stocks_regions_meta' ) ) {
			$existing = defencepostind_stocks_get_settings();
			$regions  = array_keys( defencepostind_stocks_regions_meta() );

			$provider = isset( $_POST['dpi_stocks_provider'] ) ? sanitize_key( wp_unslash( $_POST['dpi_stocks_provider'] ) ) : 'yahoo';
			$sort_by  = isset( $_POST['dpi_stocks_sort_by'] ) ? sanitize_key( wp_unslash( $_POST['dpi_stocks_sort_by'] ) ) : 'top_gainers';
			$ttl      = isset( $_POST['dpi_stocks_cache_minutes'] ) ? absint( $_POST['dpi_stocks_cache_minutes'] ) : 15;
			$def_reg  = isset( $_POST['dpi_stocks_default_region'] ) ? strtoupper( sanitize_key( wp_unslash( $_POST['dpi_stocks_default_region'] ) ) ) : 'IN';

			$api_key = $existing['api_key'];
			if ( ! empty( $_POST['dpi_stocks_clear_api_key'] ) ) {
				$api_key = '';
			} elseif ( isset( $_POST['dpi_stocks_api_key'] ) && '' !== trim( (string) wp_unslash( $_POST['dpi_stocks_api_key'] ) ) ) {
				$api_key = sanitize_text_field( wp_unslash( $_POST['dpi_stocks_api_key'] ) );
			}

			$watchlists = $existing['watchlists'];
			foreach ( $regions as $r_code ) {
				$field = 'dpi_stocks_wl_' . strtolower( $r_code );
				if ( isset( $_POST[ $field ] ) ) {
					$watchlists[ $r_code ] = sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
				}
			}

			$updated_settings = array(
				'mode'           => 'auto',
				'provider'       => in_array( $provider, array( 'yahoo', 'twelvedata' ), true ) ? $provider : 'yahoo',
				'api_key'        => $api_key,
				'sort_by'        => in_array( $sort_by, array( 'top_gainers', 'top_movers', 'watchlist' ), true ) ? $sort_by : 'top_gainers',
				'cache_minutes'  => in_array( $ttl, array( 1, 2, 5, 15, 30, 60 ), true ) ? $ttl : 5,
				'default_region' => in_array( $def_reg, $regions, true ) ? $def_reg : 'IN',
				'watchlists'     => $watchlists,
			);

			update_option( 'dpi_stocks_settings', $updated_settings, false );
			defencepostind_stocks_clear_cache( 'ALL' );
		}
	} elseif ( 'expo' === $section ) {
		set_theme_mod( 'dpi_expo_enabled', ! empty( $_POST['dpi_expo_enabled'] ) ? 1 : 0 );
		foreach ( array( 'dpi_expo_tab_label', 'dpi_expo_badge', 'dpi_expo_title', 'dpi_expo_cta_label' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				set_theme_mod( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		if ( isset( $_POST['dpi_expo_desc'] ) ) {
			set_theme_mod( 'dpi_expo_desc', sanitize_textarea_field( wp_unslash( $_POST['dpi_expo_desc'] ) ) );
		}
		if ( isset( $_POST['dpi_expo_cta_url'] ) ) {
			set_theme_mod( 'dpi_expo_cta_url', esc_url_raw( wp_unslash( $_POST['dpi_expo_cta_url'] ) ) );
		}
	} elseif ( 'spot2' === $section ) {
		set_theme_mod( 'dpi_spot2_enabled', ! empty( $_POST['dpi_spot2_enabled'] ) ? 1 : 0 );
		foreach ( array( 'dpi_spot2_tab_label', 'dpi_spot2_badge', 'dpi_spot2_title', 'dpi_spot2_cta_label' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				set_theme_mod( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		if ( isset( $_POST['dpi_spot2_desc'] ) ) {
			set_theme_mod( 'dpi_spot2_desc', sanitize_textarea_field( wp_unslash( $_POST['dpi_spot2_desc'] ) ) );
		}
		if ( isset( $_POST['dpi_spot2_cta_url'] ) ) {
			set_theme_mod( 'dpi_spot2_cta_url', esc_url_raw( wp_unslash( $_POST['dpi_spot2_cta_url'] ) ) );
		}
	} elseif ( 'poll' === $section ) {
		if ( isset( $_POST['dpi_poll_question'] ) ) {
			set_theme_mod( 'dpi_poll_question', sanitize_textarea_field( wp_unslash( $_POST['dpi_poll_question'] ) ) );
		}
		for ( $i = 1; $i <= 4; $i++ ) {
			if ( isset( $_POST[ 'dpi_poll_opt_' . $i ] ) ) {
				set_theme_mod( 'dpi_poll_opt_' . $i, sanitize_text_field( wp_unslash( $_POST[ 'dpi_poll_opt_' . $i ] ) ) );
			}
			if ( isset( $_POST[ 'dpi_poll_votes_' . $i ] ) ) {
				set_theme_mod( 'dpi_poll_votes_' . $i, absint( $_POST[ 'dpi_poll_votes_' . $i ] ) );
			}
		}
	} elseif ( 'newsletter' === $section ) {
		if ( isset( $_POST['dpi_nl_heading'] ) ) {
			set_theme_mod( 'dpi_nl_heading', sanitize_text_field( wp_unslash( $_POST['dpi_nl_heading'] ) ) );
		}
		if ( isset( $_POST['dpi_nl_subtext'] ) ) {
			set_theme_mod( 'dpi_nl_subtext', sanitize_textarea_field( wp_unslash( $_POST['dpi_nl_subtext'] ) ) );
		}
		if ( function_exists( 'defencepostind_nl_get_settings' ) ) {
			$nl_existing = defencepostind_nl_get_settings();
			$provider    = isset( $_POST['dpi_nl_provider'] ) ? sanitize_key( wp_unslash( $_POST['dpi_nl_provider'] ) ) : 'none';
			$api_key     = $nl_existing['api_key'];
			if ( ! empty( $_POST['dpi_nl_clear_api_key'] ) ) {
				$api_key = '';
			} elseif ( isset( $_POST['dpi_nl_api_key'] ) && '' !== trim( (string) wp_unslash( $_POST['dpi_nl_api_key'] ) ) ) {
				$api_key = sanitize_text_field( wp_unslash( $_POST['dpi_nl_api_key'] ) );
			}
			$list_id = isset( $_POST['dpi_nl_list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_nl_list_id'] ) ) : $nl_existing['list_id'];

			update_option(
				'dpi_newsletter_settings',
				array(
					'send_welcome' => ! empty( $_POST['dpi_nl_send_welcome'] ) ? 1 : 0,
					'provider'     => in_array( $provider, array( 'none', 'brevo', 'mailerlite' ), true ) ? $provider : 'none',
					'api_key'      => $api_key,
					'list_id'      => $list_id,
				),
				false
			);
		}
	} elseif ( 'social' === $section ) {
		foreach ( array( 'twitter', 'youtube', 'facebook', 'instagram' ) as $net ) {
			if ( isset( $_POST[ 'dpi_social_' . $net ] ) ) {
				set_theme_mod( 'dpi_social_' . $net, esc_url_raw( trim( (string) wp_unslash( $_POST[ 'dpi_social_' . $net ] ) ) ) );
			}
		}
		if ( function_exists( 'defencepostind_social_get_api_settings' ) ) {
			$api = defencepostind_social_get_api_settings();

			if ( ! empty( $_POST['dpi_social_clear_yt_key'] ) ) {
				$api['youtube_api_key'] = '';
			} elseif ( isset( $_POST['dpi_social_yt_key'] ) && '' !== trim( (string) wp_unslash( $_POST['dpi_social_yt_key'] ) ) ) {
				$api['youtube_api_key'] = sanitize_text_field( wp_unslash( $_POST['dpi_social_yt_key'] ) );
			}

			if ( ! empty( $_POST['dpi_social_clear_meta_token'] ) ) {
				$api['meta_access_token'] = '';
			} elseif ( isset( $_POST['dpi_social_meta_token'] ) && '' !== trim( (string) wp_unslash( $_POST['dpi_social_meta_token'] ) ) ) {
				$api['meta_access_token'] = sanitize_text_field( wp_unslash( $_POST['dpi_social_meta_token'] ) );
			}

			if ( isset( $_POST['dpi_social_ig_id'] ) ) {
				$api['ig_business_id'] = sanitize_text_field( wp_unslash( $_POST['dpi_social_ig_id'] ) );
			}

			update_option( 'dpi_social_api_settings', $api, false );
			defencepostind_social_clear_counts_cache();
			defencepostind_social_get_live_counts( true );
		}
	} elseif ( 'support' === $section ) {
		set_theme_mod( 'dpi_support_enabled', ! empty( $_POST['dpi_support_enabled'] ) ? 1 : 0 );
		if ( isset( $_POST['dpi_support_url'] ) ) {
			set_theme_mod( 'dpi_support_url', esc_url_raw( trim( (string) wp_unslash( $_POST['dpi_support_url'] ) ) ) );
		}
		if ( isset( $_POST['dpi_support_label'] ) ) {
			$lbl = sanitize_text_field( wp_unslash( $_POST['dpi_support_label'] ) );
			set_theme_mod( 'dpi_support_label', '' !== $lbl ? mb_substr( $lbl, 0, 24 ) : 'Support' );
		}
	} elseif ( 'weapon_tags' === $section ) {
		$raw_mode      = isset( $_POST['dpi_wtag_mode'] ) ? sanitize_key( wp_unslash( $_POST['dpi_wtag_mode'] ) ) : 'trending';
		$mode          = in_array( $raw_mode, array( 'trending', 'auto', 'curated' ), true ) ? $raw_mode : 'trending';
		$limit         = isset( $_POST['dpi_wtag_limit'] ) ? max( 4, min( 30, absint( $_POST['dpi_wtag_limit'] ) ) ) : 14;
		$auto_pub      = ! empty( $_POST['dpi_wtag_auto_pub'] ) ? 1 : 0;
		$raw           = isset( $_POST['dpi_wtag_curated'] ) ? (string) wp_unslash( $_POST['dpi_wtag_curated'] ) : '';
		$parts         = preg_split( '/[\r\n,]+/', $raw );
		$clean         = array();
		if ( is_array( $parts ) ) {
			foreach ( $parts as $p ) {
				$tname = trim( ltrim( sanitize_text_field( $p ), '#' ) );
				if ( '' !== $tname && ! in_array( $tname, $clean, true ) ) {
					$clean[] = $tname;
				}
			}
		}
		update_option(
			'dpi_weapon_tags_settings',
			array(
				'mode'                => $mode,
				'limit'               => $limit,
				'curated'             => $clean,
				'auto_tag_on_publish' => $auto_pub,
			),
			false
		);
	}

	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=saved&dpi_tab=' . $section ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_controls_save', 'defencepostind_handle_dashboard_controls_save' );

/**
 * Handle inline Add / Rename / Delete WordPress Post Tags from the Dashboard.
 */
function defencepostind_handle_dashboard_tag_action() {
	if ( ! current_user_can( 'manage_categories' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_tag_action' );

	$op  = isset( $_POST['dpi_tag_op'] ) ? sanitize_key( wp_unslash( $_POST['dpi_tag_op'] ) ) : '';
	$msg = 'tag_error';

	if ( 'create' === $op ) {
		$name = isset( $_POST['dpi_tag_name'] ) ? trim( ltrim( sanitize_text_field( wp_unslash( $_POST['dpi_tag_name'] ) ), '#' ) ) : '';
		if ( '' !== $name ) {
			$res = wp_insert_term( $name, 'post_tag' );
			if ( ! is_wp_error( $res ) ) {
				$msg = 'tag_created';
			} elseif ( 'term_exists' === $res->get_error_code() ) {
				$msg = 'tag_exists';
			}
		}
	} elseif ( 'rename' === $op ) {
		$term_id = isset( $_POST['dpi_tag_id'] ) ? absint( $_POST['dpi_tag_id'] ) : 0;
		$name    = isset( $_POST['dpi_tag_name'] ) ? trim( ltrim( sanitize_text_field( wp_unslash( $_POST['dpi_tag_name'] ) ), '#' ) ) : '';
		if ( $term_id > 0 && '' !== $name ) {
			$res = wp_update_term(
				$term_id,
				'post_tag',
				array(
					'name' => $name,
					'slug' => sanitize_title( $name ),
				)
			);
			if ( ! is_wp_error( $res ) ) {
				$msg = 'tag_renamed';
			}
		}
	} elseif ( 'delete' === $op ) {
		$term_id = isset( $_POST['dpi_tag_id'] ) ? absint( $_POST['dpi_tag_id'] ) : 0;
		if ( $term_id > 0 ) {
			$res = wp_delete_term( $term_id, 'post_tag' );
			if ( true === $res ) {
				$msg = 'tag_deleted';
			}
		}
	} elseif ( 'auto_tag_all' === $op && function_exists( 'defencepostind_auto_tag_post' ) ) {
		$pub_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
			)
		);
		$tagged_posts = 0;
		$total_tags   = 0;
		foreach ( $pub_posts as $pid ) {
			$added = defencepostind_auto_tag_post( $pid );
			if ( ! empty( $added ) ) {
				++$tagged_posts;
				$total_tags += count( $added );
			}
		}
		do_action( 'litespeed_purge_all' );
		wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=tags_autogen&dpi_tp=' . $tagged_posts . '&dpi_tc=' . $total_tags . '&dpi_tab=weapon_tags' ) );
		exit;
	}

	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=' . $msg . '&dpi_tab=weapon_tags' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_tag_action', 'defencepostind_handle_dashboard_tag_action' );

/**
 * Handle 1-click Quick Draft creation.
 */
function defencepostind_handle_dashboard_quick_draft() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_quick_draft' );

	$title   = isset( $_POST['dpi_draft_title'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_draft_title'] ) ) : '';
	$content = isset( $_POST['dpi_draft_content'] ) ? wp_kses_post( wp_unslash( $_POST['dpi_draft_content'] ) ) : '';
	$cat_id  = isset( $_POST['dpi_draft_cat'] ) ? absint( $_POST['dpi_draft_cat'] ) : 0;

	if ( '' !== $title ) {
		$post_id = wp_insert_post(
			array(
				'post_title'    => $title,
				'post_content'  => $content,
				'post_status'   => 'draft',
				'post_type'     => 'post',
				'post_category' => $cat_id ? array( $cat_id ) : array(),
			)
		);
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=draft_created&dpi_draft_id=' . (int) $post_id ) );
			exit;
		}
	}
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=draft_empty' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_quick_draft', 'defencepostind_handle_dashboard_quick_draft' );

/**
 * Handle inline Comments Moderation actions (Approve, Unapprove, Spam, Trash, Quick Reply, Post Lock).
 */
function defencepostind_handle_dashboard_comment_action() {
	if ( ! current_user_can( 'moderate_comments' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_comment_action' );

	$op         = isset( $_REQUEST['cmt_op'] ) ? sanitize_key( wp_unslash( $_REQUEST['cmt_op'] ) ) : '';
	$comment_id = isset( $_REQUEST['comment_id'] ) ? absint( $_REQUEST['comment_id'] ) : 0;
	$msg        = 'cmt_updated';

	if ( $comment_id > 0 ) {
		if ( 'approve' === $op ) {
			wp_set_comment_status( $comment_id, 'approve' );
		} elseif ( 'unapprove' === $op ) {
			wp_set_comment_status( $comment_id, 'hold' );
		} elseif ( 'spam' === $op ) {
			wp_spam_comment( $comment_id );
		} elseif ( 'trash' === $op ) {
			wp_trash_comment( $comment_id );
		} elseif ( 'reply' === $op ) {
			$reply_text = isset( $_POST['dpi_reply_text'] ) ? trim( wp_kses_post( wp_unslash( $_POST['dpi_reply_text'] ) ) ) : '';
			$parent     = get_comment( $comment_id );
			if ( $parent && '' !== $reply_text ) {
				$user = wp_get_current_user();
				if ( '0' === (string) $parent->comment_approved ) {
					wp_set_comment_status( $comment_id, 'approve' );
				}
				wp_insert_comment(
					array(
						'comment_post_ID'      => (int) $parent->comment_post_ID,
						'comment_parent'       => $comment_id,
						'comment_content'      => $reply_text,
						'user_id'              => (int) $user->ID,
						'comment_author'       => $user->display_name,
						'comment_author_email' => $user->user_email,
						'comment_approved'     => 1,
					)
				);
				$msg = 'cmt_replied';
			}
		}
	} elseif ( 'toggle_post_comments' === $op && current_user_can( 'edit_others_posts' ) ) {
		$post_id = isset( $_POST['dpi_lock_post_id'] ) ? absint( $_POST['dpi_lock_post_id'] ) : 0;
		$target  = isset( $_POST['dpi_lock_status'] ) && 'closed' === sanitize_key( wp_unslash( $_POST['dpi_lock_status'] ) ) ? 'closed' : 'open';
		if ( $post_id > 0 && 'post' === get_post_type( $post_id ) ) {
			wp_update_post(
				array(
					'ID'             => $post_id,
					'comment_status' => $target,
				)
			);
			$msg = 'closed' === $target ? 'cmt_post_closed' : 'cmt_post_opened';
		}
	}

	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=' . $msg ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_comment_action', 'defencepostind_handle_dashboard_comment_action' );

/**
 * Handle Hands-Free Comment Autopilot settings save from Dashboard.
 */
function defencepostind_handle_dashboard_comment_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_comment_settings' );

	update_option( 'comment_registration', ! empty( $_POST['dpi_cmt_require_login'] ) ? 1 : 0 );
	update_option( 'comment_moderation', ! empty( $_POST['dpi_cmt_manual_hold'] ) ? 1 : 0 );
	update_option( 'comment_previously_approved', ! empty( $_POST['dpi_cmt_prev_approved'] ) ? 1 : 0 );

	$max_links = isset( $_POST['dpi_cmt_max_links'] ) ? max( 0, min( 10, absint( $_POST['dpi_cmt_max_links'] ) ) ) : 1;
	update_option( 'comment_max_links', $max_links );

	$close_days = isset( $_POST['dpi_cmt_close_days'] ) ? max( 0, min( 365, absint( $_POST['dpi_cmt_close_days'] ) ) ) : 30;
	update_option( 'close_comments_for_old_posts', $close_days > 0 ? 1 : 0 );
	if ( $close_days > 0 ) {
		update_option( 'close_comments_days_old', $close_days );
	}

	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=cmt_settings_saved' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_comment_settings', 'defencepostind_handle_dashboard_comment_settings' );

/**
 * Handle 1-click Cache Purge & Flush Permalinks.
 */
function defencepostind_handle_dashboard_system_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_sys_action' );

	$act = isset( $_GET['sys_act'] ) ? sanitize_key( wp_unslash( $_GET['sys_act'] ) ) : 'purge_all';
	if ( 'purge_all' === $act ) {
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		$msg = 'cache_purged';
	} elseif ( 'purge_object' === $act ) {
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		do_action( 'litespeed_purge_all_object' );
		$msg = 'obj_purged';
	} elseif ( 'flush_rewrites' === $act ) {
		flush_rewrite_rules();
		$msg = 'rewrites_flushed';
	} else {
		$msg = 'cache_purged';
	}

	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=' . $msg ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_sys_action', 'defencepostind_handle_dashboard_system_action' );

/**
 * I30b: Handle 1-click safe Database Cleanup (revisions, auto-drafts/trash, spam comments, expired transients).
 */
function defencepostind_handle_dashboard_db_cleanup() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_db_cleanup' );

	global $wpdb;
	$scope   = isset( $_GET['scope'] ) ? sanitize_key( wp_unslash( $_GET['scope'] ) ) : 'all';
	$cleaned = 0;

	if ( 'all' === $scope || 'revisions' === $scope ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rev_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision'" );
		foreach ( (array) $rev_ids as $rid ) {
			if ( wp_delete_post_revision( (int) $rid ) ) {
				++$cleaned;
			}
		}
	}

	if ( 'all' === $scope || 'drafts_trash' === $scope ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$trash_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('auto-draft', 'trash')" );
		foreach ( (array) $trash_ids as $tid ) {
			if ( wp_delete_post( (int) $tid, true ) ) {
				++$cleaned;
			}
		}
	}

	if ( 'all' === $scope || 'comments' === $scope ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$cmt_ids = $wpdb->get_col( "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved IN ('spam', 'trash')" );
		foreach ( (array) $cmt_ids as $cid ) {
			if ( wp_delete_comment( (int) $cid, true ) ) {
				++$cleaned;
			}
		}
	}

	if ( 'all' === $scope || 'transients' === $scope ) {
		$before_tr = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
				'_transient_timeout_%',
				time()
			)
		);
		delete_expired_transients( true );
		$cleaned += $before_tr;
	}

	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=db_cleaned&dpi_cleaned=' . $cleaned . '&dpi_plugin_open=mail' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_db_cleanup', 'defencepostind_handle_dashboard_db_cleanup' );

/**
 * I30c: Handle Tactical Maintenance Mode toggle & message save from Dashboard.
 */
function defencepostind_handle_dashboard_maintenance() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_maintenance' );

	if ( isset( $_GET['quick_off'] ) && '1' === $_GET['quick_off'] ) {
		update_option( 'dpi_maintenance_mode', '0', false );
		do_action( 'litespeed_purge_all' );
		wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=maint_off' ) );
		exit;
	}

	$enabled  = ! empty( $_POST['dpi_maint_enabled'] ) ? '1' : '0';
	$headline = isset( $_POST['dpi_maint_headline'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_maint_headline'] ) ) : '';
	$message  = isset( $_POST['dpi_maint_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dpi_maint_message'] ) ) : '';
	$eta      = isset( $_POST['dpi_maint_eta'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_maint_eta'] ) ) : '';

	update_option( 'dpi_maintenance_mode', $enabled, false );
	update_option( 'dpi_maintenance_headline', $headline, false );
	update_option( 'dpi_maintenance_message', $message, false );
	update_option( 'dpi_maintenance_eta', $eta, false );

	do_action( 'litespeed_purge_all' );
	$msg = '1' === $enabled ? 'maint_on' : 'maint_off';
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=' . $msg . '&dpi_plugin_open=mail' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_maintenance', 'defencepostind_handle_dashboard_maintenance' );

/**
 * I30c: Show a red Admin Bar badge whenever Tactical Maintenance Mode is ON.
 */
function defencepostind_maintenance_admin_bar_badge( $wp_admin_bar ) {
	if ( '1' !== get_option( 'dpi_maintenance_mode', '0' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$wp_admin_bar->add_node(
		array(
			'id'    => 'dpi-maint-indicator',
			'title' => '<span style="background:#dc2626;color:#fff;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;">&#9888; Maintenance ON</span>',
			'href'  => admin_url( 'index.php?dpi_plugin_open=mail' ),
		)
	);
}
add_action( 'admin_bar_menu', 'defencepostind_maintenance_admin_bar_badge', 999 );

/**
 * I30c: Serve SEO-safe HTTP 503 branded Tactical Maintenance page to public visitors when enabled.
 * Logged-in Admins/Editors (`edit_posts`), wp-login, wp-admin, cron, AJAX & REST are NEVER blocked.
 */
function defencepostind_maybe_render_maintenance_screen() {
	if ( '1' !== get_option( 'dpi_maintenance_mode', '0' ) ) {
		return;
	}
	if ( is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		return;
	}
	$req = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	if ( false !== strpos( $req, 'wp-login.php' ) ) {
		return;
	}

	$headline = trim( (string) get_option( 'dpi_maintenance_headline', '' ) );
	if ( '' === $headline ) {
		$headline = __( 'Scheduled Systems Upgrade in Progress', 'defencepostind' );
	}
	$message = trim( (string) get_option( 'dpi_maintenance_message', '' ) );
	if ( '' === $message ) {
		$message = __( 'DefencePostInd is performing a scheduled infrastructure upgrade. Live defence intelligence dispatches and quizzes will resume shortly.', 'defencepostind' );
	}
	$eta     = trim( (string) get_option( 'dpi_maintenance_eta', '' ) );
	$dpi_uri = get_template_directory_uri();

	status_header( 503 );
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'Retry-After: 1800' );
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( get_bloginfo( 'name' ) . ' — Maintenance' ); ?></title>
	<style>
		*{box-sizing:border-box}
		body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(circle at top,#172033 0%,#090d16 68%);color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
		.card{width:100%;max-width:520px;background:rgba(15,23,42,.88);border:1px solid rgba(148,163,184,.2);border-radius:20px;padding:36px 28px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.5)}
		.logo{height:44px;width:auto;margin:0 auto 18px;display:block}
		.pill{display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:999px;background:rgba(234,88,12,.16);border:1px solid rgba(234,88,12,.45);color:#fb923c;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;margin-bottom:16px}
		.dot{width:7px;height:7px;border-radius:999px;background:#f97316;box-shadow:0 0 10px #f97316}
		h1{margin:0 0 12px;font-size:24px;line-height:1.25;font-weight:800;color:#ffffff}
		p{margin:0 0 18px;font-size:14.5px;line-height:1.65;color:#cbd5e1}
		.eta{display:inline-block;padding:8px 14px;border-radius:10px;background:rgba(30,41,59,.9);border:1px solid rgba(148,163,184,.22);color:#e2e8f0;font-size:12.5px;font-weight:700;margin-bottom:18px}
		.foot{margin-top:14px;padding-top:14px;border-top:1px solid rgba(148,163,184,.14);font-size:11.5px;color:#64748b}
		.foot a{color:#94a3b8;text-decoration:none}
		.foot a:hover{color:#fb923c}
	</style>
</head>
<body>
	<main class="card">
		<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-full.svg' ); ?>" alt="DEFENCEPOSTIND" class="logo">
		<div class="pill"><span class="dot"></span><span><?php esc_html_e( 'Tactical Maintenance', 'defencepostind' ); ?></span></div>
		<h1><?php echo esc_html( $headline ); ?></h1>
		<p><?php echo nl2br( esc_html( $message ) ); ?></p>
		<?php if ( '' !== $eta ) : ?>
			<div class="eta">&#128337; <?php echo esc_html( $eta ); ?></div>
		<?php endif; ?>
		<div class="foot">
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <strong style="color:#ffffff;">DEFENCE</strong><strong style="color:#f97316;">POSTIND</strong> <strong style="color:#ffffff;">(D</strong><strong style="color:#f97316;">PI</strong><strong style="color:#ffffff;">)</strong>. <?php esc_html_e( 'All rights reserved.', 'defencepostind' ); ?>
		</div>
	</main>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'defencepostind_maybe_render_maintenance_screen', 1 );

/**
 * Handle 1-click Plugin Activate / Deactivate right from the Dashboard Plugin Command Center.
 */
function defencepostind_handle_dashboard_plugin_toggle() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_plugin_toggle' );

	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$plugin_file = isset( $_GET['plugin'] ) ? sanitize_text_field( wp_unslash( $_GET['plugin'] ) ) : '';
	$mode        = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '';
	$all_plugins = get_plugins();

	if ( '' !== $plugin_file && isset( $all_plugins[ $plugin_file ] ) ) {
		if ( 'activate' === $mode && ! is_plugin_active( $plugin_file ) ) {
			activate_plugin( $plugin_file );
			do_action( 'litespeed_purge_all' );
			wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=plugin_activated&dpi_plugin_open=all' ) );
			exit;
		} elseif ( 'deactivate' === $mode && is_plugin_active( $plugin_file ) ) {
			deactivate_plugins( $plugin_file );
			do_action( 'litespeed_purge_all' );
			wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=plugin_deactivated&dpi_plugin_open=all' ) );
			exit;
		}
	}

	wp_safe_redirect( admin_url( 'index.php' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_plugin_toggle', 'defencepostind_handle_dashboard_plugin_toggle' );

/**
 * Inspect installed plugins & plugin-specific live telemetry (never exposes secrets/keys).
 */
function defencepostind_get_plugins_command_data() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$installed = get_plugins();
	$updates   = get_site_transient( 'update_plugins' );
	$update_rs = ( is_object( $updates ) && ! empty( $updates->response ) ) ? $updates->response : array();

	$list         = array();
	$active_count = 0;
	$update_count = 0;

	foreach ( $installed as $file => $meta ) {
		$active  = is_plugin_active( $file );
		$new_ver = isset( $update_rs[ $file ]->new_version ) ? (string) $update_rs[ $file ]->new_version : '';
		if ( $active ) {
			$active_count++;
		}
		if ( '' !== $new_ver ) {
			$update_count++;
		}
		$list[] = array(
			'file'       => $file,
			'slug'       => dirname( $file ),
			'name'       => $meta['Name'],
			'version'    => $meta['Version'],
			'active'     => $active,
			'newVersion' => $new_ver,
			'desc'       => wp_trim_words( wp_strip_all_tags( $meta['Description'] ), 14 ),
		);
	}

	// Count widgets in key theme ad slots & sidebars.
	$sidebars_widgets = wp_get_sidebars_widgets();
	$count_widgets    = function ( $id ) use ( $sidebars_widgets ) {
		return isset( $sidebars_widgets[ $id ] ) && is_array( $sidebars_widgets[ $id ] ) ? count( $sidebars_widgets[ $id ] ) : 0;
	};

	// WP Mail SMTP non-secret config summary.
	$wpms_opt    = get_option( 'wp_mail_smtp', array() );
	$wpms_mailer = isset( $wpms_opt['mail']['mailer'] ) ? (string) $wpms_opt['mail']['mailer'] : 'default';
	$wpms_from   = isset( $wpms_opt['mail']['from_email'] ) ? (string) $wpms_opt['mail']['from_email'] : get_option( 'admin_email' );

	// UpdraftPlus last backup timestamp if stored.
	$updraft_hist = get_option( 'updraft_backup_history', array() );
	$last_backup  = 'None recorded yet';
	if ( is_array( $updraft_hist ) && ! empty( $updraft_hist ) ) {
		$keys = array_keys( $updraft_hist );
		rsort( $keys );
		if ( ! empty( $keys[0] ) && is_numeric( $keys[0] ) ) {
			$last_backup = wp_date( 'M j, Y g:i A', (int) $keys[0] );
		}
	}

	// Rank Math SEO coverage check (published posts with focus keyword).
	global $wpdb;
	$rm_with_kw = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'post' AND p.post_status = 'publish'
		 AND pm.meta_key = 'rank_math_focus_keyword' AND pm.meta_value != ''"
	);

	// Database size in MB.
	$db_size_mb = (float) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) FROM information_schema.TABLES WHERE table_schema = %s',
			DB_NAME
		)
	);

	return array(
		'allPlugins'   => $list,
		'totalCount'   => count( $list ),
		'activeCount'  => $active_count,
		'updateCount'  => $update_count,
		'blogPublic'   => '1' === (string) get_option( 'blog_public', '1' ),
		'objCache'     => file_exists( WP_CONTENT_DIR . '/object-cache.php' ),
		'wpmsMailer'   => strtoupper( $wpms_mailer ),
		'wpmsFrom'     => $wpms_from,
		'lastBackup'   => $last_backup,
		'rmWithKw'     => $rm_with_kw,
		'dbSizeMb'     => $db_size_mb,
		'memLimit'     => ini_get( 'memory_limit' ),
		'uploadLimit'  => size_format( wp_max_upload_size() ),
		'adSlots'      => array(
			'header'    => $count_widgets( 'header-ad-slot' ),
			'sidebar'   => $count_widgets( 'primary-sidebar' ),
			'quizLeft'  => $count_widgets( 'quiz-left-ad' ),
			'quizRight' => $count_widgets( 'quiz-right-ad' ),
		),
	);
}

/**
 * Gather all live Command Dashboard telemetry & control data.
 */
function defencepostind_get_dashboard_telemetry() {
	global $wpdb;

	$post_counts    = wp_count_posts( 'post' );
	$page_counts    = wp_count_posts( 'page' );
	$quiz_counts    = wp_count_posts( 'dpi_quiz' );
	$comment_counts = wp_count_comments();
	$media_counts   = wp_count_posts( 'attachment' );
	$update_data    = wp_get_update_data();

	$all_quizzes   = get_posts(
		array(
			'post_type'      => 'dpi_quiz',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$live_now      = 0;
	$live_upcoming = 0;
	$quiz_rows     = array();

	$t_attempts     = $wpdb->prefix . 'dpi_quiz_attempts';
	$has_att_table  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_attempts ) ) === $t_attempts;
	$total_attempts = 0;
	$recent_scores  = array();
	$attempts_by_q  = array();

	if ( $has_att_table ) {
		$total_attempts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_attempts}" );
		$grouped        = $wpdb->get_results( "SELECT quiz_id, COUNT(*) AS cnt FROM {$t_attempts} GROUP BY quiz_id", ARRAY_A );
		foreach ( (array) $grouped as $g ) {
			$attempts_by_q[ (int) $g['quiz_id'] ] = (int) $g['cnt'];
		}
		$recent_scores = $wpdb->get_results(
			"SELECT id, quiz_id, player_name, player_city, score, total, percent, elapsed_sec, created_at
			 FROM {$t_attempts}
			 ORDER BY id DESC
			 LIMIT 6",
			ARRAY_A
		);
	}

	foreach ( $all_quizzes as $q ) {
		$sched = function_exists( 'defencepostind_get_live_schedule_info' )
			? defencepostind_get_live_schedule_info( $q->ID )
			: array( 'isLiveEvent' => false, 'liveStatus' => 'none' );
		if ( 'publish' === $q->post_status && 'live' === $sched['liveStatus'] ) {
			$live_now++;
		} elseif ( 'publish' === $q->post_status && 'upcoming' === $sched['liveStatus'] ) {
			$live_upcoming++;
		}
		$qs = get_post_meta( $q->ID, '_dpi_quiz_questions', true );
		$quiz_rows[] = array(
			'id'         => (int) $q->ID,
			'title'      => $q->post_title,
			'status'     => $q->post_status,
			'liveStatus' => $sched['liveStatus'],
			'qCount'     => is_array( $qs ) ? count( $qs ) : 0,
			'attempts'   => isset( $attempts_by_q[ (int) $q->ID ] ) ? $attempts_by_q[ (int) $q->ID ] : 0,
		);
	}

	$recent_posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'future', 'pending' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$desks      = function_exists( 'defencepostind_default_desks' ) ? defencepostind_default_desks() : array();
	$desk_stats = array();
	foreach ( $desks as $slug => $meta ) {
		$term = get_category_by_slug( $slug );
		$desk_stats[] = array(
			'slug'  => $slug,
			'label' => $meta['short'],
			'id'    => $term ? (int) $term->term_id : 0,
			'count' => $term ? (int) $term->count : 0,
		);
	}

	// Include Uncategorized so uncategorized posts are visible & clickable right from the Desk bar.
	$uncat_id   = (int) get_option( 'default_category', 1 );
	$uncat_term = $uncat_id > 0 ? get_category( $uncat_id ) : get_category_by_slug( 'uncategorized' );
	if ( $uncat_term && ! is_wp_error( $uncat_term ) ) {
		$desk_stats[] = array(
			'slug'  => $uncat_term->slug,
			'label' => $uncat_term->name,
			'id'    => (int) $uncat_term->term_id,
			'count' => (int) $uncat_term->count,
		);
	}

	return array(
		'postsPublished' => isset( $post_counts->publish ) ? (int) $post_counts->publish : 0,
		'postsDraft'     => ( isset( $post_counts->draft ) ? (int) $post_counts->draft : 0 ) + ( isset( $post_counts->future ) ? (int) $post_counts->future : 0 ),
		'pagesPublished' => isset( $page_counts->publish ) ? (int) $page_counts->publish : 0,
		'mediaTotal'     => isset( $media_counts->inherit ) ? (int) $media_counts->inherit : 0,
		'quizzesTotal'   => isset( $quiz_counts->publish ) ? (int) $quiz_counts->publish : 0,
		'quizzesLive'    => $live_now,
		'quizzesUp'      => $live_upcoming,
		'totalAttempts'  => $total_attempts,
		'commentsMod'    => isset( $comment_counts->moderated ) ? (int) $comment_counts->moderated : 0,
		'commentsTotal'  => isset( $comment_counts->approved ) ? (int) $comment_counts->approved : 0,
		'updatesTotal'   => isset( $update_data['counts']['total'] ) ? (int) $update_data['counts']['total'] : 0,
		'recentPosts'    => $recent_posts,
		'quizRows'       => array_slice( $quiz_rows, 0, 6 ),
		'recentScores'   => $recent_scores,
		'deskStats'      => $desk_stats,
		'plugins'        => defencepostind_get_plugins_command_data(),
	);
}

/**
 * Render the DefencePostInd Tactical Command Center at the top of wp-admin/index.php.
 */
function defencepostind_render_command_dashboard() {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$data         = defencepostind_get_dashboard_telemetry();
	$pl           = $data['plugins'];
	$dpi_uri      = get_template_directory_uri();
	$can_manage   = current_user_can( 'manage_options' );
	$can_plugins  = current_user_can( 'activate_plugins' );
	$quizzes_page = get_page_by_path( 'quizzes' );
	$quizzes_url  = $quizzes_page ? get_permalink( $quizzes_page ) : home_url( '/quizzes/' );
	$active_tab   = isset( $_GET['dpi_tab'] ) ? sanitize_key( wp_unslash( $_GET['dpi_tab'] ) ) : '';
	$open_plugin  = isset( $_GET['dpi_plugin_open'] ) ? sanitize_key( wp_unslash( $_GET['dpi_plugin_open'] ) ) : 'litespeed';

	$purge_all_url  = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_dashboard_sys_action&sys_act=purge_all' ), 'dpi_dashboard_sys_action' );
	$purge_obj_url  = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_dashboard_sys_action&sys_act=purge_object' ), 'dpi_dashboard_sys_action' );
	$flush_perm_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_dashboard_sys_action&sys_act=flush_rewrites' ), 'dpi_dashboard_sys_action' );

	$msg_key = isset( $_GET['dpi_dash_msg'] ) ? sanitize_key( wp_unslash( $_GET['dpi_dash_msg'] ) ) : '';
	$notice  = '';
	if ( 'saved' === $msg_key ) {
		$notice = __( 'Live site controls updated & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'cache_purged' === $msg_key ) {
		$notice = __( 'LiteSpeed & WordPress caches purged successfully.', 'defencepostind' );
	} elseif ( 'obj_purged' === $msg_key ) {
		$notice = __( 'Object cache flushed successfully.', 'defencepostind' );
	} elseif ( 'rewrites_flushed' === $msg_key ) {
		$notice = __( 'WordPress permalinks & rewrite rules flushed.', 'defencepostind' );
	} elseif ( 'plugin_activated' === $msg_key ) {
		$notice = __( 'Plugin activated & cache purged.', 'defencepostind' );
	} elseif ( 'plugin_deactivated' === $msg_key ) {
		$notice = __( 'Plugin deactivated & cache purged.', 'defencepostind' );
	} elseif ( 'stocks_refreshed' === $msg_key ) {
		$notice = __( 'Defense Stocks cache cleared & live quotes refreshed successfully.', 'defencepostind' );
	} elseif ( 'social_refreshed' === $msg_key ) {
		$notice = __( 'Social channel live follower counts synced successfully.', 'defencepostind' );
	} elseif ( 'poll_switched' === $msg_key ) {
		$notice = __( 'Active live sidebar poll updated & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'cmt_updated' === $msg_key ) {
		$notice = __( 'Comment status updated & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'cmt_replied' === $msg_key ) {
		$notice = __( 'Official admin reply posted & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'cmt_post_closed' === $msg_key ) {
		$notice = __( 'Comments locked (closed) for the selected article.', 'defencepostind' );
	} elseif ( 'cmt_post_opened' === $msg_key ) {
		$notice = __( 'Comments re-opened for the selected article.', 'defencepostind' );
	} elseif ( 'cmt_settings_saved' === $msg_key ) {
		$notice = __( 'Comment Autopilot & Login settings saved & cache purged.', 'defencepostind' );
	} elseif ( 'db_cleaned' === $msg_key ) {
		$cl_cnt = isset( $_GET['dpi_cleaned'] ) ? absint( $_GET['dpi_cleaned'] ) : 0;
		$notice = sprintf(
			/* translators: %d: number of database items cleaned */
			__( 'Database cleanup complete — removed %d unneeded item(s) & purged cache.', 'defencepostind' ),
			$cl_cnt
		);
	} elseif ( 'maint_on' === $msg_key ) {
		$notice = __( 'Tactical Maintenance Mode ENABLED — visitors see the maintenance screen while you can browse & edit normally.', 'defencepostind' );
	} elseif ( 'maint_off' === $msg_key ) {
		$notice = __( 'Tactical Maintenance Mode DISABLED — public site is live & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'ads_saved' === $msg_key ) {
		$notice = __( 'Ads & Placeholder settings updated & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'contact_cleared' === $msg_key ) {
		$notice = __( 'Contact Inquiries log cleared.', 'defencepostind' );
	} elseif ( 'contact_replied' === $msg_key ) {
		$notice = __( 'Reply sent via WP Mail SMTP & saved under Contact Inquiries!', 'defencepostind' );
	} elseif ( 'contact_replied_nosmtp' === $msg_key ) {
		$notice = __( 'Reply saved in Dashboard, but WP Mail SMTP is still set to default PHP mail — configure SMTP so emails deliver to Gmail.', 'defencepostind' );
	} elseif ( 'contact_reply_err' === $msg_key ) {
		$notice = __( 'Could not send reply — please enter a non-empty message for a valid inquiry.', 'defencepostind' );
	} elseif ( 'tag_created' === $msg_key ) {
		$notice = __( 'Weapon System tag created & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'tag_exists' === $msg_key ) {
		$notice = __( 'That tag already exists in WordPress Post Tags.', 'defencepostind' );
	} elseif ( 'tag_renamed' === $msg_key ) {
		$notice = __( 'Weapon System tag renamed & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'tag_deleted' === $msg_key ) {
		$notice = __( 'Weapon System tag deleted & LiteSpeed Cache purged.', 'defencepostind' );
	} elseif ( 'tag_error' === $msg_key ) {
		$notice = __( 'Could not update tag — please enter a valid tag name.', 'defencepostind' );
	} elseif ( 'tags_autogen' === $msg_key ) {
		$tp     = isset( $_GET['dpi_tp'] ) ? absint( $_GET['dpi_tp'] ) : 0;
		$tc     = isset( $_GET['dpi_tc'] ) ? absint( $_GET['dpi_tc'] ) : 0;
		$notice = sprintf(
			/* translators: 1: posts tagged, 2: total tag links */
			__( 'Auto-tagged %1$d published article(s) with %2$d detected weapon system tag(s) & purged cache!', 'defencepostind' ),
			$tp,
			$tc
		);
	} elseif ( 'draft_created' === $msg_key ) {
		$did    = isset( $_GET['dpi_draft_id'] ) ? absint( $_GET['dpi_draft_id'] ) : 0;
		$notice = __( 'Quick Draft saved!', 'defencepostind' ) . ( $did ? ' <a href="' . esc_url( get_edit_post_link( $did ) ) . '">' . esc_html__( 'Open in Editor →', 'defencepostind' ) . '</a>' : '' );
	}

	// Current Theme Mod values for all 4 control tabs.
	$defcon_label = get_theme_mod( 'dpi_defcon_label', 'DEFCON: NORMAL' );
	$hero_badge   = get_theme_mod( 'dpi_hero_badge', 'Featured Strategic Report' );
	$hero_sub     = get_theme_mod( 'dpi_hero_author_subtitle', 'DefencePostInd Editorial Desk' );
	$comm_badge   = get_theme_mod( 'dpi_community_badge', '500K+ READERS' );
	$hero_count   = (int) get_theme_mod( 'dpi_hero_count', 4 );
	$top_count    = (int) get_theme_mod( 'dpi_top_dossiers_count', 5 );
	$ad_cta_url   = get_theme_mod( 'dpi_ad_cta_url', '' );

	$default_stocks = "HAL (NSE) | ₹4,820.50 | +2.85%\nBEL (NSE) | ₹318.40 | +1.92%\nMAZDOCK | ₹5,145.00 | +3.40%\nBDL (NSE) | ₹1,495.20 | +2.10%\nLMT (US) | $586.40 | +0.88%";
	$stocks_lines   = get_theme_mod( 'dpi_stocks_lines', $default_stocks );
	$stocks_cfg     = function_exists( 'defencepostind_stocks_get_settings' ) ? defencepostind_stocks_get_settings() : array( 'mode' => 'manual', 'provider' => 'yahoo', 'api_key' => '', 'sort_by' => 'top_gainers', 'cache_minutes' => 15, 'show_switcher' => 1, 'default_region' => 'IN', 'watchlists' => array() );
	$stocks_regions = function_exists( 'defencepostind_stocks_regions_meta' ) ? defencepostind_stocks_regions_meta() : array();
	$preview_reg    = isset( $_GET['dpi_stocks_preview'] ) ? strtoupper( sanitize_key( wp_unslash( $_GET['dpi_stocks_preview'] ) ) ) : $stocks_cfg['default_region'];
	if ( ! isset( $stocks_regions[ $preview_reg ] ) ) {
		$preview_reg = 'IN';
	}
	$stocks_cached_preview = function_exists( 'defencepostind_stocks_get_quotes' )
		? defencepostind_stocks_get_quotes( $preview_reg, false )
		: null;
	$stocks_refresh_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_stocks_refresh&region=' . $preview_reg ), 'dpi_stocks_refresh' );
	$expo_on        = 1 === (int) get_theme_mod( 'dpi_expo_enabled', 1 );
	$expo_tab_lbl   = get_theme_mod( 'dpi_expo_tab_label', 'Defense Expo' );
	$expo_badge     = get_theme_mod( 'dpi_expo_badge', 'Strategic Partner' );
	$expo_title     = get_theme_mod( 'dpi_expo_title', 'DefExpo & Aero India Strategic Industry Summit 2026' );
	$expo_desc      = get_theme_mod( 'dpi_expo_desc', 'Showcasing next-generation indigenous aerospace platforms, unmanned systems, and naval technologies.' );
	$expo_cta_lbl   = get_theme_mod( 'dpi_expo_cta_label', 'Read Special Dossier' );
	$expo_cta_url   = get_theme_mod( 'dpi_expo_cta_url', '' );

	$spot2_on       = 1 === (int) get_theme_mod( 'dpi_spot2_enabled', 1 );
	$spot2_tab_lbl  = get_theme_mod( 'dpi_spot2_tab_label', 'Strategic Spotlight' );
	$spot2_badge    = get_theme_mod( 'dpi_spot2_badge', 'Featured Briefing' );
	$spot2_title    = get_theme_mod( 'dpi_spot2_title', 'Indian Defence & Aerospace Capabilities 2026' );
	$spot2_desc     = get_theme_mod( 'dpi_spot2_desc', 'Explore interactive defence quizzes, tactical fleet analyses, and verified OSINT dispatches.' );
	$spot2_cta_lbl  = get_theme_mod( 'dpi_spot2_cta_label', 'Explore Quizzes' );
	$spot2_cta_url  = get_theme_mod( 'dpi_spot2_cta_url', '' );

	$nl_heading   = get_theme_mod( 'dpi_nl_heading', 'Receive the daily 06:00 Military & Aerospace intelligence briefing.' );
	$nl_subtext   = get_theme_mod( 'dpi_nl_subtext', 'Join 85,000+ defense officials, strategists, aerospace engineers, and industry leaders worldwide.' );
	$nl_settings  = function_exists( 'defencepostind_nl_get_settings' ) ? defencepostind_nl_get_settings() : array( 'send_welcome' => 1, 'provider' => 'none', 'api_key' => '', 'list_id' => '' );
	$nl_stats     = function_exists( 'defencepostind_nl_get_stats' ) ? defencepostind_nl_get_stats( 5 ) : array( 'active' => 0, 'unsubscribed' => 0, 'total' => 0, 'recent' => array() );
	$nl_csv_url   = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_nl_export_csv' ), 'dpi_nl_export_csv' );
	$active_poll  = function_exists( 'defencepostind_poll_get_payload' ) ? defencepostind_poll_get_payload( 0, '', false ) : null;
	$all_polls    = post_type_exists( 'dpi_poll' ) ? get_posts(
		array(
			'post_type'      => 'dpi_poll',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	) : array();

	$social_api         = function_exists( 'defencepostind_social_get_api_settings' ) ? defencepostind_social_get_api_settings() : array( 'youtube_api_key' => '', 'meta_access_token' => '', 'ig_business_id' => '' );
	$social_live_counts = function_exists( 'defencepostind_social_get_live_counts' ) ? defencepostind_social_get_live_counts( false ) : array();
	$social_refresh_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_social_refresh' ), 'dpi_social_refresh' );
	$socials            = array(
		'twitter'   => array( 'X / Twitter', get_theme_mod( 'dpi_social_twitter', 'https://twitter.com' ), 'https://x.com/yourhandle' ),
		'youtube'   => array( 'YouTube', get_theme_mod( 'dpi_social_youtube', 'https://youtube.com' ), 'https://youtube.com/@yourchannel' ),
		'facebook'  => array( 'Facebook', get_theme_mod( 'dpi_social_facebook', 'https://facebook.com' ), 'https://facebook.com/yourpage' ),
		'instagram' => array( 'Instagram', get_theme_mod( 'dpi_social_instagram', 'https://instagram.com' ), 'https://instagram.com/yourhandle' ),
	);

	$toggles = array(
		'dpi_hero_show'         => array( __( 'Hero Slider', 'defencepostind' ), (bool) get_theme_mod( 'dpi_hero_show', 1 ) ),
		'dpi_show_community'    => array( __( 'Community Card', 'defencepostind' ), (bool) get_theme_mod( 'dpi_show_community', 1 ) ),
		'dpi_show_top_dossiers' => array( __( 'Top Dossiers', 'defencepostind' ), (bool) get_theme_mod( 'dpi_show_top_dossiers', 1 ) ),
		'dpi_show_newsletter'   => array( __( 'Newsletter Card', 'defencepostind' ), (bool) get_theme_mod( 'dpi_show_newsletter', 1 ) ),
		'dpi_show_poll'         => array( __( 'Readiness Poll', 'defencepostind' ), (bool) get_theme_mod( 'dpi_show_poll', 1 ) ),
		'dpi_show_tags'         => array( __( 'Weapon Tags', 'defencepostind' ), (bool) get_theme_mod( 'dpi_show_tags', 1 ) ),
	);
	?>
	<div id="dpi-cmd-root" class="dpi-cmd-wrap">
		<?php if ( $notice ) : ?>
			<div class="dpi-cmd-toast">
				<span class="dashicons dashicons-yes-alt"></span>
				<span><?php echo wp_kses_post( $notice ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( ! $pl['blogPublic'] ) : ?>
			<div class="dpi-cmd-alert">
				<span class="dashicons dashicons-warning"></span>
				<span><strong><?php esc_html_e( 'Warning: Search engines are currently discouraged from indexing this site!', 'defencepostind' ); ?></strong> <a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Fix in Reading Settings →', 'defencepostind' ); ?></a></span>
			</div>
		<?php endif; ?>

		<?php if ( '1' === get_option( 'dpi_maintenance_mode', '0' ) ) : ?>
			<?php $maint_off_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_dashboard_maintenance&quick_off=1' ), 'dpi_dashboard_maintenance' ); ?>
			<div class="dpi-cmd-alert" style="justify-content:space-between;flex-wrap:wrap;gap:10px;">
				<span style="display:inline-flex;align-items:center;gap:8px;">
					<span class="dashicons dashicons-hammer"></span>
					<span><strong><?php esc_html_e( 'Tactical Maintenance Mode is ACTIVE:', 'defencepostind' ); ?></strong> <?php esc_html_e( 'Public visitors currently see the maintenance page (HTTP 503). Admins & Editors browse normally.', 'defencepostind' ); ?></span>
				</span>
				<?php if ( $can_manage ) : ?>
					<a href="<?php echo esc_url( $maint_off_url ); ?>" class="button button-primary button-small" style="white-space:nowrap;"><?php esc_html_e( 'Turn Maintenance OFF Now', 'defencepostind' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<!-- 1. Executive Command Header -->
		<div class="dpi-cmd-hero">
			<div class="dpi-cmd-hero-left">
				<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-shield.svg' ); ?>" alt="DPI" width="44" height="44" class="dpi-cmd-logo">
				<div>
					<div class="dpi-cmd-kicker">
						<span class="dpi-cmd-dot"></span>
						<span><?php echo esc_html( $defcon_label ); ?></span>
						<span class="dpi-cmd-sep">&bull;</span>
						<span>WP <?php echo esc_html( get_bloginfo( 'version' ) ); ?></span>
						<span class="dpi-cmd-sep">&bull;</span>
						<span>Theme v<?php echo esc_html( DPI_THEME_VERSION ); ?></span>
						<span class="dpi-cmd-sep">&bull;</span>
						<span>DB <?php echo esc_html( $pl['dbSizeMb'] ); ?> MB</span>
						<span class="dpi-cmd-sep">&bull;</span>
						<span>PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?></span>
					</div>
					<h2 class="dpi-cmd-title"><?php esc_html_e( 'DefencePostInd Command Center', 'defencepostind' ); ?></h2>
				</div>
			</div>

			<div class="dpi-cmd-hero-actions">
				<a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="dpi-cmd-btn dpi-cmd-btn-primary">
					<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'New Article', 'defencepostind' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dpi_quiz' ) ); ?>" class="dpi-cmd-btn dpi-cmd-btn-orange-outline">
					<span class="dashicons dashicons-awards"></span> <?php esc_html_e( 'New Quiz', 'defencepostind' ); ?>
				</a>
				<?php if ( $can_manage ) : ?>
					<a href="<?php echo esc_url( $purge_all_url ); ?>" class="dpi-cmd-btn dpi-cmd-btn-dark">
						<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Purge Cache', 'defencepostind' ); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noreferrer" class="dpi-cmd-btn dpi-cmd-btn-dark">
					<?php esc_html_e( 'Live Site', 'defencepostind' ); ?> &nearr;
				</a>
				<a href="<?php echo esc_url( $quizzes_url ); ?>" target="_blank" rel="noreferrer" class="dpi-cmd-btn dpi-cmd-btn-dark">
					<?php esc_html_e( 'Quiz Arena', 'defencepostind' ); ?> &nearr;
				</a>
			</div>
		</div>

		<!-- 2. Real-Time KPI Telemetry Strip -->
		<div class="dpi-cmd-kpis">
			<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="dpi-cmd-kpi">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-admin-post"></span><span><?php esc_html_e( 'Dispatches', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $data['postsPublished']; ?></div>
				<div class="dpi-cmd-kpi-sub"><?php echo (int) $data['postsDraft']; ?> <?php esc_html_e( 'draft / scheduled', 'defencepostind' ); ?></div>
			</a>

			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_quiz' ) ); ?>" class="dpi-cmd-kpi <?php echo $data['quizzesLive'] > 0 ? 'is-live' : ''; ?>">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-awards"></span><span><?php esc_html_e( 'Defence Quizzes', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $data['quizzesTotal']; ?></div>
				<div class="dpi-cmd-kpi-sub"><?php echo (int) $data['quizzesLive']; ?> <?php esc_html_e( 'Live', 'defencepostind' ); ?> &bull; <?php echo (int) $data['quizzesUp']; ?> <?php esc_html_e( 'Upcoming', 'defencepostind' ); ?></div>
			</a>

			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_quiz&page=dpi-live-leaderboards' ) ); ?>" class="dpi-cmd-kpi">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-chart-bar"></span><span><?php esc_html_e( 'Quiz Attempts', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $data['totalAttempts']; ?></div>
				<div class="dpi-cmd-kpi-sub"><?php esc_html_e( 'Leaderboards & CSV', 'defencepostind' ); ?></div>
			</a>

			<a href="<?php echo esc_url( admin_url( 'edit-comments.php' ) ); ?>" class="dpi-cmd-kpi <?php echo $data['commentsMod'] > 0 ? 'is-warn' : ''; ?>">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-admin-comments"></span><span><?php esc_html_e( 'Comments', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $data['commentsTotal']; ?></div>
				<div class="dpi-cmd-kpi-sub"><?php echo (int) $data['commentsMod']; ?> <?php esc_html_e( 'pending review', 'defencepostind' ); ?></div>
			</a>

			<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="dpi-cmd-kpi">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-admin-plugins"></span><span><?php esc_html_e( 'Active Plugins', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $pl['activeCount']; ?> <small>/ <?php echo (int) $pl['totalCount']; ?></small></div>
				<div class="dpi-cmd-kpi-sub"><?php echo (int) $pl['updateCount']; ?> <?php esc_html_e( 'plugin updates', 'defencepostind' ); ?></div>
			</a>

			<a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>" class="dpi-cmd-kpi <?php echo $data['updatesTotal'] > 0 ? 'is-warn' : 'is-ok'; ?>">
				<div class="dpi-cmd-kpi-top"><span class="dashicons dashicons-update-alt"></span><span><?php esc_html_e( 'System Updates', 'defencepostind' ); ?></span></div>
				<div class="dpi-cmd-kpi-val"><?php echo (int) $data['updatesTotal']; ?></div>
				<div class="dpi-cmd-kpi-sub"><?php echo $data['updatesTotal'] > 0 ? esc_html__( 'Updates ready', 'defencepostind' ) : esc_html__( 'All up to date', 'defencepostind' ); ?></div>
			</a>
		</div>

		<!-- 3. Main Two-Column Command Grid -->
		<div class="dpi-cmd-grid-2">
			<!-- Left: Collapsible Editorial Desk & Recent Dispatches + Quick Draft -->
			<div class="dpi-cmd-col-stack">
				<details class="dpi-cmd-acc-card">
					<summary class="dpi-cmd-acc-head">
						<div class="dpi-cmd-acc-title">
							<span class="dashicons dashicons-media-document"></span>
							<span><?php esc_html_e( 'Editorial Desk & Recent Dispatches', 'defencepostind' ); ?></span>
						</div>
						<div class="dpi-cmd-acc-right">
							<span class="dpi-cmd-acc-pill"><?php echo count( $data['recentPosts'] ); ?> <?php esc_html_e( 'Dispatches', 'defencepostind' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
						</div>
					</summary>
					<div class="dpi-cmd-acc-body">
						<div class="dpi-cmd-desks">
							<?php foreach ( $data['deskStats'] as $desk ) : ?>
								<?php $is_uncat_warn = ( 'uncategorized' === $desk['slug'] && (int) $desk['count'] > 0 ); ?>
								<a href="<?php echo esc_url( $desk['id'] ? admin_url( 'edit.php?cat=' . $desk['id'] ) : admin_url( 'edit.php' ) ); ?>" class="dpi-cmd-desk-pill"<?php echo $is_uncat_warn ? ' style="border-color:#fca5a5;background:#fef2f2;color:#991b1b;"' : ''; ?>>
									<span><?php echo esc_html( $desk['label'] ); ?></span>
									<strong><?php echo (int) $desk['count']; ?></strong>
								</a>
							<?php endforeach; ?>
						</div>

						<div class="dpi-cmd-list dpi-cmd-list-vscroll">
							<?php if ( empty( $data['recentPosts'] ) ) : ?>
								<p class="dpi-cmd-muted"><?php esc_html_e( 'No articles published yet.', 'defencepostind' ); ?></p>
							<?php else : ?>
								<?php foreach ( $data['recentPosts'] as $p ) : ?>
									<?php
									$p_views    = function_exists( 'defencepostind_get_views_raw' ) ? defencepostind_get_views_raw( $p->ID ) : (int) get_post_meta( $p->ID, '_dpi_views', true );
									$p_comments = (int) get_comments_number( $p->ID );
									?>
									<div class="dpi-cmd-row">
										<div class="dpi-cmd-row-main">
											<a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>" class="dpi-cmd-row-title"><?php echo esc_html( $p->post_title ? $p->post_title : '(Untitled)' ); ?></a>
											<div class="dpi-cmd-row-meta">
												<span class="dpi-cmd-status is-<?php echo esc_attr( $p->post_status ); ?>"><?php echo esc_html( ucfirst( $p->post_status ) ); ?></span>
												<span><?php echo esc_html( get_the_date( 'M j, Y · g:i A', $p->ID ) ); ?></span>
												<span>&bull;</span>
												<span style="display:inline-flex;align-items:center;gap:3px;font-weight:700;color:#334155;" title="<?php esc_attr_e( 'Verified article views', 'defencepostind' ); ?>">
													<span class="dashicons dashicons-visibility" style="font-size:13px;width:13px;height:13px;line-height:13px;color:#ea580c;"></span>
													<?php echo esc_html( number_format_i18n( $p_views ) ); ?> <?php echo 1 === $p_views ? esc_html__( 'view', 'defencepostind' ) : esc_html__( 'views', 'defencepostind' ); ?>
												</span>
												<span>&bull;</span>
												<a href="<?php echo esc_url( admin_url( 'edit-comments.php?p=' . (int) $p->ID ) ); ?>" style="display:inline-flex;align-items:center;gap:3px;font-weight:700;color:#334155;text-decoration:none;" title="<?php esc_attr_e( 'View article comments', 'defencepostind' ); ?>">
													<span class="dashicons dashicons-admin-comments" style="font-size:13px;width:13px;height:13px;line-height:13px;color:#0284c7;"></span>
													<?php echo esc_html( number_format_i18n( $p_comments ) ); ?> <?php echo 1 === $p_comments ? esc_html__( 'comment', 'defencepostind' ) : esc_html__( 'comments', 'defencepostind' ); ?>
												</a>
											</div>
										</div>
										<div class="dpi-cmd-row-actions">
											<a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'defencepostind' ); ?></a>
											<?php if ( 'publish' === $p->post_status ) : ?>
												<a href="<?php echo esc_url( get_permalink( $p->ID ) ); ?>" target="_blank" rel="noreferrer" class="button button-small"><?php esc_html_e( 'View', 'defencepostind' ); ?></a>
											<?php endif; ?>
										</div>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

						<div class="dpi-cmd-form-foot">
							<span class="dpi-cmd-muted"><?php esc_html_e( 'Scroll vertically to access every dispatch.', 'defencepostind' ); ?></span>
							<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'All Posts →', 'defencepostind' ); ?></a>
						</div>
					</div>
				</details>

				<!-- Unified Rank Math, Site Kit & Content Quality Audit (B7 + F20b) -->
				<?php
				$audit_items    = array();
				$qa_no_img      = 0;
				$qa_no_excerpt  = 0;
				$qa_uncat       = 0;
				$qa_short       = 0;
				$seo_no_kw      = 0;
				$seo_no_desc    = 0;
				$seo_low_score  = 0;

				foreach ( $data['recentPosts'] as $sp ) {
					$s_flags = array();

					// Editorial / Content Quality checks (B7)
					if ( ! has_post_thumbnail( $sp->ID ) ) {
						$s_flags[] = array( 'label' => __( 'No Image', 'defencepostind' ), 'cls' => 'is-red' );
						++$qa_no_img;
					}
					if ( '' === trim( (string) $sp->post_excerpt ) ) {
						$s_flags[] = array( 'label' => __( 'No Excerpt', 'defencepostind' ), 'cls' => 'is-amber' );
						++$qa_no_excerpt;
					}
					$q_cats    = wp_get_post_categories( $sp->ID, array( 'fields' => 'slugs' ) );
					$real_cats = is_array( $q_cats ) ? array_values( array_diff( $q_cats, array( 'uncategorized' ) ) ) : array();
					if ( empty( $real_cats ) ) {
						$s_flags[] = array( 'label' => __( 'Uncategorized', 'defencepostind' ), 'cls' => 'is-purple' );
						++$qa_uncat;
					}
					if ( 'publish' === $sp->post_status ) {
						$word_cnt = str_word_count( wp_strip_all_tags( (string) $sp->post_content ) );
						if ( $word_cnt < 150 ) {
							$s_flags[] = array( 'label' => sprintf( __( 'Short (%dw)', 'defencepostind' ), $word_cnt ), 'cls' => 'is-slate' );
							++$qa_short;
						}

						// Rank Math SEO checks (F20b)
						$rm_kw   = trim( (string) get_post_meta( $sp->ID, 'rank_math_focus_keyword', true ) );
						$rm_desc = trim( (string) get_post_meta( $sp->ID, 'rank_math_description', true ) );
						$rm_raw  = get_post_meta( $sp->ID, 'rank_math_seo_score', true );
						$rm_sc   = '' !== (string) $rm_raw ? (int) $rm_raw : -1;

						if ( '' === $rm_kw ) {
							$s_flags[] = array( 'label' => __( 'No Keyword', 'defencepostind' ), 'cls' => 'is-red' );
							++$seo_no_kw;
						}
						if ( '' === $rm_desc ) {
							$s_flags[] = array( 'label' => __( 'No Meta Desc', 'defencepostind' ), 'cls' => 'is-amber' );
							++$seo_no_desc;
						}
						if ( $rm_sc >= 0 && $rm_sc < 70 ) {
							$s_flags[] = array( 'label' => sprintf( __( 'SEO %d/100', 'defencepostind' ), $rm_sc ), 'cls' => $rm_sc < 50 ? 'is-red' : 'is-amber' );
							++$seo_low_score;
						}
					}

					if ( ! empty( $s_flags ) ) {
						$audit_items[] = array(
							'post'  => $sp,
							'flags' => $s_flags,
						);
					}
				}
				$audit_count = count( $audit_items );
				?>
				<details class="dpi-cmd-acc-card" id="dpi-ops-seo">
					<summary class="dpi-cmd-acc-head">
						<div class="dpi-cmd-acc-title">
							<span class="dashicons dashicons-search"></span>
							<span><?php esc_html_e( 'Rank Math, Site Kit & Content Quality', 'defencepostind' ); ?></span>
						</div>
						<div class="dpi-cmd-acc-right">
							<?php if ( $audit_count > 0 ) : ?>
								<span class="dpi-cmd-acc-pill is-warn-pill"><?php echo (int) $audit_count; ?> <?php echo 1 === $audit_count ? esc_html__( 'Post Flagged', 'defencepostind' ) : esc_html__( 'Posts Flagged', 'defencepostind' ); ?></span>
							<?php else : ?>
								<span class="dpi-cmd-acc-pill is-live-pill-soft">&#10003; <?php esc_html_e( 'All Clean', 'defencepostind' ); ?></span>
							<?php endif; ?>
							<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
						</div>
					</summary>
					<div class="dpi-cmd-acc-body">
						<div class="dpi-cmd-drawer-grid">
							<div class="dpi-cmd-mini-stat"><span>Rank Math SEO</span><strong><?php echo defined( 'RANK_MATH_VERSION' ) ? 'v' . esc_html( RANK_MATH_VERSION ) : 'Inactive'; ?></strong></div>
							<div class="dpi-cmd-mini-stat"><span>Google Site Kit</span><strong><?php echo defined( 'GOOGLESITEKIT_VERSION' ) ? 'v' . esc_html( GOOGLESITEKIT_VERSION ) : 'Inactive'; ?></strong></div>
							<div class="dpi-cmd-mini-stat"><span>Posts with Focus Keyword</span><strong><?php echo (int) $pl['rmWithKw'] . ' / ' . (int) $data['postsPublished']; ?></strong></div>
							<div class="dpi-cmd-mini-stat"><span>Search Indexing</span><strong><?php echo $pl['blogPublic'] ? 'Public (Indexable)' : 'Blocked!'; ?></strong></div>
						</div>
						<div class="dpi-cmd-drawer-actions">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=googlesitekit-dashboard' ) ); ?>" class="button button-primary button-small"><?php esc_html_e( 'Site Kit Analytics', 'defencepostind' ); ?></a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=rank-math' ) ); ?>" class="button button-small"><?php esc_html_e( 'Rank Math', 'defencepostind' ); ?></a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=rank-math-options-titles' ) ); ?>" class="button button-small"><?php esc_html_e( 'Titles & Meta', 'defencepostind' ); ?></a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=rank-math-options-sitemap' ) ); ?>" class="button button-small"><?php esc_html_e( 'Sitemap', 'defencepostind' ); ?></a>
							<a href="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" target="_blank" rel="noreferrer" class="button button-small"><?php esc_html_e( 'Live Sitemap ↗', 'defencepostind' ); ?></a>
						</div>

						<!-- Unified Content Quality & SEO Audit List -->
						<div style="margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;">
							<div class="dpi-qa-alert-summary">
								<span class="dpi-qa-flag is-red"><?php echo (int) $qa_no_img; ?> <?php esc_html_e( 'No Image', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-amber"><?php echo (int) $qa_no_excerpt; ?> <?php esc_html_e( 'No Excerpt', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-purple"><?php echo (int) $qa_uncat; ?> <?php esc_html_e( 'Uncategorized', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-slate"><?php echo (int) $qa_short; ?> <?php esc_html_e( 'Short (<150w)', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-red"><?php echo (int) $seo_no_kw; ?> <?php esc_html_e( 'No Keyword', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-amber"><?php echo (int) $seo_no_desc; ?> <?php esc_html_e( 'No Meta Desc', 'defencepostind' ); ?></span>
								<span class="dpi-qa-flag is-slate"><?php echo (int) $seo_low_score; ?> <?php esc_html_e( 'SEO < 70', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-list dpi-cmd-list-vscroll" style="max-height:260px;">
								<?php if ( empty( $audit_items ) ) : ?>
									<p class="dpi-cmd-muted" style="margin:4px 0;color:#15803d;font-weight:600;">&#10003; <?php esc_html_e( 'Every dispatch passes all Content Quality and Rank Math SEO checks!', 'defencepostind' ); ?></p>
								<?php else : ?>
									<?php foreach ( $audit_items as $sai ) : ?>
										<?php $sp = $sai['post']; ?>
										<div class="dpi-cmd-row">
											<div class="dpi-cmd-row-main">
												<a href="<?php echo esc_url( get_edit_post_link( $sp->ID ) ); ?>" class="dpi-cmd-row-title"><?php echo esc_html( $sp->post_title ? $sp->post_title : '(Untitled)' ); ?></a>
												<div class="dpi-qa-flag-row">
													<span class="dpi-cmd-status is-<?php echo esc_attr( $sp->post_status ); ?>"><?php echo esc_html( ucfirst( $sp->post_status ) ); ?></span>
													<?php foreach ( $sai['flags'] as $sfl ) : ?>
														<span class="dpi-qa-flag <?php echo esc_attr( $sfl['cls'] ); ?>"><?php echo esc_html( $sfl['label'] ); ?></span>
													<?php endforeach; ?>
												</div>
											</div>
											<div class="dpi-cmd-row-actions">
												<a href="<?php echo esc_url( get_edit_post_link( $sp->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Fix →', 'defencepostind' ); ?></a>
											</div>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</details>

				<!-- Card 1: Editors, Authors & Activity (Editorial Staff Only) -->
				<?php
				$u_counts    = count_users();
				$u_roles     = isset( $u_counts['avail_roles'] ) && is_array( $u_counts['avail_roles'] ) ? $u_counts['avail_roles'] : array();
				$cnt_admin   = isset( $u_roles['administrator'] ) ? (int) $u_roles['administrator'] : 0;
				$cnt_editor  = isset( $u_roles['editor'] ) ? (int) $u_roles['editor'] : 0;
				$cnt_author  = ( isset( $u_roles['author'] ) ? (int) $u_roles['author'] : 0 ) + ( isset( $u_roles['contributor'] ) ? (int) $u_roles['contributor'] : 0 );
				$cnt_sub     = isset( $u_roles['subscriber'] ) ? (int) $u_roles['subscriber'] : 0;
				$cnt_staff   = $cnt_admin + $cnt_editor + $cnt_author;

				global $wpdb;
				$google_uid_map = array();
				$social_tbl     = $wpdb->prefix . 'social_users';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $social_tbl ) ) === $social_tbl ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$g_ids = $wpdb->get_col( "SELECT DISTINCT ID FROM {$social_tbl} WHERE type = 'google'" );
					foreach ( (array) $g_ids as $gid ) {
						$google_uid_map[ (int) $gid ] = true;
					}
				}

				$author_metrics = array();
				foreach ( $data['recentPosts'] as $wp_post ) {
					$aid = (int) $wp_post->post_author;
					if ( ! isset( $author_metrics[ $aid ] ) ) {
						$author_metrics[ $aid ] = array( 'published' => 0, 'drafts' => 0, 'views' => 0 );
					}
					if ( 'publish' === $wp_post->post_status ) {
						++$author_metrics[ $aid ]['published'];
					} else {
						++$author_metrics[ $aid ]['drafts'];
					}
					$author_metrics[ $aid ]['views'] += function_exists( 'defencepostind_get_views_raw' ) ? defencepostind_get_views_raw( $wp_post->ID ) : (int) get_post_meta( $wp_post->ID, '_dpi_views', true );
				}

				$sort_by_last_login = function ( $a, $b ) {
					$la = (string) get_user_meta( $a->ID, '_dpi_last_login', true );
					$lb = (string) get_user_meta( $b->ID, '_dpi_last_login', true );
					$ta = '' !== $la ? strtotime( $la . ' UTC' ) : strtotime( (string) $a->user_registered . ' UTC' );
					$tb = '' !== $lb ? strtotime( $lb . ' UTC' ) : strtotime( (string) $b->user_registered . ' UTC' );
					return $tb - $ta;
				};

				$editorial_users = get_users(
					array(
						'role__in' => array( 'administrator', 'editor', 'author', 'contributor' ),
						'number'   => 50,
					)
				);
				usort( $editorial_users, $sort_by_last_login );

				$reader_users = get_users(
					array(
						'role__not_in' => array( 'administrator', 'editor', 'author', 'contributor' ),
						'number'       => 50,
						'orderby'      => 'registered',
						'order'        => 'DESC',
					)
				);
				usort( $reader_users, $sort_by_last_login );

				$has_caps_plugin = defined( 'PUBLISHPRESS_CAPS_VERSION' ) || function_exists( 'cme_init' );

				$render_user_row = function ( $ru, $show_writer_metrics ) use ( $google_uid_map, $author_metrics ) {
					$r_slug    = ! empty( $ru->roles[0] ) ? (string) $ru->roles[0] : '';
					$r_role    = '' !== $r_slug ? ucfirst( $r_slug ) : __( 'Subscriber', 'defencepostind' );
					$last_log  = (string) get_user_meta( $ru->ID, '_dpi_last_login', true );
					$log_cnt   = (int) get_user_meta( $ru->ID, '_dpi_login_count', true );
					$is_google = ! empty( $google_uid_map[ (int) $ru->ID ] );
					$am        = isset( $author_metrics[ (int) $ru->ID ] ) ? $author_metrics[ (int) $ru->ID ] : array( 'published' => 0, 'drafts' => 0, 'views' => 0 );
					?>
					<div class="dpi-cmd-row">
						<div class="dpi-cmd-row-main" style="display:flex;align-items:center;gap:9px;">
							<?php echo get_avatar( $ru->ID, 30, '', '', array( 'style' => 'border-radius:999px;flex-shrink:0;' ) ); ?>
							<div style="min-width:0;">
								<div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
									<strong style="font-size:12.5px;color:#0f172a;"><?php echo esc_html( $ru->display_name ); ?></strong>
									<span class="dpi-qa-flag is-slate"><?php echo esc_html( $r_role ); ?></span>
									<?php if ( $is_google ) : ?>
										<span class="dpi-qa-flag" style="background:#dcfce7;color:#166534;">Google</span>
									<?php endif; ?>
								</div>
								<div class="dpi-cmd-row-meta">
									<span><?php echo esc_html( $ru->user_email ); ?></span>
									<?php if ( $show_writer_metrics ) : ?>
										<span>&bull;</span>
										<a href="<?php echo esc_url( admin_url( 'edit.php?post_status=publish&author=' . (int) $ru->ID ) ); ?>" style="color:#15803d;font-weight:700;text-decoration:none;"><?php echo (int) $am['published']; ?> <?php esc_html_e( 'Published', 'defencepostind' ); ?></a>
										<span>&bull;</span>
										<a href="<?php echo esc_url( admin_url( 'edit.php?post_status=draft&author=' . (int) $ru->ID ) ); ?>" style="color:<?php echo $am['drafts'] > 0 ? '#b45309' : '#64748b'; ?>;font-weight:700;text-decoration:none;"><?php echo (int) $am['drafts']; ?> <?php esc_html_e( 'Draft', 'defencepostind' ); ?></a>
										<span>&bull;</span>
										<span><?php echo esc_html( number_format_i18n( $am['views'] ) ); ?> <?php esc_html_e( 'views', 'defencepostind' ); ?></span>
									<?php endif; ?>
									<span>&bull;</span>
									<?php if ( '' !== $last_log ) : ?>
										<span style="color:#0f766e;font-weight:600;"><?php esc_html_e( 'Last login:', 'defencepostind' ); ?> <?php echo esc_html( wp_date( 'M j, Y · g:i A T', strtotime( $last_log . ' UTC' ) ) ); ?><?php echo $log_cnt > 1 ? ' (' . sprintf( esc_html__( '%d logins', 'defencepostind' ), (int) $log_cnt ) . ')' : ''; ?></span>
									<?php else : ?>
										<span><?php esc_html_e( 'Joined:', 'defencepostind' ); ?> <?php echo esc_html( mysql2date( 'M j, Y', $ru->user_registered ) ); ?></span>
									<?php endif; ?>
								</div>
							</div>
						</div>
						<div class="dpi-cmd-row-actions">
							<a href="<?php echo esc_url( get_edit_user_link( $ru->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit →', 'defencepostind' ); ?></a>
						</div>
					</div>
					<?php
				};
				?>
				<details class="dpi-cmd-acc-card">
					<summary class="dpi-cmd-acc-head">
						<div class="dpi-cmd-acc-title">
							<span class="dashicons dashicons-groups"></span>
							<span><?php esc_html_e( 'Editors, Authors & Activity', 'defencepostind' ); ?></span>
						</div>
						<div class="dpi-cmd-acc-right">
							<span class="dpi-cmd-acc-pill"><?php echo (int) $cnt_staff; ?> <?php echo 1 === $cnt_staff ? esc_html__( 'Member', 'defencepostind' ) : esc_html__( 'Members', 'defencepostind' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
						</div>
					</summary>
					<div class="dpi-cmd-acc-body">
						<div class="dpi-qa-alert-summary">
							<span class="dpi-qa-flag is-red"><?php echo (int) $cnt_admin; ?> <?php esc_html_e( 'Admin', 'defencepostind' ); ?></span>
							<span class="dpi-qa-flag is-purple"><?php echo (int) $cnt_editor; ?> <?php esc_html_e( 'Editor', 'defencepostind' ); ?></span>
							<span class="dpi-qa-flag is-amber"><?php echo (int) $cnt_author; ?> <?php esc_html_e( 'Author', 'defencepostind' ); ?></span>
						</div>

						<div class="dpi-cmd-list dpi-cmd-list-vscroll">
							<?php if ( empty( $editorial_users ) ) : ?>
								<p class="dpi-cmd-muted"><?php esc_html_e( 'No editors or authors found.', 'defencepostind' ); ?></p>
							<?php else : ?>
								<?php foreach ( $editorial_users as $ru ) { $render_user_row( $ru, true ); } ?>
							<?php endif; ?>
						</div>
						<?php if ( $can_manage ) : ?>
							<div class="dpi-cmd-form-foot" style="flex-wrap:wrap;gap:6px;">
								<div style="display:flex;gap:6px;flex-wrap:wrap;">
									<a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" class="button button-small"><?php esc_html_e( 'Manage Users & Roles', 'defencepostind' ); ?></a>
									<?php if ( $has_caps_plugin ) : ?>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=pp-capabilities' ) ); ?>" class="button button-small"><?php esc_html_e( 'Capabilities →', 'defencepostind' ); ?></a>
									<?php endif; ?>
								</div>
								<a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" class="button button-primary button-small">+ <?php esc_html_e( 'Add User', 'defencepostind' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				</details>

				<!-- Card 2: Subscribers & Google Readers -->
				<details class="dpi-cmd-acc-card">
					<summary class="dpi-cmd-acc-head">
						<div class="dpi-cmd-acc-title">
							<span class="dashicons dashicons-admin-users"></span>
							<span><?php esc_html_e( 'Subscribers & Google Readers', 'defencepostind' ); ?></span>
						</div>
						<div class="dpi-cmd-acc-right">
							<span class="dpi-cmd-acc-pill"><?php echo (int) $cnt_sub; ?> <?php esc_html_e( 'Sub', 'defencepostind' ); ?> &bull; <?php echo count( $google_uid_map ); ?> <?php esc_html_e( 'Google', 'defencepostind' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
						</div>
					</summary>
					<div class="dpi-cmd-acc-body">
						<div class="dpi-qa-alert-summary">
							<span class="dpi-qa-flag is-slate"><?php echo (int) $cnt_sub; ?> <?php esc_html_e( 'Subscribers', 'defencepostind' ); ?></span>
							<span class="dpi-qa-flag" style="background:#dcfce7;color:#166534;"><?php echo count( $google_uid_map ); ?> <?php esc_html_e( 'Google', 'defencepostind' ); ?></span>
						</div>

						<div class="dpi-cmd-list dpi-cmd-list-vscroll">
							<?php if ( empty( $reader_users ) ) : ?>
								<p class="dpi-cmd-muted"><?php esc_html_e( 'No subscribers or Google readers yet.', 'defencepostind' ); ?></p>
							<?php else : ?>
								<?php foreach ( $reader_users as $ru ) { $render_user_row( $ru, false ); } ?>
							<?php endif; ?>
						</div>
						<?php if ( $can_manage ) : ?>
							<div class="dpi-cmd-form-foot" style="flex-wrap:wrap;gap:6px;">
								<a href="<?php echo esc_url( admin_url( 'users.php?role=subscriber' ) ); ?>" class="button button-small"><?php esc_html_e( 'View All Subscribers →', 'defencepostind' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				</details>

				<details class="dpi-cmd-acc-card">
					<summary class="dpi-cmd-acc-head">
						<div class="dpi-cmd-acc-title">
							<span class="dashicons dashicons-edit-page"></span>
							<span><?php esc_html_e( 'Quick Intelligence Draft', 'defencepostind' ); ?></span>
						</div>
						<div class="dpi-cmd-acc-right">
							<span class="dpi-cmd-acc-pill"><?php esc_html_e( 'Compose', 'defencepostind' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
						</div>
					</summary>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body dpi-cmd-draft-form" style="margin-top:0;border-top:1px solid #f1f5f9;">
						<input type="hidden" name="action" value="dpi_dashboard_quick_draft">
						<?php wp_nonce_field( 'dpi_dashboard_quick_draft' ); ?>
						<div class="dpi-cmd-draft-row">
							<input type="text" name="dpi_draft_title" required placeholder="<?php esc_attr_e( 'Dispatch headline...', 'defencepostind' ); ?>">
							<?php
							wp_dropdown_categories(
								array(
									'name'            => 'dpi_draft_cat',
									'show_option_all' => __( 'Category', 'defencepostind' ),
									'hide_empty'      => false,
								)
							);
							?>
						</div>
						<textarea name="dpi_draft_content" rows="2" placeholder="<?php esc_attr_e( 'Quick notes, sources, or outline...', 'defencepostind' ); ?>"></textarea>
						<div style="display:flex;justify-content:flex-end;">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Quick Draft', 'defencepostind' ); ?></button>
						</div>
					</form>
				</details>

				<?php if ( current_user_can( 'moderate_comments' ) ) : ?>
					<?php
					$dash_comments = get_comments(
						array(
							'number'  => 60,
							'status'  => array( 'hold', 'approve' ),
							'orderby' => 'comment_date_gmt',
							'order'   => 'DESC',
						)
					);
					$ab_opt       = get_option( 'antispam_bee', array() );
					$ab_blocked   = ( is_array( $ab_opt ) && isset( $ab_opt['spam_count'] ) ) ? (int) $ab_opt['spam_count'] : 0;
					$cmt_reg      = (bool) get_option( 'comment_registration', 0 );
					$cmt_mod      = (bool) get_option( 'comment_moderation', 0 );
					$cmt_prev     = (bool) get_option( 'comment_previously_approved', 1 );
					$cmt_links    = (int) get_option( 'comment_max_links', 1 );
					$cmt_close_on = (bool) get_option( 'close_comments_for_old_posts', 0 );
					$cmt_close_d  = $cmt_close_on ? (int) get_option( 'close_comments_days_old', 30 ) : 0;
					?>
					<details class="dpi-cmd-acc-card">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-admin-comments"></span>
								<span><?php esc_html_e( 'Comments Moderation & Autopilot', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<?php if ( $data['commentsMod'] > 0 ) : ?>
									<span class="dpi-cmd-acc-pill is-warn-pill"><?php echo (int) $data['commentsMod']; ?> <?php esc_html_e( 'Pending', 'defencepostind' ); ?></span>
								<?php else : ?>
									<span class="dpi-cmd-acc-pill"><?php echo (int) $data['commentsTotal']; ?> <?php esc_html_e( 'Approved', 'defencepostind' ); ?></span>
								<?php endif; ?>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<div class="dpi-cmd-field-stack">
								<div class="dpi-stk-head-bar">
									<div style="min-width:0;">
										<strong style="font-size:12px;"><?php echo (int) $data['commentsMod']; ?> <?php esc_html_e( 'Pending', 'defencepostind' ); ?> &bull; <?php echo (int) $data['commentsTotal']; ?> <?php esc_html_e( 'Approved', 'defencepostind' ); ?></strong>
										<div class="dpi-cmd-muted" style="font-size:11px;"><?php esc_html_e( 'Antispam Bee blocked:', 'defencepostind' ); ?> <strong><?php echo esc_html( number_format_i18n( $ab_blocked ) ); ?></strong> <?php esc_html_e( 'spam', 'defencepostind' ); ?></div>
									</div>
									<a href="<?php echo esc_url( admin_url( 'edit-comments.php' ) ); ?>" class="button button-small" style="white-space:nowrap;flex-shrink:0;"><?php esc_html_e( 'All Comments', 'defencepostind' ); ?></a>
								</div>

								<?php if ( $can_manage && function_exists( 'defencepostind_google_auth_is_ready' ) ) : ?>
									<?php
									$dpi_g_ready = defencepostind_google_auth_is_ready();
									$dpi_g_url   = defencepostind_google_admin_url();
									?>
									<div class="dpi-stk-head-bar" style="background:<?php echo $dpi_g_ready ? '#f0fdf4' : '#fffbeb'; ?>;border-color:<?php echo $dpi_g_ready ? '#bbf7d0' : '#fde68a'; ?>;">
										<div style="min-width:0;">
											<strong style="font-size:12px;color:<?php echo $dpi_g_ready ? '#166534' : '#92400e'; ?>;">
												<?php echo $dpi_g_ready ? esc_html__( '✓ 1-Click Google Login Active', 'defencepostind' ) : esc_html__( 'Google Login: Add Client ID & Secret', 'defencepostind' ); ?>
											</strong>
											<div class="dpi-cmd-muted" style="font-size:11px;">
												<?php
												echo $dpi_g_ready
													? esc_html__( 'Live on Comments, Defence Polls & Quiz Leaderboards.', 'defencepostind' )
													: esc_html__( 'Paste your Google OAuth keys in Nextend to show buttons on Comments, Polls & Quizzes.', 'defencepostind' );
												?>
											</div>
										</div>
										<a href="<?php echo esc_url( $dpi_g_url ); ?>" class="button button-small" style="white-space:nowrap;flex-shrink:0;"><?php echo $dpi_g_ready ? esc_html__( 'Settings', 'defencepostind' ) : esc_html__( 'Configure Google →', 'defencepostind' ); ?></a>
									</div>
								<?php endif; ?>

								<!-- Filter Comments by Post & Status -->
								<div class="dpi-cmd-inputs-2">
									<div>
										<label><?php esc_html_e( 'Filter by Article', 'defencepostind' ); ?></label>
										<select id="dpi-cmt-filter-post">
											<option value="all"><?php esc_html_e( 'All Articles', 'defencepostind' ); ?></option>
											<?php foreach ( $data['recentPosts'] as $fp ) : ?>
												<option value="<?php echo (int) $fp->ID; ?>"><?php echo esc_html( wp_trim_words( $fp->post_title ? $fp->post_title : '(Untitled)', 7 ) ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div>
										<label><?php esc_html_e( 'Filter by Status', 'defencepostind' ); ?></label>
										<select id="dpi-cmt-filter-status">
											<option value="all"><?php esc_html_e( 'All (Pending + Approved)', 'defencepostind' ); ?></option>
											<option value="hold"><?php esc_html_e( 'Pending Review Only', 'defencepostind' ); ?></option>
											<option value="approve"><?php esc_html_e( 'Approved Only', 'defencepostind' ); ?></option>
										</select>
									</div>
								</div>

								<!-- Scrollable Comments Queue -->
								<div id="dpi-cmt-list" class="dpi-cmd-list dpi-cmd-list-vscroll">
									<?php if ( empty( $dash_comments ) ) : ?>
										<p class="dpi-cmd-muted" style="margin:4px 0;font-size:12px;"><?php esc_html_e( 'No comments yet. New reader comments will appear here for 1-click moderation.', 'defencepostind' ); ?></p>
									<?php else : ?>
										<?php foreach ( $dash_comments as $cmt ) : ?>
											<?php
											$is_hold    = ( '0' === (string) $cmt->comment_approved );
											$cmt_state  = $is_hold ? 'hold' : 'approve';
											$base_act   = admin_url( 'admin-post.php?action=dpi_dashboard_comment_action&comment_id=' . (int) $cmt->comment_ID );
											$app_url    = wp_nonce_url( $base_act . '&cmt_op=' . ( $is_hold ? 'approve' : 'unapprove' ), 'dpi_dashboard_comment_action' );
											$spam_url   = wp_nonce_url( $base_act . '&cmt_op=spam', 'dpi_dashboard_comment_action' );
											$trash_url  = wp_nonce_url( $base_act . '&cmt_op=trash', 'dpi_dashboard_comment_action' );
											?>
											<div class="dpi-cmt-item" data-cmt-post="<?php echo (int) $cmt->comment_post_ID; ?>" data-cmt-status="<?php echo esc_attr( $cmt_state ); ?>">
												<div class="dpi-cmt-head">
													<div style="min-width:0;">
														<strong style="font-size:12px;color:#0f172a;"><?php echo esc_html( $cmt->comment_author ); ?></strong>
														<span class="dpi-cmd-status <?php echo $is_hold ? 'is-draft' : 'is-publish'; ?>" style="margin-left:5px;"><?php echo $is_hold ? esc_html__( 'Pending', 'defencepostind' ) : esc_html__( 'Approved', 'defencepostind' ); ?></span>
													</div>
													<span class="dpi-cmd-muted" style="font-size:10.5px;white-space:nowrap;"><?php echo esc_html( mysql2date( 'M j · g:i A', $cmt->comment_date ) ); ?></span>
												</div>
												<div class="dpi-cmt-post-ref">
													<?php esc_html_e( 'On:', 'defencepostind' ); ?> <a href="<?php echo esc_url( get_permalink( (int) $cmt->comment_post_ID ) ); ?>" target="_blank" rel="noreferrer"><?php echo esc_html( wp_trim_words( get_the_title( (int) $cmt->comment_post_ID ), 8 ) ); ?></a>
												</div>
												<div class="dpi-cmt-body"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $cmt->comment_content ), 28 ) ); ?></div>
												<div class="dpi-cmt-actions">
													<a href="<?php echo esc_url( $app_url ); ?>" class="button button-small <?php echo $is_hold ? 'button-primary' : ''; ?>"><?php echo $is_hold ? esc_html__( 'Approve', 'defencepostind' ) : esc_html__( 'Unapprove', 'defencepostind' ); ?></a>
													<button type="button" class="button button-small" data-toggle-reply="<?php echo (int) $cmt->comment_ID; ?>"><?php esc_html_e( 'Reply', 'defencepostind' ); ?></button>
													<a href="<?php echo esc_url( $spam_url ); ?>" class="button button-small"><?php esc_html_e( 'Spam', 'defencepostind' ); ?></a>
													<a href="<?php echo esc_url( $trash_url ); ?>" class="button button-small" style="color:#b91c1c;" onclick="return confirm('Move comment to Trash?');"><?php esc_html_e( 'Trash', 'defencepostind' ); ?></a>
												</div>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmt-reply-form is-hidden" id="dpi-reply-box-<?php echo (int) $cmt->comment_ID; ?>">
													<input type="hidden" name="action" value="dpi_dashboard_comment_action">
													<input type="hidden" name="cmt_op" value="reply">
													<input type="hidden" name="comment_id" value="<?php echo (int) $cmt->comment_ID; ?>">
													<?php wp_nonce_field( 'dpi_dashboard_comment_action' ); ?>
													<textarea name="dpi_reply_text" rows="2" required placeholder="<?php esc_attr_e( 'Write official editorial reply...', 'defencepostind' ); ?>"></textarea>
													<div style="display:flex;justify-content:flex-end;gap:6px;margin-top:5px;">
														<button type="button" class="button button-small" data-toggle-reply="<?php echo (int) $cmt->comment_ID; ?>"><?php esc_html_e( 'Cancel', 'defencepostind' ); ?></button>
														<button type="submit" class="button button-small button-primary"><?php esc_html_e( 'Post Reply', 'defencepostind' ); ?></button>
													</div>
												</form>
											</div>
										<?php endforeach; ?>
									<?php endif; ?>
								</div>

								<!-- Per-Post Comment Lock + Hands-Free Autopilot Controls -->
								<?php if ( $can_manage ) : ?>
									<details class="dpi-stk-manual-details" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;">
										<summary><?php esc_html_e( 'Autopilot Spam Rules & Per-Post Comment Lock', 'defencepostind' ); ?></summary>
										<div class="dpi-cmd-field-stack" style="margin-top:8px;">
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-field-stack">
												<input type="hidden" name="action" value="dpi_dashboard_comment_settings">
												<?php wp_nonce_field( 'dpi_dashboard_comment_settings' ); ?>
												<label class="dpi-cmd-toggle">
													<input type="checkbox" name="dpi_cmt_require_login" value="1" <?php checked( $cmt_reg ); ?>>
													<span class="dpi-cmd-switch"></span>
													<span><?php esc_html_e( 'Require Login to Comment', 'defencepostind' ); ?></span>
												</label>
												<label class="dpi-cmd-toggle">
													<input type="checkbox" name="dpi_cmt_manual_hold" value="1" <?php checked( $cmt_mod ); ?>>
													<span class="dpi-cmd-switch"></span>
													<span><?php esc_html_e( 'Hold Every New Comment for Manual Approval', 'defencepostind' ); ?></span>
												</label>
												<label class="dpi-cmd-toggle">
													<input type="checkbox" name="dpi_cmt_prev_approved" value="1" <?php checked( $cmt_prev ); ?>>
													<span class="dpi-cmd-switch"></span>
													<span><?php esc_html_e( 'Auto-Approve Previously Approved Readers', 'defencepostind' ); ?></span>
												</label>
												<div class="dpi-cmd-inputs-2">
													<div>
														<label><?php esc_html_e( 'Hold Comments With Links (≥)', 'defencepostind' ); ?></label>
														<input type="number" min="0" max="10" name="dpi_cmt_max_links" value="<?php echo (int) $cmt_links; ?>">
													</div>
													<div>
														<label><?php esc_html_e( 'Auto-Close After Days (0=Off)', 'defencepostind' ); ?></label>
														<input type="number" min="0" max="365" name="dpi_cmt_close_days" value="<?php echo (int) $cmt_close_d; ?>">
													</div>
												</div>
												<div style="display:flex;justify-content:flex-end;">
													<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Save Autopilot Rules', 'defencepostind' ); ?></button>
												</div>
											</form>

											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="border-top:1px solid #e2e8f0;padding-top:8px;">
												<input type="hidden" name="action" value="dpi_dashboard_comment_action">
												<input type="hidden" name="cmt_op" value="toggle_post_comments">
												<?php wp_nonce_field( 'dpi_dashboard_comment_action' ); ?>
												<label><strong><?php esc_html_e( 'Lock / Unlock Comments on Specific Article', 'defencepostind' ); ?></strong></label>
												<div class="dpi-cmd-inputs-2" style="margin-top:4px;">
													<select name="dpi_lock_post_id">
														<?php foreach ( $data['recentPosts'] as $lp ) : ?>
															<option value="<?php echo (int) $lp->ID; ?>"><?php echo esc_html( wp_trim_words( $lp->post_title ? $lp->post_title : '(Untitled)', 6 ) . ' (' . strtoupper( $lp->comment_status ) . ')' ); ?></option>
														<?php endforeach; ?>
													</select>
													<div style="display:flex;gap:6px;">
														<button type="submit" name="dpi_lock_status" value="closed" class="button button-small" style="flex:1;"><?php esc_html_e( 'Lock', 'defencepostind' ); ?></button>
														<button type="submit" name="dpi_lock_status" value="open" class="button button-small" style="flex:1;"><?php esc_html_e( 'Open', 'defencepostind' ); ?></button>
													</div>
												</div>
											</form>
										</div>
									</details>
								<?php endif; ?>
							</div>
						</div>
					</details>
				<?php endif; ?>

				<!-- Wordfence & UpdraftPlus Backups -->
				<?php if ( $can_manage ) : ?>
					<details class="dpi-cmd-acc-card" id="dpi-ops-security">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-shield-alt"></span>
								<span><?php esc_html_e( 'Wordfence & Backups', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo is_ssl() ? 'is-live-pill-soft' : 'is-warn-pill'; ?>"><?php echo is_ssl() ? esc_html__( 'SSL Active', 'defencepostind' ) : 'HTTP'; ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<div class="dpi-cmd-drawer-grid">
								<div class="dpi-cmd-mini-stat"><span>Wordfence Security</span><strong><?php echo defined( 'WORDFENCE_VERSION' ) ? 'Active v' . esc_html( WORDFENCE_VERSION ) : 'Inactive'; ?></strong></div>
								<div class="dpi-cmd-mini-stat"><span>UpdraftPlus Backups</span><strong><?php echo defined( 'UPDRAFTPLUS_DIR' ) ? 'Active' : 'Inactive'; ?></strong></div>
								<div class="dpi-cmd-mini-stat"><span>Last Updraft Backup</span><strong><?php echo esc_html( $pl['lastBackup'] ); ?></strong></div>
								<div class="dpi-cmd-mini-stat"><span>HTTPS Status</span><strong><?php echo is_ssl() ? 'SSL Active' : 'HTTP'; ?></strong></div>
							</div>
							<div class="dpi-cmd-drawer-actions">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=Wordfence' ) ); ?>" class="button button-primary button-small"><?php esc_html_e( 'Wordfence Dashboard', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=WordfenceScan' ) ); ?>" class="button button-small"><?php esc_html_e( 'Run Security Scan', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=WordfenceWAF' ) ); ?>" class="button button-small"><?php esc_html_e( 'Firewall Rules', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( admin_url( 'options-general.php?page=updraftplus' ) ); ?>" class="button button-small"><?php esc_html_e( 'UpdraftPlus Backup / Restore', 'defencepostind' ); ?></a>
							</div>
						</div>
					</details>

					<!-- Database Cleanup Tool (with Inspect/View before Clean) -->
					<?php
					global $wpdb;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$db_revisions   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$db_draft_trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status IN ('auto-draft', 'trash')" );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$db_spam_cmts   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved IN ('spam', 'trash')" );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$db_exp_trans   = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
							'_transient_timeout_%',
							time()
						)
					);
					$db_bloat_total = $db_revisions + $db_draft_trash + $db_spam_cmts + $db_exp_trans;
					$clean_url_base = admin_url( 'admin-post.php?action=dpi_dashboard_db_cleanup&scope=' );

					// Fetch preview lists so admin can inspect exact items before cleaning.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$rev_preview = $db_revisions > 0 ? $wpdb->get_results(
						"SELECT r.ID, r.post_parent, r.post_modified, r.post_author, p.post_title AS parent_title
						 FROM {$wpdb->posts} r
						 LEFT JOIN {$wpdb->posts} p ON p.ID = r.post_parent
						 WHERE r.post_type = 'revision'
						 ORDER BY r.post_modified DESC
						 LIMIT 50",
						ARRAY_A
					) : array();

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$trash_preview = $db_draft_trash > 0 ? $wpdb->get_results(
						"SELECT ID, post_title, post_type, post_status, post_modified
						 FROM {$wpdb->posts}
						 WHERE post_status IN ('auto-draft', 'trash')
						 ORDER BY post_modified DESC
						 LIMIT 50",
						ARRAY_A
					) : array();

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$spam_preview = $db_spam_cmts > 0 ? $wpdb->get_results(
						"SELECT c.comment_ID, c.comment_author, c.comment_content, c.comment_approved, c.comment_date, p.post_title
						 FROM {$wpdb->comments} c
						 LEFT JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
						 WHERE c.comment_approved IN ('spam', 'trash')
						 ORDER BY c.comment_date DESC
						 LIMIT 50",
						ARRAY_A
					) : array();

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$trans_preview = $db_exp_trans > 0 ? $wpdb->get_results(
						$wpdb->prepare(
							"SELECT option_name, option_value
							 FROM {$wpdb->options}
							 WHERE option_name LIKE %s AND option_value < %d
							 ORDER BY CAST(option_value AS UNSIGNED) ASC
							 LIMIT 50",
							'_transient_timeout_%',
							time()
						),
						ARRAY_A
					) : array();
					?>
					<details class="dpi-cmd-acc-card" id="dpi-ops-db">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-database"></span>
								<span><?php esc_html_e( 'Database Cleanup', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<?php if ( $db_bloat_total > 0 ) : ?>
									<span class="dpi-cmd-acc-pill"><?php echo esc_html( $pl['dbSizeMb'] ); ?> MB &bull; <?php echo (int) $db_bloat_total; ?> <?php esc_html_e( 'Bloat', 'defencepostind' ); ?></span>
								<?php else : ?>
									<span class="dpi-cmd-acc-pill" style="background:#dcfce7;color:#166534;"><?php echo esc_html( $pl['dbSizeMb'] ); ?> MB &bull; <?php esc_html_e( 'Clean', 'defencepostind' ); ?></span>
								<?php endif; ?>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
								<div>
									<span class="dpi-cmd-muted" style="font-size:11.5px;"><?php esc_html_e( 'Inspect items with View before cleaning — never touches live posts, quizzes, polls, or subscribers.', 'defencepostind' ); ?></span>
								</div>
								<?php if ( $db_bloat_total > 0 ) : ?>
									<a href="<?php echo esc_url( wp_nonce_url( $clean_url_base . 'all', 'dpi_dashboard_db_cleanup' ) ); ?>" class="button button-primary button-small" onclick="return confirm('Clean all <?php echo (int) $db_bloat_total; ?> unneeded revisions, trash, spam comments & expired transients?');"><?php echo esc_html( sprintf( __( 'Clean All (%d)', 'defencepostind' ), $db_bloat_total ) ); ?></a>
								<?php else : ?>
									<span class="dpi-qa-flag" style="background:#dcfce7;color:#166534;">&#10003; <?php esc_html_e( 'Database Clean', 'defencepostind' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="dpi-cmd-drawer-grid" style="margin-bottom:8px;">
								<div class="dpi-cmd-mini-stat" style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
									<div><span><?php esc_html_e( 'Post Revisions', 'defencepostind' ); ?></span><strong><?php echo (int) $db_revisions; ?></strong></div>
									<?php if ( $db_revisions > 0 ) : ?>
										<a href="<?php echo esc_url( wp_nonce_url( $clean_url_base . 'revisions', 'dpi_dashboard_db_cleanup' ) ); ?>" class="button button-small" onclick="return confirm('Delete <?php echo (int) $db_revisions; ?> old post revisions?');"><?php esc_html_e( 'Clean', 'defencepostind' ); ?></a>
									<?php endif; ?>
								</div>
								<div class="dpi-cmd-mini-stat" style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
									<div><span><?php esc_html_e( 'Auto-Drafts / Trash', 'defencepostind' ); ?></span><strong><?php echo (int) $db_draft_trash; ?></strong></div>
									<?php if ( $db_draft_trash > 0 ) : ?>
										<a href="<?php echo esc_url( wp_nonce_url( $clean_url_base . 'drafts_trash', 'dpi_dashboard_db_cleanup' ) ); ?>" class="button button-small" onclick="return confirm('Permanently delete <?php echo (int) $db_draft_trash; ?> auto-drafts & trashed items?');"><?php esc_html_e( 'Clean', 'defencepostind' ); ?></a>
									<?php endif; ?>
								</div>
								<div class="dpi-cmd-mini-stat" style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
									<div><span><?php esc_html_e( 'Spam / Trash Comments', 'defencepostind' ); ?></span><strong><?php echo (int) $db_spam_cmts; ?></strong></div>
									<?php if ( $db_spam_cmts > 0 ) : ?>
										<a href="<?php echo esc_url( wp_nonce_url( $clean_url_base . 'comments', 'dpi_dashboard_db_cleanup' ) ); ?>" class="button button-small" onclick="return confirm('Permanently delete <?php echo (int) $db_spam_cmts; ?> spam & trashed comments?');"><?php esc_html_e( 'Clean', 'defencepostind' ); ?></a>
									<?php endif; ?>
								</div>
								<div class="dpi-cmd-mini-stat" style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
									<div><span><?php esc_html_e( 'Expired Transients', 'defencepostind' ); ?></span><strong><?php echo (int) $db_exp_trans; ?></strong></div>
									<?php if ( $db_exp_trans > 0 ) : ?>
										<a href="<?php echo esc_url( wp_nonce_url( $clean_url_base . 'transients', 'dpi_dashboard_db_cleanup' ) ); ?>" class="button button-small"><?php esc_html_e( 'Clean', 'defencepostind' ); ?></a>
									<?php endif; ?>
								</div>
							</div>

							<!-- Collapsible Inspect / View Panels for Every Cleanup Bucket -->
							<?php if ( $db_bloat_total > 0 ) : ?>
								<div style="display:flex;flex-direction:column;gap:6px;">
									<?php if ( ! empty( $rev_preview ) ) : ?>
										<details class="dpi-stk-manual-details" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
											<summary style="cursor:pointer;font-size:12px;font-weight:700;color:#0f172a;"><?php echo esc_html( sprintf( __( 'View Post Revisions (%d)', 'defencepostind' ), $db_revisions ) ); ?></summary>
											<div class="dpi-cmd-list dpi-cmd-list-vscroll" style="max-height:180px;margin-top:8px;">
												<?php foreach ( $rev_preview as $rv ) : ?>
													<div class="dpi-cmd-row" style="padding:6px 8px;background:#f8fafc;border-radius:6px;">
														<div class="dpi-cmd-row-main">
															<strong style="font-size:12px;"><?php echo esc_html( $rv['parent_title'] ? $rv['parent_title'] : sprintf( __( 'Parent #%d', 'defencepostind' ), (int) $rv['post_parent'] ) ); ?></strong>
															<div class="dpi-cmd-row-meta">
																<span><?php esc_html_e( 'Revision', 'defencepostind' ); ?> #<?php echo (int) $rv['ID']; ?></span>
																<span>&bull;</span>
																<span><?php echo esc_html( mysql2date( 'M j, Y · g:i A', $rv['post_modified'] ) ); ?></span>
															</div>
														</div>
														<div class="dpi-cmd-row-actions">
															<a href="<?php echo esc_url( admin_url( 'revision.php?revision=' . (int) $rv['ID'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Inspect →', 'defencepostind' ); ?></a>
														</div>
													</div>
												<?php endforeach; ?>
											</div>
										</details>
									<?php endif; ?>

									<?php if ( ! empty( $trash_preview ) ) : ?>
										<details class="dpi-stk-manual-details" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
											<summary style="cursor:pointer;font-size:12px;font-weight:700;color:#0f172a;"><?php echo esc_html( sprintf( __( 'View Auto-Drafts & Trashed Items (%d)', 'defencepostind' ), $db_draft_trash ) ); ?></summary>
											<div class="dpi-cmd-list dpi-cmd-list-vscroll" style="max-height:180px;margin-top:8px;">
												<?php foreach ( $trash_preview as $tr ) : ?>
													<div class="dpi-cmd-row" style="padding:6px 8px;background:#f8fafc;border-radius:6px;">
														<div class="dpi-cmd-row-main">
															<strong style="font-size:12px;"><?php echo esc_html( $tr['post_title'] ? $tr['post_title'] : __( '(Auto-Draft / Untitled)', 'defencepostind' ) ); ?></strong>
															<div class="dpi-cmd-row-meta">
																<span class="dpi-qa-flag <?php echo 'trash' === $tr['post_status'] ? 'is-red' : 'is-amber'; ?>"><?php echo esc_html( ucfirst( $tr['post_status'] ) ); ?></span>
																<span><?php echo esc_html( $tr['post_type'] ); ?></span>
																<span>&bull;</span>
																<span><?php echo esc_html( mysql2date( 'M j, Y · g:i A', $tr['post_modified'] ) ); ?></span>
															</div>
														</div>
														<?php if ( 'trash' === $tr['post_status'] ) : ?>
															<div class="dpi-cmd-row-actions">
																<a href="<?php echo esc_url( admin_url( 'edit.php?post_status=trash&post_type=' . rawurlencode( $tr['post_type'] ) ) ); ?>" class="button button-small"><?php esc_html_e( 'Open Trash →', 'defencepostind' ); ?></a>
															</div>
														<?php endif; ?>
													</div>
												<?php endforeach; ?>
											</div>
										</details>
									<?php endif; ?>

									<?php if ( ! empty( $spam_preview ) ) : ?>
										<details class="dpi-stk-manual-details" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
											<summary style="cursor:pointer;font-size:12px;font-weight:700;color:#0f172a;"><?php echo esc_html( sprintf( __( 'View Spam & Trashed Comments (%d)', 'defencepostind' ), $db_spam_cmts ) ); ?></summary>
											<div class="dpi-cmd-list dpi-cmd-list-vscroll" style="max-height:180px;margin-top:8px;">
												<?php foreach ( $spam_preview as $sc ) : ?>
													<div class="dpi-cmd-row" style="padding:6px 8px;background:#f8fafc;border-radius:6px;">
														<div class="dpi-cmd-row-main">
															<strong style="font-size:12px;"><?php echo esc_html( $sc['comment_author'] ); ?></strong>
															<span class="dpi-qa-flag <?php echo 'spam' === $sc['comment_approved'] ? 'is-red' : 'is-amber'; ?>" style="margin-left:5px;"><?php echo esc_html( ucfirst( $sc['comment_approved'] ) ); ?></span>
															<div class="dpi-cmd-row-meta">
																<span><?php echo esc_html( wp_trim_words( wp_strip_all_tags( (string) $sc['comment_content'] ), 14 ) ); ?></span>
																<span>&bull;</span>
																<span><?php echo esc_html( mysql2date( 'M j, Y', $sc['comment_date'] ) ); ?></span>
															</div>
														</div>
														<div class="dpi-cmd-row-actions">
															<a href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_status=' . rawurlencode( $sc['comment_approved'] ) ) ); ?>" class="button button-small"><?php esc_html_e( 'Open →', 'defencepostind' ); ?></a>
														</div>
													</div>
												<?php endforeach; ?>
											</div>
										</details>
									<?php endif; ?>

									<?php if ( ! empty( $trans_preview ) ) : ?>
										<details class="dpi-stk-manual-details" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
											<summary style="cursor:pointer;font-size:12px;font-weight:700;color:#0f172a;"><?php echo esc_html( sprintf( __( 'View Expired Cache Transients (%d)', 'defencepostind' ), $db_exp_trans ) ); ?></summary>
											<div class="dpi-cmd-list dpi-cmd-list-vscroll" style="max-height:180px;margin-top:8px;">
												<?php foreach ( $trans_preview as $tp ) : ?>
													<?php $t_key = preg_replace( '/^_transient_timeout_/', '', (string) $tp['option_name'] ); ?>
													<div class="dpi-cmd-row" style="padding:5px 8px;background:#f8fafc;border-radius:6px;">
														<div class="dpi-cmd-row-main">
															<code style="font-size:11px;"><?php echo esc_html( $t_key ); ?></code>
															<span class="dpi-cmd-muted" style="font-size:10.5px;margin-left:6px;"><?php esc_html_e( 'Expired:', 'defencepostind' ); ?> <?php echo esc_html( wp_date( 'M j, Y · g:i A', (int) $tp['option_value'] ) ); ?></span>
														</div>
													</div>
												<?php endforeach; ?>
											</div>
										</details>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</details>

					<!-- LiteSpeed Cache -->
					<details class="dpi-cmd-acc-card" id="dpi-ops-litespeed">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-performance"></span>
								<span><?php esc_html_e( 'LiteSpeed Cache', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo $pl['objCache'] ? 'is-live-pill-soft' : ''; ?>"><?php echo $pl['objCache'] ? esc_html__( 'Object Cache ON', 'defencepostind' ) : esc_html__( 'Speed & Cache', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<div class="dpi-cmd-drawer-grid">
								<div class="dpi-cmd-mini-stat"><span>LiteSpeed Plugin</span><strong><?php echo defined( 'LSCWP_V' ) ? 'Active v' . esc_html( LSCWP_V ) : 'Inactive'; ?></strong></div>
								<div class="dpi-cmd-mini-stat"><span>Object Cache Drop-in</span><strong><?php echo $pl['objCache'] ? 'Enabled' : 'Not Active'; ?></strong></div>
								<div class="dpi-cmd-mini-stat"><span>Theme Asset Version</span><strong>v<?php echo esc_html( DPI_THEME_VERSION ); ?></strong></div>
							</div>
							<div class="dpi-cmd-drawer-actions">
								<a href="<?php echo esc_url( $purge_all_url ); ?>" class="button button-primary button-small"><?php esc_html_e( 'Purge All Cache Now', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( $purge_obj_url ); ?>" class="button button-small"><?php esc_html_e( 'Flush Object Cache', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( $flush_perm_url ); ?>" class="button button-small"><?php esc_html_e( 'Flush Permalinks', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=litespeed-cache' ) ); ?>" class="button button-small"><?php esc_html_e( 'Cache Settings →', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=litespeed-page_optm' ) ); ?>" class="button button-small"><?php esc_html_e( 'Page Optimization →', 'defencepostind' ); ?></a>
							</div>
						</div>
					</details>

					<!-- Tactical Maintenance Mode Switch -->
					<?php
					$maint_on  = '1' === get_option( 'dpi_maintenance_mode', '0' );
					$maint_hd  = (string) get_option( 'dpi_maintenance_headline', 'Scheduled Systems Upgrade in Progress' );
					$maint_msg = (string) get_option( 'dpi_maintenance_message', 'DefencePostInd is performing a scheduled infrastructure upgrade. Live defence intelligence dispatches and quizzes will resume shortly.' );
					$maint_eta = (string) get_option( 'dpi_maintenance_eta', '' );
					?>
					<details class="dpi-cmd-acc-card" id="dpi-ops-maint">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-hammer"></span>
								<span><?php esc_html_e( 'Maintenance Mode', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<?php if ( $maint_on ) : ?>
									<span class="dpi-cmd-acc-pill" style="background:#fee2e2;color:#b91c1c;"><?php esc_html_e( 'MAINTENANCE ON', 'defencepostind' ); ?></span>
								<?php else : ?>
									<span class="dpi-cmd-acc-pill" style="background:#dcfce7;color:#166534;"><?php esc_html_e( 'Site Live (OFF)', 'defencepostind' ); ?></span>
								<?php endif; ?>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-field-stack">
								<input type="hidden" name="action" value="dpi_dashboard_maintenance">
								<?php wp_nonce_field( 'dpi_dashboard_maintenance' ); ?>
								<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
									<span class="dpi-cmd-muted" style="font-size:11.5px;"><?php esc_html_e( 'Visitors see a branded HTTP 503 maintenance page; Admins & Editors browse normally.', 'defencepostind' ); ?></span>
									<span class="dpi-qa-flag <?php echo $maint_on ? 'is-red' : 'is-slate'; ?>"><?php echo $maint_on ? esc_html__( 'MAINTENANCE ON', 'defencepostind' ) : esc_html__( 'Site Live (OFF)', 'defencepostind' ); ?></span>
								</div>

								<label class="dpi-cmd-toggle" style="background:<?php echo $maint_on ? '#fef2f2' : '#ffffff'; ?>;border-color:<?php echo $maint_on ? '#fecaca' : '#e2e8f0'; ?>;">
									<input type="checkbox" name="dpi_maint_enabled" value="1" <?php checked( $maint_on ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><strong><?php esc_html_e( 'Enable Maintenance Mode for Public Visitors', 'defencepostind' ); ?></strong></span>
								</label>

								<div class="dpi-cmd-inputs-2">
									<div>
										<label><?php esc_html_e( 'Maintenance Headline', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_maint_headline" value="<?php echo esc_attr( $maint_hd ); ?>">
									</div>
									<div>
										<label><?php esc_html_e( 'Optional ETA (e.g., Back in 30 mins)', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_maint_eta" value="<?php echo esc_attr( $maint_eta ); ?>" placeholder="<?php esc_attr_e( 'Optional return estimate...', 'defencepostind' ); ?>">
									</div>
								</div>
								<div>
									<label><?php esc_html_e( 'Visitor Message', 'defencepostind' ); ?></label>
									<textarea name="dpi_maint_message" rows="2"><?php echo esc_textarea( $maint_msg ); ?></textarea>
								</div>
								<div style="display:flex;justify-content:flex-end;">
									<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Save Maintenance Settings', 'defencepostind' ); ?></button>
								</div>
							</form>
						</div>
					</details>
				<?php endif; ?>
			</div>

			<!-- Right: 4 Separate Collapsible Control Dropdown Cards + Quiz Arena Monitor -->
			<div class="dpi-cmd-col-stack">
				<?php if ( $can_manage ) : ?>
					<?php
					$enabled_modules = 0;
					foreach ( $toggles as $t_info ) {
						if ( ! empty( $t_info[1] ) ) {
							++$enabled_modules;
						}
					}
					$stocks_live_count = ( is_array( $stocks_cached_preview ) && ! empty( $stocks_cached_preview['items'] ) ) ? count( $stocks_cached_preview['items'] ) : 0;
					$linked_socials    = 0;
					foreach ( $socials as $s_row ) {
						if ( '' !== trim( (string) $s_row[1] ) ) {
							++$linked_socials;
						}
					}
					?>

					<!-- Dropdown Card 1: Site Modules -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-admin-settings"></span>
								<span><?php esc_html_e( 'Modules', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill"><?php echo (int) $enabled_modules . '/' . count( $toggles ); ?> <?php esc_html_e( 'Active', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="general">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-toggles" style="margin-bottom:0;">
								<?php foreach ( $toggles as $key => $info ) : ?>
									<label class="dpi-cmd-toggle">
										<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( $info[1] ); ?>>
										<span class="dpi-cmd-switch"></span>
										<span><?php echo esc_html( $info[0] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>

							<div class="dpi-cmd-form-foot">
								<a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'Visual Customizer →', 'defencepostind' ); ?></a>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Modules', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 2: Key Weapon Systems & Tags Manager (shown only when Weapon Tags module is enabled) -->
					<?php if ( ! empty( $toggles['dpi_show_tags'][1] ) ) : ?>
					<?php
					$wtag_cfg   = function_exists( 'defencepostind_weapon_tags_get_settings' )
						? defencepostind_weapon_tags_get_settings()
						: array(
							'mode'                => 'trending',
							'limit'               => 14,
							'curated'             => array(),
							'auto_tag_on_publish' => true,
						);
					$all_wtags  = get_tags(
						array(
							'hide_empty' => false,
							'orderby'    => 'count',
							'order'      => 'DESC',
							'number'     => 60,
						)
					);
					if ( is_wp_error( $all_wtags ) ) {
						$all_wtags = array();
					}
					$wtag_open = isset( $_GET['dpi_tab'] ) && 'weapon_tags' === sanitize_key( wp_unslash( $_GET['dpi_tab'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					if ( 'curated' === $wtag_cfg['mode'] ) {
						$wtag_pill = sprintf( __( 'Curated (%d)', 'defencepostind' ), count( $wtag_cfg['curated'] ) );
					} elseif ( 'trending' === $wtag_cfg['mode'] ) {
						$wtag_pill = sprintf( __( 'Trending • %d tags', 'defencepostind' ), count( $all_wtags ) );
					} else {
						$wtag_pill = sprintf( __( 'Auto • %d tags', 'defencepostind' ), count( $all_wtags ) );
					}
					?>
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls"<?php echo $wtag_open ? ' open' : ''; ?>>
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-tag"></span>
								<span><?php esc_html_e( 'Key Weapon Systems & Tags', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill is-live-pill-soft"><?php echo esc_html( $wtag_pill ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-field-stack">
								<input type="hidden" name="action" value="dpi_dashboard_controls_save">
								<input type="hidden" name="dpi_control_tab" value="weapon_tags">
								<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

								<div class="dpi-wtag-mode-grid">
									<div>
										<label class="dpi-cmd-label" for="dpi-wtag-mode"><?php esc_html_e( 'Sidebar Tag Source', 'defencepostind' ); ?></label>
										<select id="dpi-wtag-mode" name="dpi_wtag_mode" class="dpi-cmd-input">
											<option value="trending" <?php selected( $wtag_cfg['mode'], 'trending' ); ?>><?php esc_html_e( 'Trending — Auto from Top-Read & Trending Posts', 'defencepostind' ); ?></option>
											<option value="auto" <?php selected( $wtag_cfg['mode'], 'auto' ); ?>><?php esc_html_e( 'Auto — Most Used WordPress Post Tags', 'defencepostind' ); ?></option>
											<option value="curated" <?php selected( $wtag_cfg['mode'], 'curated' ); ?>><?php esc_html_e( 'Curated — Hand-Picked Weapon Tags', 'defencepostind' ); ?></option>
										</select>
									</div>
									<div>
										<label class="dpi-cmd-label" for="dpi-wtag-limit"><?php esc_html_e( 'Max Count', 'defencepostind' ); ?></label>
										<input id="dpi-wtag-limit" type="number" name="dpi_wtag_limit" min="4" max="30" value="<?php echo (int) $wtag_cfg['limit']; ?>" class="dpi-cmd-input">
									</div>
								</div>

								<label class="dpi-cmd-toggle" style="margin:2px 0;">
									<input type="checkbox" name="dpi_wtag_auto_pub" value="1" <?php checked( ! empty( $wtag_cfg['auto_tag_on_publish'] ) ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><?php esc_html_e( 'Auto-detect & attach weapon tags when publishing new posts', 'defencepostind' ); ?></span>
								</label>

								<div>
									<label class="dpi-cmd-label" for="dpi-wtag-curated"><?php esc_html_e( 'Curated / Pinned Weapon Systems (comma-separated)', 'defencepostind' ); ?></label>
									<textarea id="dpi-wtag-curated" name="dpi_wtag_curated" rows="2" class="dpi-cmd-input" placeholder="AMCA, BrahMos, Zorawar, Project Kusha, INS Vikrant, DRDO"><?php echo esc_textarea( implode( ', ', $wtag_cfg['curated'] ) ); ?></textarea>
									<span class="dpi-cmd-muted" style="font-size:10.5px;display:block;margin-top:3px;">
										<?php esc_html_e( 'Trending mode automatically extracts weapon systems from your most-read posts. Curated mode uses the list above.', 'defencepostind' ); ?>
									</span>
								</div>

								<div class="dpi-cmd-form-foot" style="margin-top:2px;">
									<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=post_tag' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'All WP Tags →', 'defencepostind' ); ?></a>
									<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Tag Display', 'defencepostind' ); ?></button>
								</div>
							</form>

							<div class="dpi-wtag-divider"></div>

							<!-- 1-Click Auto-Tag Existing Published Posts -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;padding:8px 10px;border-radius:8px;background:#fff7ed;border:1px solid #fed7aa;">
								<input type="hidden" name="action" value="dpi_dashboard_tag_action">
								<input type="hidden" name="dpi_tag_op" value="auto_tag_all">
								<?php wp_nonce_field( 'dpi_dashboard_tag_action' ); ?>
								<span style="font-size:11.5px;color:#9a3412;font-weight:600;line-height:1.3;">
									<?php esc_html_e( 'Scan published posts & auto-attach weapon tags from headlines:', 'defencepostind' ); ?>
								</span>
								<button type="submit" class="button button-small" style="white-space:nowrap;border-color:#ea580c;color:#c2410c;font-weight:700;">
									<?php esc_html_e( 'Auto-Tag Posts Now', 'defencepostind' ); ?>
								</button>
							</form>

							<!-- Inline Add New WP Post Tag -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-wtag-add-form">
								<input type="hidden" name="action" value="dpi_dashboard_tag_action">
								<input type="hidden" name="dpi_tag_op" value="create">
								<?php wp_nonce_field( 'dpi_dashboard_tag_action' ); ?>
								<input type="text" name="dpi_tag_name" class="dpi-cmd-input" placeholder="<?php esc_attr_e( 'Add new WordPress tag (e.g. Tejas Mk2)...', 'defencepostind' ); ?>" required maxlength="60">
								<button type="submit" class="button"><?php esc_html_e( '+ Add Tag', 'defencepostind' ); ?></button>
							</form>

							<!-- Existing WP Post Tags with Inline Rename & Delete -->
							<?php if ( ! empty( $all_wtags ) ) : ?>
								<div class="dpi-wtag-list">
									<?php foreach ( $all_wtags as $wt_obj ) : ?>
										<div class="dpi-wtag-row">
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-wtag-rename-form">
												<input type="hidden" name="action" value="dpi_dashboard_tag_action">
												<input type="hidden" name="dpi_tag_op" value="rename">
												<input type="hidden" name="dpi_tag_id" value="<?php echo (int) $wt_obj->term_id; ?>">
												<?php wp_nonce_field( 'dpi_dashboard_tag_action' ); ?>
												<span class="dpi-wtag-hash">#</span>
												<input type="text" name="dpi_tag_name" value="<?php echo esc_attr( $wt_obj->name ); ?>" class="dpi-wtag-inline-input" required maxlength="60" aria-label="<?php esc_attr_e( 'Rename tag', 'defencepostind' ); ?>">
												<span class="dpi-wtag-cnt" title="<?php esc_attr_e( 'Published posts using this tag', 'defencepostind' ); ?>"><?php echo (int) $wt_obj->count; ?></span>
												<button type="submit" class="button button-small"><?php esc_html_e( 'Rename', 'defencepostind' ); ?></button>
											</form>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Delete tag #<?php echo esc_js( $wt_obj->name ); ?>?');">
												<input type="hidden" name="action" value="dpi_dashboard_tag_action">
												<input type="hidden" name="dpi_tag_op" value="delete">
												<input type="hidden" name="dpi_tag_id" value="<?php echo (int) $wt_obj->term_id; ?>">
												<?php wp_nonce_field( 'dpi_dashboard_tag_action' ); ?>
												<button type="submit" class="dpi-wtag-del-btn" title="<?php esc_attr_e( 'Delete tag', 'defencepostind' ); ?>">&times;</button>
											</form>
										</div>
									<?php endforeach; ?>
								</div>
							<?php else : ?>
								<p class="dpi-cmd-muted" style="font-size:11.5px;margin:8px 0 0;">
									<?php esc_html_e( 'No WordPress Post Tags created yet. Add one above or add tags while writing posts.', 'defencepostind' ); ?>
								</p>
							<?php endif; ?>
						</div>
					</details>
					<?php endif; ?>

					<!-- Dropdown Card 3: Defense Stocks -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-chart-line"></span>
								<span><?php esc_html_e( 'Defense Stocks', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill is-live-pill-soft"><?php echo (int) $stocks_live_count; ?> <?php echo esc_html( $preview_reg ); ?> &bull; <?php echo (int) $stocks_cfg['cache_minutes']; ?>m</span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="stocks">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<div class="dpi-stk-head-bar">
									<div style="min-width:0;">
										<strong style="font-size:12.5px;"><?php esc_html_e( 'Geo-Based Defense Stocks Engine', 'defencepostind' ); ?></strong>
										<div class="dpi-cmd-muted" style="font-size:11px;"><?php esc_html_e( 'Auto-detects visitor location & ranks regional top performers.', 'defencepostind' ); ?></div>
									</div>
									<a href="<?php echo esc_url( $stocks_refresh_url ); ?>" class="button button-small" style="white-space:nowrap;flex-shrink:0;" title="<?php esc_attr_e( 'Clear cache & fetch live prices now', 'defencepostind' ); ?>">&#8635; <?php esc_html_e( 'Refresh Now', 'defencepostind' ); ?></a>
								</div>

								<div class="dpi-cmd-inputs-2">
									<div>
										<label><?php esc_html_e( 'Market Data Source', 'defencepostind' ); ?></label>
										<select name="dpi_stocks_provider" id="dpi-stocks-provider-select">
											<option value="yahoo" <?php selected( $stocks_cfg['provider'], 'yahoo' ); ?>><?php esc_html_e( 'Yahoo Finance (Free)', 'defencepostind' ); ?></option>
											<option value="twelvedata" <?php selected( $stocks_cfg['provider'], 'twelvedata' ); ?>><?php esc_html_e( 'Twelve Data (API Key)', 'defencepostind' ); ?></option>
										</select>
									</div>
									<div>
										<label><?php esc_html_e( 'Ranking Order', 'defencepostind' ); ?></label>
										<select name="dpi_stocks_sort_by">
											<option value="top_gainers" <?php selected( $stocks_cfg['sort_by'], 'top_gainers' ); ?>><?php esc_html_e( 'Top Gainers (% ↓)', 'defencepostind' ); ?></option>
											<option value="top_movers" <?php selected( $stocks_cfg['sort_by'], 'top_movers' ); ?>><?php esc_html_e( 'Biggest Movers (|%| ↓)', 'defencepostind' ); ?></option>
											<option value="watchlist" <?php selected( $stocks_cfg['sort_by'], 'watchlist' ); ?>><?php esc_html_e( 'Watchlist Order', 'defencepostind' ); ?></option>
										</select>
									</div>
								</div>

								<div id="dpi-stocks-apikey-row" class="dpi-stk-apikey-row <?php echo 'twelvedata' !== $stocks_cfg['provider'] ? 'is-hidden' : ''; ?>">
									<label><?php esc_html_e( 'Twelve Data API Key', 'defencepostind' ); ?> <?php if ( ! empty( $stocks_cfg['api_key'] ) ) : ?><span class="dpi-stk-saved-badge"><?php esc_html_e( 'Key Saved', 'defencepostind' ); ?></span><?php endif; ?></label>
									<div style="display:flex;gap:8px;align-items:center;">
										<input type="password" name="dpi_stocks_api_key" value="" autocomplete="new-password" placeholder="<?php echo ! empty( $stocks_cfg['api_key'] ) ? esc_attr__( 'Leave blank to keep saved key...', 'defencepostind' ) : esc_attr__( 'Paste Twelve Data API key...', 'defencepostind' ); ?>">
										<?php if ( ! empty( $stocks_cfg['api_key'] ) ) : ?>
											<label style="white-space:nowrap;font-size:11px;display:flex;align-items:center;gap:4px;margin:0;"><input type="checkbox" name="dpi_stocks_clear_api_key" value="1"> <?php esc_html_e( 'Clear', 'defencepostind' ); ?></label>
										<?php endif; ?>
									</div>
								</div>

								<div class="dpi-cmd-inputs-2">
									<div>
										<label><?php esc_html_e( 'Auto-Refresh Interval', 'defencepostind' ); ?></label>
										<select name="dpi_stocks_cache_minutes">
											<option value="1" <?php selected( (int) $stocks_cfg['cache_minutes'], 1 ); ?>>1 min</option>
											<option value="2" <?php selected( (int) $stocks_cfg['cache_minutes'], 2 ); ?>>2 min</option>
											<option value="5" <?php selected( (int) $stocks_cfg['cache_minutes'], 5 ); ?>>5 min</option>
											<option value="15" <?php selected( (int) $stocks_cfg['cache_minutes'], 15 ); ?>>15 min</option>
											<option value="30" <?php selected( (int) $stocks_cfg['cache_minutes'], 30 ); ?>>30 min</option>
											<option value="60" <?php selected( (int) $stocks_cfg['cache_minutes'], 60 ); ?>>60 min</option>
										</select>
									</div>
									<div>
										<label><?php esc_html_e( 'Default Region', 'defencepostind' ); ?></label>
										<select name="dpi_stocks_default_region">
											<?php foreach ( $stocks_regions as $r_code => $r_meta ) : ?>
												<option value="<?php echo esc_attr( $r_code ); ?>" <?php selected( $stocks_cfg['default_region'], $r_code ); ?>><?php echo esc_html( $r_meta['label'] ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>

								<!-- Regional Watchlists Editor -->
								<div class="dpi-stk-wl-box">
									<div class="dpi-stk-wl-head">
										<label style="margin:0;"><strong><?php esc_html_e( 'Regional Watchlists', 'defencepostind' ); ?></strong> <span class="dpi-cmd-muted">(SYMBOL:Label)</span></label>
										<div class="dpi-stk-wl-tabs">
											<?php foreach ( $stocks_regions as $r_code => $r_meta ) : ?>
												<button type="button" class="dpi-stk-wl-tab <?php echo $r_code === $preview_reg ? 'is-active' : ''; ?>" data-wl-region="<?php echo esc_attr( $r_code ); ?>"><?php echo esc_html( $r_meta['short'] ); ?></button>
											<?php endforeach; ?>
										</div>
									</div>
									<?php foreach ( $stocks_regions as $r_code => $r_meta ) : ?>
										<?php $wl_val = isset( $stocks_cfg['watchlists'][ $r_code ] ) ? $stocks_cfg['watchlists'][ $r_code ] : $r_meta['default']; ?>
										<div class="dpi-stk-wl-panel <?php echo $r_code === $preview_reg ? 'is-active' : ''; ?>" data-wl-panel="<?php echo esc_attr( $r_code ); ?>">
											<textarea name="dpi_stocks_wl_<?php echo esc_attr( strtolower( $r_code ) ); ?>" rows="3"><?php echo esc_textarea( $wl_val ); ?></textarea>
										</div>
									<?php endforeach; ?>
								</div>

								<!-- Live Auto-Refreshing Quotes Preview -->
								<div class="dpi-stk-preview-box" id="dpi-dash-stk-preview" data-active-region="<?php echo esc_attr( $preview_reg ); ?>">
									<div class="dpi-stk-preview-head">
										<span id="dpi-dash-stk-head"><strong><?php echo esc_html( is_array( $stocks_cached_preview ) && ! empty( $stocks_cached_preview['regionLabel'] ) ? $stocks_cached_preview['regionLabel'] : 'India Defense' ); ?></strong> &bull; <?php echo esc_html( is_array( $stocks_cached_preview ) && ! empty( $stocks_cached_preview['provider'] ) ? strtoupper( $stocks_cached_preview['provider'] ) : 'YAHOO' ); ?> (<?php echo (int) $stocks_live_count; ?>)</span>
										<span id="dpi-dash-stk-ts" class="dpi-cmd-muted"><?php echo esc_html( is_array( $stocks_cached_preview ) && ! empty( $stocks_cached_preview['updatedHuman'] ) ? $stocks_cached_preview['updatedHuman'] : 'Syncing...' ); ?></span>
									</div>
									<div id="dpi-dash-stk-grid" class="dpi-stk-preview-grid">
										<?php if ( is_array( $stocks_cached_preview ) && ! empty( $stocks_cached_preview['items'] ) ) : ?>
											<?php foreach ( $stocks_cached_preview['items'] as $q_item ) : ?>
												<div class="dpi-stk-chip">
													<span class="dpi-stk-chip-sym"><?php echo esc_html( $q_item['label'] ); ?></span>
													<strong><?php echo esc_html( $q_item['price'] ); ?></strong>
													<em class="<?php echo ! empty( $q_item['isNeg'] ) ? 'is-neg' : 'is-pos'; ?>"><?php echo esc_html( $q_item['change'] ); ?></em>
												</div>
											<?php endforeach; ?>
										<?php endif; ?>
									</div>
								</div>
							</div>
							<div class="dpi-cmd-form-foot">
								<span class="dpi-cmd-muted"><?php esc_html_e( 'Saves stock settings, clears transients & purges cache.', 'defencepostind' ); ?></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Defense Stocks', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 3: Defense Expo -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-star-filled"></span>
								<span><?php echo esc_html( $expo_tab_lbl ? $expo_tab_lbl : __( 'Defense Expo', 'defencepostind' ) ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo $expo_on ? 'is-live-pill-soft' : ''; ?>"><?php echo $expo_on ? esc_html__( 'ON • Spotlight 1', 'defencepostind' ) : esc_html__( 'OFF', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="expo">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<label class="dpi-cmd-toggle">
									<input type="checkbox" name="dpi_expo_enabled" value="1" <?php checked( $expo_on ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><?php esc_html_e( 'Enable Spotlight Tab #1 on Header', 'defencepostind' ); ?></span>
								</label>
								<div class="dpi-cmd-inputs-2">
									<div><label><?php esc_html_e( 'Header Tab Name', 'defencepostind' ); ?></label><input type="text" name="dpi_expo_tab_label" value="<?php echo esc_attr( $expo_tab_lbl ); ?>"></div>
									<div><label><?php esc_html_e( 'Badge', 'defencepostind' ); ?></label><input type="text" name="dpi_expo_badge" value="<?php echo esc_attr( $expo_badge ); ?>"></div>
								</div>
								<div class="dpi-cmd-inputs-2">
									<div><label><?php esc_html_e( 'CTA Button Label', 'defencepostind' ); ?></label><input type="text" name="dpi_expo_cta_label" value="<?php echo esc_attr( $expo_cta_lbl ); ?>"></div>
									<div><label><?php esc_html_e( 'CTA URL (blank = latest article)', 'defencepostind' ); ?></label><input type="url" name="dpi_expo_cta_url" value="<?php echo esc_attr( $expo_cta_url ); ?>"></div>
								</div>
								<div><label><?php esc_html_e( 'Headline / Title', 'defencepostind' ); ?></label><input type="text" name="dpi_expo_title" value="<?php echo esc_attr( $expo_title ); ?>"></div>
								<div><label><?php esc_html_e( 'Summary', 'defencepostind' ); ?></label><textarea name="dpi_expo_desc" rows="2"><?php echo esc_textarea( $expo_desc ); ?></textarea></div>
							</div>
							<div class="dpi-cmd-form-foot">
								<span class="dpi-cmd-muted"><?php esc_html_e( 'Updates Header Spotlight #1 tab live.', 'defencepostind' ); ?></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Spotlight #1', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 3b: Header Spotlight #2 (Customizable Tab Next to Defense Expo) -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-awards"></span>
								<span><?php echo esc_html( $spot2_tab_lbl ? $spot2_tab_lbl : __( 'Strategic Spotlight', 'defencepostind' ) ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo $spot2_on ? 'is-live-pill-soft' : ''; ?>"><?php echo $spot2_on ? esc_html__( 'ON • Spotlight 2', 'defencepostind' ) : esc_html__( 'OFF', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="spot2">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<label class="dpi-cmd-toggle">
									<input type="checkbox" name="dpi_spot2_enabled" value="1" <?php checked( $spot2_on ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><?php esc_html_e( 'Enable Spotlight Tab #2 on Header', 'defencepostind' ); ?></span>
								</label>
								<div class="dpi-cmd-inputs-2">
									<div><label><?php esc_html_e( 'Header Tab Name', 'defencepostind' ); ?></label><input type="text" name="dpi_spot2_tab_label" value="<?php echo esc_attr( $spot2_tab_lbl ); ?>"></div>
									<div><label><?php esc_html_e( 'Badge', 'defencepostind' ); ?></label><input type="text" name="dpi_spot2_badge" value="<?php echo esc_attr( $spot2_badge ); ?>"></div>
								</div>
								<div class="dpi-cmd-inputs-2">
									<div><label><?php esc_html_e( 'CTA Button Label', 'defencepostind' ); ?></label><input type="text" name="dpi_spot2_cta_label" value="<?php echo esc_attr( $spot2_cta_lbl ); ?>"></div>
									<div><label><?php esc_html_e( 'CTA URL (blank = /quizzes/)', 'defencepostind' ); ?></label><input type="url" name="dpi_spot2_cta_url" value="<?php echo esc_attr( $spot2_cta_url ); ?>"></div>
								</div>
								<div><label><?php esc_html_e( 'Headline / Title', 'defencepostind' ); ?></label><input type="text" name="dpi_spot2_title" value="<?php echo esc_attr( $spot2_title ); ?>"></div>
								<div><label><?php esc_html_e( 'Summary', 'defencepostind' ); ?></label><textarea name="dpi_spot2_desc" rows="2"><?php echo esc_textarea( $spot2_desc ); ?></textarea></div>
							</div>
							<div class="dpi-cmd-form-foot">
								<span class="dpi-cmd-muted"><?php esc_html_e( 'Updates Header Spotlight #2 tab live.', 'defencepostind' ); ?></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Spotlight #2', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 4: Defence Polls (100% Real Votes — Managed like Quizzes) -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-chart-pie"></span>
								<span><?php esc_html_e( 'Defence Polls', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo ( is_array( $active_poll ) && $active_poll['isOpen'] ) ? 'is-live-pill-soft' : ''; ?>">
									<?php echo is_array( $active_poll ) ? (int) $active_poll['totalVotes'] . ' ' . esc_html__( 'Real Votes', 'defencepostind' ) : esc_html__( 'No Active Poll', 'defencepostind' ); ?>
								</span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<div class="dpi-cmd-acc-body">
							<div class="dpi-cmd-field-stack">
								<?php if ( is_array( $active_poll ) ) : ?>
									<?php $poll_csv_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_poll_export_csv&poll_id=' . $active_poll['id'] ), 'dpi_poll_export_csv' ); ?>
									<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
										<strong style="font-size:12.5px;color:#0f172a;"><?php echo esc_html( $active_poll['question'] ); ?></strong>
										<span class="dpi-cmd-status <?php echo $active_poll['isOpen'] ? 'is-publish' : 'is-draft'; ?>"><?php echo $active_poll['isOpen'] ? esc_html__( 'Live & Open', 'defencepostind' ) : esc_html__( 'Closed', 'defencepostind' ); ?></span>
									</div>
									<div style="display:flex;flex-direction:column;gap:7px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
										<?php foreach ( $active_poll['options'] as $opt ) : ?>
											<div>
												<div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:3px;gap:8px;">
													<span style="color:#334155;font-weight:600;"><?php echo esc_html( $opt['label'] ); ?></span>
													<strong style="white-space:nowrap;color:#0f172a;"><?php echo (int) $opt['votes']; ?> (<?php echo (int) $opt['pct']; ?>%)</strong>
												</div>
												<div style="height:6px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
													<div style="height:100%;background:#ea580c;width:<?php echo (int) $opt['pct']; ?>%;"></div>
												</div>
											</div>
										<?php endforeach; ?>
									</div>

									<?php if ( count( $all_polls ) > 1 ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;">
											<input type="hidden" name="action" value="dpi_poll_set_active">
											<?php wp_nonce_field( 'dpi_poll_set_active' ); ?>
											<select name="poll_id" style="flex:1;">
												<?php foreach ( $all_polls as $pl_post ) : ?>
													<option value="<?php echo (int) $pl_post->ID; ?>" <?php selected( (int) $active_poll['id'], (int) $pl_post->ID ); ?>><?php echo esc_html( $pl_post->post_title ); ?></option>
												<?php endforeach; ?>
											</select>
											<button type="submit" class="button" style="white-space:nowrap;"><?php esc_html_e( 'Switch Live Poll', 'defencepostind' ); ?></button>
										</form>
									<?php endif; ?>

									<div class="dpi-cmd-form-foot">
										<div style="display:flex;gap:6px;flex-wrap:wrap;">
											<a href="<?php echo esc_url( get_edit_post_link( $active_poll['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit Poll', 'defencepostind' ); ?></a>
											<a href="<?php echo esc_url( $poll_csv_url ); ?>" class="button button-small"><?php esc_html_e( 'Export CSV', 'defencepostind' ); ?></a>
											<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_poll' ) ); ?>" class="button button-small"><?php esc_html_e( 'All Polls', 'defencepostind' ); ?></a>
										</div>
										<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dpi_poll' ) ); ?>" class="button button-primary">+ <?php esc_html_e( 'New Poll', 'defencepostind' ); ?></a>
									</div>
								<?php else : ?>
									<p class="dpi-cmd-muted" style="margin:0;font-size:12px;"><?php esc_html_e( 'No Defence Polls published yet. Create your first poll to collect real reader votes (starts at 0).', 'defencepostind' ); ?></p>
									<div class="dpi-cmd-form-foot">
										<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_poll' ) ); ?>" class="button"><?php esc_html_e( 'Manage Polls', 'defencepostind' ); ?></a>
										<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dpi_poll' ) ); ?>" class="button button-primary">+ <?php esc_html_e( 'Create First Poll', 'defencepostind' ); ?></a>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</details>

					<!-- Dropdown Card 5: Newsletter (Hybrid Native DB + Optional Brevo/MailerLite Sync) -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-email-alt"></span>
								<span><?php esc_html_e( 'Newsletter', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill <?php echo $nl_stats['active'] > 0 ? 'is-live-pill-soft' : ''; ?>"><?php echo (int) $nl_stats['active']; ?> <?php esc_html_e( 'Active', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="newsletter">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<div class="dpi-stk-head-bar">
									<div style="min-width:0;">
										<strong style="font-size:12.5px;"><?php echo (int) $nl_stats['active']; ?> <?php esc_html_e( 'Active Subscribers', 'defencepostind' ); ?></strong>
										<div class="dpi-cmd-muted" style="font-size:11px;"><?php echo 'none' !== $nl_settings['provider'] && ! empty( $nl_settings['api_key'] ) ? esc_html( 'Local DB + ' . strtoupper( $nl_settings['provider'] ) . ' Sync' ) : esc_html__( 'Saved in WordPress DB + Welcome Email via SMTP', 'defencepostind' ); ?></div>
									</div>
									<div style="display:flex;gap:5px;flex-shrink:0;">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=dpi-subscribers' ) ); ?>" class="button button-small"><?php esc_html_e( 'Send Briefing', 'defencepostind' ); ?></a>
										<a href="<?php echo esc_url( $nl_csv_url ); ?>" class="button button-small"><?php esc_html_e( 'CSV', 'defencepostind' ); ?></a>
									</div>
								</div>

								<div>
									<label><strong><?php esc_html_e( 'Newsletter Heading', 'defencepostind' ); ?></strong></label>
									<input type="text" name="dpi_nl_heading" value="<?php echo esc_attr( $nl_heading ); ?>">
								</div>
								<div><label><?php esc_html_e( 'Newsletter Description', 'defencepostind' ); ?></label><textarea name="dpi_nl_subtext" rows="2"><?php echo esc_textarea( $nl_subtext ); ?></textarea></div>

								<label class="dpi-cmd-toggle">
									<input type="checkbox" name="dpi_nl_send_welcome" value="1" <?php checked( ! empty( $nl_settings['send_welcome'] ) ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><?php esc_html_e( 'Send Branded Welcome Email via WP Mail SMTP', 'defencepostind' ); ?></span>
								</label>

								<div>
									<label><?php esc_html_e( 'Optional Bulk Sync Provider (for 200+ subscribers / auto-digests)', 'defencepostind' ); ?></label>
									<select name="dpi_nl_provider" id="dpi-nl-provider-select">
										<option value="none" <?php selected( $nl_settings['provider'], 'none' ); ?>><?php esc_html_e( 'Local WordPress DB Only (Default)', 'defencepostind' ); ?></option>
										<option value="brevo" <?php selected( $nl_settings['provider'], 'brevo' ); ?>><?php esc_html_e( 'Brevo API (Free 300 emails/day)', 'defencepostind' ); ?></option>
										<option value="mailerlite" <?php selected( $nl_settings['provider'], 'mailerlite' ); ?>><?php esc_html_e( 'MailerLite API (Free RSS-to-Email)', 'defencepostind' ); ?></option>
									</select>
								</div>

								<div id="dpi-nl-sync-fields" class="dpi-stk-apikey-row <?php echo 'none' === $nl_settings['provider'] ? 'is-hidden' : ''; ?>">
									<div class="dpi-cmd-inputs-2">
										<div>
											<label><?php esc_html_e( 'Provider API Key', 'defencepostind' ); ?> <?php if ( ! empty( $nl_settings['api_key'] ) ) : ?><span class="dpi-stk-saved-badge"><?php esc_html_e( 'Saved', 'defencepostind' ); ?></span><?php endif; ?></label>
											<div style="display:flex;gap:6px;align-items:center;">
												<input type="password" name="dpi_nl_api_key" value="" autocomplete="new-password" placeholder="<?php echo ! empty( $nl_settings['api_key'] ) ? esc_attr__( 'Keep saved key...', 'defencepostind' ) : esc_attr__( 'Paste API key...', 'defencepostind' ); ?>">
												<?php if ( ! empty( $nl_settings['api_key'] ) ) : ?>
													<label style="white-space:nowrap;font-size:11px;display:flex;align-items:center;gap:3px;margin:0;"><input type="checkbox" name="dpi_nl_clear_api_key" value="1"> <?php esc_html_e( 'Clear', 'defencepostind' ); ?></label>
												<?php endif; ?>
											</div>
										</div>
										<div>
											<label><?php esc_html_e( 'List / Group ID (Optional)', 'defencepostind' ); ?></label>
											<input type="text" name="dpi_nl_list_id" value="<?php echo esc_attr( $nl_settings['list_id'] ); ?>" placeholder="e.g. 2">
										</div>
									</div>
								</div>

								<?php if ( ! empty( $nl_stats['recent'] ) ) : ?>
									<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
										<div class="dpi-cmd-subhead" style="margin-bottom:4px;"><?php esc_html_e( 'Recent Signups', 'defencepostind' ); ?></div>
										<?php foreach ( $nl_stats['recent'] as $rsub ) : ?>
											<div style="display:flex;justify-content:space-between;font-size:11.5px;padding:2px 0;gap:8px;">
												<strong style="overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html( $rsub['email'] ); ?></strong>
												<span class="dpi-cmd-muted" style="white-space:nowrap;"><?php echo esc_html( mysql2date( 'M j', $rsub['subscribed_at'] ) ); ?></span>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
							<div class="dpi-cmd-form-foot">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=dpi-subscribers' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'All Subscribers →', 'defencepostind' ); ?></a>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Newsletter', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 4: Social Channels -->
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-share"></span>
								<span><?php esc_html_e( 'Social Channels', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill"><?php echo (int) $linked_socials; ?>/4 <?php esc_html_e( 'Linked', 'defencepostind' ); ?></span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="social">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<div class="dpi-cmd-muted" style="font-size:11.5px;">
									<?php esc_html_e( 'Paste only your channel links below (leave blank to hide across Header, Sidebar & Footer).', 'defencepostind' ); ?>
								</div>
								<?php foreach ( $socials as $net => $sinfo ) : ?>
									<?php
									$live_val = isset( $social_live_counts[ $net ] ) && is_numeric( $social_live_counts[ $net ] ) && (int) $social_live_counts[ $net ] > 0
										? defencepostind_format_social_count( (int) $social_live_counts[ $net ] )
										: '';
									$auto_handle = function_exists( 'defencepostind_social_extract_handle' ) ? defencepostind_social_extract_handle( $net, $sinfo[1] ) : '';
									?>
									<div class="dpi-cmd-social-link-row">
										<div class="dpi-cmd-social-label">
											<strong><?php echo esc_html( $sinfo[0] ); ?></strong>
											<?php if ( '' !== $live_val ) : ?>
												<span class="dpi-stk-saved-badge"><?php echo esc_html( $live_val ); ?> live</span>
											<?php elseif ( '' !== $auto_handle ) : ?>
												<span class="dpi-cmd-muted" style="font-size:10.5px;"><?php echo esc_html( $auto_handle ); ?></span>
											<?php endif; ?>
										</div>
										<input type="url" name="dpi_social_<?php echo esc_attr( $net ); ?>" value="<?php echo esc_attr( $sinfo[1] ); ?>" placeholder="<?php echo esc_attr( $sinfo[2] ); ?>">
									</div>
								<?php endforeach; ?>
							</div>
							<div class="dpi-cmd-form-foot">
								<span class="dpi-cmd-muted"><?php esc_html_e( 'Updates Header, Sidebar & Footer links live.', 'defencepostind' ); ?></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Social Channels', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>

					<!-- Dropdown Card 5: Support Button (Buy Me a Coffee) -->
					<?php
					$support_cfg = function_exists( 'defencepostind_support_get_settings' )
						? defencepostind_support_get_settings()
						: array(
							'enabled' => true,
							'url'     => 'https://buymeacoffee.com/defencepostind',
							'label'   => 'Support',
						);
					?>
					<details class="dpi-cmd-acc-card" data-acc-group="site-controls">
						<summary class="dpi-cmd-acc-head">
							<div class="dpi-cmd-acc-title">
								<span class="dashicons dashicons-heart"></span>
								<span><?php esc_html_e( 'Support Button (Buy Me a Coffee)', 'defencepostind' ); ?></span>
							</div>
							<div class="dpi-cmd-acc-right">
								<span class="dpi-cmd-acc-pill<?php echo ( $support_cfg['enabled'] && '' !== $support_cfg['url'] ) ? ' is-live-pill-soft' : ''; ?>">
									<?php echo ( $support_cfg['enabled'] && '' !== $support_cfg['url'] ) ? esc_html__( 'ON', 'defencepostind' ) : esc_html__( 'OFF', 'defencepostind' ); ?>
								</span>
								<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
							</div>
						</summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-acc-body">
							<input type="hidden" name="action" value="dpi_dashboard_controls_save">
							<input type="hidden" name="dpi_control_tab" value="support">
							<?php wp_nonce_field( 'dpi_dashboard_controls' ); ?>

							<div class="dpi-cmd-field-stack">
								<label class="dpi-cmd-toggle" style="margin-bottom:4px;">
									<input type="checkbox" name="dpi_support_enabled" value="1" <?php checked( $support_cfg['enabled'] ); ?>>
									<span class="dpi-cmd-switch"></span>
									<span><?php esc_html_e( 'Show Interactive Support Button across all pages', 'defencepostind' ); ?></span>
								</label>

								<div class="dpi-cmd-social-link-row">
									<div class="dpi-cmd-social-label">
										<strong><?php esc_html_e( 'Buy Me a Coffee URL', 'defencepostind' ); ?></strong>
										<span class="dpi-cmd-muted" style="font-size:10.5px;"><?php esc_html_e( 'Opens in new tab', 'defencepostind' ); ?></span>
									</div>
									<input type="url" name="dpi_support_url" value="<?php echo esc_attr( $support_cfg['url'] ); ?>" placeholder="https://buymeacoffee.com/yourhandle">
								</div>

								<div class="dpi-cmd-social-link-row">
									<div class="dpi-cmd-social-label">
										<strong><?php esc_html_e( 'Button Label', 'defencepostind' ); ?></strong>
										<span class="dpi-cmd-muted" style="font-size:10.5px;"><?php esc_html_e( 'Short text (e.g. Support)', 'defencepostind' ); ?></span>
									</div>
									<input type="text" name="dpi_support_label" value="<?php echo esc_attr( $support_cfg['label'] ); ?>" maxlength="24" placeholder="Support">
								</div>
							</div>

							<div class="dpi-cmd-form-foot">
								<span class="dpi-cmd-muted"><?php esc_html_e( 'Right-edge cursor-tracking pill (draggable vertically).', 'defencepostind' ); ?></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Support Button', 'defencepostind' ); ?></button>
							</div>
						</form>
					</details>
				<?php endif; ?>

				<!-- Quiz Arena & Leaderboard Monitor -->
				<div class="dpi-cmd-card">
					<div class="dpi-cmd-card-head">
						<h3><span class="dashicons dashicons-awards"></span> <?php esc_html_e( 'Quiz Arena & Live Contests', 'defencepostind' ); ?></h3>
						<div style="display:flex;gap:10px;">
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_quiz&page=dpi-live-leaderboards' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'Leaderboards', 'defencepostind' ); ?></a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_quiz' ) ); ?>" class="dpi-cmd-link"><?php esc_html_e( 'Manage All →', 'defencepostind' ); ?></a>
						</div>
					</div>

					<?php if ( empty( $data['quizRows'] ) ) : ?>
						<?php $seed_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_seed_starter_quizzes' ), 'dpi_seed_starter_quizzes' ); ?>
						<div class="dpi-cmd-empty-box">
							<p style="margin:0 0 8px;"><?php esc_html_e( 'No Defence Quizzes published yet.', 'defencepostind' ); ?></p>
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dpi_quiz' ) ); ?>" class="button button-primary">+ <?php esc_html_e( 'Create First Quiz', 'defencepostind' ); ?></a>
							<?php if ( $can_manage ) : ?>
								<a href="<?php echo esc_url( $seed_url ); ?>" class="button" style="margin-left:6px;"><?php esc_html_e( 'Load 3 Starter Quizzes', 'defencepostind' ); ?></a>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="dpi-cmd-list">
							<?php foreach ( $data['quizRows'] as $qr ) : ?>
								<div class="dpi-cmd-row">
									<div class="dpi-cmd-row-main">
										<a href="<?php echo esc_url( get_edit_post_link( $qr['id'] ) ); ?>" class="dpi-cmd-row-title"><?php echo esc_html( $qr['title'] ); ?></a>
										<div class="dpi-cmd-row-meta">
											<?php if ( 'live' === $qr['liveStatus'] ) : ?>
												<span class="dpi-cmd-status is-live-pill">LIVE NOW</span>
											<?php elseif ( 'upcoming' === $qr['liveStatus'] ) : ?>
												<span class="dpi-cmd-status is-upcoming-pill">UPCOMING</span>
											<?php endif; ?>
											<span><?php echo (int) $qr['qCount']; ?> Qs</span>
											<span>&bull;</span>
											<span><?php echo (int) $qr['attempts']; ?> attempts</span>
										</div>
									</div>
									<div class="dpi-cmd-row-actions">
										<a href="<?php echo esc_url( get_edit_post_link( $qr['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'defencepostind' ); ?></a>
										<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dpi_quiz&page=dpi-live-leaderboards&quiz_id=' . $qr['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Board', 'defencepostind' ); ?></a>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $data['recentScores'] ) ) : ?>
						<div class="dpi-cmd-subhead" style="margin-top:14px;"><?php esc_html_e( 'Latest Leaderboard Entries', 'defencepostind' ); ?></div>
						<table class="dpi-cmd-mini-table">
							<thead><tr><th><?php esc_html_e( 'Callsign', 'defencepostind' ); ?></th><th><?php esc_html_e( 'Quiz', 'defencepostind' ); ?></th><th><?php esc_html_e( 'Score', 'defencepostind' ); ?></th><th><?php esc_html_e( 'Time', 'defencepostind' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $data['recentScores'] as $sc ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $sc['player_name'] ); ?></strong><?php echo $sc['player_city'] ? ' <span class="dpi-cmd-muted">(' . esc_html( $sc['player_city'] ) . ')</span>' : ''; ?></td>
										<td><?php echo esc_html( wp_trim_words( get_the_title( (int) $sc['quiz_id'] ), 4 ) ); ?></td>
										<td><strong><?php echo (int) $sc['score'] . '/' . (int) $sc['total']; ?></strong> (<?php echo (int) $sc['percent']; ?>%)</td>
										<td><?php echo esc_html( gmdate( 'i:s', (int) $sc['elapsed_sec'] ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- 4. Section Divider Ribbon: Interactive Plugin & Site Operations Command Center -->
		<div id="dpi-plugin-center" class="dpi-cmd-section-ribbon">
			<div class="dpi-cmd-section-ribbon-left">
				<span class="dashicons dashicons-admin-plugins"></span>
				<h3><?php esc_html_e( 'Interactive Plugin & Site Operations Command Center', 'defencepostind' ); ?></h3>
			</div>
			<span class="dpi-cmd-section-ribbon-sub"><?php esc_html_e( 'Click any module below to expand controls', 'defencepostind' ); ?></span>
		</div>

		<!-- 5. Separate Collapsible Operations Dropdown Cards (All Collapsed by Default) -->
		<div class="dpi-cmd-ops-stack">

			<!-- Operations Dropdown 0: Contact Inquiries Inbox (Last 50 Logged Messages + Inline WP Reply) -->
			<?php
			$contact_logs = get_option( 'dpi_contact_messages_log', array() );
			$contact_logs = is_array( $contact_logs ) ? $contact_logs : array();
			$contact_cnt  = count( $contact_logs );
			$ct_smtp_opt  = get_option( 'wp_mail_smtp', array() );
			$ct_mailer    = isset( $ct_smtp_opt['mail']['mailer'] ) ? (string) $ct_smtp_opt['mail']['mailer'] : 'mail';
			?>
			<details class="dpi-cmd-acc-card" id="dpi-ops-contact">
				<summary class="dpi-cmd-acc-head">
					<div class="dpi-cmd-acc-title">
						<span class="dashicons dashicons-email"></span>
						<span><?php esc_html_e( 'Contact Inquiries', 'defencepostind' ); ?></span>
					</div>
					<div class="dpi-cmd-acc-right">
						<span class="dpi-cmd-acc-pill <?php echo $contact_cnt > 0 ? 'is-live-pill-soft' : ''; ?>">
							<?php echo (int) $contact_cnt; ?> <?php echo 1 === $contact_cnt ? esc_html__( 'Message', 'defencepostind' ) : esc_html__( 'Messages', 'defencepostind' ); ?>
						</span>
						<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
					</div>
				</summary>
				<div class="dpi-cmd-acc-body">
					<?php if ( 'mail' === $ct_mailer ) : ?>
						<div style="margin-bottom:10px;padding:8px 11px;border-radius:8px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-size:12px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
							<span><strong><?php esc_html_e( 'SMTP Not Configured:', 'defencepostind' ); ?></strong> <?php esc_html_e( 'WP Mail SMTP is using default PHP mail(), which Gmail drops. Connect Gmail App Password or Hostinger SMTP for real delivery.', 'defencepostind' ); ?></span>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-mail-smtp' ) ); ?>" class="button button-small"><?php esc_html_e( 'Setup WP Mail SMTP →', 'defencepostind' ); ?></a>
						</div>
					<?php endif; ?>

					<div class="dpi-cmd-list dpi-cmd-list-vscroll">
						<?php if ( empty( $contact_logs ) ) : ?>
							<p class="dpi-cmd-muted"><?php esc_html_e( 'No Contact Us inquiries logged yet. Submissions are also emailed straight to your admin email.', 'defencepostind' ); ?></p>
						<?php else : ?>
							<?php foreach ( $contact_logs as $c_idx => $clog ) : ?>
								<?php
								$c_topic   = isset( $clog['topic'] ) ? (string) $clog['topic'] : 'General Inquiry';
								$c_name    = isset( $clog['name'] ) ? (string) $clog['name'] : '';
								$c_email   = isset( $clog['email'] ) ? (string) $clog['email'] : '';
								$c_subj    = isset( $clog['subject'] ) ? (string) $clog['subject'] : '(No subject)';
								$c_time    = isset( $clog['time'] ) ? (string) $clog['time'] : '';
								$c_body    = isset( $clog['excerpt'] ) ? (string) $clog['excerpt'] : '';
								$c_mailed  = ! empty( $clog['mailed'] );
								$c_replies = isset( $clog['replies'] ) && is_array( $clog['replies'] ) ? $clog['replies'] : array();
								$mailto    = is_email( $c_email ) ? 'mailto:' . rawurlencode( $c_email ) . '?subject=' . rawurlencode( 'Re: ' . $c_subj ) : '';
								?>
								<div class="dpi-cmd-row" style="flex-direction:column;align-items:stretch;gap:8px;">
									<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;">
										<div class="dpi-cmd-row-main" style="min-width:0;flex:1;">
											<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:3px;">
												<span class="dpi-qa-flag is-amber"><?php echo esc_html( $c_topic ); ?></span>
												<strong style="font-size:12.5px;color:#0f172a;"><?php echo esc_html( $c_subj ); ?></strong>
												<?php if ( ! empty( $c_replies ) ) : ?>
													<span class="dpi-qa-flag is-green"><?php esc_html_e( 'Replied ✓', 'defencepostind' ); ?></span>
												<?php else : ?>
													<span class="dpi-qa-flag <?php echo ( $c_mailed && 'mail' !== $ct_mailer ) ? 'is-green' : 'is-slate'; ?>"><?php echo ( $c_mailed && 'mail' !== $ct_mailer ) ? esc_html__( 'Emailed ✓', 'defencepostind' ) : esc_html__( 'Logged', 'defencepostind' ); ?></span>
												<?php endif; ?>
											</div>
											<div class="dpi-cmd-row-meta" style="margin-bottom:4px;">
												<strong><?php echo esc_html( $c_name ); ?></strong>
												<?php if ( '' !== $c_email ) : ?>
													<span>&bull;</span>
													<span><?php echo esc_html( $c_email ); ?></span>
												<?php endif; ?>
												<?php if ( '' !== $c_time ) : ?>
													<span>&bull;</span>
													<span><?php echo esc_html( $c_time ); ?></span>
												<?php endif; ?>
											</div>
											<?php if ( '' !== $c_body ) : ?>
												<p style="margin:0;font-size:12px;color:#334155;line-height:1.45;white-space:pre-line;"><?php echo esc_html( $c_body ); ?></p>
											<?php endif; ?>
										</div>
										<?php if ( '' !== $mailto ) : ?>
											<div class="dpi-cmd-row-actions">
												<a href="<?php echo esc_url( $mailto ); ?>" class="button button-small"><?php esc_html_e( 'Email App ↗', 'defencepostind' ); ?></a>
											</div>
										<?php endif; ?>
									</div>

									<?php if ( ! empty( $c_replies ) ) : ?>
										<div style="display:flex;flex-direction:column;gap:5px;padding-left:10px;border-left:2px solid #ea580c;">
											<?php foreach ( $c_replies as $rep ) : ?>
												<div style="font-size:11.5px;color:#334155;background:#f8fafc;padding:6px 9px;border-radius:6px;border:1px solid #e2e8f0;">
													<div style="font-size:10.5px;color:#64748b;margin-bottom:2px;">
														<strong><?php echo esc_html( isset( $rep['by'] ) ? (string) $rep['by'] : 'Admin' ); ?></strong>
														&bull; <?php echo esc_html( isset( $rep['time'] ) ? (string) $rep['time'] : '' ); ?>
														&bull; <span style="color:<?php echo ! empty( $rep['mailed'] ) ? '#15803d' : '#b45309'; ?>;font-weight:700;"><?php echo ! empty( $rep['mailed'] ) ? esc_html__( 'Delivered via SMTP ✓', 'defencepostind' ) : esc_html__( 'Saved (SMTP not set)', 'defencepostind' ); ?></span>
													</div>
													<div style="white-space:pre-line;"><?php echo esc_html( isset( $rep['body'] ) ? (string) $rep['body'] : '' ); ?></div>
												</div>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>

									<?php if ( $can_manage && is_email( $c_email ) ) : ?>
										<details style="margin-top:2px;">
											<summary style="cursor:pointer;font-size:11.5px;font-weight:700;color:#ea580c;list-style:none;">
												<?php echo ! empty( $c_replies ) ? esc_html__( '+ Send Another Reply from WP', 'defencepostind' ) : esc_html__( '↩ Reply Directly from WP', 'defencepostind' ); ?>
											</summary>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;display:flex;flex-direction:column;gap:7px;">
												<input type="hidden" name="action" value="dpi_reply_contact_inquiry">
												<input type="hidden" name="dpi_contact_idx" value="<?php echo (int) $c_idx; ?>">
												<?php wp_nonce_field( 'dpi_reply_contact_inquiry' ); ?>
												<input type="text" name="dpi_reply_subject" value="<?php echo esc_attr( 'Re: ' . $c_subj ); ?>" placeholder="<?php esc_attr_e( 'Reply subject', 'defencepostind' ); ?>" style="width:100%;">
												<textarea name="dpi_reply_message" rows="3" required placeholder="<?php echo esc_attr( sprintf( __( 'Write your reply to %s (%s)...', 'defencepostind' ), $c_name, $c_email ) ); ?>" style="width:100%;"></textarea>
												<div style="display:flex;justify-content:flex-end;">
													<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Send Reply', 'defencepostind' ); ?></button>
												</div>
											</form>
										</details>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
					<div class="dpi-cmd-form-foot" style="flex-wrap:wrap;gap:6px;">
						<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" target="_blank" rel="noopener" class="button button-small"><?php esc_html_e( 'View Contact Page →', 'defencepostind' ); ?></a>
						<?php if ( $can_manage && ! empty( $contact_logs ) ) : ?>
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dpi_clear_contact_log' ), 'dpi_clear_contact_log' ) ); ?>" class="button button-small" onclick="return confirm('Clear all logged contact inquiries?');"><?php esc_html_e( 'Clear Log', 'defencepostind' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</details>

			<!-- Operations Dropdown 1: G23 Unified Ads & Placeholders Control Center -->
			<?php
			$ads_reg          = function_exists( 'defencepostind_ads_registry' ) ? defencepostind_ads_registry() : array();
			$ads_cfg          = function_exists( 'defencepostind_ads_get_settings' ) ? defencepostind_ads_get_settings() : array( 'cta_url' => '', 'global' => array(), 'slots' => array() );
			$ads_global       = isset( $ads_cfg['global'] ) && is_array( $ads_cfg['global'] ) ? $ads_cfg['global'] : array();
			$ads_global_on    = ! empty( $ads_global['adsense_enabled'] ) && '' !== trim( isset( $ads_global['adsense_pub_id'] ) ? (string) $ads_global['adsense_pub_id'] : '' );
			$inline_ads_all   = function_exists( 'defencepostind_inline_ads_get_all' ) ? defencepostind_inline_ads_get_all() : array();
			$ads_active_count = 0;
			$ads_ph_count     = 0;
			foreach ( $ads_reg as $ak => $am ) {
				$st_k = function_exists( 'defencepostind_ads_slot_status' ) ? defencepostind_ads_slot_status( $ak ) : 'hidden';
				if ( in_array( $st_k, array( 'widget', 'sponsor', 'code', 'global' ), true ) ) {
					++$ads_active_count;
				} elseif ( 'placeholder' === $st_k ) {
					++$ads_ph_count;
				}
			}
			foreach ( $inline_ads_all as $ik => $iv ) {
				$has_in_sp   = '' !== trim( isset( $iv['sponsor_img'] ) ? (string) $iv['sponsor_img'] : '' );
				$has_in_code = '' !== trim( isset( $iv['code'] ) ? (string) $iv['code'] : '' );
				$has_in_glob = ! empty( $iv['use_global'] ) && $ads_global_on;
				if ( $has_in_sp || $has_in_code || $has_in_glob ) {
					++$ads_active_count;
				} elseif ( ! empty( $iv['placeholder'] ) ) {
					++$ads_ph_count;
				}
			}
			$ads_total_slots = count( $ads_reg ) + count( $inline_ads_all );
			$ads_pill_text   = $ads_active_count > 0
				? sprintf( __( '%d Live • %d Placeholders', 'defencepostind' ), $ads_active_count, $ads_ph_count )
				: sprintf( __( '%d / %d Placeholders ON', 'defencepostind' ), $ads_ph_count, $ads_total_slots );
			?>
			<details class="dpi-cmd-acc-card" id="dpi-ops-ads">
				<summary class="dpi-cmd-acc-head">
					<div class="dpi-cmd-acc-title">
						<span class="dashicons dashicons-megaphone"></span>
						<span><?php esc_html_e( 'Ads & Monetization', 'defencepostind' ); ?></span>
					</div>
					<div class="dpi-cmd-acc-right">
						<span class="dpi-cmd-acc-pill <?php echo $ads_active_count > 0 ? 'is-live-pill-soft' : ( $ads_ph_count > 0 ? 'is-warn-pill' : '' ); ?>"><?php echo esc_html( $ads_pill_text ); ?></span>
						<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
					</div>
				</summary>
				<div class="dpi-cmd-acc-body">
					<div class="dpi-cmd-drawer-grid">
						<div class="dpi-cmd-mini-stat"><span>Post-Embedded Slots</span><strong><?php echo count( $inline_ads_all ); ?> auto-synced</strong></div>
						<div class="dpi-cmd-mini-stat"><span>Total Ad Slots</span><strong><?php echo (int) $ads_total_slots; ?> placements</strong></div>
						<div class="dpi-cmd-mini-stat"><span>Live Ads Active</span><strong><?php echo (int) $ads_active_count; ?> slot(s)</strong></div>
						<div class="dpi-cmd-mini-stat"><span>Placeholders Enabled</span><strong><?php echo (int) $ads_ph_count; ?> / <?php echo (int) $ads_total_slots; ?></strong></div>
					</div>

					<?php if ( $can_manage ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpi-cmd-field-stack">
							<input type="hidden" name="action" value="dpi_dashboard_ads_save">
							<?php wp_nonce_field( 'dpi_dashboard_ads_save' ); ?>

							<!-- Global AdSense Autopilot Config -->
							<div style="padding:12px 14px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;display:flex;flex-direction:column;gap:10px;">
								<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
									<div>
										<strong style="font-size:13px;color:#0f172a;"><?php esc_html_e( 'Global AdSense Autopilot', 'defencepostind' ); ?></strong>
										<p style="margin:2px 0 0;font-size:11.5px;color:#475569;"><?php esc_html_e( 'Set your AdSense Publisher ID and default Slot IDs once. Any slot with "Use Global AdSense" ON automatically loads AdSense; turn it OFF on any slot to switch that slot to Direct Sponsor or Placeholder.', 'defencepostind' ); ?></p>
									</div>
									<label class="dpi-cmd-toggle" style="margin:0;">
										<input type="checkbox" name="dpi_global_adsense_enabled" value="1" <?php checked( ! empty( $ads_global['adsense_enabled'] ) ); ?>>
										<span class="dpi-cmd-switch"></span>
										<span style="font-weight:700;color:#15803d;"><?php esc_html_e( 'Master Global AdSense ON', 'defencepostind' ); ?></span>
									</label>
								</div>
								<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;">
									<div>
										<label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:3px;"><?php esc_html_e( 'Publisher ID (ca-pub-...)', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_global_adsense_pub" value="<?php echo esc_attr( isset( $ads_global['adsense_pub_id'] ) ? (string) $ads_global['adsense_pub_id'] : '' ); ?>" placeholder="ca-pub-xxxxxxxxxxxxxxxx" style="width:100%;">
									</div>
									<div>
										<label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:3px;"><?php esc_html_e( 'Default Banner Slot ID', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_global_slot_banner" value="<?php echo esc_attr( isset( $ads_global['adsense_slot_banner'] ) ? (string) $ads_global['adsense_slot_banner'] : '' ); ?>" placeholder="e.g. 1234567890" style="width:100%;">
									</div>
									<div>
										<label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:3px;"><?php esc_html_e( 'Default Rectangle Slot ID', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_global_slot_rect" value="<?php echo esc_attr( isset( $ads_global['adsense_slot_rect'] ) ? (string) $ads_global['adsense_slot_rect'] : '' ); ?>" placeholder="e.g. 2345678901" style="width:100%;">
									</div>
									<div>
										<label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:3px;"><?php esc_html_e( 'Default Side Rail Slot ID', 'defencepostind' ); ?></label>
										<input type="text" name="dpi_global_slot_rail" value="<?php echo esc_attr( isset( $ads_global['adsense_slot_rail'] ) ? (string) $ads_global['adsense_slot_rail'] : '' ); ?>" placeholder="e.g. 3456789012" style="width:100%;">
									</div>
								</div>
							</div>

							<div class="dpi-stk-head-bar" style="background:#f8fafc;border-color:#e2e8f0;">
								<div style="min-width:0;flex:1;">
									<label style="display:block;font-size:11.5px;font-weight:700;color:#0f172a;margin-bottom:3px;"><?php esc_html_e( '"Book Ad Slot" CTA URL (used on enabled placeholders)', 'defencepostind' ); ?></label>
									<input type="url" name="dpi_ad_cta_url" value="<?php echo esc_attr( get_theme_mod( 'dpi_ad_cta_url', '' ) ); ?>" placeholder="<?php echo esc_attr( home_url( '/contact/' ) ); ?>" style="width:100%;max-width:460px;">
								</div>
								<div style="display:flex;gap:6px;flex-wrap:wrap;flex-shrink:0;">
									<button type="submit" name="dpi_ads_bulk" value="enable_all" class="button button-small"><?php esc_html_e( 'Enable All Slots', 'defencepostind' ); ?></button>
									<button type="submit" name="dpi_ads_bulk" value="disable_all" class="button button-small"><?php esc_html_e( 'Disable All Slots', 'defencepostind' ); ?></button>
								</div>
							</div>

							<div class="dpi-ads-grid">
								<?php foreach ( $ads_reg as $slot_key => $meta ) : ?>
									<?php
									$slot_state = function_exists( 'defencepostind_ads_slot_status' ) ? defencepostind_ads_slot_status( $slot_key ) : 'hidden';
									$slot_val   = isset( $ads_cfg['slots'][ $slot_key ] ) ? $ads_cfg['slots'][ $slot_key ] : array( 'placeholder' => 0, 'use_global' => 0, 'sponsor_img' => '', 'sponsor_url' => '', 'code' => '' );
									$badge_cls  = 'is-slate';
									$badge_lbl  = __( 'Hidden', 'defencepostind' );
									if ( 'widget' === $slot_state ) {
										$badge_cls = 'is-green';
										$badge_lbl = __( 'Live Widget', 'defencepostind' );
									} elseif ( 'sponsor' === $slot_state ) {
										$badge_cls = 'is-green';
										$badge_lbl = __( 'Direct Sponsor ✓', 'defencepostind' );
									} elseif ( 'code' === $slot_state ) {
										$badge_cls = 'is-green';
										$badge_lbl = __( 'Live Code', 'defencepostind' );
									} elseif ( 'global' === $slot_state ) {
										$badge_cls = 'is-green';
										$badge_lbl = __( 'Global AdSense', 'defencepostind' );
									} elseif ( 'placeholder' === $slot_state ) {
										$badge_cls = 'is-amber';
										$badge_lbl = __( 'Placeholder ON', 'defencepostind' );
									}
									$has_custom = '' !== trim( isset( $slot_val['sponsor_img'] ) ? (string) $slot_val['sponsor_img'] : '' ) || '' !== trim( isset( $slot_val['code'] ) ? (string) $slot_val['code'] : '' );
									?>
									<div class="dpi-ads-slot-card">
										<div class="dpi-ads-slot-top">
											<div style="min-width:0;">
												<strong class="dpi-ads-slot-title"><?php echo esc_html( $meta['label'] ); ?></strong>
												<div class="dpi-ads-slot-meta">
													<span><?php echo esc_html( $meta['location'] ); ?></span>
													<span>&bull;</span>
													<code><?php echo esc_html( $meta['size'] ); ?></code>
												</div>
											</div>
											<span class="dpi-qa-flag <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $badge_lbl ); ?></span>
										</div>

										<label class="dpi-cmd-toggle" style="margin-top:8px;">
											<input type="checkbox" name="dpi_ad_ph_<?php echo esc_attr( $slot_key ); ?>" value="1" <?php checked( ! empty( $slot_val['placeholder'] ) ); ?>>
											<span class="dpi-cmd-switch"></span>
											<span><?php esc_html_e( 'Enable This Ad Slot', 'defencepostind' ); ?></span>
										</label>

										<label class="dpi-cmd-toggle" style="margin-top:6px;">
											<input type="checkbox" name="dpi_ad_global_<?php echo esc_attr( $slot_key ); ?>" value="1" <?php checked( ! empty( $slot_val['use_global'] ) ); ?>>
											<span class="dpi-cmd-switch"></span>
											<span><?php esc_html_e( 'Use Global AdSense (OFF = Direct Sponsor / Placeholder)', 'defencepostind' ); ?></span>
										</label>

										<details class="dpi-ads-code-details">
											<summary><?php echo $has_custom ? esc_html__( '✓ Direct Sponsor / Custom HTML Configured', 'defencepostind' ) : esc_html__( '+ Direct Sponsor / Custom HTML (When Global is OFF)', 'defencepostind' ); ?></summary>
											<div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">
												<input type="url" name="dpi_ad_sp_img_<?php echo esc_attr( $slot_key ); ?>" value="<?php echo esc_attr( isset( $slot_val['sponsor_img'] ) ? (string) $slot_val['sponsor_img'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Direct Sponsor Banner Image URL (from Media Library)', 'defencepostind' ); ?>" style="width:100%;">
												<input type="url" name="dpi_ad_sp_url_<?php echo esc_attr( $slot_key ); ?>" value="<?php echo esc_attr( isset( $slot_val['sponsor_url'] ) ? (string) $slot_val['sponsor_url'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Direct Sponsor Click URL (https://...)', 'defencepostind' ); ?>" style="width:100%;">
												<textarea name="dpi_ad_code_<?php echo esc_attr( $slot_key ); ?>" rows="3" placeholder="<?php esc_attr_e( 'Optional Custom HTML / AdSense unit override...', 'defencepostind' ); ?>"><?php echo esc_textarea( isset( $slot_val['code'] ) ? (string) $slot_val['code'] : '' ); ?></textarea>
											</div>
										</details>
									</div>
								<?php endforeach; ?>
							</div>

							<!-- Auto-Synced Post-Embedded Dedicated Ad Slots -->
							<div style="margin-top:16px;padding-top:14px;border-top:1px solid #e2e8f0;">
								<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
									<div>
										<strong style="font-size:13px;color:#0f172a;"><?php esc_html_e( 'Post-Embedded Dedicated Ad Slots (Auto-Synced)', 'defencepostind' ); ?></strong>
										<p style="margin:2px 0 0;font-size:11.5px;color:#64748b;"><?php esc_html_e( 'Automatically populated whenever an author inserts a “DPI Ad Space” block (Dedicated mode) or [dpi_ad mode="dedicated"] shortcode in any post. Removing it from the post removes it here.', 'defencepostind' ); ?></p>
									</div>
									<div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dpi_rescan_inline_ads' ), 'dpi_rescan_inline_ads' ) ); ?>" class="button button-small"><?php esc_html_e( 'Rescan Posts', 'defencepostind' ); ?></a>
										<span class="dpi-qa-flag <?php echo ! empty( $inline_ads_all ) ? 'is-amber' : 'is-slate'; ?>"><?php echo esc_html( sprintf( __( '%d Slot(s)', 'defencepostind' ), count( $inline_ads_all ) ) ); ?></span>
									</div>
								</div>

								<?php if ( empty( $inline_ads_all ) ) : ?>
									<div style="padding:12px 14px;border-radius:8px;background:#f8fafc;border:1px dashed #cbd5e1;font-size:12px;color:#475569;">
										<?php esc_html_e( 'No dedicated post-embedded ad slots yet. In the Block Editor, click + → search “DPI Ad Space” → choose Dedicated mode, pick any size (or Custom W × H px), and save your draft or post.', 'defencepostind' ); ?>
									</div>
								<?php else : ?>
									<div class="dpi-ads-grid">
										<?php foreach ( $inline_ads_all as $ik => $iv ) : ?>
											<?php
											$in_pid    = isset( $iv['post_id'] ) ? absint( $iv['post_id'] ) : 0;
											$in_code   = isset( $iv['code'] ) ? (string) $iv['code'] : '';
											$in_sp_img = isset( $iv['sponsor_img'] ) ? (string) $iv['sponsor_img'] : '';
											$in_sp_url = isset( $iv['sponsor_url'] ) ? (string) $iv['sponsor_url'] : '';
											$in_ph     = ! empty( $iv['placeholder'] );
											$in_glob   = ! empty( $iv['use_global'] );
											$in_size   = isset( $iv['size_label'] ) ? (string) $iv['size_label'] : 'Responsive';
											$in_title  = $in_pid ? get_the_title( $in_pid ) : '';
											if ( '' !== trim( $in_sp_img ) ) {
												$in_badge = array( 'is-green', __( 'Direct Sponsor ✓', 'defencepostind' ) );
											} elseif ( '' !== trim( $in_code ) ) {
												$in_badge = array( 'is-green', __( 'Live Code', 'defencepostind' ) );
											} elseif ( $in_glob && $ads_global_on ) {
												$in_badge = array( 'is-green', __( 'Global AdSense', 'defencepostind' ) );
											} elseif ( $in_ph ) {
												$in_badge = array( 'is-amber', __( 'Placeholder ON', 'defencepostind' ) );
											} else {
												$in_badge = array( 'is-slate', __( 'Hidden', 'defencepostind' ) );
											}
											$in_has_custom = '' !== trim( $in_sp_img ) || '' !== trim( $in_code );
											?>
											<div class="dpi-ads-slot-card">
												<div class="dpi-ads-slot-top">
													<div style="min-width:0;">
														<strong class="dpi-ads-slot-title"><?php echo esc_html( isset( $iv['label'] ) ? (string) $iv['label'] : $ik ); ?></strong>
														<div class="dpi-ads-slot-meta">
															<?php if ( $in_pid ) : ?>
																<span><?php echo esc_html( wp_trim_words( $in_title ? $in_title : ( 'Post #' . $in_pid ), 6, '…' ) ); ?></span>
																<span>&bull;</span>
																<a href="<?php echo esc_url( get_edit_post_link( $in_pid ) ); ?>"><?php esc_html_e( 'Edit', 'defencepostind' ); ?></a>
																<span>/</span>
																<a href="<?php echo esc_url( get_permalink( $in_pid ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'defencepostind' ); ?></a>
																<span>&bull;</span>
															<?php endif; ?>
															<code><?php echo esc_html( $in_size ); ?></code>
														</div>
													</div>
													<span class="dpi-qa-flag <?php echo esc_attr( $in_badge[0] ); ?>"><?php echo esc_html( $in_badge[1] ); ?></span>
												</div>

												<label class="dpi-cmd-toggle" style="margin-top:8px;">
													<input type="checkbox" name="dpi_inline_ph_<?php echo esc_attr( $ik ); ?>" value="1" <?php checked( $in_ph ); ?>>
													<span class="dpi-cmd-switch"></span>
													<span><?php esc_html_e( 'Enable This Ad Slot', 'defencepostind' ); ?></span>
												</label>

												<label class="dpi-cmd-toggle" style="margin-top:6px;">
													<input type="checkbox" name="dpi_inline_global_<?php echo esc_attr( $ik ); ?>" value="1" <?php checked( $in_glob ); ?>>
													<span class="dpi-cmd-switch"></span>
													<span><?php esc_html_e( 'Use Global AdSense (OFF = Direct Sponsor / Placeholder)', 'defencepostind' ); ?></span>
												</label>

												<details class="dpi-ads-code-details">
													<summary><?php echo $in_has_custom ? esc_html__( '✓ Direct Sponsor / Custom HTML Configured', 'defencepostind' ) : esc_html__( '+ Direct Sponsor / Custom HTML (When Global is OFF)', 'defencepostind' ); ?></summary>
													<div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">
														<input type="url" name="dpi_inline_sp_img_<?php echo esc_attr( $ik ); ?>" value="<?php echo esc_attr( $in_sp_img ); ?>" placeholder="<?php esc_attr_e( 'Direct Sponsor Banner Image URL (from Media Library)', 'defencepostind' ); ?>" style="width:100%;">
														<input type="url" name="dpi_inline_sp_url_<?php echo esc_attr( $ik ); ?>" value="<?php echo esc_attr( $in_sp_url ); ?>" placeholder="<?php esc_attr_e( 'Direct Sponsor Click URL (https://...)', 'defencepostind' ); ?>" style="width:100%;">
														<textarea name="dpi_inline_code_<?php echo esc_attr( $ik ); ?>" rows="3" placeholder="<?php esc_attr_e( 'Optional Custom HTML / AdSense unit override...', 'defencepostind' ); ?>"><?php echo esc_textarea( $in_code ); ?></textarea>
													</div>
												</details>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>

							<div class="dpi-cmd-form-foot" style="flex-wrap:wrap;gap:8px;">
								<div style="display:flex;gap:6px;flex-wrap:wrap;">
									<a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>" class="button button-small"><?php esc_html_e( 'WP Widgets →', 'defencepostind' ); ?></a>
								</div>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Ads & Placeholders', 'defencepostind' ); ?></button>
							</div>
						</form>
					<?php endif; ?>
				</div>
			</details>

			<!-- Operations Dropdown 3: Mail & Site Health -->
			<details class="dpi-cmd-acc-card" id="dpi-ops-mail">
				<summary class="dpi-cmd-acc-head">
					<div class="dpi-cmd-acc-title">
						<span class="dashicons dashicons-email-alt"></span>
						<span><?php esc_html_e( 'Mail & Site Health', 'defencepostind' ); ?></span>
					</div>
					<div class="dpi-cmd-acc-right">
						<span class="dpi-cmd-acc-pill"><?php echo esc_html( $pl['wpmsMailer'] ); ?></span>
						<span class="dashicons dashicons-arrow-down-alt2 dpi-cmd-acc-chev"></span>
					</div>
				</summary>
				<div class="dpi-cmd-acc-body">
					<div class="dpi-cmd-drawer-grid">
						<div class="dpi-cmd-mini-stat"><span>WP Mail SMTP Mailer</span><strong><?php echo esc_html( $pl['wpmsMailer'] ); ?></strong></div>
						<div class="dpi-cmd-mini-stat"><span>From Email</span><strong><?php echo esc_html( $pl['wpmsFrom'] ); ?></strong></div>
						<div class="dpi-cmd-mini-stat"><span>PHP Memory / Upload</span><strong><?php echo esc_html( $pl['memLimit'] . ' / ' . $pl['uploadLimit'] ); ?></strong></div>
						<div class="dpi-cmd-mini-stat"><span>Database Size</span><strong><?php echo esc_html( $pl['dbSizeMb'] ); ?> MB</strong></div>
					</div>
					<div class="dpi-cmd-drawer-actions">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-mail-smtp' ) ); ?>" class="button button-primary"><?php esc_html_e( 'WP Mail SMTP Settings', 'defencepostind' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-mail-smtp-tools' ) ); ?>" class="button"><?php esc_html_e( 'Send Test Email', 'defencepostind' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>" class="button"><?php esc_html_e( 'WordPress Site Health', 'defencepostind' ); ?></a>
						<?php if ( $can_manage ) : ?>
							<a href="<?php echo esc_url( $flush_perm_url ); ?>" class="button"><?php esc_html_e( 'Flush Permalinks', 'defencepostind' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</details>

		</div>
	</div>
	<?php
}
add_action( 'admin_notices', 'defencepostind_render_command_dashboard', 1 );

/**
 * Cleanly hide the 3 empty dashed WordPress boxes when no legacy widgets are active.
 */
function defencepostind_dashboard_clean_empty_boxes() {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id ) {
		return;
	}
	?>
	<style>
		#dashboard-widgets-wrap .empty-container {
			border: 0 !important;
			height: auto !important;
			min-height: 0 !important;
			margin: 0 !important;
			padding: 0 !important;
		}
		#dashboard-widgets-wrap .empty-container::after {
			display: none !important;
			content: none !important;
		}
		.index-php .wrap > h1 {
			display: none;
		}
	</style>
	<?php
}
add_action( 'admin_head', 'defencepostind_dashboard_clean_empty_boxes' );
