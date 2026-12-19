<?php
/**
 * DefencePostInd Hybrid Newsletter & Subscribers Engine
 *
 * Captures real email signups into MySQL (`wp_dpi_subscribers`) via a LiteSpeed-safe
 * REST endpoint with honeypot + rate-limiting, sends a branded Welcome Email via
 * WP Mail SMTP with 1-click Unsubscribe, provides a WP Admin Subscribers & Briefing
 * manager + CSV export, and optionally syncs new contacts to Brevo or MailerLite.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPI_NL_DB_VERSION', '1.0.0' );

/**
 * Subscribers table name.
 *
 * @return string
 */
function defencepostind_nl_table() {
	global $wpdb;
	return $wpdb->prefix . 'dpi_subscribers';
}

/**
 * Create/upgrade `wp_dpi_subscribers` table cleanly via dbDelta.
 */
function defencepostind_nl_maybe_install_table() {
	if ( get_option( 'dpi_newsletter_db_version', '' ) === DPI_NL_DB_VERSION ) {
		return;
	}
	global $wpdb;
	$table   = defencepostind_nl_table();
	$charset = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$sql = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		email varchar(190) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'subscribed',
		unsub_token char(32) NOT NULL,
		source varchar(40) NOT NULL DEFAULT 'sidebar',
		synced_provider varchar(30) NOT NULL DEFAULT '',
		subscribed_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY uniq_email (email),
		UNIQUE KEY uniq_token (unsub_token),
		KEY idx_status_date (status, subscribed_at)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'dpi_newsletter_db_version', DPI_NL_DB_VERSION, false );
}
add_action( 'init', 'defencepostind_nl_maybe_install_table', 5 );

/**
 * Retrieve Newsletter engine settings (API keys never exposed to frontend).
 *
 * @return array{send_welcome:int, provider:string, api_key:string, list_id:string}
 */
function defencepostind_nl_get_settings() {
	$defaults = array(
		'send_welcome' => 1,
		'provider'     => 'none', // 'none' | 'brevo' | 'mailerlite'
		'api_key'      => '',
		'list_id'      => '',
	);
	$saved = get_option( 'dpi_newsletter_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$s = wp_parse_args( $saved, $defaults );
	if ( ! in_array( $s['provider'], array( 'none', 'brevo', 'mailerlite' ), true ) ) {
		$s['provider'] = 'none';
	}
	$s['send_welcome'] = ! empty( $s['send_welcome'] ) ? 1 : 0;
	return $s;
}

/**
 * Summary subscriber counts & recent active signups for Dashboard / Admin screen.
 *
 * @param int $recent_limit Number of recent active subscribers to fetch.
 * @return array{active:int, unsubscribed:int, total:int, recent:array<int, array<string, mixed>>}
 */
function defencepostind_nl_get_stats( $recent_limit = 5 ) {
	global $wpdb;
	$table = defencepostind_nl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	if ( ! $exists ) {
		return array(
			'active'       => 0,
			'unsubscribed' => 0,
			'total'        => 0,
			'recent'       => array(),
		);
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$active = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'subscribed'" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$unsub = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'unsubscribed'" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$recent = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, email, status, synced_provider, subscribed_at FROM {$table} WHERE status = 'subscribed' ORDER BY subscribed_at DESC LIMIT %d",
			max( 1, absint( $recent_limit ) )
		),
		ARRAY_A
	);

	return array(
		'active'       => $active,
		'unsubscribed' => $unsub,
		'total'        => $active + $unsub,
		'recent'       => is_array( $recent ) ? $recent : array(),
	);
}

/**
 * Sync a subscriber email to Brevo or MailerLite if configured.
 *
 * @param string $email    Sanitized email address.
 * @param array  $settings Newsletter settings.
 * @return string Synced provider name ('brevo' | 'mailerlite') or '' on skip/failure.
 */
function defencepostind_nl_sync_external( $email, $settings ) {
	$provider = isset( $settings['provider'] ) ? $settings['provider'] : 'none';
	$api_key  = isset( $settings['api_key'] ) ? trim( (string) $settings['api_key'] ) : '';
	$list_id  = isset( $settings['list_id'] ) ? trim( (string) $settings['list_id'] ) : '';

	if ( 'none' === $provider || '' === $api_key ) {
		return '';
	}

	if ( 'brevo' === $provider ) {
		$body = array(
			'email'         => $email,
			'updateEnabled' => true,
		);
		if ( '' !== $list_id && is_numeric( $list_id ) ) {
			$body['listIds'] = array( (int) $list_id );
		}
		$resp = wp_remote_post(
			'https://api.brevo.com/v3/contacts',
			array(
				'timeout' => 7,
				'headers' => array(
					'api-key'      => $api_key,
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( ! is_wp_error( $resp ) ) {
			$code = (int) wp_remote_retrieve_response_code( $resp );
			if ( $code >= 200 && $code < 300 ) {
				return 'brevo';
			}
		}
	} elseif ( 'mailerlite' === $provider ) {
		$body = array(
			'email'  => $email,
			'status' => 'active',
		);
		if ( '' !== $list_id ) {
			$body['groups'] = array( $list_id );
		}
		$resp = wp_remote_post(
			'https://connect.mailerlite.com/api/subscribers',
			array(
				'timeout' => 7,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( ! is_wp_error( $resp ) ) {
			$code = (int) wp_remote_retrieve_response_code( $resp );
			if ( $code >= 200 && $code < 300 ) {
				return 'mailerlite';
			}
		}
	}

	return '';
}

/**
 * Send branded HTML welcome email via WordPress wp_mail() (uses WP Mail SMTP).
 *
 * @param string $email       Subscriber email.
 * @param string $unsub_token Unique unsubscribe token.
 */
function defencepostind_nl_send_welcome_email( $email, $unsub_token ) {
	$site_name = get_bloginfo( 'name' );
	$site_url  = home_url( '/' );
	$unsub_url = add_query_arg( 'dpi_unsubscribe', rawurlencode( $unsub_token ), $site_url );

	$subject = sprintf( __( 'Welcome to %s — Daily Strategic Dispatch', 'defencepostind' ), $site_name );
	$html    = '<div style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">'
		. '<div style="background:#0f172a;color:#ffffff;padding:18px 20px;border-radius:8px;margin-bottom:18px;">'
		. '<div style="font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:#fb923c;font-weight:700;">Strategic Intelligence Desk</div>'
		. '<h2 style="margin:6px 0 0;font-size:20px;color:#ffffff;">' . esc_html( $site_name ) . '</h2>'
		. '</div>'
		. '<p style="font-size:14px;line-height:1.65;color:#1e293b;">Thank you for subscribing to our defense, aerospace, naval, and geopolitical intelligence briefings.</p>'
		. '<p style="font-size:14px;line-height:1.65;color:#1e293b;">You will receive curated strategic dispatches, major defence deals, and special dossiers directly in your inbox.</p>'
		. '<p style="margin:22px 0;"><a href="' . esc_url( $site_url ) . '" style="display:inline-block;background:#ea580c;color:#ffffff;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;font-size:13px;">Read Latest Dispatches &rarr;</a></p>'
		. '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">'
		. '<p style="font-size:11px;color:#64748b;">Subscribed by mistake or want to opt out? <a href="' . esc_url( $unsub_url ) . '" style="color:#ea580c;">Unsubscribe in 1 click</a>.</p>'
		. '</div>';

	wp_mail( $email, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/**
 * Register LiteSpeed-cache-safe REST endpoint: POST /wp-json/dpi-newsletter/v1/subscribe
 */
function defencepostind_nl_register_rest() {
	register_rest_route(
		'dpi-newsletter/v1',
		'/subscribe',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				global $wpdb;

				$nocache_resp = function ( $payload, $status = 200 ) {
					$r = new WP_REST_Response( $payload, $status );
					$r->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
					$r->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
					return $r;
				};

				// Honeypot trap for bots.
				$hp = trim( (string) $request->get_param( 'website' ) );
				if ( '' !== $hp ) {
					return $nocache_resp(
						array(
							'status'  => 'subscribed',
							'message' => __( 'Subscribed! Check your inbox for our briefing.', 'defencepostind' ),
						),
						200
					);
				}

				$email  = sanitize_email( strtolower( trim( (string) $request->get_param( 'email' ) ) ) );
				$source = sanitize_key( (string) $request->get_param( 'source' ) );
				if ( '' === $source ) {
					$source = 'sidebar';
				}

				if ( '' === $email || ! is_email( $email ) ) {
					return $nocache_resp(
						array(
							'status'  => 'error',
							'message' => __( 'Please enter a valid email address.', 'defencepostind' ),
						),
						400
					);
				}

				// Lightweight per-IP rate limit: max 6 signups per 10 minutes.
				$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
				$rl_key  = 'dpi_nl_rl_' . substr( hash( 'sha256', $ip . '|' . wp_salt( 'nonce' ) ), 0, 16 );
				$rl_hits = (int) get_transient( $rl_key );
				if ( $rl_hits >= 6 ) {
					return $nocache_resp(
						array(
							'status'  => 'error',
							'message' => __( 'Too many requests. Please wait a few minutes and try again.', 'defencepostind' ),
						),
						429
					);
				}
				set_transient( $rl_key, $rl_hits + 1, 10 * MINUTE_IN_SECONDS );

				defencepostind_nl_maybe_install_table();
				$table    = defencepostind_nl_table();
				$settings = defencepostind_nl_get_settings();

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$existing = $wpdb->get_row(
					$wpdb->prepare( "SELECT id, status, unsub_token FROM {$table} WHERE email = %s LIMIT 1", $email ),
					ARRAY_A
				);

				if ( is_array( $existing ) && 'subscribed' === $existing['status'] ) {
					return $nocache_resp(
						array(
							'status'  => 'already_subscribed',
							'message' => __( 'You are already subscribed to DefencePostInd briefings.', 'defencepostind' ),
						),
						200
					);
				}

				$synced = defencepostind_nl_sync_external( $email, $settings );

				if ( is_array( $existing ) ) {
					$token = $existing['unsub_token'];
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->update(
						$table,
						array(
							'status'          => 'subscribed',
							'synced_provider' => $synced,
							'subscribed_at'   => current_time( 'mysql' ),
						),
						array( 'id' => (int) $existing['id'] ),
						array( '%s', '%s', '%s' ),
						array( '%d' )
					);
				} else {
					$token = bin2hex( random_bytes( 16 ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->insert(
						$table,
						array(
							'email'           => $email,
							'status'          => 'subscribed',
							'unsub_token'     => $token,
							'source'          => substr( $source, 0, 40 ),
							'synced_provider' => $synced,
							'subscribed_at'   => current_time( 'mysql' ),
						),
						array( '%s', '%s', '%s', '%s', '%s', '%s' )
					);
				}

				if ( ! empty( $settings['send_welcome'] ) ) {
					defencepostind_nl_send_welcome_email( $email, $token );
				}

				return $nocache_resp(
					array(
						'status'  => 'subscribed',
						'message' => __( 'Subscribed! Check your inbox for your welcome briefing.', 'defencepostind' ),
					),
					200
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_nl_register_rest' );

/**
 * Public 1-click Unsubscribe handler: `/?dpi_unsubscribe={token}`
 */
function defencepostind_nl_handle_unsubscribe() {
	if ( ! isset( $_GET['dpi_unsubscribe'] ) ) {
		return;
	}
	$token = preg_replace( '/[^a-f0-9]/i', '', (string) wp_unslash( $_GET['dpi_unsubscribe'] ) );
	if ( 32 !== strlen( $token ) ) {
		return;
	}

	global $wpdb;
	$table = defencepostind_nl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$updated = $wpdb->update(
		$table,
		array( 'status' => 'unsubscribed' ),
		array( 'unsub_token' => $token ),
		array( '%s' ),
		array( '%s' )
	);

	nocache_headers();
	status_header( 200 );
	$site_name = get_bloginfo( 'name' );
	$home_url  = home_url( '/' );
	?>
	<!doctype html>
	<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php echo esc_html( $site_name ); ?> — Unsubscribed</title>
	</head>
	<body style="margin:0;background:#0b0f17;color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
		<div style="max-width:460px;width:100%;background:#121824;border:1px solid #1e293b;border-radius:14px;padding:28px;text-align:center;">
			<div style="font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:#fb923c;font-weight:800;margin-bottom:8px;"><?php echo esc_html( $site_name ); ?></div>
			<h1 style="margin:0 0 10px;font-size:22px;"><?php echo $updated !== false ? esc_html__( 'You have been unsubscribed', 'defencepostind' ) : esc_html__( 'Subscription Preference Updated', 'defencepostind' ); ?></h1>
			<p style="font-size:14px;color:#94a3b8;line-height:1.6;margin:0 0 22px;"><?php esc_html_e( 'You will no longer receive email briefings from us. You can re-subscribe anytime from our website.', 'defencepostind' ); ?></p>
			<a href="<?php echo esc_url( $home_url ); ?>" style="display:inline-block;background:#ea580c;color:#ffffff;text-decoration:none;font-weight:700;padding:10px 20px;border-radius:8px;font-size:13px;">&larr; <?php esc_html_e( 'Back to Home', 'defencepostind' ); ?></a>
		</div>
	</body>
	</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'defencepostind_nl_handle_unsubscribe', 1 );

/* ==========================================================================
   WP Admin Subscribers & Briefing Manager (`WP Admin -> Subscribers`)
   ========================================================================== */

function defencepostind_nl_admin_menu() {
	add_menu_page(
		__( 'Newsletter Subscribers', 'defencepostind' ),
		__( 'Subscribers', 'defencepostind' ),
		'manage_options',
		'dpi-subscribers',
		'defencepostind_nl_render_admin_page',
		'dashicons-email-alt2',
		28
	);
}
add_action( 'admin_menu', 'defencepostind_nl_admin_menu' );

function defencepostind_nl_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	global $wpdb;
	$table    = defencepostind_nl_table();
	$stats    = defencepostind_nl_get_stats( 5 );
	$settings = defencepostind_nl_get_settings();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY subscribed_at DESC LIMIT 200", ARRAY_A );
	if ( ! is_array( $rows ) ) {
		$rows = array();
	}

	$csv_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_nl_export_csv' ), 'dpi_nl_export_csv' );
	$msg     = isset( $_GET['nl_msg'] ) ? sanitize_key( wp_unslash( $_GET['nl_msg'] ) ) : '';
	$sent_n  = isset( $_GET['sent'] ) ? absint( $_GET['sent'] ) : 0;
	?>
	<div class="wrap">
		<h1 style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
			<span><?php esc_html_e( 'DefencePostInd Newsletter & Subscribers', 'defencepostind' ); ?></span>
			<a href="<?php echo esc_url( $csv_url ); ?>" class="page-title-action"><?php esc_html_e( 'Export Active CSV', 'defencepostind' ); ?></a>
		</h1>

		<?php if ( 'briefing_sent' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( __( 'Briefing dispatched to %d active subscriber(s) via WP Mail SMTP.', 'defencepostind' ), $sent_n ) ); ?></p></div>
		<?php elseif ( 'deleted' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Subscriber removed.', 'defencepostind' ); ?></p></div>
		<?php elseif ( 'status_updated' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Subscriber status updated.', 'defencepostind' ); ?></p></div>
		<?php endif; ?>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0;">
			<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
				<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;"><?php esc_html_e( 'Active Subscribers', 'defencepostind' ); ?></div>
				<div style="font-size:26px;font-weight:800;color:#15803d;margin-top:4px;"><?php echo (int) $stats['active']; ?></div>
			</div>
			<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
				<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;"><?php esc_html_e( 'Unsubscribed', 'defencepostind' ); ?></div>
				<div style="font-size:26px;font-weight:800;color:#64748b;margin-top:4px;"><?php echo (int) $stats['unsubscribed']; ?></div>
			</div>
			<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
				<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;"><?php esc_html_e( 'External Sync', 'defencepostind' ); ?></div>
				<div style="font-size:16px;font-weight:800;color:#0f172a;margin-top:8px;"><?php echo 'none' !== $settings['provider'] && ! empty( $settings['api_key'] ) ? esc_html( strtoupper( $settings['provider'] ) . ' Connected' ) : esc_html__( 'Local WordPress DB', 'defencepostind' ); ?></div>
			</div>
		</div>

		<!-- Send Quick Briefing Composer -->
		<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:16px 18px;margin-bottom:20px;">
			<h2 style="margin-top:0;font-size:15px;"><?php esc_html_e( 'Send Tactical Briefing Email', 'defencepostind' ); ?></h2>
			<p class="description" style="margin-top:0;">
				<?php esc_html_e( 'Sends a branded HTML briefing to all active subscribers (with a 1-click Unsubscribe link) via WP Mail SMTP. For lists over 200 subscribers, connect free Brevo or MailerLite in Dashboard → Newsletter for bulk campaigns.', 'defencepostind' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-direction:column;gap:10px;max-width:720px;margin-top:10px;">
				<input type="hidden" name="action" value="dpi_nl_send_briefing">
				<?php wp_nonce_field( 'dpi_nl_send_briefing' ); ?>
				<div>
					<label style="display:block;font-weight:700;margin-bottom:4px;"><?php esc_html_e( 'Email Subject', 'defencepostind' ); ?></label>
					<input type="text" name="dpi_brief_subject" required class="large-text" placeholder="<?php esc_attr_e( 'Daily Defence Briefing — Key Strategic Updates', 'defencepostind' ); ?>">
				</div>
				<div>
					<label style="display:block;font-weight:700;margin-bottom:4px;"><?php esc_html_e( 'Briefing Intro / Message', 'defencepostind' ); ?></label>
					<textarea name="dpi_brief_body" rows="4" required class="large-text" placeholder="<?php esc_attr_e( 'Write your executive summary or editorial note...', 'defencepostind' ); ?>"></textarea>
				</div>
				<label style="font-weight:600;">
					<input type="checkbox" name="dpi_brief_include_posts" value="1" checked>
					<?php esc_html_e( 'Automatically include the 5 latest published DefencePostInd articles with links', 'defencepostind' ); ?>
				</label>
				<div>
					<button type="submit" class="button button-primary" <?php disabled( 0 === $stats['active'] ); ?> onclick="return confirm('<?php echo esc_js( sprintf( __( 'Send this briefing to %d active subscriber(s) now?', 'defencepostind' ), $stats['active'] ) ); ?>');">
						<?php echo esc_html( sprintf( __( 'Send Briefing to %d Subscriber(s)', 'defencepostind' ), $stats['active'] ) ); ?>
					</button>
				</div>
			</form>
		</div>

		<!-- Subscribers Table -->
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Email', 'defencepostind' ); ?></th>
					<th style="width:120px;"><?php esc_html_e( 'Status', 'defencepostind' ); ?></th>
					<th style="width:120px;"><?php esc_html_e( 'Synced To', 'defencepostind' ); ?></th>
					<th style="width:170px;"><?php esc_html_e( 'Subscribed At', 'defencepostind' ); ?></th>
					<th style="width:170px;text-align:right;"><?php esc_html_e( 'Actions', 'defencepostind' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No subscribers yet. Real signups from your sidebar Newsletter card will appear here automatically.', 'defencepostind' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$next_status = 'subscribed' === $row['status'] ? 'unsubscribed' : 'subscribed';
						$toggle_url  = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_nl_manage_sub&op=toggle&id=' . (int) $row['id'] . '&next=' . $next_status ), 'dpi_nl_manage_sub' );
						$del_url     = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_nl_manage_sub&op=delete&id=' . (int) $row['id'] ), 'dpi_nl_manage_sub' );
						?>
						<tr>
							<td><strong><?php echo esc_html( $row['email'] ); ?></strong></td>
							<td><span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:<?php echo 'subscribed' === $row['status'] ? '#dcfce7;color:#166534' : '#f1f5f9;color:#64748b'; ?>;"><?php echo esc_html( ucfirst( $row['status'] ) ); ?></span></td>
							<td><?php echo '' !== $row['synced_provider'] ? esc_html( strtoupper( $row['synced_provider'] ) ) : '&mdash;'; ?></td>
							<td><?php echo esc_html( $row['subscribed_at'] ); ?></td>
							<td style="text-align:right;">
								<a href="<?php echo esc_url( $toggle_url ); ?>" class="button button-small"><?php echo 'subscribed' === $row['status'] ? esc_html__( 'Unsubscribe', 'defencepostind' ) : esc_html__( 'Resubscribe', 'defencepostind' ); ?></a>
								<a href="<?php echo esc_url( $del_url ); ?>" class="button button-small" style="color:#b91c1c;" onclick="return confirm('Delete this subscriber permanently?');"><?php esc_html_e( 'Delete', 'defencepostind' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Admin Action: Export active subscribers CSV.
 */
function defencepostind_handle_nl_export_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_nl_export_csv' );

	global $wpdb;
	$table = defencepostind_nl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT email, status, source, synced_provider, subscribed_at FROM {$table} WHERE status = 'subscribed' ORDER BY subscribed_at DESC", ARRAY_A );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="defencepostind-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Email', 'Status', 'Source', 'Synced Provider', 'Subscribed At' ) );
	if ( is_array( $rows ) ) {
		foreach ( $rows as $r ) {
			fputcsv( $out, array( $r['email'], $r['status'], $r['source'], $r['synced_provider'], $r['subscribed_at'] ) );
		}
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_dpi_nl_export_csv', 'defencepostind_handle_nl_export_csv' );

/**
 * Admin Action: Toggle status or delete a subscriber.
 */
function defencepostind_handle_nl_manage_sub() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_nl_manage_sub' );

	global $wpdb;
	$table = defencepostind_nl_table();
	$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$op    = isset( $_GET['op'] ) ? sanitize_key( wp_unslash( $_GET['op'] ) ) : '';
	$msg   = 'status_updated';

	if ( $id > 0 ) {
		if ( 'delete' === $op ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
			$msg = 'deleted';
		} elseif ( 'toggle' === $op ) {
			$next = isset( $_GET['next'] ) && 'subscribed' === sanitize_key( wp_unslash( $_GET['next'] ) ) ? 'subscribed' : 'unsubscribed';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $table, array( 'status' => $next ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
		}
	}

	wp_safe_redirect( admin_url( 'admin.php?page=dpi-subscribers&nl_msg=' . $msg ) );
	exit;
}
add_action( 'admin_post_dpi_nl_manage_sub', 'defencepostind_handle_nl_manage_sub' );

/**
 * Admin Action: Dispatch branded briefing to active subscribers via WP Mail SMTP.
 */
function defencepostind_handle_nl_send_briefing() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_nl_send_briefing' );

	$subject       = isset( $_POST['dpi_brief_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_brief_subject'] ) ) : '';
	$body_text     = isset( $_POST['dpi_brief_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dpi_brief_body'] ) ) : '';
	$include_posts = ! empty( $_POST['dpi_brief_include_posts'] );

	if ( '' === $subject || '' === $body_text ) {
		wp_safe_redirect( admin_url( 'admin.php?page=dpi-subscribers' ) );
		exit;
	}

	global $wpdb;
	$table = defencepostind_nl_table();
	// Cap single synchronous batch at 200 to stay safe on shared hosting.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$subs = $wpdb->get_results( "SELECT email, unsub_token FROM {$table} WHERE status = 'subscribed' ORDER BY subscribed_at DESC LIMIT 200", ARRAY_A );

	$posts_html = '';
	if ( $include_posts ) {
		$latest = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
			)
		);
		if ( ! empty( $latest ) ) {
			$posts_html .= '<div style="margin-top:18px;padding-top:14px;border-top:1px solid #e2e8f0;"><div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:#64748b;margin-bottom:10px;">Latest Dispatches</div>';
			foreach ( $latest as $p ) {
				$posts_html .= '<div style="margin-bottom:10px;"><a href="' . esc_url( get_permalink( $p->ID ) ) . '" style="color:#0f172a;font-weight:700;text-decoration:none;font-size:14px;">' . esc_html( $p->post_title ) . ' &rarr;</a></div>';
			}
			$posts_html .= '</div>';
		}
	}

	$site_name = get_bloginfo( 'name' );
	$site_url  = home_url( '/' );
	$sent      = 0;

	if ( is_array( $subs ) ) {
		foreach ( $subs as $sub ) {
			$unsub_url = add_query_arg( 'dpi_unsubscribe', rawurlencode( $sub['unsub_token'] ), $site_url );
			$html      = '<div style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:580px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">'
				. '<div style="background:#0f172a;color:#ffffff;padding:16px 20px;border-radius:8px;margin-bottom:18px;">'
				. '<div style="font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:#fb923c;font-weight:700;">' . esc_html( $site_name ) . '</div>'
				. '<h2 style="margin:6px 0 0;font-size:18px;color:#ffffff;">' . esc_html( $subject ) . '</h2>'
				. '</div>'
				. '<div style="font-size:14px;line-height:1.7;color:#1e293b;">' . wpautop( esc_html( $body_text ) ) . '</div>'
				. $posts_html
				. '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">'
				. '<p style="font-size:11px;color:#64748b;">You received this briefing because you subscribed on ' . esc_html( $site_name ) . '. <a href="' . esc_url( $unsub_url ) . '" style="color:#ea580c;">Unsubscribe</a>.</p>'
				. '</div>';

			if ( wp_mail( $sub['email'], $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
				++$sent;
			}
		}
	}

	wp_safe_redirect( admin_url( 'admin.php?page=dpi-subscribers&nl_msg=briefing_sent&sent=' . $sent ) );
	exit;
}
add_action( 'admin_post_dpi_nl_send_briefing', 'defencepostind_handle_nl_send_briefing' );
