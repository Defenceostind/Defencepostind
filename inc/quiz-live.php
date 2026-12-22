<?php
/**
 * DefencePostInd Live Contests & Leaderboards Engine
 * Server-Side Graded Contest & Quiz Submissions, Live Schedule Status, Leaderboards & WP Admin CSV Export.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPI_QUIZ_DB_VERSION', '1.1.0' );

/**
 * Create / upgrade custom MySQL table for Quiz & Live Contest leaderboard attempts.
 */
function defencepostind_quiz_install_tables() {
	if ( get_option( 'dpi_quiz_db_version' ) === DPI_QUIZ_DB_VERSION ) {
		return;
	}

	global $wpdb;
	$charset    = $wpdb->get_charset_collate();
	$t_attempts = $wpdb->prefix . 'dpi_quiz_attempts';

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql_attempts = "CREATE TABLE {$t_attempts} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		quiz_id BIGINT(20) UNSIGNED NOT NULL,
		user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		player_name VARCHAR(100) NOT NULL,
		player_city VARCHAR(100) NOT NULL DEFAULT '',
		player_email VARCHAR(120) NOT NULL DEFAULT '',
		client_token VARCHAR(64) NOT NULL DEFAULT '',
		score INT(11) NOT NULL DEFAULT 0,
		total INT(11) NOT NULL DEFAULT 0,
		percent TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
		elapsed_sec INT(11) NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY idx_quiz_rank (quiz_id, score, elapsed_sec),
		KEY idx_quiz_user (quiz_id, user_id),
		KEY idx_quiz_token (quiz_id, client_token)
	) {$charset};";

	dbDelta( $sql_attempts );
	update_option( 'dpi_quiz_db_version', DPI_QUIZ_DB_VERSION );
}
add_action( 'init', 'defencepostind_quiz_install_tables', 20 );

/**
 * Helper: send no-cache headers so LiteSpeed/CDN never caches live quiz REST responses.
 */
function defencepostind_live_nocache_response( $data, $status = 200 ) {
	$res = new WP_REST_Response( $data, $status );
	$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	return $res;
}

/**
 * Helper: parse a datetime-local string in the WordPress site timezone into a UTC unix timestamp.
 */
function defencepostind_parse_site_datetime( $str ) {
	$str = trim( (string) $str );
	if ( '' === $str ) {
		return 0;
	}
	try {
		$tz = wp_timezone();
		$dt = new DateTimeImmutable( $str, $tz );
		return $dt->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/**
 * Helper: determine live status ('upcoming' | 'live' | 'ended') for a scheduled live quiz.
 */
function defencepostind_get_live_schedule_info( $post_id ) {
	$is_live = '1' === get_post_meta( $post_id, '_dpi_quiz_is_live', true );
	if ( ! $is_live ) {
		return array(
			'isLiveEvent' => false,
			'liveStatus'  => 'none',
			'startTs'     => 0,
			'endTs'       => 0,
			'startIso'    => '',
			'endIso'      => '',
			'allowReplay' => true,
			'oneAttempt'  => false,
		);
	}

	$start_raw = (string) get_post_meta( $post_id, '_dpi_quiz_live_start', true );
	$end_raw   = (string) get_post_meta( $post_id, '_dpi_quiz_live_end', true );
	$start_ts  = defencepostind_parse_site_datetime( $start_raw );
	$end_ts    = defencepostind_parse_site_datetime( $end_raw );
	$now       = time();

	if ( $start_ts > 0 && $now < $start_ts ) {
		$status = 'upcoming';
	} elseif ( $end_ts > 0 && $now > $end_ts ) {
		$status = 'ended';
	} else {
		$status = 'live';
	}

	return array(
		'isLiveEvent' => true,
		'liveStatus'  => $status,
		'startTs'     => $start_ts,
		'endTs'       => $end_ts,
		'startIso'    => $start_ts ? gmdate( 'c', $start_ts ) : '',
		'endIso'      => $end_ts ? gmdate( 'c', $end_ts ) : '',
		'allowReplay' => '0' !== get_post_meta( $post_id, '_dpi_quiz_allow_replay', true ),
		'oneAttempt'  => '0' !== get_post_meta( $post_id, '_dpi_quiz_one_attempt', true ),
	);
}

/**
 * Register Quiz Contest & Leaderboard REST API endpoints under `dpi-quiz/v1`.
 */
function defencepostind_register_live_quiz_routes() {
	register_rest_route(
		'dpi-quiz/v1',
		'/submit',
		array(
			'methods'             => 'POST',
			'callback'            => 'defencepostind_rest_submit_contest',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'dpi-quiz/v1',
		'/leaderboard/(?P<quiz_id>\d+)',
		array(
			'methods'             => 'GET',
			'callback'            => 'defencepostind_rest_get_leaderboard',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'dpi-quiz/v1',
		'/counts',
		array(
			'methods'             => 'GET',
			'callback'            => 'defencepostind_rest_get_quiz_counts',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_register_live_quiz_routes' );

/**
 * Helper: fetch total attempt counts grouped by quiz_id from wp_dpi_quiz_attempts.
 *
 * @return array<int,int>
 */
function defencepostind_get_quiz_attempt_counts() {
	global $wpdb;
	$table = $wpdb->prefix . 'dpi_quiz_attempts';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT quiz_id, COUNT(*) AS cnt FROM {$table} GROUP BY quiz_id", ARRAY_A );
	$map  = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$map[ (int) $row['quiz_id'] ] = (int) $row['cnt'];
		}
	}
	return $map;
}

/**
 * REST: GET /dpi-quiz/v1/counts (LiteSpeed-Cache-safe live attempt counts per quiz)
 */
function defencepostind_rest_get_quiz_counts() {
	return defencepostind_live_nocache_response(
		array(
			'serverTime' => time(),
			'counts'     => (object) defencepostind_get_quiz_attempt_counts(),
		)
	);
}

/**
 * Helper: fetch top leaderboard rows for a quiz.
 */
function defencepostind_query_leaderboard( $quiz_id, $limit = 50 ) {
	global $wpdb;
	$table = $wpdb->prefix . 'dpi_quiz_attempts';
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, user_id, player_name, player_city, score, total, percent, elapsed_sec, created_at
			 FROM {$table}
			 WHERE quiz_id = %d
			 ORDER BY score DESC, elapsed_sec ASC, id ASC
			 LIMIT %d",
			absint( $quiz_id ),
			absint( $limit )
		),
		ARRAY_A
	);
	$total_count = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE quiz_id = %d", absint( $quiz_id ) )
	);

	$ranked = array();
	$rank   = 1;
	foreach ( (array) $rows as $row ) {
		$ranked[] = array(
			'rank'        => $rank++,
			'id'          => (int) $row['id'],
			'name'        => $row['player_name'],
			'city'        => $row['player_city'],
			'score'       => (int) $row['score'],
			'total'       => (int) $row['total'],
			'percent'     => (int) $row['percent'],
			'elapsedSec'  => (int) $row['elapsed_sec'],
			'submittedAt' => $row['created_at'],
			'verified'    => ! empty( $row['user_id'] ) && (int) $row['user_id'] > 0,
		);
	}

	return array(
		'totalParticipants' => $total_count,
		'entries'           => $ranked,
	);
}

/**
 * REST: GET /dpi-quiz/v1/leaderboard/{quiz_id}
 */
function defencepostind_rest_get_leaderboard( WP_REST_Request $req ) {
	$quiz_id = absint( $req->get_param( 'quiz_id' ) );
	$post    = get_post( $quiz_id );
	if ( ! $post || 'dpi_quiz' !== $post->post_type || 'publish' !== $post->post_status ) {
		return defencepostind_live_nocache_response( array( 'error' => 'Quiz not found.' ), 404 );
	}

	$sched = defencepostind_get_live_schedule_info( $quiz_id );
	$board = defencepostind_query_leaderboard( $quiz_id, 50 );

	return defencepostind_live_nocache_response(
		array(
			'quizId'            => $quiz_id,
			'title'             => html_entity_decode( get_the_title( $quiz_id ), ENT_QUOTES, 'UTF-8' ),
			'serverTime'        => time(),
			'live'              => $sched,
			'totalParticipants' => $board['totalParticipants'],
			'entries'           => $board['entries'],
		)
	);
}

/**
 * REST: POST /dpi-quiz/v1/submit (Server-side graded submission for any published quiz)
 */
function defencepostind_rest_submit_contest( WP_REST_Request $req ) {
	global $wpdb;

	$params       = $req->get_json_params();
	$quiz_id      = isset( $params['quizId'] ) ? absint( $params['quizId'] ) : 0;
	$player_name  = isset( $params['playerName'] ) ? sanitize_text_field( (string) $params['playerName'] ) : '';
	$player_city  = isset( $params['playerCity'] ) ? sanitize_text_field( (string) $params['playerCity'] ) : '';
	$player_email = isset( $params['playerEmail'] ) ? sanitize_email( (string) $params['playerEmail'] ) : '';
	$client_token = isset( $params['clientToken'] ) ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $params['clientToken'] ) : '';
	$elapsed_sec  = isset( $params['elapsedSec'] ) ? max( 1, min( 14400, absint( $params['elapsedSec'] ) ) ) : 1;
	$answers      = isset( $params['answers'] ) && is_array( $params['answers'] ) ? $params['answers'] : array();

	$post = get_post( $quiz_id );
	if ( ! $post || 'dpi_quiz' !== $post->post_type || 'publish' !== $post->post_status ) {
		return defencepostind_live_nocache_response( array( 'error' => 'Quiz not found.' ), 404 );
	}

	$uid           = get_current_user_id();
	$require_login = '1' === get_post_meta( $quiz_id, '_dpi_quiz_require_login', true );
	if ( $require_login && 0 === $uid ) {
		return defencepostind_live_nocache_response(
			array(
				'error'         => 'Please sign in with Google to submit a score for this verified quiz.',
				'loginRequired' => true,
			),
			401
		);
	}

	if ( $uid > 0 ) {
		$u = get_userdata( $uid );
		if ( $u ) {
			if ( '' === $player_name ) {
				$player_name = trim( (string) $u->display_name ) ?: trim( (string) $u->user_login );
			}
			if ( '' === $player_email && ! empty( $u->user_email ) ) {
				$player_email = sanitize_email( $u->user_email );
			}
		}
	}

	if ( '' === $player_name ) {
		return defencepostind_live_nocache_response( array( 'error' => 'Please enter your name or callsign.' ), 400 );
	}

	$sched = defencepostind_get_live_schedule_info( $quiz_id );
	if ( $sched['isLiveEvent'] && 'live' !== $sched['liveStatus'] ) {
		return defencepostind_live_nocache_response( array( 'error' => 'Official live submission window is closed.' ), 403 );
	}

	$table = $wpdb->prefix . 'dpi_quiz_attempts';
	if ( $sched['isLiveEvent'] && $sched['oneAttempt'] ) {
		$existing = null;
		if ( $uid > 0 ) {
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE quiz_id = %d AND user_id = %d LIMIT 1",
					$quiz_id,
					$uid
				)
			);
		} elseif ( '' !== $client_token ) {
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE quiz_id = %d AND client_token = %s LIMIT 1",
					$quiz_id,
					$client_token
				)
			);
		}
		if ( $existing ) {
			$board = defencepostind_query_leaderboard( $quiz_id, 50 );
			return defencepostind_live_nocache_response(
				array(
					'error'       => 'You have already submitted an official attempt for this live event.',
					'alreadySent' => true,
					'leaderboard' => $board,
				),
				409
			);
		}
	}

	// Server-side grading against authoritative question bank.
	$questions = get_post_meta( $quiz_id, '_dpi_quiz_questions', true );
	if ( ! is_array( $questions ) || empty( $questions ) ) {
		return defencepostind_live_nocache_response( array( 'error' => 'Quiz has no questions.' ), 400 );
	}

	$total   = count( $questions );
	$correct = 0;
	foreach ( $questions as $idx => $q ) {
		$expected_text = isset( $q['options'][ $q['correct'] ] ) ? (string) $q['options'][ $q['correct'] ] : '';
		if ( isset( $answers[ $idx ] ) && (string) $answers[ $idx ] === $expected_text ) {
			$correct++;
		}
	}
	$percent = $total > 0 ? (int) round( ( $correct / $total ) * 100 ) : 0;

	$wpdb->insert(
		$table,
		array(
			'quiz_id'      => $quiz_id,
			'user_id'      => $uid,
			'player_name'  => mb_substr( $player_name, 0, 100 ),
			'player_city'  => mb_substr( $player_city, 0, 100 ),
			'player_email' => mb_substr( $player_email, 0, 120 ),
			'client_token' => substr( $client_token, 0, 64 ),
			'score'        => $correct,
			'total'        => $total,
			'percent'      => $percent,
			'elapsed_sec'  => $elapsed_sec,
			'created_at'   => current_time( 'mysql' ),
		),
		array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
	);

	$attempt_id = (int) $wpdb->insert_id;
	$board      = defencepostind_query_leaderboard( $quiz_id, 50 );
	$my_rank    = 0;
	foreach ( $board['entries'] as $entry ) {
		if ( $entry['id'] === $attempt_id ) {
			$my_rank = $entry['rank'];
			break;
		}
	}

	return defencepostind_live_nocache_response(
		array(
			'attemptId'   => $attempt_id,
			'score'       => $correct,
			'total'       => $total,
			'percent'     => $percent,
			'rank'        => $my_rank,
			'leaderboard' => $board,
		),
		201
	);
}

/**
 * WP Admin Submenu under Defence Quizzes: Leaderboards & CSV Export.
 */
function defencepostind_register_live_admin_pages() {
	add_submenu_page(
		'edit.php?post_type=dpi_quiz',
		__( 'Quiz Leaderboards', 'defencepostind' ),
		__( 'Leaderboards', 'defencepostind' ),
		'edit_posts',
		'dpi-live-leaderboards',
		'defencepostind_render_leaderboards_page'
	);
}
add_action( 'admin_menu', 'defencepostind_register_live_admin_pages' );

/**
 * CSV Export handler for Leaderboards.
 */
function defencepostind_handle_leaderboard_csv() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_export_leaderboard' );

	$quiz_id = isset( $_GET['quiz_id'] ) ? absint( $_GET['quiz_id'] ) : 0;
	global $wpdb;
	$table = $wpdb->prefix . 'dpi_quiz_attempts';
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT player_name, player_city, player_email, score, total, percent, elapsed_sec, created_at
			 FROM {$table}
			 WHERE quiz_id = %d
			 ORDER BY score DESC, elapsed_sec ASC, id ASC",
			$quiz_id
		),
		ARRAY_A
	);

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="dpi-quiz-' . $quiz_id . '-leaderboard.csv"' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Rank', 'Name', 'City', 'Email', 'Score', 'Total', 'Percent', 'Time (sec)', 'Submitted At' ) );
	$rank = 1;
	foreach ( (array) $rows as $r ) {
		fputcsv( $out, array( $rank++, $r['player_name'], $r['player_city'], $r['player_email'], $r['score'], $r['total'], $r['percent'] . '%', $r['elapsed_sec'], $r['created_at'] ) );
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_dpi_export_leaderboard', 'defencepostind_handle_leaderboard_csv' );

/**
 * Render WP Admin Leaderboards page.
 */
function defencepostind_render_leaderboards_page() {
	$quizzes     = get_posts( array( 'post_type' => 'dpi_quiz', 'post_status' => 'publish', 'posts_per_page' => 100 ) );
	$selected_id = isset( $_GET['quiz_id'] ) ? absint( $_GET['quiz_id'] ) : ( ! empty( $quizzes ) ? (int) $quizzes[0]->ID : 0 );
	$board       = $selected_id ? defencepostind_query_leaderboard( $selected_id, 100 ) : array( 'totalParticipants' => 0, 'entries' => array() );
	$csv_url     = $selected_id ? wp_nonce_url( admin_url( 'admin-post.php?action=dpi_export_leaderboard&quiz_id=' . $selected_id ), 'dpi_export_leaderboard' ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'DefencePostInd — Quiz Leaderboards', 'defencepostind' ); ?></h1>
		<form method="get" style="margin:14px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
			<input type="hidden" name="post_type" value="dpi_quiz">
			<input type="hidden" name="page" value="dpi-live-leaderboards">
			<select name="quiz_id">
				<?php foreach ( $quizzes as $q ) : ?>
					<option value="<?php echo (int) $q->ID; ?>" <?php selected( $selected_id, $q->ID ); ?>><?php echo esc_html( $q->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Load Leaderboard', 'defencepostind' ); ?></button>
			<?php if ( $csv_url && ! empty( $board['entries'] ) ) : ?>
				<a href="<?php echo esc_url( $csv_url ); ?>" class="button button-primary"><?php esc_html_e( 'Export CSV', 'defencepostind' ); ?></a>
			<?php endif; ?>
		</form>

		<p><strong><?php echo (int) $board['totalParticipants']; ?></strong> <?php esc_html_e( 'submission(s)', 'defencepostind' ); ?></p>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Rank', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'Callsign / Name', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'City', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'Score', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'Accuracy', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'Time', 'defencepostind' ); ?></th>
					<th><?php esc_html_e( 'Submitted', 'defencepostind' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $board['entries'] ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No submissions yet for this quiz.', 'defencepostind' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $board['entries'] as $row ) : ?>
						<tr>
							<td><strong>#<?php echo (int) $row['rank']; ?></strong></td>
							<td><?php echo esc_html( $row['name'] ); ?><?php if ( ! empty( $row['verified'] ) ) : ?> <span style="display:inline-block;padding:1px 6px;border-radius:999px;background:#dcfce7;color:#166534;font-size:10px;font-weight:700;">&#10003; Verified</span><?php endif; ?></td>
							<td><?php echo esc_html( $row['city'] ); ?></td>
							<td><?php echo (int) $row['score'] . ' / ' . (int) $row['total']; ?></td>
							<td><?php echo (int) $row['percent']; ?>%</td>
							<td><?php echo esc_html( gmdate( 'i:s', (int) $row['elapsedSec'] ) ); ?></td>
							<td><?php echo esc_html( $row['submittedAt'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
