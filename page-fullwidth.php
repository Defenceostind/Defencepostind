<?php
/**
 * Template Name: Full Width / Quiz Arena
 * Description: Distraction-free full-width page layout ideal for WordPress quiz plugins, mock tests, leaderboards, and interactive tools.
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

		<div class="dpi-single-center min-w-0">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-sm p-5 sm:p-8 lg:p-10' ); ?>>
					<header class="pb-5 mb-6 border-b border-gray-200 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3">
						<div>
							<span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-orange-600 dark:text-orange-400 mb-1.5">
								<?php echo defencepostind_icon( 'award', 'w-3.5 h-3.5' ); ?>
								<span><?php esc_html_e( 'Interactive Command Module', 'defencepostind' ); ?></span>
							</span>
							<h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-serif text-neutral-950 dark:text-white leading-tight">
								<?php the_title(); ?>
							</h1>
						</div>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-300 hover:text-orange-600 transition-colors">
							&larr; <?php esc_html_e( 'Home Portal', 'defencepostind' ); ?>
						</a>
					</header>

					<div class="dpi-prose text-neutral-800 dark:text-neutral-200 font-sans">
						<?php
						the_content();
						wp_link_pages();
						?>
					</div>

					<?php
					if ( comments_open() || get_comments_number() ) :
						comments_template();
					endif;
					?>
				</article>
			<?php endwhile; ?>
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
