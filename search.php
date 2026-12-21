<?php
/**
 * Search Results Template
 * Compact single-row search bar + result count pill + orange pill pagination.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wp_query;
$dpi_rails       = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
$dpi_found_total = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
$dpi_query_text  = trim( (string) get_search_query() );
?>

<main class="dpi-single-layout flex-1 w-full">
	<div class="dpi-single-grid<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">

		<?php if ( $dpi_rails['has_rails'] ) : ?>
			<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
				<?php echo $dpi_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>
		<?php endif; ?>

		<div class="dpi-single-center flex flex-col gap-3.5 sm:gap-4 min-w-0">
			<header class="dpi-search-bar-card bg-white dark:bg-[#0D131F] border border-gray-200 dark:border-neutral-800 shadow-xs">
				<div class="dpi-search-bar-top">
					<div class="dpi-desk-bar-left min-w-0">
						<span class="dpi-desk-bar-ico text-orange-600 dark:text-orange-400" aria-hidden="true">
							<?php echo defencepostind_icon( 'search', 'w-4 h-4' ); ?>
						</span>
						<h1 class="dpi-desk-bar-title text-neutral-950 dark:text-white tracking-tight">
							<?php
							if ( '' !== $dpi_query_text ) {
								/* translators: %s: search query */
								printf( esc_html__( 'Search: %s', 'defencepostind' ), '<span class="text-orange-600 dark:text-orange-400">' . esc_html( $dpi_query_text ) . '</span>' );
							} else {
								esc_html_e( 'Search Dispatches', 'defencepostind' );
							}
							?>
						</h1>
						<span class="dpi-archive-count-pill shrink-0">
							<?php
							/* translators: %d: number of results */
							echo esc_html( sprintf( _n( '%d result', '%d results', $dpi_found_total, 'defencepostind' ), $dpi_found_total ) );
							?>
						</span>
					</div>

					<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-search-inline-form">
						<input type="search" name="s" value="<?php echo esc_attr( $dpi_query_text ); ?>" placeholder="<?php esc_attr_e( 'Refine search...', 'defencepostind' ); ?>" class="dpi-search-inline-input">
						<button type="submit" class="dpi-search-inline-btn"><?php esc_html_e( 'Search', 'defencepostind' ); ?></button>
					</form>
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
					<nav aria-label="<?php esc_attr_e( 'Search pagination', 'defencepostind' ); ?>" class="flex items-center justify-center gap-1.5 pt-4 border-t border-gray-200/80 dark:border-neutral-800/80 flex-wrap">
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
				<div class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 p-8 sm:p-10 text-center">
					<p class="text-sm font-semibold text-neutral-700 dark:text-neutral-200 mb-2">
						<?php esc_html_e( 'No matching defense dispatches or pages were found.', 'defencepostind' ); ?>
					</p>
					<p class="text-xs text-neutral-500 dark:text-neutral-400 mb-5">
						<?php esc_html_e( 'Try searching for a weapon system (e.g. AMCA, Zorawar, BrahMos, P75I) or browse a Defence Desk below.', 'defencepostind' ); ?>
					</p>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold">
						&larr; <?php esc_html_e( 'Return to All Dispatches', 'defencepostind' ); ?>
					</a>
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
