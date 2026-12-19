<?php
/**
 * 404 Not Found Template
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex-1 w-full text-center">
	<div class="bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 p-8 sm:p-12 shadow-sm">
		<span class="inline-block px-3 py-1 rounded-md bg-orange-100 dark:bg-orange-950/60 text-orange-600 dark:text-orange-400 font-mono text-xs font-bold mb-4">ERROR 404</span>
		<h1 class="text-2xl sm:text-3xl font-serif font-extrabold text-neutral-950 dark:text-white mb-3">
			<?php esc_html_e( 'Dossier Not Found', 'defencepostind' ); ?>
		</h1>
		<p class="text-sm text-neutral-600 dark:text-neutral-400 mb-6">
			<?php esc_html_e( 'The requested intelligence brief or page could not be located. Try searching below or return to the main portal.', 'defencepostind' ); ?>
		</p>
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2 max-w-md mx-auto mb-6">
			<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search DefencePostInd...', 'defencepostind' ); ?>" class="flex-1 px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 text-xs sm:text-sm text-neutral-900 dark:text-white focus:outline-none focus:border-orange-500">
			<button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer"><?php esc_html_e( 'Search', 'defencepostind' ); ?></button>
		</form>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-neutral-900 dark:bg-orange-600 text-white text-xs font-bold">
			&larr; <?php esc_html_e( 'Return to Home Portal', 'defencepostind' ); ?>
		</a>
	</div>
</main>

<?php
get_footer();
