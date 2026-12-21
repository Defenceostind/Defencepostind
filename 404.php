<?php
/**
 * 404 Not Found Template
 * Clean error card + Quick Defence Desk shortcuts + Latest 3 Dispatches so readers stay engaged.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$dpi_rails  = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
$dpi_desks  = function_exists( 'defencepostind_default_desks' ) ? defencepostind_default_desks() : array();
$dpi_latest = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
	)
);
?>

<main class="dpi-single-layout flex-1 w-full">
	<div class="dpi-single-grid<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">

		<?php if ( $dpi_rails['has_rails'] ) : ?>
			<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
				<?php echo $dpi_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>
		<?php endif; ?>

		<div class="dpi-single-center flex flex-col gap-5 min-w-0">
			<div class="bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 p-7 sm:p-10 shadow-sm text-center">
				<span class="inline-block px-3 py-1 rounded-md bg-orange-100 dark:bg-orange-950/60 text-orange-600 dark:text-orange-400 font-mono text-xs font-bold mb-3">ERROR 404</span>
				<h1 class="text-2xl sm:text-3xl font-serif font-extrabold text-neutral-950 dark:text-white mb-2.5">
					<?php esc_html_e( 'Dossier Not Found', 'defencepostind' ); ?>
				</h1>
				<p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mb-5 max-w-lg mx-auto">
					<?php esc_html_e( 'The requested intelligence brief or page could not be located. Search the archive below or jump straight into a Defence Desk.', 'defencepostind' ); ?>
				</p>

				<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2 max-w-md mx-auto mb-5">
					<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search DefencePostInd...', 'defencepostind' ); ?>" class="flex-1 px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 text-xs sm:text-sm text-neutral-900 dark:text-white focus:outline-none focus:border-orange-500">
					<button type="submit" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer"><?php esc_html_e( 'Search', 'defencepostind' ); ?></button>
				</form>

				<?php if ( ! empty( $dpi_desks ) ) : ?>
					<div class="dpi-404-desks">
						<?php
						foreach ( $dpi_desks as $slug => $meta ) :
							$term = get_category_by_slug( $slug );
							$href = $term ? get_category_link( $term->term_id ) : home_url( '/category/' . $slug . '/' );
							?>
							<a href="<?php echo esc_url( $href ); ?>" class="dpi-404-desk-pill">
								<?php echo defencepostind_icon( isset( $meta['icon'] ) ? $meta['icon'] : 'shield', 'w-3.5 h-3.5 ' . ( isset( $meta['color'] ) ? $meta['color'] : '' ) ); ?>
								<span><?php echo esc_html( $meta['short'] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="mt-5">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-neutral-900 dark:bg-orange-600 hover:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-bold transition-colors">
						&larr; <?php esc_html_e( 'Return to Home Portal', 'defencepostind' ); ?>
					</a>
				</div>
			</div>

			<?php if ( ! empty( $dpi_latest ) ) : ?>
				<section class="bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 p-5 sm:p-6 shadow-xs">
					<h2 class="font-serif font-bold text-base sm:text-lg text-neutral-950 dark:text-white mb-4 flex items-center gap-2">
						<?php echo defencepostind_icon( 'radar', 'w-4 h-4 text-orange-600' ); ?>
						<span><?php esc_html_e( 'Latest Intelligence Dispatches', 'defencepostind' ); ?></span>
					</h2>
					<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
						<?php foreach ( $dpi_latest as $lpost ) : ?>
							<a href="<?php echo esc_url( get_permalink( $lpost->ID ) ); ?>" class="bg-gray-50 dark:bg-[#0D131F] rounded-xl overflow-hidden border border-gray-200 dark:border-neutral-800 group flex flex-col justify-between">
								<div class="h-32 overflow-hidden bg-neutral-900">
									<img src="<?php echo esc_url( defencepostind_post_image_url( $lpost->ID, 'medium' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $lpost->ID ) ); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
								</div>
								<div class="p-3 flex-1 flex flex-col justify-between">
									<h3 class="font-serif font-bold text-xs text-neutral-900 dark:text-white group-hover:text-orange-600 dark:group-hover:text-orange-400 line-clamp-2 leading-snug">
										<?php echo esc_html( get_the_title( $lpost->ID ) ); ?>
									</h3>
									<span class="text-[11px] text-neutral-400 mt-2 block"><?php echo esc_html( defencepostind_read_time( $lpost->ID ) ); ?></span>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</section>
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
