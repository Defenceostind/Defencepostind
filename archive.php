<?php
/**
 * Focused Category, Tag, Date (Monthly) & Author Archive Template
 * Features distraction-free header (matching Quiz Arena) + Month, Category, Sort & Keyword Filters
 * + Centered 1020px feed flanked by 220x600 Sticky Ad Rails.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb, $wp_locale, $wp_query;

$dpi_uri   = get_template_directory_uri();
$dpi_rails = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );

// Query all published post months (newest first) for the Archive Month dropdown.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$dpi_month_rows = $wpdb->get_results(
	"SELECT YEAR(post_date) AS yr, MONTH(post_date) AS mo, COUNT(ID) AS cnt
	 FROM {$wpdb->posts}
	 WHERE post_type = 'post' AND post_status = 'publish'
	 GROUP BY YEAR(post_date), MONTH(post_date)
	 ORDER BY yr DESC, mo DESC"
);

// Query active categories (with published posts) for the Category dropdown.
$dpi_archive_cats = get_categories(
	array(
		'taxonomy'   => 'category',
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);

// Active filter state.
$dpi_active_year  = is_date() ? (int) get_query_var( 'year' ) : 0;
$dpi_active_month = is_month() ? (int) get_query_var( 'monthnum' ) : 0;

$dpi_active_cat = '';
if ( isset( $_GET['dpi_cat'] ) && '' !== trim( (string) $_GET['dpi_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$dpi_active_cat = sanitize_title( wp_unslash( $_GET['dpi_cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
} elseif ( is_category() ) {
	$cur_cat_obj = get_queried_object();
	if ( $cur_cat_obj && ! empty( $cur_cat_obj->slug ) ) {
		$dpi_active_cat = (string) $cur_cat_obj->slug;
	}
}

$dpi_active_sort = 'newest';
if ( isset( $_GET['dpi_sort'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$raw_sort = sanitize_key( wp_unslash( $_GET['dpi_sort'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $raw_sort, array( 'newest', 'oldest', 'views' ), true ) ) {
		$dpi_active_sort = $raw_sort;
	}
}

$dpi_active_q = isset( $_GET['dpi_q'] ) ? sanitize_text_field( wp_unslash( $_GET['dpi_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Determine current clean base URL (without /page/N/ and without filter query args).
if ( is_month() && $dpi_active_year && $dpi_active_month ) {
	$dpi_base_archive_url = get_month_link( $dpi_active_year, $dpi_active_month );
} elseif ( is_year() && $dpi_active_year ) {
	$dpi_base_archive_url = get_year_link( $dpi_active_year );
} elseif ( is_category() ) {
	$dpi_base_archive_url = get_category_link( get_queried_object_id() );
} elseif ( is_tag() ) {
	$dpi_base_archive_url = get_tag_link( get_queried_object_id() );
} elseif ( is_author() ) {
	$dpi_base_archive_url = get_author_posts_url( get_queried_object_id() );
} else {
	$dpi_base_archive_url = home_url( '/' );
}

// Helper to build filter URLs while cleanly combining Month, Category, Sort & Keyword.
$dpi_build_filter_url = function ( $base_url, $cat_slug, $sort_val, $kw_val ) {
	$args = array();
	if ( '' !== $cat_slug ) {
		$args['dpi_cat'] = $cat_slug;
	}
	if ( '' !== $sort_val && 'newest' !== $sort_val ) {
		$args['dpi_sort'] = $sort_val;
	}
	if ( '' !== $kw_val ) {
		$args['dpi_q'] = $kw_val;
	}
	return ! empty( $args ) ? add_query_arg( $args, $base_url ) : $base_url;
};

// Labels for selected dropdowns.
$dpi_selected_month_label = __( 'Select Month', 'defencepostind' );
if ( is_month() && $dpi_active_year && $dpi_active_month && ! empty( $dpi_month_rows ) ) {
	foreach ( $dpi_month_rows as $mrow ) {
		if ( (int) $mrow->yr === $dpi_active_year && (int) $mrow->mo === $dpi_active_month ) {
			$sel_name                 = $wp_locale ? $wp_locale->get_month( zeroise( (int) $mrow->mo, 2 ) ) : gmdate( 'F', mktime( 0, 0, 0, (int) $mrow->mo, 1, (int) $mrow->yr ) );
			$dpi_selected_month_label = sprintf( '%s %d (%d)', $sel_name, (int) $mrow->yr, (int) $mrow->cnt );
			break;
		}
	}
}

$dpi_selected_cat_label = __( 'All Categories', 'defencepostind' );
if ( '' !== $dpi_active_cat && ! empty( $dpi_archive_cats ) ) {
	foreach ( $dpi_archive_cats as $c_obj ) {
		if ( $c_obj->slug === $dpi_active_cat ) {
			$dpi_selected_cat_label = sprintf( '%s (%d)', $c_obj->name, (int) $c_obj->count );
			break;
		}
	}
}

$dpi_sort_options = array(
	'newest' => __( 'Newest First', 'defencepostind' ),
	'oldest' => __( 'Oldest First', 'defencepostind' ),
	'views'  => __( 'Most Viewed', 'defencepostind' ),
);
$dpi_selected_sort_label = isset( $dpi_sort_options[ $dpi_active_sort ] ) ? $dpi_sort_options[ $dpi_active_sort ] : $dpi_sort_options['newest'];

$dpi_has_active_filters = ( '' !== $dpi_active_q || 'newest' !== $dpi_active_sort || ( '' !== $dpi_active_cat && ! is_category() ) );
$dpi_found_total        = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
$dpi_current_url        = $dpi_build_filter_url( $dpi_base_archive_url, is_category() ? '' : $dpi_active_cat, $dpi_active_sort, $dpi_active_q );

// Latest month URL for reset if browsing from a category archive and picking "All Categories".
$dpi_all_cats_base = $dpi_base_archive_url;
if ( is_category() && ! empty( $dpi_month_rows[0] ) ) {
	$dpi_all_cats_base = get_month_link( (int) $dpi_month_rows[0]->yr, (int) $dpi_month_rows[0]->mo );
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $dpi_uri . '/assets/images/icons/favicon.svg' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-[#F3F4F6] text-[#111827] dark:bg-[#0B0F17] dark:text-neutral-100 antialiased selection:bg-orange-600 selection:text-white transition-colors duration-200' ); ?>>
<?php wp_body_open(); ?>

<div class="min-h-screen w-full max-w-full overflow-x-clip flex flex-col bg-[#F3F4F6] dark:bg-[#0B0F17] text-[#111827] dark:text-neutral-100 transition-colors duration-200">

	<!-- Focused Distraction-Free Archive Header (matching Defence Quiz Arena Header) -->
	<header id="defencepost-primary-navbar" class="dpi-focus-header w-full sticky top-0 z-40 bg-white/95 dark:bg-[#0A0E17]/95 backdrop-blur-md border-b border-gray-200 dark:border-neutral-800 shadow-xs transition-colors duration-200">
		<div class="dpi-focus-header-inner">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-focus-header-brand" aria-label="<?php esc_attr_e( 'DefencePostInd Home', 'defencepostind' ); ?>">
				<?php if ( has_custom_logo() ) : ?>
					<div class="dpi-focus-custom-logo"><?php the_custom_logo(); ?></div>
				<?php else : ?>
					<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-full.svg' ); ?>" alt="DEFENCEPOSTIND" width="180" height="44" class="dpi-focus-header-logo">
				<?php endif; ?>
			</a>

			<div class="dpi-focus-header-actions">
				<!-- List / Grid View Switcher -->
				<div class="flex items-center bg-gray-100 dark:bg-[#121824] rounded-lg p-0.5 border border-gray-200 dark:border-neutral-800 shrink-0">
					<button type="button" data-view-btn="list" aria-pressed="true" aria-label="<?php esc_attr_e( 'List View', 'defencepostind' ); ?>" class="dpi-view-btn flex items-center gap-1 px-1.5 py-1 sm:px-2 rounded-md text-xs font-bold transition-all cursor-pointer bg-orange-600 text-white">
						<?php echo defencepostind_icon( 'list', 'w-3.5 h-3.5' ); ?>
						<span class="hidden md:inline text-xs"><?php esc_html_e( 'List', 'defencepostind' ); ?></span>
					</button>
					<button type="button" data-view-btn="grid" aria-pressed="false" aria-label="<?php esc_attr_e( 'Grid View', 'defencepostind' ); ?>" class="dpi-view-btn flex items-center gap-1 px-1.5 py-1 sm:px-2 rounded-md text-xs font-bold transition-all cursor-pointer text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white">
						<?php echo defencepostind_icon( 'grid', 'w-3.5 h-3.5' ); ?>
						<span class="hidden md:inline text-xs"><?php esc_html_e( 'Grid', 'defencepostind' ); ?></span>
					</button>
				</div>

				<?php if ( is_user_logged_in() ) : ?>
					<?php
					$dpi_au      = wp_get_current_user();
					$dpi_a_name  = trim( (string) $dpi_au->display_name ) ?: trim( (string) $dpi_au->user_login );
					$dpi_a_first = explode( ' ', $dpi_a_name )[0];
					?>
					<div class="dpi-focus-user-chip" title="<?php echo esc_attr( $dpi_a_name ); ?>">
						<?php echo get_avatar( $dpi_au->ID, 24, '', '', array( 'class' => 'dpi-focus-user-av' ) ); ?>
						<span class="dpi-focus-user-name"><?php echo esc_html( $dpi_a_first ); ?></span>
						<a href="<?php echo esc_url( wp_logout_url( $dpi_current_url ) ); ?>" class="dpi-focus-user-out" title="<?php esc_attr_e( 'Sign out', 'defencepostind' ); ?>">&times;</a>
					</div>
				<?php elseif ( function_exists( 'defencepostind_render_google_btn' ) && defencepostind_google_auth_is_ready() ) : ?>
					<?php echo defencepostind_render_google_btn( __( 'Sign in', 'defencepostind' ), $dpi_current_url, 'dpi-google-btn-compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>

				<button type="button" id="dpi-theme-toggle" title="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Toggle theme', 'defencepostind' ); ?>" class="dpi-focus-theme-btn">
					<span class="dpi-focus-icon-sun"><?php echo defencepostind_icon( 'sun', 'w-4 h-4' ); ?></span>
					<span class="dpi-focus-icon-moon"><?php echo defencepostind_icon( 'moon', 'w-4 h-4' ); ?></span>
				</button>

				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-focus-home-btn">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="dpi-focus-home-arrow"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
					<span><?php esc_html_e( 'Back to Home', 'defencepostind' ); ?></span>
				</a>
			</div>
		</div>
	</header>

	<main class="dpi-single-layout flex-1 w-full">
		<div class="dpi-single-grid<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">

			<?php if ( $dpi_rails['has_rails'] ) : ?>
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

			<div class="dpi-single-center flex flex-col gap-5 min-w-0">
				<header class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-xs p-5 sm:p-6">
					<div class="dpi-archive-top-meta">
						<div class="min-w-0">
							<span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-orange-600 dark:text-orange-400 mb-1">
								<?php echo defencepostind_icon( 'archive', 'w-3.5 h-3.5' ); ?>
								<span><?php esc_html_e( 'Strategic Desk Archive', 'defencepostind' ); ?></span>
							</span>
							<div class="flex items-center flex-wrap gap-2.5">
								<h1 class="text-xl sm:text-2xl font-serif font-extrabold text-neutral-950 dark:text-white tracking-tight">
									<?php
									if ( is_month() && $dpi_active_year && $dpi_active_month ) {
										$dpi_cur_m_name = $wp_locale ? $wp_locale->get_month( zeroise( $dpi_active_month, 2 ) ) : gmdate( 'F', mktime( 0, 0, 0, $dpi_active_month, 1, $dpi_active_year ) );
										/* translators: %s: Month and Year */
										printf( esc_html__( '%s — Monthly Archive', 'defencepostind' ), esc_html( $dpi_cur_m_name . ' ' . $dpi_active_year ) );
									} elseif ( is_year() && $dpi_active_year ) {
										/* translators: %d: Year */
										printf( esc_html__( '%d — Monthly Archives', 'defencepostind' ), (int) $dpi_active_year );
									} else {
										the_archive_title();
									}
									?>
								</h1>
								<span class="dpi-archive-count-pill">
									<?php
									/* translators: %d: number of matching dispatches */
									echo esc_html( sprintf( _n( '%d dispatch', '%d dispatches', $dpi_found_total, 'defencepostind' ), $dpi_found_total ) );
									?>
								</span>
							</div>
							<?php if ( get_the_archive_description() ) : ?>
								<div class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mt-1.5 leading-relaxed">
									<?php the_archive_description(); ?>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( $dpi_has_active_filters ) : ?>
							<a href="<?php echo esc_url( $dpi_base_archive_url ); ?>" class="dpi-archive-reset-btn">
								&times; <?php esc_html_e( 'Reset Filters', 'defencepostind' ); ?>
							</a>
						<?php endif; ?>
					</div>

					<!-- Archive Filter Controls Bar: Month + Category + Sort + Keyword Search -->
					<div class="dpi-archive-filters-bar">

						<!-- Filter 1: Archive Month Dropdown -->
						<?php if ( ! empty( $dpi_month_rows ) ) : ?>
							<div class="dpi-archive-filter-col">
								<span class="dpi-archive-filter-label">
									<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
									<span><?php esc_html_e( 'Month', 'defencepostind' ); ?></span>
								</span>
								<details id="dpi-archive-month-dd" class="dpi-archive-dd">
									<summary class="dpi-archive-dd-btn" aria-label="<?php esc_attr_e( 'Select Month', 'defencepostind' ); ?>">
										<span class="dpi-archive-dd-label"><?php echo esc_html( $dpi_selected_month_label ); ?></span>
										<svg class="dpi-archive-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
									</summary>
									<div class="dpi-archive-dd-menu" role="listbox" aria-label="<?php esc_attr_e( 'Monthly Archives', 'defencepostind' ); ?>">
										<?php foreach ( $dpi_month_rows as $mrow ) : ?>
											<?php
											$m_yr     = (int) $mrow->yr;
											$m_mo     = (int) $mrow->mo;
											$m_cnt    = (int) $mrow->cnt;
											$m_name   = $wp_locale ? $wp_locale->get_month( zeroise( $m_mo, 2 ) ) : gmdate( 'F', mktime( 0, 0, 0, $m_mo, 1, $m_yr ) );
											$m_active = ( is_month() && $dpi_active_year === $m_yr && $dpi_active_month === $m_mo );
											$m_url    = $dpi_build_filter_url( get_month_link( $m_yr, $m_mo ), $dpi_active_cat, $dpi_active_sort, $dpi_active_q );
											?>
											<a href="<?php echo esc_url( $m_url ); ?>" role="option" aria-selected="<?php echo $m_active ? 'true' : 'false'; ?>" class="dpi-archive-dd-item<?php echo $m_active ? ' is-active' : ''; ?>">
												<span><?php echo esc_html( $m_name . ' ' . $m_yr ); ?></span>
												<span class="dpi-archive-dd-cnt">(<?php echo (int) $m_cnt; ?>)</span>
											</a>
										<?php endforeach; ?>
									</div>
								</details>
							</div>
						<?php endif; ?>

						<!-- Filter 2: Category / Desk Dropdown -->
						<?php if ( ! empty( $dpi_archive_cats ) ) : ?>
							<div class="dpi-archive-filter-col">
								<span class="dpi-archive-filter-label">
									<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
									<span><?php esc_html_e( 'Category', 'defencepostind' ); ?></span>
								</span>
								<details id="dpi-archive-cat-dd" class="dpi-archive-dd">
									<summary class="dpi-archive-dd-btn" aria-label="<?php esc_attr_e( 'Filter by Category', 'defencepostind' ); ?>">
										<span class="dpi-archive-dd-label"><?php echo esc_html( $dpi_selected_cat_label ); ?></span>
										<svg class="dpi-archive-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
									</summary>
									<div class="dpi-archive-dd-menu" role="listbox" aria-label="<?php esc_attr_e( 'Categories', 'defencepostind' ); ?>">
										<?php $all_cat_url = $dpi_build_filter_url( $dpi_all_cats_base, '', $dpi_active_sort, $dpi_active_q ); ?>
										<a href="<?php echo esc_url( $all_cat_url ); ?>" role="option" aria-selected="<?php echo '' === $dpi_active_cat ? 'true' : 'false'; ?>" class="dpi-archive-dd-item<?php echo '' === $dpi_active_cat ? ' is-active' : ''; ?>">
											<span><?php esc_html_e( 'All Categories', 'defencepostind' ); ?></span>
										</a>
										<?php foreach ( $dpi_archive_cats as $c_obj ) : ?>
											<?php
											$c_active = ( $dpi_active_cat === $c_obj->slug );
											$c_url    = is_category()
												? $dpi_build_filter_url( get_category_link( $c_obj->term_id ), '', $dpi_active_sort, $dpi_active_q )
												: $dpi_build_filter_url( $dpi_base_archive_url, $c_obj->slug, $dpi_active_sort, $dpi_active_q );
											?>
											<a href="<?php echo esc_url( $c_url ); ?>" role="option" aria-selected="<?php echo $c_active ? 'true' : 'false'; ?>" class="dpi-archive-dd-item<?php echo $c_active ? ' is-active' : ''; ?>">
												<span><?php echo esc_html( $c_obj->name ); ?></span>
												<span class="dpi-archive-dd-cnt">(<?php echo (int) $c_obj->count; ?>)</span>
											</a>
										<?php endforeach; ?>
									</div>
								</details>
							</div>
						<?php endif; ?>

						<!-- Filter 3: Sort By Dropdown -->
						<div class="dpi-archive-filter-col dpi-archive-filter-col-sm">
							<span class="dpi-archive-filter-label">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="14" y2="12"/><line x1="4" y1="18" x2="9" y2="18"/></svg>
								<span><?php esc_html_e( 'Sort By', 'defencepostind' ); ?></span>
							</span>
							<details id="dpi-archive-sort-dd" class="dpi-archive-dd">
								<summary class="dpi-archive-dd-btn" aria-label="<?php esc_attr_e( 'Sort Dispatches', 'defencepostind' ); ?>">
									<span class="dpi-archive-dd-label"><?php echo esc_html( $dpi_selected_sort_label ); ?></span>
									<svg class="dpi-archive-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
								</summary>
								<div class="dpi-archive-dd-menu" role="listbox" aria-label="<?php esc_attr_e( 'Sort Order', 'defencepostind' ); ?>">
									<?php foreach ( $dpi_sort_options as $s_key => $s_lbl ) : ?>
										<?php
										$s_active = ( $dpi_active_sort === $s_key );
										$s_url    = $dpi_build_filter_url( $dpi_base_archive_url, is_category() ? '' : $dpi_active_cat, $s_key, $dpi_active_q );
										?>
										<a href="<?php echo esc_url( $s_url ); ?>" role="option" aria-selected="<?php echo $s_active ? 'true' : 'false'; ?>" class="dpi-archive-dd-item<?php echo $s_active ? ' is-active' : ''; ?>">
											<span><?php echo esc_html( $s_lbl ); ?></span>
										</a>
									<?php endforeach; ?>
								</div>
							</details>
						</div>

						<!-- Filter 4: Keyword Search Within Archive -->
						<div class="dpi-archive-filter-col dpi-archive-filter-col-search">
							<label for="dpi-archive-search-input" class="dpi-archive-filter-label">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
								<span><?php esc_html_e( 'Search Archive', 'defencepostind' ); ?></span>
							</label>
							<form method="get" action="<?php echo esc_url( $dpi_base_archive_url ); ?>" class="dpi-archive-search-form">
								<?php if ( '' !== $dpi_active_cat && ! is_category() ) : ?>
									<input type="hidden" name="dpi_cat" value="<?php echo esc_attr( $dpi_active_cat ); ?>">
								<?php endif; ?>
								<?php if ( 'newest' !== $dpi_active_sort ) : ?>
									<input type="hidden" name="dpi_sort" value="<?php echo esc_attr( $dpi_active_sort ); ?>">
								<?php endif; ?>
								<input
									id="dpi-archive-search-input"
									type="search"
									name="dpi_q"
									value="<?php echo esc_attr( $dpi_active_q ); ?>"
									placeholder="<?php esc_attr_e( 'Filter by keyword...', 'defencepostind' ); ?>"
									class="dpi-archive-search-input"
								>
								<button type="submit" class="dpi-archive-search-btn" aria-label="<?php esc_attr_e( 'Apply keyword filter', 'defencepostind' ); ?>">
									<?php echo defencepostind_icon( 'search', 'w-3.5 h-3.5' ); ?>
								</button>
							</form>
						</div>

					</div>
				</header>

				<?php if ( have_posts() ) : ?>
					<div id="dpi-feed-container" data-view="list" class="flex flex-col gap-3 sm:gap-4">
						<?php
						while ( have_posts() ) :
							the_post();
							get_template_part( 'template-parts/post-card' );
						endwhile;
						?>
					</div>

					<?php
					$pagination = paginate_links(
						array(
							'type'      => 'array',
							'prev_text' => '&larr; ' . __( 'Prev', 'defencepostind' ),
							'next_text' => __( 'Next', 'defencepostind' ) . ' &rarr;',
						)
					);
					if ( ! empty( $pagination ) ) :
						?>
						<nav aria-label="<?php esc_attr_e( 'Archive pagination', 'defencepostind' ); ?>" class="flex items-center justify-center gap-1.5 pt-4 border-t border-gray-200/80 dark:border-neutral-800/80 flex-wrap">
							<?php
							foreach ( $pagination as $link ) :
								$is_current = false !== strpos( $link, 'current' );
								$styled     = str_replace(
									'page-numbers',
									'page-numbers min-w-[36px] h-9 px-3 rounded-xl text-xs font-bold inline-flex items-center justify-center transition-all ' . ( $is_current ? 'bg-orange-600 text-white shadow-xs' : 'bg-white dark:bg-[#0D131F] text-neutral-700 dark:text-neutral-300 hover:bg-orange-50 dark:hover:bg-neutral-800 hover:text-orange-600 border border-gray-200 dark:border-neutral-800' ),
									$link
								);
								echo wp_kses_post( $styled );
							endforeach;
							?>
						</nav>
					<?php endif; ?>
				<?php else : ?>
					<div class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 p-10 text-center">
						<p class="text-sm text-neutral-500 dark:text-neutral-400">
							<?php
							echo $dpi_has_active_filters
								? esc_html__( 'No dispatches match your current archive filters.', 'defencepostind' )
								: esc_html__( 'No dispatches found in this archive yet.', 'defencepostind' );
							?>
						</p>
						<div class="mt-4 flex items-center justify-center gap-2 flex-wrap">
							<?php if ( $dpi_has_active_filters ) : ?>
								<a href="<?php echo esc_url( $dpi_base_archive_url ); ?>" class="inline-block px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold"><?php esc_html_e( 'Clear Filters', 'defencepostind' ); ?></a>
							<?php endif; ?>
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-block px-4 py-2 rounded-xl bg-gray-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 text-xs font-bold"><?php esc_html_e( 'Return to All Dispatches', 'defencepostind' ); ?></a>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $dpi_rails['has_rails'] ) : ?>
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Right Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_rails['right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

		</div>
	</main>

<?php
get_footer();
