<?php
/**
 * Category / Defence Desk, Tag & Author Page Template
 * Keeps the full site header & primary category navbar so clicking any desk tab
 * (Air Power, Naval, Armor, Strategy, Tech/EW, Deals, Space) stays in its own dedicated
 * section (separate from Monthly Archives in date.php), aligned pixel-for-pixel with the header.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wp_query;

$dpi_rails       = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'article_left', 'article_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
$dpi_desks       = function_exists( 'defencepostind_default_desks' ) ? defencepostind_default_desks() : array();
$dpi_found_total = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;

$dpi_desk_icon  = 'shield';
$dpi_desk_color = 'text-orange-600 dark:text-orange-400';
$dpi_kicker     = __( 'Strategic Desk', 'defencepostind' );
$dpi_heading    = get_the_archive_title();

if ( is_category() ) {
	$cat_obj = get_queried_object();
	if ( $cat_obj && ! empty( $cat_obj->name ) ) {
		$dpi_heading = $cat_obj->name;
		if ( ! empty( $cat_obj->slug ) && isset( $dpi_desks[ $cat_obj->slug ] ) ) {
			$dpi_desk_icon  = $dpi_desks[ $cat_obj->slug ]['icon'];
			$dpi_desk_color = $dpi_desks[ $cat_obj->slug ]['color'];
		}
	}
} elseif ( is_tag() ) {
	$tag_obj    = get_queried_object();
	$dpi_kicker = __( 'Weapon System & Topic Tag', 'defencepostind' );
	$dpi_desk_icon = 'tag';
	if ( $tag_obj && ! empty( $tag_obj->name ) ) {
		$dpi_heading = '#' . $tag_obj->name;
	}
} elseif ( is_author() ) {
	$dpi_kicker  = __( 'Editorial Contributor', 'defencepostind' );
	$dpi_heading = get_the_author();
}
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
				<div class="dpi-archive-top-meta">
					<div class="min-w-0">
						<span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest <?php echo esc_attr( $dpi_desk_color ); ?> mb-1">
							<?php echo defencepostind_icon( $dpi_desk_icon, 'w-3.5 h-3.5' ); ?>
							<span><?php echo esc_html( $dpi_kicker ); ?></span>
						</span>
						<div class="flex items-center flex-wrap gap-2.5">
							<h1 class="dpi-archive-title text-neutral-950 dark:text-white tracking-tight">
								<?php echo esc_html( wp_strip_all_tags( $dpi_heading ) ); ?>
							</h1>
							<span class="dpi-archive-count-pill">
								<?php
								/* translators: %d: number of dispatches */
								echo esc_html( sprintf( _n( '%d dispatch', '%d dispatches', $dpi_found_total, 'defencepostind' ), $dpi_found_total ) );
								?>
							</span>
						</div>
						<?php if ( get_the_archive_description() ) : ?>
							<div class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 mt-2 leading-relaxed">
								<?php the_archive_description(); ?>
							</div>
						<?php endif; ?>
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
					<nav aria-label="<?php esc_attr_e( 'Section pagination', 'defencepostind' ); ?>" class="flex items-center justify-center gap-1.5 pt-4 border-t border-gray-200/80 dark:border-neutral-800/80 flex-wrap">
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
					<p class="text-sm text-neutral-500 dark:text-neutral-400"><?php esc_html_e( 'No dispatches published in this desk yet.', 'defencepostind' ); ?></p>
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
