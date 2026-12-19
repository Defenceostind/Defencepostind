<?php
/**
 * DefencePostInd Native Defence Polls Engine
 *
 * 100% genuine, MySQL-backed community polls (starts at 0 votes — zero manual vote editing).
 * Managed via WP Admin -> Defence Polls (CPT `dpi_poll`), anti-duplicate voting via hashed IP +
 * client token, LiteSpeed-cache-safe REST endpoints, and live read-only results in Command Dashboard.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPI_POLL_DB_VERSION', '1.1.0' );

/**
 * Poll votes table name.
 *
 * @return string
 */
function defencepostind_poll_votes_table() {
	global $wpdb;
	return $wpdb->prefix . 'dpi_poll_votes';
}

/**
 * Create/upgrade the `wp_dpi_poll_votes` table cleanly via dbDelta.
 */
function defencepostind_poll_maybe_install_table() {
	if ( get_option( 'dpi_poll_db_version', '' ) === DPI_POLL_DB_VERSION ) {
		return;
	}
	global $wpdb;
	$table   = defencepostind_poll_votes_table();
	$charset = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$sql = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		poll_id bigint(20) unsigned NOT NULL,
		option_idx tinyint(3) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		voter_hash char(64) NOT NULL,
		token_hash char(64) NOT NULL,
		voted_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY uniq_poll_voter (poll_id, voter_hash),
		KEY idx_poll_opt (poll_id, option_idx),
		KEY idx_poll_user (poll_id, user_id),
		KEY idx_poll_token (poll_id, token_hash)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'dpi_poll_db_version', DPI_POLL_DB_VERSION, false );
}
add_action( 'init', 'defencepostind_poll_maybe_install_table', 5 );

/**
 * Register Custom Post Type `dpi_poll` (Defence Polls).
 */
function defencepostind_register_poll_cpt() {
	register_post_type(
		'dpi_poll',
		array(
			'labels'              => array(
				'name'               => __( 'Defence Polls', 'defencepostind' ),
				'singular_name'      => __( 'Defence Poll', 'defencepostind' ),
				'add_new'            => __( 'Add New Poll', 'defencepostind' ),
				'add_new_item'       => __( 'Create New Defence Poll', 'defencepostind' ),
				'edit_item'          => __( 'Edit Defence Poll', 'defencepostind' ),
				'new_item'           => __( 'New Defence Poll', 'defencepostind' ),
				'view_item'          => __( 'View Poll', 'defencepostind' ),
				'search_items'       => __( 'Search Polls', 'defencepostind' ),
				'not_found'          => __( 'No polls created yet.', 'defencepostind' ),
				'not_found_in_trash' => __( 'No polls in Trash.', 'defencepostind' ),
				'menu_name'          => __( 'Defence Polls', 'defencepostind' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 27,
			'menu_icon'           => 'dashicons-chart-bar',
			'capability_type'     => 'post',
			'hierarchical'        => false,
			'supports'            => array( 'title' ),
			'has_archive'         => false,
			'rewrite'             => false,
			'show_in_rest'        => false,
		)
	);
}
add_action( 'init', 'defencepostind_register_poll_cpt', 6 );

/**
 * Seed 1 initial real poll (starting at 0 votes) if zero polls exist yet so sidebar works immediately.
 */
function defencepostind_poll_maybe_seed_initial() {
	if ( get_option( 'dpi_poll_seeded_v1', '' ) ) {
		return;
	}
	$existing = get_posts(
		array(
			'post_type'      => 'dpi_poll',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $existing ) ) {
		update_option( 'dpi_poll_seeded_v1', '1', false );
		return;
	}

	$question = trim( (string) get_theme_mod( 'dpi_poll_question', 'Which next-generation platform is most critical for multi-domain deterrence by 2030?' ) );
	$defaults = array(
		1 => 'AMCA 5.5-Gen Stealth Multi-Role Combat Fighter',
		2 => 'Project 75-Alpha Indigenous Nuclear Attack Submarines (SSN)',
		3 => 'Long-Range Directed Energy Weapons (Laser/Microwave DEWs)',
		4 => 'Multi-Tier National Air Defense & BMD Shield (Project Kusha)',
	);
	$options  = array();
	foreach ( $defaults as $i => $def_text ) {
		$val = trim( (string) get_theme_mod( 'dpi_poll_opt_' . $i, $def_text ) );
		if ( '' !== $val ) {
			$options[] = $val;
		}
	}
	if ( count( $options ) < 2 ) {
		$options = array_values( $defaults );
	}

	$pid = wp_insert_post(
		array(
			'post_type'   => 'dpi_poll',
			'post_status' => 'publish',
			'post_title'  => $question,
		)
	);
	if ( $pid && ! is_wp_error( $pid ) ) {
		update_post_meta( $pid, '_dpi_poll_options', $options );
		update_post_meta( $pid, '_dpi_poll_status', 'open' );
		update_post_meta( $pid, '_dpi_poll_closes_at', '' );
		update_option( 'dpi_active_poll_id', (int) $pid, false );
		update_option( 'dpi_poll_seeded_v1', '1', false );
	}
}
add_action( 'init', 'defencepostind_poll_maybe_seed_initial', 20 );

/**
 * Privacy-safe salted voter hash for 1-vote-per-visitor enforcement.
 * Logged-in Google/WP users lock strictly by user_id (stops incognito/VPN duplicates while
 * allowing multiple accounts on shared home/office Wi-Fi). Guests lock by salted IP + token.
 *
 * @param int $user_id Optional logged-in WP user ID.
 * @return string 64-char hex SHA-256 hash.
 */
function defencepostind_poll_voter_hash( $user_id = 0 ) {
	$user_id = absint( $user_id );
	if ( $user_id > 0 ) {
		return hash( 'sha256', 'uid:' . $user_id . '|' . wp_salt( 'auth' ) );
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
	return hash( 'sha256', $ip . '|' . wp_salt( 'auth' ) );
}

/**
 * Hash a client browser token string.
 *
 * @param string $token Client token.
 * @return string 64-char hex SHA-256 hash (or empty if no token).
 */
function defencepostind_poll_token_hash( $token ) {
	$token = trim( (string) $token );
	if ( '' === $token ) {
		return '';
	}
	return hash( 'sha256', substr( $token, 0, 128 ) . '|' . wp_salt( 'nonce' ) );
}

/**
 * Retrieve the currently active live poll post ID.
 *
 * @return int 0 if none published.
 */
function defencepostind_poll_get_active_id() {
	$active_id = absint( get_option( 'dpi_active_poll_id', 0 ) );
	if ( $active_id > 0 && 'dpi_poll' === get_post_type( $active_id ) && 'publish' === get_post_status( $active_id ) ) {
		return $active_id;
	}
	$latest = get_posts(
		array(
			'post_type'      => 'dpi_poll',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $latest[0] ) ) {
		return (int) $latest[0];
	}
	return 0;
}

/**
 * Get real vote counts per option index from MySQL `wp_dpi_poll_votes`.
 *
 * @param int $poll_id Poll post ID.
 * @return array<int, int> Map of option_idx => vote count.
 */
function defencepostind_poll_get_vote_counts( $poll_id ) {
	global $wpdb;
	$poll_id = absint( $poll_id );
	if ( ! $poll_id ) {
		return array();
	}
	$table = defencepostind_poll_votes_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT option_idx, COUNT(*) AS cnt FROM {$table} WHERE poll_id = %d GROUP BY option_idx",
			$poll_id
		),
		ARRAY_A
	);
	$map = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $r ) {
			$map[ (int) $r['option_idx'] ] = (int) $r['cnt'];
		}
	}
	return $map;
}

/**
 * Check if a visitor (by logged-in user_id, or guest IP/token hash) already voted on a poll.
 *
 * @param int    $poll_id    Poll post ID.
 * @param string $voter_hash Salted user_id or IP hash.
 * @param string $token_hash Optional salted browser token hash (guests only).
 * @param int    $user_id    Optional logged-in user ID.
 * @return int|null Option index voted for, or null if not voted.
 */
function defencepostind_poll_find_user_vote( $poll_id, $voter_hash, $token_hash = '', $user_id = 0 ) {
	global $wpdb;
	$poll_id = absint( $poll_id );
	$user_id = absint( $user_id );
	if ( ! $poll_id ) {
		return null;
	}
	$table = defencepostind_poll_votes_table();
	if ( $user_id > 0 ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_idx FROM {$table} WHERE poll_id = %d AND (user_id = %d OR voter_hash = %s) LIMIT 1",
				$poll_id,
				$user_id,
				$voter_hash
			)
		);
	} elseif ( '' !== $token_hash ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_idx FROM {$table} WHERE poll_id = %d AND (voter_hash = %s OR token_hash = %s) LIMIT 1",
				$poll_id,
				$voter_hash,
				$token_hash
			)
		);
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_idx FROM {$table} WHERE poll_id = %d AND voter_hash = %s LIMIT 1",
				$poll_id,
				$voter_hash
			)
		);
	}
	return null !== $row ? (int) $row : null;
}

/**
 * Determine whether a poll is currently accepting votes.
 *
 * @param int $poll_id Poll post ID.
 * @return bool
 */
function defencepostind_poll_is_open( $poll_id ) {
	if ( 'publish' !== get_post_status( $poll_id ) ) {
		return false;
	}
	$status = (string) get_post_meta( $poll_id, '_dpi_poll_status', true );
	if ( 'closed' === $status ) {
		return false;
	}
	$closes_at = trim( (string) get_post_meta( $poll_id, '_dpi_poll_closes_at', true ) );
	if ( '' !== $closes_at ) {
		$tz = wp_timezone();
		try {
			$close_dt = new DateTimeImmutable( $closes_at, $tz );
			$now_dt   = new DateTimeImmutable( 'now', $tz );
			if ( $now_dt >= $close_dt ) {
				return false;
			}
		} catch ( Exception $e ) {
			// Ignore malformed close date.
		}
	}
	return true;
}

/**
 * Build structured real poll payload (used by Sidebar, Dashboard & REST API).
 *
 * @param int    $poll_id    Poll post ID (0 = active poll).
 * @param string $token      Optional client browser token.
 * @param bool   $check_vote Whether to look up current visitor's vote.
 * @return array<string, mixed>|null
 */
function defencepostind_poll_get_payload( $poll_id = 0, $token = '', $check_vote = false ) {
	$poll_id = $poll_id ? absint( $poll_id ) : defencepostind_poll_get_active_id();
	if ( ! $poll_id ) {
		return null;
	}
	$post = get_post( $poll_id );
	if ( ! $post || 'dpi_poll' !== $post->post_type ) {
		return null;
	}

	$raw_opts = get_post_meta( $poll_id, '_dpi_poll_options', true );
	if ( ! is_array( $raw_opts ) ) {
		$raw_opts = array();
	}
	$raw_opts = array_values(
		array_filter(
			array_map( 'trim', array_map( 'strval', $raw_opts ) ),
			function ( $v ) {
				return '' !== $v;
			}
		)
	);
	if ( count( $raw_opts ) < 2 ) {
		return null;
	}

	$counts = defencepostind_poll_get_vote_counts( $poll_id );
	$total  = 0;
	foreach ( $raw_opts as $idx => $label ) {
		$total += isset( $counts[ $idx ] ) ? (int) $counts[ $idx ] : 0;
	}

	$options = array();
	foreach ( $raw_opts as $idx => $label ) {
		$votes     = isset( $counts[ $idx ] ) ? (int) $counts[ $idx ] : 0;
		$pct       = $total > 0 ? (int) round( ( $votes / $total ) * 100 ) : 0;
		$options[] = array(
			'idx'   => $idx,
			'label' => $label,
			'votes' => $votes,
			'pct'   => $pct,
		);
	}

	$closes_at    = trim( (string) get_post_meta( $poll_id, '_dpi_poll_closes_at', true ) );
	$closes_label = '';
	if ( '' !== $closes_at ) {
		try {
			$dt           = new DateTimeImmutable( $closes_at, wp_timezone() );
			$closes_label = $dt->format( 'M j, Y g:i A' );
		} catch ( Exception $e ) {
			$closes_label = '';
		}
	}

	$uid        = get_current_user_id();
	$user_voted = null;
	if ( $check_vote ) {
		$v_hash     = defencepostind_poll_voter_hash( $uid );
		$t_hash     = $uid > 0 ? '' : defencepostind_poll_token_hash( $token );
		$user_voted = defencepostind_poll_find_user_vote( $poll_id, $v_hash, $t_hash, $uid );
	}

	return array(
		'id'           => $poll_id,
		'question'     => $post->post_title,
		'isOpen'       => defencepostind_poll_is_open( $poll_id ),
		'closesAt'     => $closes_at,
		'closesLabel'  => $closes_label,
		'totalVotes'   => $total,
		'options'      => $options,
		'userVotedIdx' => $user_voted,
		'isLoggedIn'   => $uid > 0,
	);
}

/**
 * Register LiteSpeed-cache-safe REST endpoints:
 *   GET  /wp-json/dpi-polls/v1/active
 *   POST /wp-json/dpi-polls/v1/vote
 */
function defencepostind_polls_register_rest() {
	register_rest_route(
		'dpi-polls/v1',
		'/active',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				$poll_id = absint( $request->get_param( 'poll_id' ) );
				$token   = sanitize_text_field( (string) $request->get_param( 'token' ) );
				$payload = defencepostind_poll_get_payload( $poll_id, $token, true );

				$resp = new WP_REST_Response( $payload ? $payload : array( 'empty' => true ), 200 );
				$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
				return $resp;
			},
		)
	);

	register_rest_route(
		'dpi-polls/v1',
		'/vote',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				global $wpdb;

				$poll_id    = absint( $request->get_param( 'poll_id' ) );
				$option_idx = $request->get_param( 'option_idx' );
				$token      = sanitize_text_field( (string) $request->get_param( 'token' ) );

				if ( ! $poll_id || null === $option_idx || ! is_numeric( $option_idx ) ) {
					return new WP_REST_Response( array( 'error' => 'Invalid poll submission.' ), 400 );
				}
				$option_idx = (int) $option_idx;

				$payload = defencepostind_poll_get_payload( $poll_id, $token, false );
				if ( ! $payload ) {
					return new WP_REST_Response( array( 'error' => 'Poll not found.' ), 404 );
				}
				if ( ! $payload['isOpen'] ) {
					$payload['alreadyClosed'] = true;
					$resp                     = new WP_REST_Response( $payload, 200 );
					$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
					$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
					return $resp;
				}
				if ( $option_idx < 0 || $option_idx >= count( $payload['options'] ) ) {
					return new WP_REST_Response( array( 'error' => 'Invalid option.' ), 400 );
				}

				$uid      = get_current_user_id();
				$v_hash   = defencepostind_poll_voter_hash( $uid );
				$t_hash   = $uid > 0 ? '' : defencepostind_poll_token_hash( $token );
				$existing = defencepostind_poll_find_user_vote( $poll_id, $v_hash, $t_hash, $uid );

				$already_voted = false;
				if ( null !== $existing ) {
					$already_voted = true;
				} else {
					$table = defencepostind_poll_votes_table();
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$inserted = $wpdb->query(
						$wpdb->prepare(
							"INSERT IGNORE INTO {$table} (poll_id, option_idx, user_id, voter_hash, token_hash, voted_at) VALUES (%d, %d, %d, %s, %s, %s)",
							$poll_id,
							$option_idx,
							$uid,
							$v_hash,
							'' !== $t_hash ? $t_hash : $v_hash,
							current_time( 'mysql' )
						)
					);
					if ( ! $inserted ) {
						$already_voted = true;
					}
				}

				$updated                  = defencepostind_poll_get_payload( $poll_id, $token, true );
				$updated['alreadyVoted']  = $already_voted;
				$updated['justRecorded']  = ! $already_voted;

				$resp = new WP_REST_Response( $updated, 200 );
				$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
				return $resp;
			},
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_polls_register_rest' );

/* ==========================================================================
   WP Admin Poll Builder Meta Boxes, Columns, CSV Export & Reset Votes
   ========================================================================== */

function defencepostind_poll_add_meta_boxes() {
	add_meta_box(
		'dpi_poll_builder',
		__( 'Poll Options & Schedule (Real Votes Only — Starts at 0)', 'defencepostind' ),
		'defencepostind_poll_render_builder_box',
		'dpi_poll',
		'normal',
		'high'
	);
	add_meta_box(
		'dpi_poll_results',
		__( 'Live Real Results (Read-Only)', 'defencepostind' ),
		'defencepostind_poll_render_results_box',
		'dpi_poll',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'defencepostind_poll_add_meta_boxes' );

function defencepostind_poll_render_builder_box( $post ) {
	wp_nonce_field( 'dpi_poll_save_meta', 'dpi_poll_meta_nonce' );
	$options   = get_post_meta( $post->ID, '_dpi_poll_options', true );
	if ( ! is_array( $options ) || count( $options ) < 2 ) {
		$options = array( '', '', '', '' );
	}
	while ( count( $options ) < 6 ) {
		$options[] = '';
	}
	$status    = (string) get_post_meta( $post->ID, '_dpi_poll_status', true );
	if ( '' === $status ) {
		$status = 'open';
	}
	$closes_at = (string) get_post_meta( $post->ID, '_dpi_poll_closes_at', true );
	$is_active = ( absint( get_option( 'dpi_active_poll_id', 0 ) ) === (int) $post->ID );
	?>
	<p class="description" style="margin-top:0;">
		<?php esc_html_e( 'Enter the poll question in the Title box above, then fill 2 to 6 answer choices below. Leave unused rows blank. Every poll starts at 0 real votes — votes cannot be manually faked.', 'defencepostind' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tbody>
			<?php for ( $i = 0; $i < 6; $i++ ) : ?>
				<tr>
					<th scope="row" style="width:130px;padding:8px 10px 8px 0;">
						<label for="dpi_poll_opt_<?php echo $i; ?>"><?php echo esc_html( sprintf( __( 'Option %d', 'defencepostind' ), $i + 1 ) ); ?><?php echo $i < 2 ? ' *' : ''; ?></label>
					</th>
					<td style="padding:6px 0;">
						<input type="text" id="dpi_poll_opt_<?php echo $i; ?>" name="dpi_poll_options[]" value="<?php echo esc_attr( (string) $options[ $i ] ); ?>" class="large-text" placeholder="<?php echo $i < 2 ? esc_attr__( 'Required answer choice...', 'defencepostind' ) : esc_attr__( 'Optional answer choice...', 'defencepostind' ); ?>">
					</td>
				</tr>
			<?php endfor; ?>
			<tr>
				<th scope="row" style="padding:10px 10px 8px 0;"><label for="dpi_poll_status"><?php esc_html_e( 'Voting Status', 'defencepostind' ); ?></label></th>
				<td style="padding:8px 0;">
					<select id="dpi_poll_status" name="dpi_poll_status">
						<option value="open" <?php selected( $status, 'open' ); ?>><?php esc_html_e( 'Open (Accepting Votes)', 'defencepostind' ); ?></option>
						<option value="closed" <?php selected( $status, 'closed' ); ?>><?php esc_html_e( 'Closed (Display Final Results)', 'defencepostind' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row" style="padding:10px 10px 8px 0;"><label for="dpi_poll_closes_at"><?php esc_html_e( 'Auto-Close At (Optional)', 'defencepostind' ); ?></label></th>
				<td style="padding:8px 0;">
					<input type="datetime-local" id="dpi_poll_closes_at" name="dpi_poll_closes_at" value="<?php echo esc_attr( $closes_at ); ?>">
					<p class="description"><?php esc_html_e( 'Leave blank to keep open until you close it manually.', 'defencepostind' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row" style="padding:10px 10px 8px 0;"><?php esc_html_e( 'Sidebar Placement', 'defencepostind' ); ?></th>
				<td style="padding:8px 0;">
					<label style="font-weight:600;">
						<input type="checkbox" name="dpi_poll_set_live" value="1" <?php checked( $is_active ); ?>>
						<?php esc_html_e( 'Feature this poll as the Active Live Poll on the website sidebar', 'defencepostind' ); ?>
					</label>
				</td>
			</tr>
		</tbody>
	</table>
	<?php
}

function defencepostind_poll_render_results_box( $post ) {
	$payload = defencepostind_poll_get_payload( $post->ID, '', false );
	if ( ! $payload ) {
		echo '<p class="description">' . esc_html__( 'Publish this poll with at least 2 options to start collecting real reader votes.', 'defencepostind' ) . '</p>';
		return;
	}
	$csv_url   = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_poll_export_csv&poll_id=' . $post->ID ), 'dpi_poll_export_csv' );
	$reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_poll_reset_votes&poll_id=' . $post->ID ), 'dpi_poll_reset_votes' );
	?>
	<p style="margin:0 0 10px;font-size:13px;">
		<strong><?php echo (int) $payload['totalVotes']; ?></strong> <?php esc_html_e( 'verified total votes', 'defencepostind' ); ?>
		&bull;
		<span style="color:<?php echo $payload['isOpen'] ? '#15803d' : '#b91c1c'; ?>;font-weight:700;"><?php echo $payload['isOpen'] ? esc_html__( 'OPEN', 'defencepostind' ) : esc_html__( 'CLOSED', 'defencepostind' ); ?></span>
	</p>
	<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px;">
		<?php foreach ( $payload['options'] as $opt ) : ?>
			<div>
				<div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;gap:6px;">
					<span><?php echo esc_html( $opt['label'] ); ?></span>
					<strong style="white-space:nowrap;"><?php echo (int) $opt['votes']; ?> (<?php echo (int) $opt['pct']; ?>%)</strong>
				</div>
				<div style="height:6px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
					<div style="height:100%;background:#ea580c;width:<?php echo (int) $opt['pct']; ?>%;"></div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<div style="display:flex;gap:6px;flex-wrap:wrap;">
		<a href="<?php echo esc_url( $csv_url ); ?>" class="button button-small"><?php esc_html_e( 'Export CSV', 'defencepostind' ); ?></a>
		<?php if ( current_user_can( 'manage_options' ) && $payload['totalVotes'] > 0 ) : ?>
			<a href="<?php echo esc_url( $reset_url ); ?>" class="button button-small" style="color:#b91c1c;border-color:#fca5a5;" onclick="return confirm('<?php echo esc_js( __( 'Reset all real votes on this poll back to 0?', 'defencepostind' ) ); ?>');"><?php esc_html_e( 'Reset Votes', 'defencepostind' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
}

function defencepostind_poll_save_meta( $post_id ) {
	if ( ! isset( $_POST['dpi_poll_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dpi_poll_meta_nonce'] ) ), 'dpi_poll_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_opts = isset( $_POST['dpi_poll_options'] ) && is_array( $_POST['dpi_poll_options'] ) ? wp_unslash( $_POST['dpi_poll_options'] ) : array();
	$clean    = array();
	foreach ( $raw_opts as $opt ) {
		$txt = sanitize_text_field( (string) $opt );
		if ( '' !== $txt ) {
			$clean[] = $txt;
		}
		if ( count( $clean ) >= 6 ) {
			break;
		}
	}
	update_post_meta( $post_id, '_dpi_poll_options', $clean );

	$status = isset( $_POST['dpi_poll_status'] ) ? sanitize_key( wp_unslash( $_POST['dpi_poll_status'] ) ) : 'open';
	update_post_meta( $post_id, '_dpi_poll_status', 'closed' === $status ? 'closed' : 'open' );

	$closes = isset( $_POST['dpi_poll_closes_at'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_poll_closes_at'] ) ) : '';
	update_post_meta( $post_id, '_dpi_poll_closes_at', $closes );

	if ( ! empty( $_POST['dpi_poll_set_live'] ) ) {
		update_option( 'dpi_active_poll_id', (int) $post_id, false );
	} elseif ( absint( get_option( 'dpi_active_poll_id', 0 ) ) === (int) $post_id ) {
		delete_option( 'dpi_active_poll_id' );
	}

	do_action( 'litespeed_purge_all' );
}
add_action( 'save_post_dpi_poll', 'defencepostind_poll_save_meta' );

/**
 * Custom Admin Columns on Defence Polls list screen.
 */
function defencepostind_poll_admin_columns( $cols ) {
	return array(
		'cb'        => isset( $cols['cb'] ) ? $cols['cb'] : '<input type="checkbox" />',
		'title'     => __( 'Poll Question', 'defencepostind' ),
		'dpi_live'  => __( 'Sidebar', 'defencepostind' ),
		'dpi_state' => __( 'Status', 'defencepostind' ),
		'dpi_votes' => __( 'Real Votes', 'defencepostind' ),
		'date'      => __( 'Date', 'defencepostind' ),
	);
}
add_filter( 'manage_dpi_poll_posts_columns', 'defencepostind_poll_admin_columns' );

function defencepostind_poll_admin_column_content( $column, $post_id ) {
	if ( 'dpi_live' === $column ) {
		if ( defencepostind_poll_get_active_id() === (int) $post_id ) {
			echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;font-size:11px;">LIVE ON SIDEBAR</span>';
		} else {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_poll_set_active&poll_id=' . $post_id . '&redirect=list' ), 'dpi_poll_set_active' );
			echo '<a href="' . esc_url( $url ) . '" class="button button-small">' . esc_html__( 'Set Live', 'defencepostind' ) . '</a>';
		}
	} elseif ( 'dpi_state' === $column ) {
		$open = defencepostind_poll_is_open( $post_id );
		echo '<strong style="color:' . ( $open ? '#15803d' : '#b91c1c' ) . ';">' . ( $open ? esc_html__( 'Open', 'defencepostind' ) : esc_html__( 'Closed', 'defencepostind' ) ) . '</strong>';
	} elseif ( 'dpi_votes' === $column ) {
		$counts = defencepostind_poll_get_vote_counts( $post_id );
		echo '<strong>' . (int) array_sum( $counts ) . '</strong>';
	}
}
add_action( 'manage_dpi_poll_posts_custom_column', 'defencepostind_poll_admin_column_content', 10, 2 );

/**
 * Admin Action: Set Active Live Sidebar Poll (from Dashboard or Polls List).
 */
function defencepostind_handle_poll_set_active() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_poll_set_active' );

	$poll_id = isset( $_REQUEST['poll_id'] ) ? absint( $_REQUEST['poll_id'] ) : 0;
	if ( $poll_id > 0 && 'dpi_poll' === get_post_type( $poll_id ) ) {
		update_option( 'dpi_active_poll_id', $poll_id, false );
		do_action( 'litespeed_purge_all' );
	}

	$redir = isset( $_REQUEST['redirect'] ) && 'list' === sanitize_key( wp_unslash( $_REQUEST['redirect'] ) )
		? admin_url( 'edit.php?post_type=dpi_poll' )
		: admin_url( 'index.php?dpi_dash_msg=poll_switched&dpi_tab=poll' );
	wp_safe_redirect( $redir );
	exit;
}
add_action( 'admin_post_dpi_poll_set_active', 'defencepostind_handle_poll_set_active' );

/**
 * Admin Action: Export Real Poll Results CSV.
 */
function defencepostind_handle_poll_export_csv() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_poll_export_csv' );

	$poll_id = isset( $_GET['poll_id'] ) ? absint( $_GET['poll_id'] ) : 0;
	$payload = defencepostind_poll_get_payload( $poll_id, '', false );
	if ( ! $payload ) {
		wp_die( esc_html__( 'Poll not found.', 'defencepostind' ) );
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="defence-poll-' . $payload['id'] . '-results.csv"' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Poll ID', 'Poll Question', 'Option #', 'Option Text', 'Real Votes', 'Percentage' ) );
	foreach ( $payload['options'] as $opt ) {
		fputcsv(
			$out,
			array(
				$payload['id'],
				$payload['question'],
				$opt['idx'] + 1,
				$opt['label'],
				$opt['votes'],
				$opt['pct'] . '%',
			)
		);
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_dpi_poll_export_csv', 'defencepostind_handle_poll_export_csv' );

/**
 * Admin Action: Reset all real votes for a poll back to 0.
 */
function defencepostind_handle_poll_reset_votes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_poll_reset_votes' );

	$poll_id = isset( $_GET['poll_id'] ) ? absint( $_GET['poll_id'] ) : 0;
	if ( $poll_id > 0 && 'dpi_poll' === get_post_type( $poll_id ) ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( defencepostind_poll_votes_table(), array( 'poll_id' => $poll_id ), array( '%d' ) );
		do_action( 'litespeed_purge_all' );
	}

	wp_safe_redirect( admin_url( 'post.php?post=' . $poll_id . '&action=edit' ) );
	exit;
}
add_action( 'admin_post_dpi_poll_reset_votes', 'defencepostind_handle_poll_reset_votes' );
