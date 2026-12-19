<?php
/**
 * Main Index / Blog Home Template (pixel-faithful match to HomeNewsFeed.tsx)
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$dpi_desks = defencepostind_default_desks();

// Hero Slider posts on front/home page 1: sticky posts first, else latest N.
$hero_posts       = array();
$dpi_hero_badge   = get_theme_mod( 'dpi_hero_badge', 'Featured Strategic Report' );
$dpi_hero_author  = get_theme_mod( 'dpi_hero_author_subtitle', 'DefencePostInd Editorial Desk' );
if ( get_theme_mod( 'dpi_hero_show', 1 ) && ( is_home() || is_front_page() ) && ! is_paged() ) {
	$hero_max = max( 1, min( 6, absint( get_theme_mod( 'dpi_hero_count', 4 ) ) ) );
	$sticky   = get_option( 'sticky_posts' );
	if ( ! empty( $sticky ) && is_array( $sticky ) ) {
		$hero_posts = get_posts(
			array(
				'post__in'            => $sticky,
				'posts_per_page'      => $hero_max,
				'ignore_sticky_posts' => 1,
				'post_status'         => 'publish',
			)
		);
	}
	if ( empty( $hero_posts ) ) {
		$hero_posts = get_posts(
			array(
				'posts_per_page' => $hero_max,
				'post_status'    => 'publish',
			)
		);
	}
}
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-2 flex-1 w-full">
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

		<!-- Main Feed Column (8 cols on lg) -->
		<div class="lg:col-span-8 flex flex-col gap-5 min-w-0">

			<?php if ( ! empty( $hero_posts ) ) : ?>
				<!-- Integrated Strategic Cover Story Slider (exact HomeNewsFeed.tsx) -->
				<section id="dpi-hero-slider" class="w-full bg-[#0A0E17] border border-gray-200 dark:border-neutral-800 rounded-2xl shadow-md hover:border-orange-500/50 transition-all duration-300 relative overflow-hidden">
					<?php foreach ( $hero_posts as $idx => $hpost ) :
						$hcat = defencepostind_get_post_category_meta( $hpost->ID );
						$himg = defencepostind_post_image_url( $hpost->ID, 'full' );
						?>
						<article data-hero-slide="<?php echo esc_attr( (string) $idx ); ?>" class="<?php echo 0 === $idx ? 'flex' : 'hidden'; ?> relative min-h-[420px] sm:min-h-[440px] lg:min-h-[460px] flex-col justify-between group">
							<div class="absolute inset-0 z-0">
								<img src="<?php echo esc_url( $himg ); ?>" alt="<?php echo esc_attr( get_the_title( $hpost->ID ) ); ?>" width="800" height="460" decoding="async" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-105">
								<div class="absolute inset-0 bg-gradient-to-t from-[#06080E] via-[#06080E]/85 sm:via-[#06080E]/75 to-[#06080E]/40"></div>
							</div>

							<!-- Top Bar Header inside Bento Hero -->
							<div class="relative z-20 p-3.5 sm:p-5 pr-28 sm:pr-36 flex items-center justify-between gap-2">
								<div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
									<span class="bg-orange-600 text-white px-2 sm:px-2.5 py-1 text-[9px] sm:text-[10px] font-black uppercase tracking-widest rounded-md shadow-sm flex items-center gap-1">
										<?php echo defencepostind_icon( 'shield', 'w-3 h-3' ); ?>
										<span class="hidden xs:inline"><?php echo esc_html( $dpi_hero_badge ); ?></span>
										<span class="xs:hidden"><?php esc_html_e( 'Featured', 'defencepostind' ); ?></span>
									</span>
									<?php if ( 0 === $idx || has_tag( 'breaking', $hpost->ID ) ) : ?>
										<span class="bg-amber-400 text-neutral-950 px-2 py-0.5 sm:py-1 text-[9px] sm:text-[10px] font-black uppercase tracking-widest rounded-md flex items-center gap-1 shadow-sm animate-pulse">
											<?php echo defencepostind_icon( 'flame', 'w-3 h-3' ); ?>
											<span><?php esc_html_e( 'Breaking', 'defencepostind' ); ?></span>
										</span>
									<?php endif; ?>
								</div>
							</div>

							<!-- Bottom Content Area -->
							<div class="relative z-10 p-3.5 sm:p-6 lg:p-7 flex flex-col gap-2 sm:gap-2.5 mt-auto">
								<div class="flex items-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs text-neutral-300 font-medium flex-wrap">
									<a href="<?php echo esc_url( $hcat['url'] ); ?>" class="px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-bold uppercase tracking-wider <?php echo esc_attr( $hcat['badge'] ); ?>">
										<?php echo esc_html( $hcat['name'] ); ?>
									</a>
									<span class="bg-neutral-900/90 text-orange-300 border border-orange-500/40 px-1.5 py-0.5 text-[8px] sm:text-[9px] font-mono font-bold uppercase tracking-wider rounded-md backdrop-blur-xs">
										<?php echo esc_html( $hcat['class_tag'] ); ?>
									</span>
									<span class="hidden sm:inline text-neutral-500" aria-hidden="true">&bull;</span>
									<span class="flex items-center gap-1 whitespace-nowrap">
										<?php echo defencepostind_icon( 'clock', 'w-3 h-3 sm:w-3.5 sm:h-3.5' ); ?>
										<?php echo esc_html( defencepostind_time_ago( $hpost->ID ) ); ?>
									</span>
									<span class="text-neutral-500" aria-hidden="true">&bull;</span>
									<span class="font-semibold text-orange-400 whitespace-nowrap"><?php echo esc_html( defencepostind_read_time( $hpost->ID ) ); ?></span>
								</div>

								<h1 class="text-lg xs:text-xl sm:text-2xl lg:text-3xl font-extrabold text-white group-hover:text-orange-400 transition-colors leading-tight tracking-tight drop-shadow-sm line-clamp-3">
									<a href="<?php echo esc_url( get_permalink( $hpost->ID ) ); ?>">
										<?php echo esc_html( get_the_title( $hpost->ID ) ); ?>
									</a>
								</h1>

								<p class="text-neutral-300 text-xs sm:text-sm line-clamp-2 leading-relaxed">
									<?php echo esc_html( wp_trim_words( get_the_excerpt( $hpost->ID ), 28 ) ); ?>
								</p>

								<div class="flex items-center justify-between pt-2.5 border-t border-neutral-700/60 mt-0.5">
									<div class="flex items-center gap-2 sm:gap-2.5">
										<?php echo get_avatar( $hpost->post_author, 32, '', '', array( 'class' => 'w-7 h-7 sm:w-8 sm:h-8 rounded-full ring-2 ring-orange-500 object-cover shrink-0' ) ); ?>
										<div class="text-xs">
											<span class="font-bold text-white block truncate max-w-[140px] xs:max-w-none"><?php echo esc_html( get_the_author_meta( 'display_name', $hpost->post_author ) ); ?></span>
											<?php if ( '' !== trim( (string) $dpi_hero_author ) ) : ?>
												<span class="text-neutral-400 text-[10px] hidden xs:block"><?php echo esc_html( $dpi_hero_author ); ?></span>
											<?php endif; ?>
										</div>
									</div>

									<div class="flex items-center gap-2 sm:gap-3 text-xs">
										<span class="hidden sm:flex items-center gap-1 text-neutral-400">
											<?php echo defencepostind_icon( 'eye', 'w-3.5 h-3.5' ); ?>
											<?php echo esc_html( defencepostind_get_views( $hpost->ID ) ); ?>
										</span>
										<a href="<?php echo esc_url( get_permalink( $hpost->ID ) ); ?>" class="flex items-center gap-1 bg-orange-600 hover:bg-orange-700 text-white px-2.5 sm:px-3 py-1.5 rounded-lg font-bold text-[11px] sm:text-xs shadow-xs transition-colors">
											<span><?php esc_html_e( 'Read Full Dossier', 'defencepostind' ); ?></span>
											<?php echo defencepostind_icon( 'arrow-ne', 'w-3.5 h-3.5' ); ?>
										</a>
									</div>
								</div>
							</div>
						</article>
					<?php endforeach; ?>

					<?php if ( count( $hero_posts ) > 1 ) : ?>
						<div class="absolute top-3 sm:top-4 right-3 sm:right-5 z-30 flex items-center gap-1 sm:gap-1.5">
							<div class="flex items-center gap-0.5 mr-0.5">
								<?php foreach ( $hero_posts as $dot_i => $_ ) : ?>
									<button type="button" data-hero-dot="<?php echo esc_attr( (string) $dot_i ); ?>" aria-label="<?php echo esc_attr( 'Go to slide ' . ( $dot_i + 1 ) ); ?>" class="dpi-hero-dot min-w-[24px] min-h-[24px] flex items-center justify-center cursor-pointer">
										<span class="dpi-hero-dot-pill h-1.5 rounded-full transition-all duration-300 <?php echo 0 === $dot_i ? 'w-4 sm:w-5 bg-orange-500' : 'w-1.5 sm:w-2 bg-white/50 hover:bg-white/80'; ?>"></span>
									</button>
								<?php endforeach; ?>
							</div>
							<button type="button" id="dpi-hero-prev" aria-label="<?php esc_attr_e( 'Previous story', 'defencepostind' ); ?>" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-neutral-900/90 hover:bg-orange-600 text-white flex items-center justify-center backdrop-blur-sm border border-neutral-700 transition-colors shadow-sm cursor-pointer">
								<?php echo defencepostind_icon( 'chev-left', 'w-3.5 h-3.5 sm:w-4 sm:h-4' ); ?>
							</button>
							<button type="button" id="dpi-hero-next" aria-label="<?php esc_attr_e( 'Next story', 'defencepostind' ); ?>" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-neutral-900/90 hover:bg-orange-600 text-white flex items-center justify-center backdrop-blur-sm border border-neutral-700 transition-colors shadow-sm cursor-pointer">
								<?php echo defencepostind_icon( 'chev-right', 'w-3.5 h-3.5 sm:w-4 sm:h-4' ); ?>
							</button>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<!-- Mobile / Tablet Portrait Category Header Strip (hidden on lg+ just like HomeNewsFeed.tsx) -->
			<div id="latest-strategic-dispatches-header" class="lg:hidden bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-xs p-3.5 sm:p-4 flex flex-col gap-2.5">
				<div class="flex items-center gap-2.5 pb-2.5 border-b border-gray-100 dark:border-neutral-800/80">
					<div class="w-7 h-7 rounded-lg bg-orange-600/10 dark:bg-orange-500/20 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
						<?php echo defencepostind_icon( 'radio', 'w-3.5 h-3.5 animate-pulse' ); ?>
					</div>
					<div>
						<div class="flex items-center gap-2">
							<h2 class="text-base sm:text-lg font-serif font-bold text-neutral-900 dark:text-white tracking-tight leading-tight">
								<?php esc_html_e( 'Latest Strategic Dispatches', 'defencepostind' ); ?>
							</h2>
							<span class="flex h-2 w-2 relative">
								<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
								<span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
							</span>
						</div>
						<p class="text-[11px] text-neutral-500 dark:text-neutral-400 font-medium hidden sm:block">
							<?php esc_html_e( 'Live military intelligence, technology assessments & procurement reports', 'defencepostind' ); ?>
						</p>
					</div>
				</div>

				<div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 bg-orange-600 text-white">
						<?php esc_html_e( 'All Dispatches', 'defencepostind' ); ?>
					</a>
					<?php
					foreach ( $dpi_desks as $slug => $meta ) :
						$term = get_category_by_slug( $slug );
						$href = $term ? get_category_link( $term->term_id ) : home_url( '/category/' . $slug . '/' );
						?>
						<a href="<?php echo esc_url( $href ); ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 bg-gray-100 dark:bg-[#151D2C] text-neutral-600 dark:text-neutral-400">
							<?php echo esc_html( $meta['short'] ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Posts Feed -->
			<?php if ( have_posts() ) : ?>
				<div id="dpi-feed-container" data-view="list" class="flex flex-col gap-3 sm:gap-4">
					<?php
					$dpi_feed_idx = 0;
					while ( have_posts() ) :
						the_post();
						++$dpi_feed_idx;
						get_template_part( 'template-parts/post-card' );
						if ( 4 === $dpi_feed_idx && function_exists( 'defencepostind_render_ad_slot' ) ) {
							$dpi_infeed_ad = defencepostind_render_ad_slot( 'in_feed' );
							if ( '' !== $dpi_infeed_ad ) {
								echo '<div class="dpi-ad-infeed-wrap">' . $dpi_infeed_ad . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
						}
					endwhile;
					?>
				</div>

				<!-- Numbered Pagination matching HomeNewsFeed.tsx -->
				<?php
				global $wp_query;
				$total_posts = (int) $wp_query->found_posts;
				$paged       = max( 1, (int) get_query_var( 'paged' ) );
				$per_page    = (int) get_query_var( 'posts_per_page' );
				$start_idx   = ( ( $paged - 1 ) * $per_page ) + 1;
				$end_idx     = min( $total_posts, $paged * $per_page );
				$pagination  = paginate_links(
					array(
						'type'      => 'array',
						'prev_text' => '&larr; ' . __( 'Prev', 'defencepostind' ),
						'next_text' => __( 'Next', 'defencepostind' ) . ' &rarr;',
					)
				);
				if ( ! empty( $pagination ) ) :
					?>
					<div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-gray-200/80 dark:border-neutral-800/80">
						<div class="text-xs text-neutral-500 dark:text-neutral-400 font-medium order-2 sm:order-1">
							<?php
							printf(
								/* translators: 1: start, 2: end, 3: total */
								wp_kses_post( __( 'Showing <strong class="text-neutral-900 dark:text-white font-bold">%1$d</strong>&ndash;<strong class="text-neutral-900 dark:text-white font-bold">%2$d</strong> of <strong class="text-neutral-900 dark:text-white font-bold">%3$d</strong> strategic dispatches', 'defencepostind' ) ),
								$start_idx,
								$end_idx,
								$total_posts
							);
							?>
						</div>
						<nav aria-label="<?php esc_attr_e( 'Posts pagination', 'defencepostind' ); ?>" class="flex items-center gap-1.5 order-1 sm:order-2 flex-wrap justify-center">
							<?php
							foreach ( $pagination as $link ) :
								$is_current = false !== strpos( $link, 'current' );
								$styled     = str_replace(
									'page-numbers',
									'page-numbers min-w-[36px] h-9 px-3 rounded-xl text-xs font-bold inline-flex items-center justify-center transition-all ' . ( $is_current ? 'bg-orange-600 text-white shadow-xs ring-2 ring-orange-500/20' : 'bg-white dark:bg-[#0D131F] text-neutral-700 dark:text-neutral-300 hover:bg-orange-50 dark:hover:bg-neutral-800 hover:text-orange-600 border border-gray-200 dark:border-neutral-800' ),
									$link
								);
								echo wp_kses_post( $styled );
							endforeach;
							?>
						</nav>
					</div>
				<?php endif; ?>

			<?php else : ?>
				<div class="bg-white dark:bg-[#0D131F] rounded-2xl border border-gray-200 dark:border-neutral-800 p-12 text-center flex flex-col items-center gap-3">
					<div class="w-12 h-12 rounded-2xl bg-orange-100 dark:bg-orange-950/50 text-orange-600 flex items-center justify-center">
						<?php echo defencepostind_icon( 'radio', 'w-6 h-6' ); ?>
					</div>
					<h3 class="font-serif font-bold text-lg text-neutral-900 dark:text-white"><?php esc_html_e( 'No matching dispatches found', 'defencepostind' ); ?></h3>
					<p class="text-xs text-neutral-500 dark:text-neutral-400 max-w-md">
						<?php esc_html_e( 'Publish articles in WordPress Admin -> Posts -> Add New to populate your DefencePostInd feed.', 'defencepostind' ); ?>
					</p>
				</div>
			<?php endif; ?>

		</div>

		<!-- Sticky Sidebar Column (4 cols on lg) -->
		<div class="lg:col-span-4">
			<div class="sticky top-20">
				<?php get_sidebar(); ?>
			</div>
		</div>

	</div>
</main>

<?php
get_footer();
