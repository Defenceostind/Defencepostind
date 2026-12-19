<?php
/**
 * Category, Tag, Date & Author Archive Template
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
				<span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-orange-600 dark:text-orange-400 mb-1">
					<?php echo defencepostind_icon( 'archive', 'w-3.5 h-3.5' ); ?>
					<span><?php esc_html_e( 'Strategic Desk Archive', 'defencepostind' ); ?></span>
				</span>
				<h1 class="text-xl sm:text-2xl font-serif font-extrabold text-neutral-950 dark:text-white tracking-tight">
					<?php the_archive_title(); ?>
				</h1>
				<?php if ( get_the_archive_description() ) : ?>
					<div class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mt-2 leading-relaxed">
						<?php the_archive_description(); ?>
					</div>
				<?php endif; ?>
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
