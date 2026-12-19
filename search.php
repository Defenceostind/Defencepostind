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

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-2 flex-1 w-full">
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

		<div class="lg:col-span-8 flex flex-col gap-5 min-w-0">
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

		<div class="lg:col-span-4">
			<div class="sticky top-20">
				<?php get_sidebar(); ?>
			</div>
		</div>

	</div>
</main>

<?php
get_footer();
