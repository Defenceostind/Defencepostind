<?php
/**
 * Reusable Article Card (pixel-faithful match to HomeNewsFeed.tsx List & Grid cards)
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pid   = get_the_ID();
$cat   = defencepostind_get_post_category_meta( $pid );
$img   = defencepostind_post_image_url( $pid, 'medium_large' );
$views = defencepostind_get_views( $pid );
$comms = get_comments_number( $pid );
$url   = get_permalink( $pid );
$title = get_the_title( $pid );
$read  = defencepostind_read_time( $pid );
?>
<article <?php post_class( 'dpi-post-card group relative bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800/80 hover:border-orange-500/60 dark:hover:border-orange-500/60 shadow-xs hover:shadow-md transition-all duration-300 overflow-hidden flex flex-row gap-3 sm:gap-4 md:gap-5 p-3 sm:p-4 md:p-5 items-stretch' ); ?>>
	<!-- Article Image Container - Left Thumbnail in List Mode -->
	<a href="<?php echo esc_url( $url ); ?>" class="dpi-post-thumb relative w-28 h-28 xs:w-32 xs:h-32 sm:w-52 sm:h-36 md:w-64 md:h-44 lg:w-72 lg:h-48 shrink-0 rounded-xl overflow-hidden bg-neutral-900 block self-start sm:self-auto">
		<img
			src="<?php echo esc_url( $img ); ?>"
			alt="<?php echo esc_attr( $title ); ?>"
			width="288"
			height="192"
			class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
			loading="lazy"
			decoding="async"
		>
		<div class="absolute top-1.5 left-1.5 sm:top-2.5 sm:left-2.5 flex flex-col gap-1 items-start">
			<span class="px-1.5 py-0.5 sm:px-2 sm:py-0.5 rounded text-[8px] sm:text-[9px] font-black uppercase tracking-widest bg-black/85 text-white backdrop-blur-xs border border-neutral-700/60">
				<?php echo esc_html( $cat['name'] ); ?>
			</span>
			<span class="hidden sm:inline-block px-1.5 py-0.5 rounded text-[8px] sm:text-[9px] font-black uppercase tracking-widest bg-orange-600/90 text-white backdrop-blur-xs">
				<?php echo esc_html( $cat['class_tag'] ); ?>
			</span>
		</div>
	</a>

	<!-- Article Content Details -->
	<div class="dpi-post-body flex-1 flex flex-col justify-between min-w-0">
		<div>
			<div class="flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-xs text-neutral-500 dark:text-neutral-400 mb-1 sm:mb-1.5 flex-wrap">
				<span class="font-semibold text-neutral-800 dark:text-neutral-200 truncate max-w-[110px] sm:max-w-none"><?php the_author(); ?></span>
				<span>&bull;</span>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( defencepostind_time_ago( $pid ) ); ?></time>
				<span class="hidden xs:inline">&bull;</span>
				<span class="hidden xs:inline-flex items-center gap-1">
					<?php echo defencepostind_icon( 'clock', 'w-3 h-3' ); ?>
					<?php echo esc_html( $read ); ?>
				</span>
			</div>

			<h3 class="font-serif font-bold text-xs xs:text-sm sm:text-base md:text-lg text-neutral-900 dark:text-white group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors leading-snug line-clamp-2 mb-1 sm:mb-2">
				<a href="<?php echo esc_url( $url ); ?>" class="focus:outline-none">
					<?php echo esc_html( $title ); ?>
				</a>
			</h3>

			<p class="dpi-post-summary hidden sm:block text-xs sm:text-sm text-neutral-600 dark:text-neutral-300 line-clamp-2 leading-relaxed mb-2">
				<?php echo esc_html( wp_trim_words( get_the_excerpt(), 26 ) ); ?>
			</p>
		</div>

		<!-- Footer Meta: Stats, Bookmark & Action -->
		<div class="flex items-center justify-between pt-1.5 sm:pt-3 border-t border-gray-100 dark:border-neutral-800/80 text-[11px] sm:text-xs">
			<div class="flex items-center gap-2 sm:gap-3 text-neutral-500 dark:text-neutral-400">
				<span class="flex items-center gap-1">
					<?php echo defencepostind_icon( 'eye', 'w-3 h-3 sm:w-3.5 sm:h-3.5 text-neutral-400' ); ?>
					<?php echo esc_html( $views ); ?>
				</span>
				<span class="flex items-center gap-1">
					<?php echo defencepostind_icon( 'heart', 'w-3 h-3 sm:w-3.5 sm:h-3.5 text-rose-500' ); ?>
					<?php echo esc_html( (string) max( 1, (int) $comms ) ); ?>
				</span>
			</div>

			<div class="flex items-center gap-1.5 sm:gap-2">
				<button
					type="button"
					class="dpi-bookmark-btn p-1.5 rounded-lg border transition-colors cursor-pointer bg-gray-100 dark:bg-neutral-800 text-neutral-500 hover:text-neutral-900 dark:hover:text-white border-gray-200 dark:border-neutral-700"
					data-post-id="<?php echo esc_attr( (string) $pid ); ?>"
					data-post-title="<?php echo esc_attr( $title ); ?>"
					data-post-url="<?php echo esc_url( $url ); ?>"
					data-post-img="<?php echo esc_url( $img ); ?>"
					data-post-cat="<?php echo esc_attr( $cat['name'] ); ?>"
					data-post-read="<?php echo esc_attr( $read ); ?>"
					aria-label="<?php echo esc_attr( 'Bookmark ' . $title ); ?>"
					title="<?php esc_attr_e( 'Bookmark Dispatch', 'defencepostind' ); ?>"
				>
					<?php echo defencepostind_icon( 'bookmark', 'w-3.5 h-3.5' ); ?>
				</button>

				<a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'Read ' . $title ); ?>" class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-bold text-orange-600 dark:text-orange-400 group-hover:translate-x-0.5 transition-transform">
					<span class="hidden xs:inline"><?php esc_html_e( 'Read Dispatch', 'defencepostind' ); ?></span>
					<?php echo defencepostind_icon( 'arrow-ne', 'w-3.5 h-3.5' ); ?>
				</a>
			</div>
		</div>
	</div>
</article>
