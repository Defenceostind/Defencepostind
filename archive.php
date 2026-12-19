<?php
/**
 * Category, Tag, Date (Monthly) & Author Archive Template
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wpdb, $wp_locale;

$dpi_rails = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );

// Query all published post months (newest first) for the Browse-by-Month filter bar.
$dpi_month_rows = $wpdb->get_results(
	"SELECT YEAR(post_date) AS yr, MONTH(post_date) AS mo, COUNT(ID) AS cnt
	 FROM {$wpdb->posts}
	 WHERE post_type = 'post' AND post_status = 'publish'
	 GROUP BY YEAR(post_date), MONTH(post_date)
	 ORDER BY yr DESC, mo DESC"
);

$dpi_active_year  = is_date() ? (int) get_query_var( 'year' ) : 0;
$dpi_active_month = is_month() ? (int) get_query_var( 'monthnum' ) : 0;
?>
<main class="dpi-single-layout flex-1 w-full">
	<div class="dpi-single-grid<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">

		<?php if ( $dpi_rails['has_rails'] ) : ?>
			<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
				<?php echo $dpi_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>
		<?php endif; ?>

		<div class="dpi-single-center flex flex-col gap-5 min-w-0">
			<header class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-xs p-5 sm:p-6">
				<div class="dpi-archive-header-row">
					<div class="min-w-0">
						<span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-orange-600 dark:text-orange-400 mb-1">
							<?php echo defencepostind_icon( 'archive', 'w-3.5 h-3.5' ); ?>
							<span><?php esc_html_e( 'Strategic Desk Archive', 'defencepostind' ); ?></span>
						</span>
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
						<?php if ( get_the_archive_description() ) : ?>
							<div class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mt-2 leading-relaxed">
								<?php the_archive_description(); ?>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( ! empty( $dpi_month_rows ) ) : ?>
						<?php
						$dpi_selected_month_label = __( 'Select Month', 'defencepostind' );
						if ( is_month() && $dpi_active_year && $dpi_active_month ) {
							foreach ( $dpi_month_rows as $mrow ) {
								if ( (int) $mrow->yr === $dpi_active_year && (int) $mrow->mo === $dpi_active_month ) {
									$sel_name                 = $wp_locale ? $wp_locale->get_month( zeroise( (int) $mrow->mo, 2 ) ) : gmdate( 'F', mktime( 0, 0, 0, (int) $mrow->mo, 1, (int) $mrow->yr ) );
									$dpi_selected_month_label = sprintf( '%s %d (%d)', $sel_name, (int) $mrow->yr, (int) $mrow->cnt );
									break;
								}
							}
						}
						?>
						<div class="dpi-archive-filter-wrap">
							<span class="dpi-archive-filter-label">
								<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
								<span><?php esc_html_e( 'Archive Month', 'defencepostind' ); ?></span>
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
										?>
										<a href="<?php echo esc_url( get_month_link( $m_yr, $m_mo ) ); ?>" role="option" aria-selected="<?php echo $m_active ? 'true' : 'false'; ?>" class="dpi-archive-dd-item<?php echo $m_active ? ' is-active' : ''; ?>">
											<span><?php echo esc_html( $m_name . ' ' . $m_yr ); ?></span>
											<span class="dpi-archive-dd-cnt">(<?php echo (int) $m_cnt; ?>)</span>
										</a>
									<?php endforeach; ?>
								</div>
							</details>
						</div>
					<?php endif; ?>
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
					<p class="text-sm text-neutral-500 dark:text-neutral-400"><?php esc_html_e( 'No dispatches found in this archive yet.', 'defencepostind' ); ?></p>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-block mt-4 px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold"><?php esc_html_e( 'Return to All Dispatches', 'defencepostind' ); ?></a>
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
