<?php
/**
 * Search Results Template
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<?php
$dpi_rails = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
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
				<h1 class="text-xl sm:text-2xl font-serif font-extrabold text-neutral-950 dark:text-white mb-3">
					<?php
					/* translators: %s: search query */
					printf( esc_html__( 'Search Results for: %s', 'defencepostind' ), '<span class="text-orange-600">' . esc_html( get_search_query() ) . '</span>' );
					?>
				</h1>
				<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
					<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Refine your search...', 'defencepostind' ); ?>" class="flex-1 px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 text-xs sm:text-sm text-neutral-900 dark:text-white focus:outline-none focus:border-orange-500">
					<button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer"><?php esc_html_e( 'Search', 'defencepostind' ); ?></button>
				</form>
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
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<div class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 p-10 text-center">
					<p class="text-sm text-neutral-500 dark:text-neutral-400"><?php esc_html_e( 'No matching defense dispatches or pages were found.', 'defencepostind' ); ?></p>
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
