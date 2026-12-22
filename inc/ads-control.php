<?php
/**
 * DefencePostInd Unified Ads & Placeholders Control Center (G23)
 *
 * Centralizes all 6 site ad placements (Header Leaderboard, Sidebar Rectangle,
 * Homepage In-Feed, Below-Article Banner, and Quiz Arena Left/Right 160x600 Rails),
 * letting WP Admins enable/disable individual placeholders, paste AdSense/sponsor HTML,
 * or let WordPress Widgets / Ad Inserter take priority automatically.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Authoritative registry of all 15 DefencePostInd ad slots.
 *
 * @return array<string, array<string, mixed>>
 */
function defencepostind_ads_registry() {
	return array(
		'header_leaderboard' => array(
			'label'      => __( 'Header Leaderboard Banner', 'defencepostind' ),
			'size'       => '728 × 90 / 320 × 100',
			'location'   => __( 'Top Header "Ad Space" Tab', 'defencepostind' ),
			'sidebar_id' => 'header-ad-slot',
			'default_ph' => 1,
			'layout'     => 'banner',
			'pitch'      => __( 'Prime top-of-page placement across defense & strategy readers.', 'defencepostind' ),
		),
		'sidebar_rect'       => array(
			'label'      => __( 'Primary Sidebar Rectangle', 'defencepostind' ),
			'size'       => '300 × 250',
			'location'   => __( 'Top of Homepage Sidebar', 'defencepostind' ),
			'sidebar_id' => 'primary-sidebar',
			'default_ph' => 0,
			'layout'     => 'rect',
			'pitch'      => __( 'High-visibility sticky sidebar placement at the top of the homepage feed.', 'defencepostind' ),
		),
		'sidebar_mid_rect'   => array(
			'label'      => __( 'Mid-Sidebar Large Banner (Above Poll)', 'defencepostind' ),
			'size'       => '300 × 400',
			'location'   => __( 'Homepage Sidebar — Above Strategic Readiness Poll', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rect',
			'pitch'      => __( 'High-attention mid-sidebar slot directly above the community readiness poll.', 'defencepostind' ),
		),
		'in_feed'            => array(
			'label'      => __( 'Homepage In-Feed Banner', 'defencepostind' ),
			'size'       => '728 × 90 / Fluid',
			'location'   => __( 'Homepage Feed (after 4th dispatch)', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 0,
			'layout'     => 'banner',
			'pitch'      => __( 'Native mid-feed banner directly between top intelligence stories.', 'defencepostind' ),
		),
		'in_article'         => array(
			'label'      => __( 'Below Article Content Banner', 'defencepostind' ),
			'size'       => '728 × 90 / 336 × 280',
			'location'   => __( 'Single Article (above Tags & Comments)', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 0,
			'layout'     => 'banner',
			'pitch'      => __( 'High-engagement placement right where readers finish each dossier.', 'defencepostind' ),
		),
		'mid_article'        => array(
			'label'      => __( 'Shared Mid-Article Inline Banner', 'defencepostind' ),
			'size'       => 'Fluid / Custom',
			'location'   => __( 'All Posts using DPI Ad Space block (Shared mode)', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'banner',
			'pitch'      => __( 'Reusable in-content placement authors can drop anywhere inside any article.', 'defencepostind' ),
		),
		'article_left'       => array(
			'label'      => __( 'Single Articles — Left Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Blog Posts Left Sticky Rail (Desktop)', 'defencepostind' ),
			'sidebar_id' => 'article-left-ad',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky left vertical rail flanking single defence dispatches.', 'defencepostind' ),
		),
		'article_right'      => array(
			'label'      => __( 'Single Articles — Right Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Blog Posts Right Sticky Rail (Desktop)', 'defencepostind' ),
			'sidebar_id' => 'article-right-ad',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky right vertical rail flanking single defence dispatches.', 'defencepostind' ),
		),
		'desk_left'          => array(
			'label'      => __( 'Category Desks, Tags & Search — Left Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Air Power, Naval, Armor, Tags, Search & 404 Left Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky left vertical rail flanking defence desk & search feeds.', 'defencepostind' ),
		),
		'desk_right'         => array(
			'label'      => __( 'Category Desks, Tags & Search — Right Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Air Power, Naval, Armor, Tags, Search & 404 Right Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky right vertical rail flanking defence desk & search feeds.', 'defencepostind' ),
		),
		'archive_left'       => array(
			'label'      => __( 'Monthly Archives — Left Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Monthly Archives (/2026/11/) Left Sticky Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky left vertical rail beside monthly intelligence archives.', 'defencepostind' ),
		),
		'archive_right'      => array(
			'label'      => __( 'Monthly Archives — Right Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'Monthly Archives (/2026/11/) Right Sticky Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky right vertical rail beside monthly intelligence archives.', 'defencepostind' ),
		),
		'page_left'          => array(
			'label'      => __( 'Static Pages (About, Contact, Policy, Terms) — Left Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'About, Contact Us, Privacy Policy & Terms Left Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky left vertical rail flanking About, Contact & legal pages.', 'defencepostind' ),
		),
		'page_right'         => array(
			'label'      => __( 'Static Pages (About, Contact, Policy, Terms) — Right Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( 'About, Contact Us, Privacy Policy & Terms Right Rail', 'defencepostind' ),
			'sidebar_id' => '',
			'default_ph' => 1,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky right vertical rail flanking About, Contact & legal pages.', 'defencepostind' ),
		),
		'quiz_left'          => array(
			'label'      => __( 'Quiz Arena — Left Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( '/quizzes/ Left Sticky Rail (Desktop)', 'defencepostind' ),
			'sidebar_id' => 'quiz-left-ad',
			'default_ph' => 0,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky vertical rail beside interactive defence quizzes.', 'defencepostind' ),
		),
		'quiz_right'         => array(
			'label'      => __( 'Quiz Arena — Right Skyscraper', 'defencepostind' ),
			'size'       => '220 × 600',
			'location'   => __( '/quizzes/ Right Sticky Rail (Desktop)', 'defencepostind' ),
			'sidebar_id' => 'quiz-right-ad',
			'default_ph' => 0,
			'layout'     => 'rail',
			'pitch'      => __( 'Sticky vertical rail beside live leaderboards & drills.', 'defencepostind' ),
		),
	);
}

/**
 * Fetch saved ad slot settings with clean defaults.
 *
 * @return array<string, mixed>
 */
function defencepostind_ads_get_settings() {
	$saved    = get_option( 'dpi_ads_settings_v1', array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$registry = defencepostind_ads_registry();

	$slots = array();
	foreach ( $registry as $key => $meta ) {
		$slot_saved    = ( isset( $saved['slots'][ $key ] ) && is_array( $saved['slots'][ $key ] ) ) ? $saved['slots'][ $key ] : array();
		$slots[ $key ] = array(
			'placeholder' => isset( $slot_saved['placeholder'] ) ? (int) (bool) $slot_saved['placeholder'] : (int) $meta['default_ph'],
			'code'        => isset( $slot_saved['code'] ) ? (string) $slot_saved['code'] : '',
		);
	}

	$cta_url = trim( (string) get_theme_mod( 'dpi_ad_cta_url', '' ) );
	if ( '' === $cta_url ) {
		$contact = get_page_by_path( 'contact' );
		$cta_url = $contact ? get_permalink( $contact ) : home_url( '/contact/' );
	}

	return array(
		'cta_url' => $cta_url,
		'slots'   => $slots,
	);
}

/**
 * Determine effective live status of a slot: 'widget' | 'code' | 'placeholder' | 'hidden'.
 *
 * @param string $slot_key Slot key from registry.
 * @return string
 */
function defencepostind_ads_slot_status( $slot_key ) {
	$registry = defencepostind_ads_registry();
	if ( ! isset( $registry[ $slot_key ] ) ) {
		return 'hidden';
	}
	$meta = $registry[ $slot_key ];
	$cfg  = defencepostind_ads_get_settings();
	$slot = $cfg['slots'][ $slot_key ];

	// Note: primary-sidebar holds general widgets too, so only treat dedicated ad sidebars as live ad widgets.
	if ( '' !== $meta['sidebar_id'] && 'primary-sidebar' !== $meta['sidebar_id'] && is_active_sidebar( $meta['sidebar_id'] ) ) {
		return 'widget';
	}
	if ( '' !== trim( $slot['code'] ) ) {
		return 'code';
	}
	if ( ! empty( $slot['placeholder'] ) ) {
		return 'placeholder';
	}
	return 'hidden';
}

/**
 * Render an ad slot (Priority: Dedicated WP Widget -> Custom Ad Code -> Optional Placeholder -> Nothing).
 *
 * @param string $slot_key Slot key from defencepostind_ads_registry().
 * @return string Rendered HTML (or empty string if disabled/hidden).
 */
function defencepostind_render_ad_slot( $slot_key ) {
	$registry = defencepostind_ads_registry();
	if ( ! isset( $registry[ $slot_key ] ) ) {
		return '';
	}
	$meta = $registry[ $slot_key ];
	$cfg  = defencepostind_ads_get_settings();
	$slot = $cfg['slots'][ $slot_key ];

	// 1. Dedicated WP Widget sidebar takes top priority when populated.
	if ( '' !== $meta['sidebar_id'] && 'primary-sidebar' !== $meta['sidebar_id'] && is_active_sidebar( $meta['sidebar_id'] ) ) {
		ob_start();
		dynamic_sidebar( $meta['sidebar_id'] );
		return ob_get_clean();
	}

	// 2. Custom AdSense / Sponsor HTML code saved in Dashboard -> Ads & Monetization.
	if ( '' !== trim( $slot['code'] ) ) {
		return '<div class="dpi-ad-slot-live dpi-ad-slot-' . esc_attr( $slot_key ) . '">' . $slot['code'] . '</div>';
	}

	// 3. Optional branded "Book Ad Slot" Placeholder (only when enabled!).
	if ( empty( $slot['placeholder'] ) ) {
		return '';
	}

	$cta_url = $cfg['cta_url'];

	// Header leaderboard layout (compact horizontal inside header card).
	if ( 'header_leaderboard' === $slot_key ) {
		ob_start();
		?>
		<div id="header-ad-placeholder" class="w-full rounded-lg border border-dashed border-gray-300 dark:border-neutral-700 bg-white/80 dark:bg-[#121824]/90 px-3 py-2.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5">
			<div class="flex items-center gap-3 min-w-0 flex-1">
				<div class="w-10 h-10 sm:w-11 sm:h-11 rounded-lg bg-slate-100 dark:bg-neutral-800/90 border border-gray-200 dark:border-neutral-700 flex items-center justify-center shrink-0">
					<?php echo defencepostind_icon( 'megaphone', 'w-5 h-5 text-orange-600 dark:text-orange-400' ); ?>
				</div>
				<div class="min-w-0 flex-1">
					<div class="flex items-center gap-2 flex-wrap">
						<span class="text-[9px] font-black uppercase tracking-widest px-1.5 py-0.5 rounded bg-neutral-200/80 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300"><?php esc_html_e( 'Advertisement', 'defencepostind' ); ?></span>
						<span class="hidden sm:inline text-[10px] font-mono text-neutral-400 dark:text-neutral-500">728 &times; 90 Leaderboard</span>
						<span class="sm:hidden text-[10px] font-mono text-neutral-400 dark:text-neutral-500">320 &times; 100 Banner</span>
					</div>
					<p class="text-xs sm:text-sm font-bold text-neutral-800 dark:text-neutral-100 leading-snug mt-0.5"><?php esc_html_e( 'Ad Placeholder — Header Leaderboard Banner', 'defencepostind' ); ?></p>
					<p class="text-[11px] text-neutral-500 dark:text-neutral-400 leading-snug"><?php echo esc_html( $meta['pitch'] ); ?></p>
				</div>
			</div>
			<a href="<?php echo esc_url( $cta_url ); ?>" class="shrink-0 self-end sm:self-center px-3 py-1.5 rounded-lg border border-orange-500/40 bg-orange-50 dark:bg-orange-950/40 hover:bg-orange-600 hover:text-white dark:hover:bg-orange-600 text-orange-700 dark:text-orange-300 font-bold text-[11px] transition-colors flex items-center gap-1.5">
				<span><?php esc_html_e( 'Book Ad Slot', 'defencepostind' ); ?></span>
				<?php echo defencepostind_icon( 'ext', 'w-3 h-3' ); ?>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}

	// Vertical Skyscraper Rail placeholder for Quiz Arena Left & Right 160x600 rails.
	if ( 'rail' === $meta['layout'] ) {
		ob_start();
		?>
		<div class="dpi-ad-ph dpi-ad-ph-rail" data-ad-slot="<?php echo esc_attr( $slot_key ); ?>">
			<div class="dpi-ad-ph-rail-row">
				<div class="dpi-ad-ph-rail-ico" aria-hidden="true">
					<?php echo defencepostind_icon( 'megaphone', 'w-5 h-5 text-orange-600 dark:text-orange-400' ); ?>
				</div>
				<div class="dpi-ad-ph-rail-body">
					<div class="dpi-ad-ph-rail-meta">
						<span class="dpi-ad-ph-tag"><?php esc_html_e( 'Advertisement', 'defencepostind' ); ?></span>
						<span class="dpi-ad-ph-size dpi-ad-size-desktop"><?php echo esc_html( $meta['size'] ); ?></span>
						<span class="dpi-ad-ph-size dpi-ad-size-mobile">320 &times; 100 Banner</span>
					</div>
					<strong class="dpi-ad-ph-title"><?php echo esc_html( $meta['label'] ); ?></strong>
					<p class="dpi-ad-ph-desc"><?php echo esc_html( $meta['pitch'] ); ?></p>
				</div>
			</div>
			<a href="<?php echo esc_url( $cta_url ); ?>" class="dpi-ad-ph-cta"><?php esc_html_e( 'Book Ad Slot', 'defencepostind' ); ?> &nearr;</a>
		</div>
		<?php
		return ob_get_clean();
	}

	// Sidebar 300x250 Rectangle placeholder.
	if ( 'rect' === $meta['layout'] ) {
		ob_start();
		?>
		<div class="dpi-ad-ph dpi-ad-ph-rect" data-ad-slot="<?php echo esc_attr( $slot_key ); ?>">
			<div class="dpi-ad-ph-top">
				<span class="dpi-ad-ph-tag"><?php esc_html_e( 'Advertisement', 'defencepostind' ); ?></span>
				<span class="dpi-ad-ph-size"><?php echo esc_html( $meta['size'] ); ?></span>
			</div>
			<strong class="dpi-ad-ph-title"><?php echo esc_html( $meta['label'] ); ?></strong>
			<p class="dpi-ad-ph-desc"><?php echo esc_html( $meta['pitch'] ); ?></p>
			<a href="<?php echo esc_url( $cta_url ); ?>" class="dpi-ad-ph-cta"><?php esc_html_e( 'Book Ad Slot', 'defencepostind' ); ?> &nearr;</a>
		</div>
		<?php
		return ob_get_clean();
	}

	// Horizontal Banner placeholder (In-Feed & Below-Article).
	ob_start();
	?>
	<div class="dpi-ad-ph dpi-ad-ph-banner" data-ad-slot="<?php echo esc_attr( $slot_key ); ?>">
		<div class="dpi-ad-ph-banner-info">
			<div class="dpi-ad-ph-top">
				<span class="dpi-ad-ph-tag"><?php esc_html_e( 'Advertisement', 'defencepostind' ); ?></span>
				<span class="dpi-ad-ph-size"><?php echo esc_html( $meta['size'] ); ?></span>
			</div>
			<strong class="dpi-ad-ph-title"><?php echo esc_html( $meta['label'] ); ?></strong>
			<p class="dpi-ad-ph-desc"><?php echo esc_html( $meta['pitch'] ); ?></p>
		</div>
		<a href="<?php echo esc_url( $cta_url ); ?>" class="dpi-ad-ph-cta"><?php esc_html_e( 'Book Ad Slot', 'defencepostind' ); ?> &nearr;</a>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Handle saving Unified Ads & Placeholders settings from WP Admin Dashboard.
 */
function defencepostind_handle_dashboard_ads_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_dashboard_ads_save' );

	$registry = defencepostind_ads_registry();
	$current  = defencepostind_ads_get_settings();
	$new_data = array( 'slots' => array() );

	// Quick action: Enable All or Disable All placeholders (site-wide + post-embedded dedicated slots).
	$bulk_op      = isset( $_POST['dpi_ads_bulk'] ) ? sanitize_key( wp_unslash( $_POST['dpi_ads_bulk'] ) ) : '';
	$inline_slots = function_exists( 'defencepostind_inline_ads_get_all' ) ? defencepostind_inline_ads_get_all() : array();
	if ( 'enable_all' === $bulk_op || 'disable_all' === $bulk_op ) {
		$flag = 'enable_all' === $bulk_op ? 1 : 0;
		foreach ( $registry as $key => $meta ) {
			$new_data['slots'][ $key ] = array(
				'placeholder' => $flag,
				'code'        => isset( $current['slots'][ $key ]['code'] ) ? $current['slots'][ $key ]['code'] : '',
			);
		}
		update_option( 'dpi_ads_settings_v1', $new_data, false );
		if ( ! empty( $inline_slots ) && defined( 'DPI_INLINE_ADS_OPTION' ) ) {
			foreach ( $inline_slots as $ik => $iv ) {
				$inline_slots[ $ik ]['placeholder'] = $flag;
			}
			update_option( DPI_INLINE_ADS_OPTION, $inline_slots, false );
		}
		do_action( 'litespeed_purge_all' );
		wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=ads_saved' ) );
		exit;
	}

	if ( isset( $_POST['dpi_ad_cta_url'] ) ) {
		set_theme_mod( 'dpi_ad_cta_url', esc_url_raw( wp_unslash( $_POST['dpi_ad_cta_url'] ) ) );
	}

	$can_raw_html = current_user_can( 'unfiltered_html' );
	foreach ( $registry as $key => $meta ) {
		$ph_on = ! empty( $_POST[ 'dpi_ad_ph_' . $key ] ) ? 1 : 0;
		$code  = '';
		if ( isset( $_POST[ 'dpi_ad_code_' . $key ] ) ) {
			$raw  = (string) wp_unslash( $_POST[ 'dpi_ad_code_' . $key ] );
			$code = $can_raw_html ? trim( $raw ) : trim( wp_kses_post( $raw ) );
		}
		$new_data['slots'][ $key ] = array(
			'placeholder' => $ph_on,
			'code'        => $code,
		);
	}

	update_option( 'dpi_ads_settings_v1', $new_data, false );

	// Save dedicated post-embedded inline ad slots discovered from authors' posts.
	if ( ! empty( $inline_slots ) && defined( 'DPI_INLINE_ADS_OPTION' ) ) {
		foreach ( $inline_slots as $ik => $iv ) {
			$inline_slots[ $ik ]['placeholder'] = ! empty( $_POST[ 'dpi_inline_ph_' . $ik ] ) ? 1 : 0;
			if ( isset( $_POST[ 'dpi_inline_code_' . $ik ] ) ) {
				$raw_in                       = (string) wp_unslash( $_POST[ 'dpi_inline_code_' . $ik ] );
				$inline_slots[ $ik ]['code']  = $can_raw_html ? trim( $raw_in ) : trim( wp_kses_post( $raw_in ) );
			}
		}
		update_option( DPI_INLINE_ADS_OPTION, $inline_slots, false );
	}
	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=ads_saved' ) );
	exit;
}
add_action( 'admin_post_dpi_dashboard_ads_save', 'defencepostind_handle_dashboard_ads_save' );

/**
 * Register optional Left & Right Sticky Ad Rail widget areas for Single Articles.
 */
function defencepostind_register_article_ad_rails() {
	register_sidebar(
		array(
			'name'          => __( 'Single Article — Left Ad Rail (160px)', 'defencepostind' ),
			'id'            => 'article-left-ad',
			'description'   => __( 'Optional sticky skyscraper ad slot on the left side of single article pages (desktop).', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="mb-4 %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<span class="screen-reader-text">',
			'after_title'   => '</span>',
		)
	);
	register_sidebar(
		array(
			'name'          => __( 'Single Article — Right Ad Rail (160px)', 'defencepostind' ),
			'id'            => 'article-right-ad',
			'description'   => __( 'Optional sticky skyscraper ad slot on the right side of single article pages (desktop).', 'defencepostind' ),
			'before_widget' => '<div id="%1$s" class="mb-4 %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<span class="screen-reader-text">',
			'after_title'   => '</span>',
		)
	);
}
add_action( 'widgets_init', 'defencepostind_register_article_ad_rails' );

/**
 * Helper to fetch Left & Right Sticky Ad Rail HTML for inner pages & Quiz Arena.
 *
 * @param string $left_slot  Left ad slot key.
 * @param string $right_slot Right ad slot key.
 * @return array{left:string,right:string,has_rails:bool}
 */
function defencepostind_get_rail_ads( $left_slot = 'article_left', $right_slot = 'article_right' ) {
	$left  = trim( defencepostind_render_ad_slot( $left_slot ) );
	$right = trim( defencepostind_render_ad_slot( $right_slot ) );
	return array(
		'left'      => $left,
		'right'     => $right,
		'has_rails' => ( '' !== $left || '' !== $right ),
	);
}
