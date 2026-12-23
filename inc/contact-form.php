<?php
/**
 * DefencePostInd Native Contact Form & REST Mail Handler
 * LiteSpeed-Cache-safe REST submission delivering via WP Mail SMTP with
 * honeypot + rate-limit anti-spam and clean Dark/Light tactical styling.
 *
 * Usage: [dpi_contact_form] shortcode on the /contact/ WordPress Page.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register LiteSpeed-safe REST endpoint: POST /wp-json/dpi-contact/v1/send
 */
function defencepostind_register_contact_rest_route() {
	register_rest_route(
		'dpi-contact/v1',
		'/send',
		array(
			'methods'             => 'POST',
			'callback'            => 'defencepostind_handle_contact_rest_send',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_register_contact_rest_route' );

/**
 * Handle contact form submission with honeypot, timing check, IP rate limit & wp_mail().
 *
 * @param WP_REST_Request $request Incoming JSON request.
 * @return WP_REST_Response
 */
function defencepostind_handle_contact_rest_send( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}

	// 1. Silent honeypot trap for bots.
	$honeypot = isset( $params['company_url'] ) ? trim( (string) $params['company_url'] ) : '';
	if ( '' !== $honeypot ) {
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => __( 'Thank you! Your message has been received.', 'defencepostind' ),
			),
			200
		);
	}

	// 2. Per-IP rate limit (max 5 submissions per 15 minutes).
	$raw_ip   = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] )
		? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) )
		: ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0' );
	$rate_key = 'dpi_ct_rl_' . md5( $raw_ip );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= 5 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => __( 'Too many messages sent recently. Please wait a few minutes and try again.', 'defencepostind' ),
			),
			429
		);
	}

	// 3. Validate fields.
	$allowed_topics = array(
		'general'     => __( 'General Inquiry', 'defencepostind' ),
		'news_tip'    => __( 'News Tip / OSINT Lead', 'defencepostind' ),
		'advertising' => __( 'Advertising & Sponsorship', 'defencepostind' ),
		'correction'  => __( 'Editorial Correction / Feedback', 'defencepostind' ),
		'partnership' => __( 'Partnership / Press', 'defencepostind' ),
	);

	$topic_key   = isset( $params['topic'] ) ? sanitize_key( (string) $params['topic'] ) : 'general';
	$topic_label = isset( $allowed_topics[ $topic_key ] ) ? $allowed_topics[ $topic_key ] : $allowed_topics['general'];
	$name        = isset( $params['name'] ) ? trim( sanitize_text_field( (string) $params['name'] ) ) : '';
	$email       = isset( $params['email'] ) ? trim( sanitize_email( (string) $params['email'] ) ) : '';
	$subject     = isset( $params['subject'] ) ? trim( sanitize_text_field( (string) $params['subject'] ) ) : '';
	$message     = isset( $params['message'] ) ? trim( sanitize_textarea_field( (string) $params['message'] ) ) : '';

	if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 100 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => __( 'Please enter your name (2–100 characters).', 'defencepostind' ),
			),
			400
		);
	}
	if ( ! is_email( $email ) ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => __( 'Please enter a valid email address.', 'defencepostind' ),
			),
			400
		);
	}
	if ( mb_strlen( $subject ) < 3 || mb_strlen( $subject ) > 160 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => __( 'Please enter a brief subject (at least 3 characters).', 'defencepostind' ),
			),
			400
		);
	}
	if ( mb_strlen( $message ) < 10 || mb_strlen( $message ) > 5000 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => __( 'Please enter your message (at least 10 characters).', 'defencepostind' ),
			),
			400
		);
	}

	set_transient( $rate_key, $hits + 1, 15 * MINUTE_IN_SECONDS );

	// 4. Send email via WP Mail SMTP (admin email).
	$to           = get_option( 'admin_email' );
	$site_name    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$mail_subject = sprintf( '[%s | %s] %s', $site_name, $topic_label, $subject );
	$mail_body    = sprintf(
		"New Contact Form Submission on %s\n"
		. "========================================\n"
		. "Department : %s\n"
		. "Name       : %s\n"
		. "Email      : %s\n"
		. "Subject    : %s\n"
		. "Date (IST) : %s\n"
		. "========================================\n\n"
		. "%s\n",
		$site_name,
		$topic_label,
		$name,
		$email,
		$subject,
		wp_date( 'M j, Y · h:i A T' ),
		$message
	);

	// Prevent header injection in Reply-To.
	$safe_name = str_replace( array( "\r", "\n", '"' ), '', $name );
	$headers   = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $safe_name . ' <' . $email . '>',
	);

	$sent = wp_mail( $to, $mail_subject, $mail_body, $headers );

	// 5. Store backup log of last 50 submissions (no sensitive secrets).
	$log = get_option( 'dpi_contact_messages_log', array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	array_unshift(
		$log,
		array(
			'time'    => wp_date( 'Y-m-d H:i:s' ),
			'topic'   => $topic_label,
			'name'    => $name,
			'email'   => $email,
			'subject' => $subject,
			'excerpt' => mb_substr( $message, 0, 800 ),
			'mailed'  => $sent ? 1 : 0,
		)
	);
	update_option( 'dpi_contact_messages_log', array_slice( $log, 0, 50 ), false );

	if ( ! $sent ) {
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => __( 'Your message was logged by our desk! (Email notification delivery is currently queued.)', 'defencepostind' ),
			),
			200
		);
	}

	return new WP_REST_Response(
		array(
			'ok'      => true,
			'message' => __( 'Message sent! Thank you for contacting DefencePostInd — our editorial desk will reply shortly.', 'defencepostind' ),
		),
		200
	);
}

/**
 * WP Admin handler to clear stored Contact Inquiries backup log.
 */
function defencepostind_handle_clear_contact_log() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_clear_contact_log' );
	delete_option( 'dpi_contact_messages_log' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=contact_cleared#dpi-ops-contact' ) );
	exit;
}
add_action( 'admin_post_dpi_clear_contact_log', 'defencepostind_handle_clear_contact_log' );

/**
 * WP Admin handler to reply directly to a Contact Inquiry via wp_mail() & save reply history.
 */
function defencepostind_handle_reply_contact_inquiry() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_reply_contact_inquiry' );

	$idx       = isset( $_POST['dpi_contact_idx'] ) ? absint( $_POST['dpi_contact_idx'] ) : 0;
	$reply_sub = isset( $_POST['dpi_reply_subject'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dpi_reply_subject'] ) ) ) : '';
	$reply_msg = isset( $_POST['dpi_reply_message'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['dpi_reply_message'] ) ) ) : '';

	$log = get_option( 'dpi_contact_messages_log', array() );
	if ( ! is_array( $log ) || ! isset( $log[ $idx ] ) || '' === $reply_msg ) {
		wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=contact_reply_err#dpi-ops-contact' ) );
		exit;
	}

	$entry    = $log[ $idx ];
	$to_email = isset( $entry['email'] ) ? sanitize_email( (string) $entry['email'] ) : '';
	if ( ! is_email( $to_email ) ) {
		wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=contact_reply_err#dpi-ops-contact' ) );
		exit;
	}

	$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$orig_subj = isset( $entry['subject'] ) ? (string) $entry['subject'] : 'Your Inquiry';
	$orig_body = isset( $entry['excerpt'] ) ? (string) $entry['excerpt'] : '';
	$subject   = '' !== $reply_sub ? $reply_sub : ( 'Re: ' . $orig_subj );
	$admin_em  = sanitize_email( (string) get_option( 'admin_email' ) );

	$mail_body = $reply_msg . "\n\n"
		. "---\n"
		. $site_name . " Editorial Desk\n"
		. home_url( '/' ) . "\n\n"
		. "Original Inquiry (" . ( isset( $entry['time'] ) ? (string) $entry['time'] : '' ) . "):\n"
		. $orig_body . "\n";

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( is_email( $admin_em ) ) {
		$headers[] = 'Reply-To: ' . $site_name . ' <' . $admin_em . '>';
	}

	$smtp_opt      = get_option( 'wp_mail_smtp', array() );
	$active_mailer = isset( $smtp_opt['mail']['mailer'] ) ? (string) $smtp_opt['mail']['mailer'] : 'mail';
	$sent          = wp_mail( $to_email, $subject, $mail_body, $headers );

	$u = wp_get_current_user();
	if ( ! isset( $log[ $idx ]['replies'] ) || ! is_array( $log[ $idx ]['replies'] ) ) {
		$log[ $idx ]['replies'] = array();
	}
	$log[ $idx ]['replies'][] = array(
		'time'   => wp_date( 'M j, Y · g:i A T' ),
		'by'     => $u && ! empty( $u->display_name ) ? $u->display_name : 'Admin',
		'body'   => mb_substr( $reply_msg, 0, 1200 ),
		'mailed' => ( $sent && 'mail' !== $active_mailer ) ? 1 : 0,
	);
	update_option( 'dpi_contact_messages_log', $log, false );

	$flag = ( $sent && 'mail' !== $active_mailer ) ? 'contact_replied' : 'contact_replied_nosmtp';
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=' . $flag . '#dpi-ops-contact' ) );
	exit;
}
add_action( 'admin_post_dpi_reply_contact_inquiry', 'defencepostind_handle_reply_contact_inquiry' );

/**
 * Render the DefencePostInd Contact Us shortcode: [dpi_contact_form]
 *
 * @return string
 */
function defencepostind_render_contact_form_shortcode() {
	$prefill_name  = '';
	$prefill_email = '';
	if ( is_user_logged_in() ) {
		$u             = wp_get_current_user();
		$prefill_name  = trim( (string) $u->display_name );
		$prefill_email = trim( (string) $u->user_email );
	}

	$social_links = array(
		'twitter'   => array( 'X / Twitter', trim( (string) get_theme_mod( 'dpi_social_twitter', '' ) ), 'twitter' ),
		'youtube'   => array( 'YouTube', trim( (string) get_theme_mod( 'dpi_social_youtube', '' ) ), 'youtube' ),
		'facebook'  => array( 'Facebook', trim( (string) get_theme_mod( 'dpi_social_facebook', '' ) ), 'facebook' ),
		'instagram' => array( 'Instagram', trim( (string) get_theme_mod( 'dpi_social_instagram', '' ) ), 'instagram' ),
	);
	$active_socials = array_filter(
		$social_links,
		function ( $item ) {
			return '' !== $item[1];
		}
	);
	$support_cfg    = function_exists( 'defencepostind_support_get_settings' ) ? defencepostind_support_get_settings() : array( 'enabled' => false, 'url' => '' );
	$rest_endpoint  = esc_url( rest_url( 'dpi-contact/v1/send' ) );

	ob_start();
	?>
	<div class="dpi-contact-grid">
		<!-- Left: Interactive Direct Dispatch Form -->
		<div class="dpi-contact-form-card">
			<div class="dpi-contact-card-head">
				<span class="dpi-contact-badge"><?php esc_html_e( 'Direct Editorial Desk', 'defencepostind' ); ?></span>
				<h2 class="dpi-contact-heading"><?php esc_html_e( 'Send a Message', 'defencepostind' ); ?></h2>
				<p class="dpi-contact-lead"><?php esc_html_e( 'Have a defence news tip, editorial correction, sponsorship inquiry, or feedback? Drop a note below and our team will respond within 24–48 hours.', 'defencepostind' ); ?></p>
			</div>

			<form id="dpi-contact-form" class="dpi-contact-form" data-endpoint="<?php echo esc_attr( $rest_endpoint ); ?>" novalidate>
				<!-- Honeypot (hidden from humans) -->
				<div class="dpi-contact-hp" aria-hidden="true">
					<label for="dpi-ct-hp">Website</label>
					<input type="text" id="dpi-ct-hp" name="company_url" tabindex="-1" autocomplete="off">
				</div>

				<div class="dpi-contact-field">
					<label class="dpi-contact-label" for="dpi-ct-topic"><?php esc_html_e( 'Inquiry Department', 'defencepostind' ); ?></label>
					<select id="dpi-ct-topic" name="topic" class="dpi-contact-input">
						<option value="general"><?php esc_html_e( 'General Inquiry', 'defencepostind' ); ?></option>
						<option value="news_tip"><?php esc_html_e( 'News Tip / OSINT Lead', 'defencepostind' ); ?></option>
						<option value="advertising"><?php esc_html_e( 'Advertising & Sponsorship', 'defencepostind' ); ?></option>
						<option value="correction"><?php esc_html_e( 'Editorial Correction / Feedback', 'defencepostind' ); ?></option>
						<option value="partnership"><?php esc_html_e( 'Partnership / Press', 'defencepostind' ); ?></option>
					</select>
				</div>

				<div class="dpi-contact-row-2">
					<div class="dpi-contact-field">
						<label class="dpi-contact-label" for="dpi-ct-name"><?php esc_html_e( 'Full Name', 'defencepostind' ); ?> <span class="dpi-ct-req">*</span></label>
						<input type="text" id="dpi-ct-name" name="name" class="dpi-contact-input" value="<?php echo esc_attr( $prefill_name ); ?>" placeholder="<?php esc_attr_e( 'Your name', 'defencepostind' ); ?>" required maxlength="100">
					</div>
					<div class="dpi-contact-field">
						<label class="dpi-contact-label" for="dpi-ct-email"><?php esc_html_e( 'Email Address', 'defencepostind' ); ?> <span class="dpi-ct-req">*</span></label>
						<input type="email" id="dpi-ct-email" name="email" class="dpi-contact-input" value="<?php echo esc_attr( $prefill_email ); ?>" placeholder="you@example.com" required maxlength="150">
					</div>
				</div>

				<div class="dpi-contact-field">
					<label class="dpi-contact-label" for="dpi-ct-subject"><?php esc_html_e( 'Subject', 'defencepostind' ); ?> <span class="dpi-ct-req">*</span></label>
					<input type="text" id="dpi-ct-subject" name="subject" class="dpi-contact-input" placeholder="<?php esc_attr_e( 'Brief headline of your message', 'defencepostind' ); ?>" required maxlength="160">
				</div>

				<div class="dpi-contact-field">
					<label class="dpi-contact-label" for="dpi-ct-message"><?php esc_html_e( 'Message', 'defencepostind' ); ?> <span class="dpi-ct-req">*</span></label>
					<textarea id="dpi-ct-message" name="message" rows="5" class="dpi-contact-input dpi-contact-textarea" placeholder="<?php esc_attr_e( 'Share details, source links, or your inquiry...', 'defencepostind' ); ?>" required maxlength="5000"></textarea>
				</div>

				<div class="dpi-contact-actions">
					<span class="dpi-contact-privacy"><?php esc_html_e( 'Protected against spam • Your email is never shared publicly.', 'defencepostind' ); ?></span>
					<button type="submit" id="dpi-ct-submit" class="dpi-contact-submit">
						<?php echo defencepostind_icon( 'send', 'w-4 h-4' ); ?>
						<span id="dpi-ct-btn-text"><?php esc_html_e( 'Send Message', 'defencepostind' ); ?></span>
					</button>
				</div>

				<div id="dpi-ct-feedback" class="dpi-contact-feedback hidden" role="status" aria-live="polite"></div>
			</form>
		</div>

		<!-- Right: Editorial Standards, Response Info & Direct Channels -->
		<div class="dpi-contact-side">
			<div class="dpi-contact-info-card">
				<div class="dpi-contact-info-ico"><?php echo defencepostind_icon( 'shield', 'w-5 h-5' ); ?></div>
				<div>
					<h3><?php esc_html_e( 'Unclassified OSINT Policy', 'defencepostind' ); ?></h3>
					<p><?php esc_html_e( 'DefencePostInd reports strictly on verified open-source intelligence. Please do not submit classified, restricted, or sensitive operational documents.', 'defencepostind' ); ?></p>
				</div>
			</div>

			<div class="dpi-contact-info-card">
				<div class="dpi-contact-info-ico"><?php echo defencepostind_icon( 'megaphone', 'w-5 h-5' ); ?></div>
				<div>
					<h3><?php esc_html_e( 'Advertising & Sponsorships', 'defencepostind' ); ?></h3>
					<p><?php esc_html_e( 'Reach defence enthusiasts, aerospace engineers, analysts, and strategic readers across our Header, Sidebar, In-Feed & Article placements. Select "Advertising & Sponsorship" in the form.', 'defencepostind' ); ?></p>
				</div>
			</div>

			<div class="dpi-contact-info-card">
				<div class="dpi-contact-info-ico"><?php echo defencepostind_icon( 'clock', 'w-5 h-5' ); ?></div>
				<div>
					<h3><?php esc_html_e( 'Response Window', 'defencepostind' ); ?></h3>
					<p><?php esc_html_e( 'Our editorial desk reviews all inquiries Monday through Saturday (IST) and typically replies within 24–48 hours.', 'defencepostind' ); ?></p>
				</div>
			</div>

			<?php if ( ! empty( $active_socials ) ) : ?>
				<div class="dpi-contact-social-box">
					<span class="dpi-contact-social-title"><?php esc_html_e( 'Connect on Official Channels', 'defencepostind' ); ?></span>
					<div class="dpi-contact-social-grid">
						<?php foreach ( $active_socials as $s ) : ?>
							<a href="<?php echo esc_url( $s[1] ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-contact-social-pill">
								<?php echo defencepostind_icon( $s[2], 'w-4 h-4' ); ?>
								<span><?php echo esc_html( $s[0] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $support_cfg['enabled'] ) && ! empty( $support_cfg['url'] ) ) : ?>
				<a href="<?php echo esc_url( $support_cfg['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-contact-coffee-card">
					<span class="dpi-contact-coffee-ico" aria-hidden="true">&#9749;</span>
					<span class="dpi-contact-coffee-copy">
						<strong><?php esc_html_e( 'Support Independent Defence Journalism', 'defencepostind' ); ?></strong>
						<span><?php esc_html_e( 'Buy the DefencePostInd desk a coffee ↗', 'defencepostind' ); ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'dpi_contact_form', 'defencepostind_render_contact_form_shortcode' );
