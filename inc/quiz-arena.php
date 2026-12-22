<?php
/**
 * DefencePostInd Quiz Arena — Custom Post Type, Dynamic Categories, WP Admin Builder & Frontend Data Provider.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register `dpi_quiz` Custom Post Type and `dpi_quiz_category` taxonomy.
 */
function defencepostind_register_quiz_cpt() {
	register_post_type(
		'dpi_quiz',
		array(
			'labels'              => array(
				'name'               => __( 'Defence Quizzes', 'defencepostind' ),
				'singular_name'      => __( 'Defence Quiz', 'defencepostind' ),
				'menu_name'          => __( 'Defence Quizzes', 'defencepostind' ),
				'add_new'            => __( 'Add New Quiz', 'defencepostind' ),
				'add_new_item'       => __( 'Add New Defence Quiz', 'defencepostind' ),
				'edit_item'          => __( 'Edit Defence Quiz', 'defencepostind' ),
				'new_item'           => __( 'New Defence Quiz', 'defencepostind' ),
				'view_item'          => __( 'View Quiz', 'defencepostind' ),
				'search_items'       => __( 'Search Quizzes', 'defencepostind' ),
				'not_found'          => __( 'No defence quizzes found.', 'defencepostind' ),
				'not_found_in_trash' => __( 'No defence quizzes found in Trash.', 'defencepostind' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-awards',
			'supports'            => array( 'title', 'thumbnail' ),
			'capability_type'     => 'post',
			'has_archive'         => false,
			'exclude_from_search' => true,
		)
	);

	register_taxonomy(
		'dpi_quiz_category',
		'dpi_quiz',
		array(
			'labels'            => array(
				'name'              => __( 'Quiz Categories', 'defencepostind' ),
				'singular_name'     => __( 'Quiz Category', 'defencepostind' ),
				'search_items'      => __( 'Search Quiz Categories', 'defencepostind' ),
				'all_items'         => __( 'All Quiz Categories', 'defencepostind' ),
				'edit_item'         => __( 'Edit Quiz Category', 'defencepostind' ),
				'update_item'       => __( 'Update Quiz Category', 'defencepostind' ),
				'add_new_item'      => __( 'Add New Quiz Category', 'defencepostind' ),
				'new_item_name'     => __( 'New Quiz Category Name', 'defencepostind' ),
				'menu_name'         => __( 'Categories', 'defencepostind' ),
			),
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => false,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'defencepostind_register_quiz_cpt' );

/**
 * Enqueue WP Admin assets only on `dpi_quiz` add/edit screens.
 */
function defencepostind_quiz_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'dpi_quiz' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_style(
		'defencepostind-quiz-admin',
		get_template_directory_uri() . '/assets/css/quiz-admin.css',
		array(),
		DPI_THEME_VERSION
	);

	wp_enqueue_script(
		'defencepostind-quiz-admin',
		get_template_directory_uri() . '/assets/js/quiz-admin.js',
		array(),
		DPI_THEME_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'defencepostind_quiz_admin_assets' );

/**
 * Register Quiz Settings & Question Builder Meta Boxes in WP Admin.
 */
function defencepostind_add_quiz_meta_boxes() {
	add_meta_box(
		'dpi_quiz_settings_box',
		__( 'Quiz Settings & Timer Configuration', 'defencepostind' ),
		'defencepostind_render_quiz_settings_box',
		'dpi_quiz',
		'normal',
		'high'
	);

	add_meta_box(
		'dpi_quiz_questions_box',
		__( 'Quiz Questions Builder', 'defencepostind' ),
		'defencepostind_render_quiz_questions_box',
		'dpi_quiz',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'defencepostind_add_quiz_meta_boxes' );

/**
 * Render Quiz Settings Meta Box.
 */
function defencepostind_render_quiz_settings_box( $post ) {
	wp_nonce_field( 'dpi_save_quiz_meta', 'dpi_quiz_meta_nonce' );

	$summary          = get_post_meta( $post->ID, '_dpi_quiz_summary', true );
	$difficulty       = get_post_meta( $post->ID, '_dpi_quiz_difficulty', true );
	$custom_diff      = get_post_meta( $post->ID, '_dpi_quiz_custom_difficulty', true );
	$timer_mode       = get_post_meta( $post->ID, '_dpi_quiz_timer_mode', true );
	$timer_minutes    = get_post_meta( $post->ID, '_dpi_quiz_timer_minutes', true );
	$timer_per_q      = get_post_meta( $post->ID, '_dpi_quiz_timer_per_q', true );
	$reveal_mode      = get_post_meta( $post->ID, '_dpi_quiz_reveal_mode', true );
	$pass_percent     = get_post_meta( $post->ID, '_dpi_quiz_pass_percent', true );
	$shuffle_q        = get_post_meta( $post->ID, '_dpi_quiz_shuffle_q', true );
	$shuffle_opts     = get_post_meta( $post->ID, '_dpi_quiz_shuffle_opts', true );
	$featured_badge   = get_post_meta( $post->ID, '_dpi_quiz_badge', true );
	$is_live          = get_post_meta( $post->ID, '_dpi_quiz_is_live', true );
	$live_start       = get_post_meta( $post->ID, '_dpi_quiz_live_start', true );
	$live_end         = get_post_meta( $post->ID, '_dpi_quiz_live_end', true );
	$allow_replay     = get_post_meta( $post->ID, '_dpi_quiz_allow_replay', true );
	$one_attempt      = get_post_meta( $post->ID, '_dpi_quiz_one_attempt', true );
	$require_login    = get_post_meta( $post->ID, '_dpi_quiz_require_login', true );

	if ( '' === $allow_replay ) {
		$allow_replay = '1';
	}
	if ( '' === $one_attempt ) {
		$one_attempt = '1';
	}

	if ( '' === $difficulty ) {
		$difficulty = 'Tactical';
	}
	if ( '' === $timer_mode ) {
		$timer_mode = 'auto_sum';
	}
	if ( '' === $timer_minutes ) {
		$timer_minutes = 5;
	}
	if ( '' === $timer_per_q ) {
		$timer_per_q = 30;
	}
	if ( '' === $reveal_mode ) {
		$reveal_mode = 'instant';
	}
	if ( '' === $pass_percent ) {
		$pass_percent = 60;
	}
	?>
	<div class="dpi-admin-grid">
		<div class="dpi-admin-field dpi-admin-col-span-2">
			<label for="dpi_quiz_summary"><strong><?php esc_html_e( 'Short Briefing / Subtitle', 'defencepostind' ); ?></strong></label>
			<textarea id="dpi_quiz_summary" name="dpi_quiz_summary" rows="2" class="widefat" placeholder="<?php esc_attr_e( 'Brief description displayed on the Quiz Arena card (e.g., Test your command of IAF combat aircraft, AMCA stealth program & BVR missiles).', 'defencepostind' ); ?>"><?php echo esc_textarea( $summary ); ?></textarea>
		</div>

		<div class="dpi-admin-field">
			<label for="dpi_quiz_timer_mode"><strong><?php esc_html_e( 'Timer Mode', 'defencepostind' ); ?></strong></label>
			<select id="dpi_quiz_timer_mode" name="dpi_quiz_timer_mode" class="widefat">
				<option value="auto_sum" <?php selected( $timer_mode, 'auto_sum' ); ?>><?php esc_html_e( 'Auto-Sum Total Timer (Sum of each question\'s seconds)', 'defencepostind' ); ?></option>
				<option value="per_question" <?php selected( $timer_mode, 'per_question' ); ?>><?php esc_html_e( 'Per-Question Countdown (Uses each question\'s seconds)', 'defencepostind' ); ?></option>
				<option value="total" <?php selected( $timer_mode, 'total' ); ?>><?php esc_html_e( 'Fixed Total Quiz Countdown (Manual Minutes)', 'defencepostind' ); ?></option>
				<option value="untimed" <?php selected( $timer_mode, 'untimed' ); ?>><?php esc_html_e( 'Untimed (Practice Mode)', 'defencepostind' ); ?></option>
			</select>
		</div>

		<div class="dpi-admin-field" id="dpi-field-timer-total">
			<label for="dpi_quiz_timer_minutes"><strong><?php esc_html_e( 'Fixed Total Duration (Minutes)', 'defencepostind' ); ?></strong></label>
			<input type="number" id="dpi_quiz_timer_minutes" name="dpi_quiz_timer_minutes" min="1" max="180" step="1" value="<?php echo esc_attr( $timer_minutes ); ?>" class="widefat">
			<p class="description"><?php esc_html_e( 'Quiz auto-submits when countdown reaches 00:00.', 'defencepostind' ); ?></p>
		</div>

		<div class="dpi-admin-field" id="dpi-field-timer-per-q">
			<label for="dpi_quiz_timer_per_q"><strong><?php esc_html_e( 'Default Seconds Per Question', 'defencepostind' ); ?></strong></label>
			<div style="display:flex;gap:8px;align-items:center;">
				<input type="number" id="dpi_quiz_timer_per_q" name="dpi_quiz_timer_per_q" min="5" max="600" step="5" value="<?php echo esc_attr( $timer_per_q ); ?>" class="widefat">
				<button type="button" class="button" id="dpi-apply-sec-all" style="white-space:nowrap;"><?php esc_html_e( 'Apply to All Qs', 'defencepostind' ); ?></button>
			</div>
			<p class="description" id="dpi-timer-mode-desc"><?php esc_html_e( 'Used for newly added questions; total quiz time automatically sums all question seconds below.', 'defencepostind' ); ?></p>
		</div>

		<div class="dpi-admin-field">
			<label for="dpi_quiz_difficulty"><strong><?php esc_html_e( 'Difficulty Level', 'defencepostind' ); ?></strong></label>
			<select id="dpi_quiz_difficulty" name="dpi_quiz_difficulty" class="widefat">
				<option value="Cadet" <?php selected( $difficulty, 'Cadet' ); ?>><?php esc_html_e( 'Cadet (Beginner)', 'defencepostind' ); ?></option>
				<option value="Tactical" <?php selected( $difficulty, 'Tactical' ); ?>><?php esc_html_e( 'Tactical (Intermediate)', 'defencepostind' ); ?></option>
				<option value="Officer" <?php selected( $difficulty, 'Officer' ); ?>><?php esc_html_e( 'Officer (Advanced)', 'defencepostind' ); ?></option>
				<option value="Command" <?php selected( $difficulty, 'Command' ); ?>><?php esc_html_e( 'Command (Expert / NDA-CDS)', 'defencepostind' ); ?></option>
				<option value="Custom" <?php selected( $difficulty, 'Custom' ); ?>><?php esc_html_e( 'Custom Label...', 'defencepostind' ); ?></option>
			</select>
		</div>

		<div class="dpi-admin-field" id="dpi-field-custom-diff">
			<label for="dpi_quiz_custom_difficulty"><strong><?php esc_html_e( 'Custom Difficulty Label', 'defencepostind' ); ?></strong></label>
			<input type="text" id="dpi_quiz_custom_difficulty" name="dpi_quiz_custom_difficulty" value="<?php echo esc_attr( $custom_diff ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'e.g., SSB Special / AFCAT Mock', 'defencepostind' ); ?>">
		</div>

		<div class="dpi-admin-field">
			<label for="dpi_quiz_reveal_mode"><strong><?php esc_html_e( 'Answer Feedback Mode', 'defencepostind' ); ?></strong></label>
			<select id="dpi_quiz_reveal_mode" name="dpi_quiz_reveal_mode" class="widefat">
				<option value="instant" <?php selected( $reveal_mode, 'instant' ); ?>><?php esc_html_e( 'Instant Feedback (Show explanation after each answer)', 'defencepostind' ); ?></option>
				<option value="exam" <?php selected( $reveal_mode, 'exam' ); ?>><?php esc_html_e( 'Exam Mode (Reveal all answers & explanations after submit)', 'defencepostind' ); ?></option>
			</select>
		</div>

		<div class="dpi-admin-field">
			<label for="dpi_quiz_pass_percent"><strong><?php esc_html_e( 'Passing Score (%)', 'defencepostind' ); ?></strong></label>
			<input type="number" id="dpi_quiz_pass_percent" name="dpi_quiz_pass_percent" min="10" max="100" step="5" value="<?php echo esc_attr( $pass_percent ); ?>" class="widefat">
		</div>

		<div class="dpi-admin-field">
			<label for="dpi_quiz_badge"><strong><?php esc_html_e( 'Optional Ribbon / Tag', 'defencepostind' ); ?></strong></label>
			<input type="text" id="dpi_quiz_badge" name="dpi_quiz_badge" value="<?php echo esc_attr( $featured_badge ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'e.g., Featured, New, NDA 2026', 'defencepostind' ); ?>">
		</div>

		<div class="dpi-admin-field dpi-admin-checkboxes dpi-admin-col-span-2">
			<label><input type="checkbox" name="dpi_quiz_shuffle_q" value="1" <?php checked( $shuffle_q, '1' ); ?>> <?php esc_html_e( 'Shuffle question order on each attempt', 'defencepostind' ); ?></label>
			<label><input type="checkbox" name="dpi_quiz_shuffle_opts" value="1" <?php checked( $shuffle_opts, '1' ); ?>> <?php esc_html_e( 'Shuffle answer choices on each attempt', 'defencepostind' ); ?></label>
			<label><input type="checkbox" name="dpi_quiz_require_login" value="1" <?php checked( $require_login, '1' ); ?>> <?php esc_html_e( 'Require Google / Account Login to enter this quiz (leave unchecked to keep open to guests)', 'defencepostind' ); ?></label>
		</div>

		<div class="dpi-admin-field dpi-admin-col-span-2" style="margin-top:6px;padding-top:12px;border-top:1px solid #e2e8f0;">
			<label style="display:inline-flex;align-items:center;gap:8px;font-size:13.5px;">
				<input type="checkbox" id="dpi_quiz_is_live" name="dpi_quiz_is_live" value="1" <?php checked( $is_live, '1' ); ?>>
				<strong><?php esc_html_e( 'Enable Scheduled Live Contest Mode (Countdown + Live Leaderboard)', 'defencepostind' ); ?></strong>
			</label>
		</div>

		<div class="dpi-admin-field dpi-live-field">
			<label for="dpi_quiz_live_start"><strong><?php esc_html_e( 'Live Contest Start Date & Time (Site Timezone)', 'defencepostind' ); ?></strong></label>
			<input type="datetime-local" id="dpi_quiz_live_start" name="dpi_quiz_live_start" value="<?php echo esc_attr( $live_start ); ?>" class="widefat">
		</div>

		<div class="dpi-admin-field dpi-live-field">
			<label for="dpi_quiz_live_end"><strong><?php esc_html_e( 'Live Contest End Date & Time (Site Timezone)', 'defencepostind' ); ?></strong></label>
			<input type="datetime-local" id="dpi_quiz_live_end" name="dpi_quiz_live_end" value="<?php echo esc_attr( $live_end ); ?>" class="widefat">
		</div>

		<div class="dpi-admin-field dpi-admin-checkboxes dpi-admin-col-span-2 dpi-live-field">
			<label><input type="checkbox" name="dpi_quiz_one_attempt" value="1" <?php checked( $one_attempt, '1' ); ?>> <?php esc_html_e( 'Limit to 1 official leaderboard attempt per participant', 'defencepostind' ); ?></label>
			<label><input type="checkbox" name="dpi_quiz_allow_replay" value="1" <?php checked( $allow_replay, '1' ); ?>> <?php esc_html_e( 'Allow unofficial practice replay after live window closes', 'defencepostind' ); ?></label>
		</div>
	</div>
	<p class="dpi-admin-tip">
		<strong><?php esc_html_e( 'Tip:', 'defencepostind' ); ?></strong>
		<?php esc_html_e( 'Assign or create any Topic/Category in the "Quiz Categories" box on the right — it automatically appears as a filter tab on your /quizzes/ page. You can also embed this single quiz in any article with shortcode:', 'defencepostind' ); ?>
		<code>[dpi_quiz id="<?php echo (int) $post->ID; ?>"]</code>
	</p>
	<?php
}

/**
 * Render Interactive Question Builder Meta Box.
 */
function defencepostind_render_quiz_questions_box( $post ) {
	$questions = get_post_meta( $post->ID, '_dpi_quiz_questions', true );
	if ( ! is_array( $questions ) ) {
		$questions = array();
	}
	$questions_json = wp_json_encode( array_values( $questions ) );
	?>
	<div id="dpi-question-builder" class="dpi-qbuilder">
		<div class="dpi-qbuilder-toolbar">
			<div class="dpi-qbuilder-count">
				<strong id="dpi-q-count"><?php echo count( $questions ); ?></strong>
				<span><?php esc_html_e( 'Question(s)', 'defencepostind' ); ?></span>
				<span class="dpi-q-total-pill" id="dpi-q-total-time"><?php esc_html_e( 'Total Time: 00:00 (0s)', 'defencepostind' ); ?></span>
			</div>
			<div class="dpi-qbuilder-actions">
				<button type="button" class="button button-primary" id="dpi-add-question">+ <?php esc_html_e( 'Add Question', 'defencepostind' ); ?></button>
				<button type="button" class="button" id="dpi-toggle-json"><?php esc_html_e( 'Bulk JSON Import / Export', 'defencepostind' ); ?></button>
			</div>
		</div>

		<div id="dpi-json-drawer" class="dpi-json-drawer" hidden>
			<p class="description"><?php esc_html_e( 'Paste a JSON array of questions: [{"question":"...","options":["A","B","C","D"],"correct":0,"seconds":30,"explanation":"..."}]', 'defencepostind' ); ?></p>
			<textarea id="dpi-json-textarea" rows="7" class="widefat code"></textarea>
			<div class="dpi-json-drawer-actions">
				<button type="button" class="button button-primary" id="dpi-json-apply"><?php esc_html_e( 'Apply JSON to Builder', 'defencepostind' ); ?></button>
				<button type="button" class="button" id="dpi-json-export"><?php esc_html_e( 'Refresh JSON from Builder', 'defencepostind' ); ?></button>
				<span id="dpi-json-msg" class="dpi-json-msg"></span>
			</div>
		</div>

		<div id="dpi-questions-list" class="dpi-questions-list"></div>

		<input type="hidden" id="dpi_quiz_questions_json" name="dpi_quiz_questions_json" value="<?php echo esc_attr( $questions_json ); ?>">
	</div>
	<?php
}

/**
 * Sanitize and save Quiz Meta Box data.
 */
function defencepostind_save_quiz_meta( $post_id ) {
	if ( ! isset( $_POST['dpi_quiz_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dpi_quiz_meta_nonce'] ) ), 'dpi_save_quiz_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$summary = isset( $_POST['dpi_quiz_summary'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dpi_quiz_summary'] ) ) : '';
	update_post_meta( $post_id, '_dpi_quiz_summary', $summary );

	$allowed_diff = array( 'Cadet', 'Tactical', 'Officer', 'Command', 'Custom' );
	$difficulty   = isset( $_POST['dpi_quiz_difficulty'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_difficulty'] ) ) : 'Tactical';
	if ( ! in_array( $difficulty, $allowed_diff, true ) ) {
		$difficulty = 'Tactical';
	}
	update_post_meta( $post_id, '_dpi_quiz_difficulty', $difficulty );

	$custom_diff = isset( $_POST['dpi_quiz_custom_difficulty'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_custom_difficulty'] ) ) : '';
	update_post_meta( $post_id, '_dpi_quiz_custom_difficulty', $custom_diff );

	$allowed_timer = array( 'auto_sum', 'total', 'per_question', 'untimed' );
	$timer_mode    = isset( $_POST['dpi_quiz_timer_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_timer_mode'] ) ) : 'auto_sum';
	if ( ! in_array( $timer_mode, $allowed_timer, true ) ) {
		$timer_mode = 'auto_sum';
	}
	update_post_meta( $post_id, '_dpi_quiz_timer_mode', $timer_mode );

	$timer_minutes = isset( $_POST['dpi_quiz_timer_minutes'] ) ? max( 1, min( 180, absint( $_POST['dpi_quiz_timer_minutes'] ) ) ) : 5;
	update_post_meta( $post_id, '_dpi_quiz_timer_minutes', $timer_minutes );

	$timer_per_q = isset( $_POST['dpi_quiz_timer_per_q'] ) ? max( 5, min( 600, absint( $_POST['dpi_quiz_timer_per_q'] ) ) ) : 30;
	update_post_meta( $post_id, '_dpi_quiz_timer_per_q', $timer_per_q );

	$reveal_mode = isset( $_POST['dpi_quiz_reveal_mode'] ) && 'exam' === $_POST['dpi_quiz_reveal_mode'] ? 'exam' : 'instant';
	update_post_meta( $post_id, '_dpi_quiz_reveal_mode', $reveal_mode );

	$pass_percent = isset( $_POST['dpi_quiz_pass_percent'] ) ? max( 10, min( 100, absint( $_POST['dpi_quiz_pass_percent'] ) ) ) : 60;
	update_post_meta( $post_id, '_dpi_quiz_pass_percent', $pass_percent );

	$badge = isset( $_POST['dpi_quiz_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_badge'] ) ) : '';
	update_post_meta( $post_id, '_dpi_quiz_badge', $badge );

	update_post_meta( $post_id, '_dpi_quiz_shuffle_q', ! empty( $_POST['dpi_quiz_shuffle_q'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_dpi_quiz_shuffle_opts', ! empty( $_POST['dpi_quiz_shuffle_opts'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_dpi_quiz_require_login', ! empty( $_POST['dpi_quiz_require_login'] ) ? '1' : '0' );

	update_post_meta( $post_id, '_dpi_quiz_is_live', ! empty( $_POST['dpi_quiz_is_live'] ) ? '1' : '0' );
	$live_start = isset( $_POST['dpi_quiz_live_start'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_live_start'] ) ) : '';
	$live_end   = isset( $_POST['dpi_quiz_live_end'] ) ? sanitize_text_field( wp_unslash( $_POST['dpi_quiz_live_end'] ) ) : '';
	update_post_meta( $post_id, '_dpi_quiz_live_start', $live_start );
	update_post_meta( $post_id, '_dpi_quiz_live_end', $live_end );
	update_post_meta( $post_id, '_dpi_quiz_one_attempt', ! empty( $_POST['dpi_quiz_one_attempt'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_dpi_quiz_allow_replay', ! empty( $_POST['dpi_quiz_allow_replay'] ) ? '1' : '0' );

	// Sanitize questions JSON array.
	$raw_json  = isset( $_POST['dpi_quiz_questions_json'] ) ? wp_unslash( $_POST['dpi_quiz_questions_json'] ) : '[]';
	$decoded   = json_decode( $raw_json, true );
	$sanitized = array();

	if ( is_array( $decoded ) ) {
		foreach ( $decoded as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$q_text = isset( $item['question'] ) ? sanitize_textarea_field( (string) $item['question'] ) : '';
			$opts   = array();
			if ( isset( $item['options'] ) && is_array( $item['options'] ) ) {
				foreach ( $item['options'] as $opt ) {
					$clean_opt = sanitize_text_field( (string) $opt );
					if ( '' !== $clean_opt ) {
						$opts[] = $clean_opt;
					}
				}
			}
			if ( '' === $q_text || count( $opts ) < 2 ) {
				continue;
			}
			$correct = isset( $item['correct'] ) ? absint( $item['correct'] ) : 0;
			if ( $correct >= count( $opts ) ) {
				$correct = 0;
			}
			$explanation = isset( $item['explanation'] ) ? sanitize_textarea_field( (string) $item['explanation'] ) : '';
			$q_seconds   = isset( $item['seconds'] ) ? absint( $item['seconds'] ) : $timer_per_q;
			$q_seconds   = max( 5, min( 600, $q_seconds ? $q_seconds : $timer_per_q ) );
			$sanitized[] = array(
				'question'    => $q_text,
				'options'     => $opts,
				'correct'     => $correct,
				'seconds'     => $q_seconds,
				'explanation' => $explanation,
			);
		}
	}

	update_post_meta( $post_id, '_dpi_quiz_questions', $sanitized );
}
add_action( 'save_post_dpi_quiz', 'defencepostind_save_quiz_meta' );

/**
 * Custom columns on the WP Admin Defence Quizzes list table.
 */
function defencepostind_quiz_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'taxonomy-dpi_quiz_category' === $key ) {
			$new['dpi_questions']  = __( 'Questions', 'defencepostind' );
			$new['dpi_timer']      = __( 'Timer', 'defencepostind' );
			$new['dpi_difficulty'] = __( 'Difficulty', 'defencepostind' );
			$new['dpi_shortcode']  = __( 'Shortcode', 'defencepostind' );
		}
	}
	return $new;
}
add_filter( 'manage_dpi_quiz_posts_columns', 'defencepostind_quiz_admin_columns' );

function defencepostind_quiz_admin_column_content( $column, $post_id ) {
	if ( 'dpi_questions' === $column ) {
		$qs = get_post_meta( $post_id, '_dpi_quiz_questions', true );
		echo is_array( $qs ) ? count( $qs ) : 0;
	} elseif ( 'dpi_timer' === $column ) {
		$mode = get_post_meta( $post_id, '_dpi_quiz_timer_mode', true );
		$qs   = get_post_meta( $post_id, '_dpi_quiz_questions', true );
		$def  = max( 5, absint( get_post_meta( $post_id, '_dpi_quiz_timer_per_q', true ) ) ?: 30 );
		$sum  = 0;
		if ( is_array( $qs ) ) {
			foreach ( $qs as $q_item ) {
				$sum += ! empty( $q_item['seconds'] ) ? absint( $q_item['seconds'] ) : $def;
			}
		}
		if ( 'untimed' === $mode ) {
			esc_html_e( 'Untimed', 'defencepostind' );
		} elseif ( 'auto_sum' === $mode ) {
			echo esc_html( gmdate( $sum >= 3600 ? 'H:i:s' : 'i:s', $sum ) . ' (auto-sum)' );
		} elseif ( 'per_question' === $mode ) {
			echo esc_html( $def . 's / Q (' . gmdate( $sum >= 3600 ? 'H:i:s' : 'i:s', $sum ) . ' total)' );
		} else {
			$min = absint( get_post_meta( $post_id, '_dpi_quiz_timer_minutes', true ) );
			echo esc_html( ( $min ? $min : 5 ) . ' min' );
		}
	} elseif ( 'dpi_difficulty' === $column ) {
		$diff = get_post_meta( $post_id, '_dpi_quiz_difficulty', true );
		if ( 'Custom' === $diff ) {
			$diff = get_post_meta( $post_id, '_dpi_quiz_custom_difficulty', true );
		}
		echo esc_html( $diff ? $diff : 'Tactical' );
	} elseif ( 'dpi_shortcode' === $column ) {
		echo '<code>[dpi_quiz id="' . (int) $post_id . '"]</code>';
	}
}
add_action( 'manage_dpi_quiz_posts_custom_column', 'defencepostind_quiz_admin_column_content', 10, 2 );

/**
 * One-click "Load Starter Defence Quizzes" admin notice when no quizzes exist yet.
 */
function defencepostind_quiz_starter_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-dpi_quiz' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$counts = wp_count_posts( 'dpi_quiz' );
	$total  = isset( $counts->publish ) ? (int) $counts->publish : 0;
	if ( $total > 0 ) {
		return;
	}
	$seed_url = wp_nonce_url( admin_url( 'admin-post.php?action=dpi_seed_starter_quizzes' ), 'dpi_seed_starter_quizzes' );
	?>
	<div class="notice notice-info is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Defence Quiz Arena is ready!', 'defencepostind' ); ?></strong>
			<?php esc_html_e( 'Add your own custom quizzes & categories above, or load 3 sample Indian Defence quizzes to get started immediately:', 'defencepostind' ); ?>
			<a href="<?php echo esc_url( $seed_url ); ?>" class="button button-primary" style="margin-left:8px;"><?php esc_html_e( 'Load 3 Starter Quizzes', 'defencepostind' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'defencepostind_quiz_starter_notice' );

/**
 * Starter quiz bank definitions (used for one-click WP Admin seeding).
 */
function defencepostind_starter_quizzes_data() {
	return array(
		array(
			'title'         => 'Indian Aerospace & Stealth Fighter Systems',
			'category'      => 'Aerospace & Combat Jets',
			'summary'       => 'Assess your command of IAF combat aircraft, AMCA 5th-gen stealth development, Tejas Mk2, and BVR missile architecture.',
			'difficulty'    => 'Tactical',
			'timer_mode'    => 'total',
			'timer_minutes' => 4,
			'reveal_mode'   => 'instant',
			'pass_percent'  => 60,
			'badge'         => 'Featured',
			'questions'     => array(
				array(
					'question'    => 'Which Indian aeronautical agency leads the design and development of the 5th-generation AMCA (Advanced Medium Combat Aircraft)?',
					'options'     => array(
						'Aeronautical Development Agency (ADA)',
						'Bharat Electronics Limited (BEL)',
						'Mazagon Dock Shipbuilders (MDL)',
						'Armoured Vehicles Nigam Limited (AVNL)',
					),
					'correct'     => 0,
					'explanation' => 'ADA (under DRDO) is the nodal design agency for AMCA, partnering with HAL and private industry for prototype fabrication and series production.',
				),
				array(
					'question'    => 'What is the primary indigenous beyond-visual-range (BVR) air-to-air missile integrated onto the IAF Su-30MKI and LCA Tejas?',
					'options'     => array(
						'Nag',
						'Astra',
						'Prithvi',
						'Akash',
					),
					'correct'     => 1,
					'explanation' => 'Astra is DRDO\'s all-weather, active-radar-guided BVR air-to-air missile family (Mk1 ~110 km; Mk2 extending beyond 160 km).',
				),
				array(
					'question'    => 'Which radar system is being integrated into the LCA Tejas Mk1A to provide active electronically scanned array (AESA) tracking?',
					'options'     => array(
						'Uttam AESA / EL/M-2052',
						'Swathi Weapon Locating Radar',
						'Rohini 3D Surveillance Radar',
						'Revathi Naval Radar',
					),
					'correct'     => 0,
					'explanation' => 'Initial Tejas Mk1A units field the EL/M-2052 AESA radar, transitioning to the indigenous LRDE-developed Uttam AESA radar in subsequent production batches.',
				),
				array(
					'question'    => 'What does the acronym "EW" stand for in modern aerospace and combat avionics?',
					'options'     => array(
						'Extended Wingtip',
						'Electronic Warfare',
						'External Weaponry',
						'Engine Washout',
					),
					'correct'     => 1,
					'explanation' => 'Electronic Warfare (EW) covers radar jamming, self-protection suites, decoy systems, and electromagnetic spectrum dominance.',
				),
				array(
					'question'    => 'Which twin-engine indigenous attack helicopter is inducted by both the Indian Air Force and Indian Army for high-altitude combat?',
					'options'     => array(
						'HAL Prachand (LCH)',
						'HAL Dhruv Mk1',
						'Cheetah',
						'Mi-26 Halo',
					),
					'correct'     => 0,
					'explanation' => 'The HAL Prachand Light Combat Helicopter (LCH) is specifically engineered to operate and engage targets at Siachen-grade altitudes above 5,000 meters.',
				),
			),
		),
		array(
			'title'         => 'Indian Navy, Carriers & Submarine Fleet',
			'category'      => 'Naval Power & Submarines',
			'summary'       => 'Challenge your knowledge of indigenous aircraft carriers, Project 75 Scorpene submarines, Arihant SSBNs, and blue-water strategy.',
			'difficulty'    => 'Officer',
			'timer_mode'    => 'total',
			'timer_minutes' => 5,
			'reveal_mode'   => 'instant',
			'pass_percent'  => 60,
			'badge'         => 'Naval Desk',
			'questions'     => array(
				array(
					'question'    => 'Which shipyard constructed INS Vikrant (IAC-1), India\'s first indigenously built aircraft carrier?',
					'options'     => array(
						'Garden Reach Shipbuilders & Engineers (GRSE)',
						'Cochin Shipyard Limited (CSL)',
						'Goa Shipyard Limited (GSL)',
						'Hindustan Shipyard Limited (HSL)',
					),
					'correct'     => 1,
					'explanation' => 'INS Vikrant was designed by the Indian Navy\'s Warship Design Bureau and built by Cochin Shipyard Limited in Kochi.',
				),
				array(
					'question'    => 'What class of conventional diesel-electric attack submarines was built at Mazagon Dock under Project 75?',
					'options'     => array(
						'Kalvari-class (Scorpene)',
						'Shishumar-class',
						'Sindhughosh-class',
						'Arihant-class',
					),
					'correct'     => 0,
					'explanation' => 'Project 75 delivered six Kalvari-class Scorpene submarines (Kalvari, Khanderi, Karanj, Vela, Vagir, and Vagsheer) built by MDL with Naval Group tech transfer.',
				),
				array(
					'question'    => 'What critical capability does an Air-Independent Propulsion (AIP) module add to a conventional submarine?',
					'options'     => array(
						'Supersonic underwater speed',
						'Extended submerged endurance without snorkeling',
						'Ballistic missile launch capability',
						'Vertical take-off drone deck',
					),
					'correct'     => 1,
					'explanation' => 'AIP allows non-nuclear submarines to remain submerged for weeks rather than days without surfacing or snorkeling to recharge batteries, sharply reducing detection risk.',
				),
				array(
					'question'    => 'INS Visakhapatnam is the lead ship of which stealth guided-missile destroyer program?',
					'options'     => array(
						'Project 17A',
						'Project 15B',
						'Project 28',
						'Project 75I',
					),
					'correct'     => 1,
					'explanation' => 'Project 15B comprises four Visakhapatnam-class stealth guided-missile destroyers equipped with BrahMos supersonic cruise missiles and Barak-8 SAMs.',
				),
				array(
					'question'    => 'Which maritime chokepoint in the eastern Indian Ocean is monitored closely from the Andaman and Nicobar Command?',
					'options'     => array(
						'Strait of Gibraltar',
						'Strait of Malacca',
						'Bering Strait',
						'Strait of Dover',
					),
					'correct'     => 1,
					'explanation' => 'The Andaman and Nicobar tri-service command overlooks the western approaches to the Strait of Malacca, one of the world\'s busiest energy and trade corridors.',
				),
			),
		),
		array(
			'title'         => 'NDA / CDS / SSB Rapid Fire Mock Test',
			'category'      => 'NDA / CDS / SSB',
			'summary'       => 'Timed exam-mode mock test covering Indian defence commands, missile programs, military exercises, and strategic doctrine.',
			'difficulty'    => 'Command',
			'timer_mode'    => 'per_question',
			'timer_per_q'   => 30,
			'reveal_mode'   => 'exam',
			'pass_percent'  => 60,
			'badge'         => 'Timed Mock',
			'questions'     => array(
				array(
					'question'    => 'Where is the headquarters of the Indian Army\'s Northern Command located?',
					'options'     => array(
						'Chandimandir',
						'Udhampur',
						'Pune',
						'Kolkata',
					),
					'correct'     => 1,
					'explanation' => 'The Indian Army\'s Northern Command is headquartered at Udhampur in Jammu & Kashmir.',
				),
				array(
					'question'    => 'What is the codename of India\'s indigenous light tank developed by DRDO and L&T for high-altitude Ladakh operations?',
					'options'     => array(
						'Arjun Mk2',
						'Zorawar',
						'Bhishma',
						'Kestrel',
					),
					'correct'     => 1,
					'explanation' => 'Named after General Zorawar Singh, the 25-ton Zorawar light tank is designed for rapid airlift and high-altitude amphibious/mountain warfare.',
				),
				array(
					'question'    => 'Exercise Malabar is a flagship multilateral naval exercise involving India alongside which partner nations?',
					'options'     => array(
						'USA, Japan, and Australia',
						'France, UK, and Germany',
						'Russia, Egypt, and Brazil',
						'Singapore, Vietnam, and Oman',
					),
					'correct'     => 0,
					'explanation' => 'Malabar brings together the four Quad navies — India, the United States, Japan, and Australia — for advanced anti-submarine and carrier operations.',
				),
				array(
					'question'    => 'What does "MIRV" stand for in the context of India\'s Agni-V Mission Divyastra test?',
					'options'     => array(
						'Medium Infrared Reconnaissance Vehicle',
						'Multiple Independently Targetable Re-entry Vehicle',
						'Modular Interception Radar Vector',
						'Multi-Impact Rocket Velocity',
					),
					'correct'     => 1,
					'explanation' => 'MIRV technology enables a single ballistic missile to carry multiple warheads capable of striking separate targets hundreds of kilometers apart.',
				),
				array(
					'question'    => 'Which indigenous long-range surface-to-air missile program is being developed by DRDO as a multi-tier air defence shield?',
					'options'     => array(
						'Project Kusha',
						'Project Varsha',
						'Project Seabird',
						'Project Cheetah',
					),
					'correct'     => 0,
					'explanation' => 'Project Kusha is DRDO\'s Extended Range Surface-to-Air Missile (ER-SAM) system with three interceptor tiers targeting stealth aircraft, AWACS, and cruise missiles up to 350+ km.',
				),
			),
		),
	);
}

/**
 * Handle one-click seeding of starter quizzes in WP Admin.
 */
function defencepostind_handle_seed_starter_quizzes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_seed_starter_quizzes' );

	foreach ( defencepostind_starter_quizzes_data() as $q ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'dpi_quiz',
				'post_title'  => $q['title'],
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			continue;
		}
		$term = term_exists( $q['category'], 'dpi_quiz_category' );
		if ( ! $term ) {
			$term = wp_insert_term( $q['category'], 'dpi_quiz_category' );
		}
		if ( ! is_wp_error( $term ) && ! empty( $term['term_id'] ) ) {
			wp_set_object_terms( $post_id, array( (int) $term['term_id'] ), 'dpi_quiz_category' );
		}
		update_post_meta( $post_id, '_dpi_quiz_summary', $q['summary'] );
		update_post_meta( $post_id, '_dpi_quiz_difficulty', $q['difficulty'] );
		update_post_meta( $post_id, '_dpi_quiz_timer_mode', $q['timer_mode'] );
		update_post_meta( $post_id, '_dpi_quiz_timer_minutes', isset( $q['timer_minutes'] ) ? (int) $q['timer_minutes'] : 5 );
		update_post_meta( $post_id, '_dpi_quiz_timer_per_q', isset( $q['timer_per_q'] ) ? (int) $q['timer_per_q'] : 30 );
		update_post_meta( $post_id, '_dpi_quiz_reveal_mode', $q['reveal_mode'] );
		update_post_meta( $post_id, '_dpi_quiz_pass_percent', (int) $q['pass_percent'] );
		update_post_meta( $post_id, '_dpi_quiz_badge', $q['badge'] );
		update_post_meta( $post_id, '_dpi_quiz_shuffle_q', '0' );
		update_post_meta( $post_id, '_dpi_quiz_shuffle_opts', '0' );
		update_post_meta( $post_id, '_dpi_quiz_questions', $q['questions'] );
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=dpi_quiz&dpi_seeded=1' ) );
	exit;
}
add_action( 'admin_post_dpi_seed_starter_quizzes', 'defencepostind_handle_seed_starter_quizzes' );

/**
 * Build frontend payload for all published quizzes (or a single quiz ID).
 */
function defencepostind_get_quizzes_payload( $single_id = 0 ) {
	$args = array(
		'post_type'      => 'dpi_quiz',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $single_id > 0 ) {
		$args['p'] = absint( $single_id );
	}

	$posts          = get_posts( $args );
	$quizzes        = array();
	$categories     = array();
	$attempt_counts = function_exists( 'defencepostind_get_quiz_attempt_counts' ) ? defencepostind_get_quiz_attempt_counts() : array();

	foreach ( $posts as $p ) {
		$questions = get_post_meta( $p->ID, '_dpi_quiz_questions', true );
		if ( ! is_array( $questions ) || empty( $questions ) ) {
			continue;
		}

		$terms    = wp_get_object_terms( $p->ID, 'dpi_quiz_category' );
		$cat_slug = 'general';
		$cat_name = __( 'General Defence', 'defencepostind' );
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			$cat_slug = $terms[0]->slug;
			$cat_name = $terms[0]->name;
		}

		if ( ! isset( $categories[ $cat_slug ] ) ) {
			$categories[ $cat_slug ] = array(
				'slug'  => $cat_slug,
				'name'  => $cat_name,
				'count' => 0,
			);
		}
		$categories[ $cat_slug ]['count']++;

		$difficulty = get_post_meta( $p->ID, '_dpi_quiz_difficulty', true );
		if ( 'Custom' === $difficulty ) {
			$custom = get_post_meta( $p->ID, '_dpi_quiz_custom_difficulty', true );
			$difficulty = $custom ? $custom : 'Custom';
		}
		if ( '' === $difficulty ) {
			$difficulty = 'Tactical';
		}

		$timer_mode = get_post_meta( $p->ID, '_dpi_quiz_timer_mode', true );
		if ( ! in_array( $timer_mode, array( 'auto_sum', 'total', 'per_question', 'untimed' ), true ) ) {
			$timer_mode = 'auto_sum';
		}

		$default_per_q = max( 5, absint( get_post_meta( $p->ID, '_dpi_quiz_timer_per_q', true ) ) ?: 30 );
		$timer_minutes = max( 1, absint( get_post_meta( $p->ID, '_dpi_quiz_timer_minutes', true ) ) ?: 5 );
		$sum_seconds   = 0;
		$norm_qs       = array();
		foreach ( array_values( $questions ) as $q_item ) {
			$q_sec        = ! empty( $q_item['seconds'] ) ? max( 5, min( 600, absint( $q_item['seconds'] ) ) ) : $default_per_q;
			$sum_seconds += $q_sec;
			$q_item['seconds'] = $q_sec;
			$norm_qs[]         = $q_item;
		}
		$total_seconds = 'total' === $timer_mode ? ( $timer_minutes * 60 ) : ( 'untimed' === $timer_mode ? 0 : $sum_seconds );

		$live_info = function_exists( 'defencepostind_get_live_schedule_info' )
			? defencepostind_get_live_schedule_info( $p->ID )
			: array( 'isLiveEvent' => false, 'liveStatus' => 'none', 'startTs' => 0, 'endTs' => 0, 'allowReplay' => true, 'oneAttempt' => false );

		$quizzes[] = array(
			'id'            => (int) $p->ID,
			'title'         => html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ),
			'summary'       => (string) get_post_meta( $p->ID, '_dpi_quiz_summary', true ),
			'categorySlug'  => $cat_slug,
			'categoryName'  => $cat_name,
			'difficulty'    => $difficulty,
			'badge'         => (string) get_post_meta( $p->ID, '_dpi_quiz_badge', true ),
			'timerMode'     => $timer_mode,
			'timerMinutes'  => $timer_minutes,
			'timerPerQ'     => $default_per_q,
			'totalSeconds'  => $total_seconds,
			'revealMode'    => 'exam' === get_post_meta( $p->ID, '_dpi_quiz_reveal_mode', true ) ? 'exam' : 'instant',
			'passPercent'   => max( 10, min( 100, absint( get_post_meta( $p->ID, '_dpi_quiz_pass_percent', true ) ) ?: 60 ) ),
			'shuffleQ'      => '1' === get_post_meta( $p->ID, '_dpi_quiz_shuffle_q', true ),
			'shuffleOpts'   => '1' === get_post_meta( $p->ID, '_dpi_quiz_shuffle_opts', true ),
			'requireLogin'  => '1' === get_post_meta( $p->ID, '_dpi_quiz_require_login', true ),
			'attemptsCount' => isset( $attempt_counts[ (int) $p->ID ] ) ? (int) $attempt_counts[ (int) $p->ID ] : 0,
			'createdTs'     => (int) get_post_timestamp( $p ),
			'live'          => $live_info,
			'questions'     => $norm_qs,
		);
	}

	// Order: LIVE NOW first -> UPCOMING LIVE (soonest first) -> Newest to Oldest (older moves next in order).
	usort(
		$quizzes,
		function ( $a, $b ) {
			$tier = function ( $q ) {
				$st = isset( $q['live']['liveStatus'] ) ? $q['live']['liveStatus'] : 'none';
				if ( 'live' === $st ) {
					return 0;
				}
				if ( 'upcoming' === $st ) {
					return 1;
				}
				return 2;
			};
			$ta = $tier( $a );
			$tb = $tier( $b );
			if ( $ta !== $tb ) {
				return $ta - $tb;
			}
			if ( 1 === $ta ) {
				$sa = isset( $a['live']['startTs'] ) ? (int) $a['live']['startTs'] : 0;
				$sb = isset( $b['live']['startTs'] ) ? (int) $b['live']['startTs'] : 0;
				if ( $sa !== $sb ) {
					return $sa - $sb;
				}
			}
			$ca = isset( $a['createdTs'] ) ? (int) $a['createdTs'] : 0;
			$cb = isset( $b['createdTs'] ) ? (int) $b['createdTs'] : 0;
			if ( $ca !== $cb ) {
				return $cb - $ca;
			}
			return (int) $b['id'] - (int) $a['id'];
		}
	);

	$current_user = function_exists( 'defencepostind_current_user_public_info' )
		? defencepostind_current_user_public_info()
		: array( 'loggedIn' => false, 'userId' => 0, 'displayName' => '', 'avatarUrl' => '', 'loginUrl' => wp_login_url(), 'logoutUrl' => '', 'googleReady' => false, 'restNonce' => '' );

	return array(
		'quizzes'     => $quizzes,
		'categories'  => array_values( $categories ),
		'restUrl'     => esc_url_raw( rest_url( 'dpi-quiz/v1' ) ),
		'serverTime'  => time(),
		'adminUrl'    => current_user_can( 'edit_posts' ) ? admin_url( 'post-new.php?post_type=dpi_quiz' ) : '',
		'singleMode'  => $single_id > 0,
		'currentUser' => $current_user,
	);
}

/**
 * Enqueue frontend Quiz Arena CSS & JS (only on Quiz page or when shortcode is used).
 */
function defencepostind_enqueue_quiz_arena_assets() {
	wp_enqueue_style(
		'defencepostind-quiz-arena',
		get_template_directory_uri() . '/assets/css/quiz-arena.css',
		array( 'defencepostind-style' ),
		DPI_THEME_VERSION
	);

	wp_enqueue_script(
		'defencepostind-quiz-arena',
		get_template_directory_uri() . '/assets/js/quiz-arena.js',
		array(),
		DPI_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

function defencepostind_maybe_enqueue_quiz_page_assets() {
	if ( is_page( 'quizzes' ) || is_page_template( 'page-quizzes.php' ) ) {
		defencepostind_enqueue_quiz_arena_assets();
	}
}
add_action( 'wp_enqueue_scripts', 'defencepostind_maybe_enqueue_quiz_page_assets', 100 );

/**
 * Shortcodes: [dpi_quiz_arena] and [dpi_quiz id="123"].
 */
function defencepostind_quiz_arena_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id' => 0,
		),
		$atts,
		'dpi_quiz_arena'
	);

	defencepostind_enqueue_quiz_arena_assets();
	$payload = defencepostind_get_quizzes_payload( absint( $atts['id'] ) );
	$uid     = 'dpi-quiz-root-' . wp_rand( 1000, 99999 );

	ob_start();
	?>
	<div id="<?php echo esc_attr( $uid ); ?>" class="dpi-quiz-root" data-dpi-quiz-config="<?php echo esc_attr( wp_json_encode( $payload ) ); ?>"></div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'dpi_quiz_arena', 'defencepostind_quiz_arena_shortcode' );
add_shortcode( 'dpi_quiz', 'defencepostind_quiz_arena_shortcode' );

/**
 * Register optional Left & Right Ad Rail widget areas for the Quiz Arena page.
 */
function defencepostind_register_quiz_ad_rails() {
	register_sidebar(
		array(
			'name'          => __( 'Quiz Arena — Left Ad Rail (160px)', 'defencepostind' ),
			'id'            => 'quiz-left-ad',
			'description'   => __( 'Optional sticky skyscraper ad slot on the left side of the /quizzes/ page (desktop). Remains blank when empty.', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="dpi-qa-ad-unit mb-4 %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<span class="screen-reader-text">',
			'after_title'   => '</span>',
		)
	);
	register_sidebar(
		array(
			'name'          => __( 'Quiz Arena — Right Ad Rail (160px)', 'defencepostind' ),
			'id'            => 'quiz-right-ad',
			'description'   => __( 'Optional sticky skyscraper ad slot on the right side of the /quizzes/ page (desktop). Remains blank when empty.', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="dpi-qa-ad-unit mb-4 %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<span class="screen-reader-text">',
			'after_title'   => '</span>',
		)
	);
}
add_action( 'widgets_init', 'defencepostind_register_quiz_ad_rails' );
