<?php
/**
 * Single Post / Strategic Dossier Reader Template
 * Full support for WordPress blocks, shortcodes, quizzes, embeds, and native comments.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<!-- Reading Progress Bar -->
<div class="fixed top-0 left-0 right-0 h-[3px] z-50 pointer-events-none">
	<div id="dpi-reading-progress" class="h-full bg-orange-600 transition-[width] duration-100 ease-out" style="width: 0%;"></div>
</div>

<main class="dpi-single-layout flex-1 w-full">
	<!-- Sleek Top Reading Progress Bar -->
	<div id="dpi-read-progress" class="dpi-read-progress" aria-hidden="true"><div id="dpi-read-progress-fill" class="dpi-read-progress-fill"></div></div>
	<?php
	while ( have_posts() ) :
		the_post();
		$cat          = defencepostind_get_post_category_meta();
		$featured_img = defencepostind_post_image_url( get_the_ID(), 'full' );
		$permalink    = get_permalink();
		$post_title   = get_the_title();
		$tags         = get_the_tags();
		$cats         = get_the_category();
		$cat_ids      = wp_list_pluck( $cats, 'term_id' );
		$related      = get_posts(
			array(
				'category__in'   => ! empty( $cat_ids ) ? $cat_ids : array(),
				'post__not_in'   => array( get_the_ID() ),
				'posts_per_page' => 3,
				'post_status'    => 'publish',
			)
		);
		?>
		<?php
		$dpi_left_ad = '';
		if ( function_exists( 'defencepostind_render_ad_slot' ) ) {
			$dpi_left_ad = trim( defencepostind_render_ad_slot( 'article_left' ) );
		} elseif ( is_active_sidebar( 'article-left-ad' ) ) {
			ob_start();
			dynamic_sidebar( 'article-left-ad' );
			$dpi_left_ad = trim( ob_get_clean() );
		}

		$dpi_right_ad = '';
		if ( function_exists( 'defencepostind_render_ad_slot' ) ) {
			$dpi_right_ad = trim( defencepostind_render_ad_slot( 'article_right' ) );
		} elseif ( is_active_sidebar( 'article-right-ad' ) ) {
			ob_start();
			dynamic_sidebar( 'article-right-ad' );
			$dpi_right_ad = trim( ob_get_clean() );
		}

		$dpi_has_rails = ( '' !== $dpi_left_ad || '' !== $dpi_right_ad );
		?>
		<div class="dpi-single-grid<?php echo $dpi_has_rails ? ' has-ad-rails' : ''; ?>">

			<?php if ( $dpi_has_rails ) : ?>
				<!-- Left Sticky Ad Rail (160x600 desktop) -->
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_left_ad; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

			<!-- Centered Article Column -->
			<div class="dpi-single-center min-w-0">
				<article <?php post_class( 'bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-sm overflow-hidden' ); ?>>

					<!-- Reader Action Toolbar -->
					<div class="px-4 sm:px-8 py-3 bg-slate-50/90 dark:bg-[#0D131F] border-b border-gray-200 dark:border-neutral-800 flex items-center justify-between gap-2">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:text-orange-600 font-semibold text-xs border border-gray-200 dark:border-neutral-700 transition-colors">
							<?php echo defencepostind_icon( 'arrow-left', 'w-3.5 h-3.5' ); ?>
							<span><?php esc_html_e( 'Back to Portal', 'defencepostind' ); ?></span>
						</a>

						<div class="flex items-center gap-2">
							<div class="flex items-center bg-white dark:bg-neutral-800 rounded-lg p-0.5 border border-gray-200 dark:border-neutral-700 text-xs">
								<button type="button" data-font-btn="sm" class="dpi-font-btn px-2 py-0.5 rounded font-bold cursor-pointer">A-</button>
								<button type="button" data-font-btn="base" class="dpi-font-btn is-active px-2 py-0.5 rounded font-bold cursor-pointer">A</button>
								<button type="button" data-font-btn="lg" class="dpi-font-btn px-2 py-0.5 rounded font-bold cursor-pointer">A+</button>
							</div>
							<div class="dpi-share-wrap" id="dpi-share-wrap">
								<button type="button" id="dpi-copy-link" data-url="<?php echo esc_url( $permalink ); ?>" data-title="<?php echo esc_attr( $post_title ); ?>" aria-haspopup="true" aria-expanded="false" aria-controls="dpi-share-menu" class="p-1.5 rounded-lg bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:text-orange-600 border border-gray-200 dark:border-neutral-700 cursor-pointer" title="<?php esc_attr_e( 'Share article', 'defencepostind' ); ?>">
									<?php echo defencepostind_icon( 'share', 'w-4 h-4' ); ?>
								</button>
								<div id="dpi-share-menu" class="dpi-share-menu" hidden role="menu" aria-label="<?php esc_attr_e( 'Share options', 'defencepostind' ); ?>">
									<button type="button" class="dpi-share-item" data-share-action="copy" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
										<span><?php esc_html_e( 'Copy Link', 'defencepostind' ); ?></span>
									</button>
									<button type="button" class="dpi-share-item" data-share-action="native" role="menuitem" hidden>
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
										<span><?php esc_html_e( 'Share via Apps...', 'defencepostind' ); ?></span>
									</button>
									<div class="dpi-share-sep"></div>
									<a href="<?php echo esc_url( 'https://wa.me/?text=' . rawurlencode( $post_title . ' ' . $permalink ) ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-share-item" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
										<span>WhatsApp</span>
									</a>
									<a href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( $permalink ) . '&text=' . rawurlencode( $post_title ) ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-share-item" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l11.733 16h4.267l-11.733 -16z"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/></svg>
										<span>X / Twitter</span>
									</a>
									<a href="<?php echo esc_url( 'https://t.me/share/url?url=' . rawurlencode( $permalink ) . '&text=' . rawurlencode( $post_title ) ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-share-item" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
										<span>Telegram</span>
									</a>
									<a href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $permalink ) ); ?>" target="_blank" rel="noopener noreferrer" class="dpi-share-item" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/></svg>
										<span>LinkedIn</span>
									</a>
									<a href="<?php echo esc_url( 'mailto:?subject=' . rawurlencode( $post_title ) . '&body=' . rawurlencode( $post_title . "\n\n" . $permalink ) ); ?>" class="dpi-share-item" role="menuitem">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
										<span><?php esc_html_e( 'Email', 'defencepostind' ); ?></span>
									</a>
								</div>
							</div>
						</div>
					</div>

					<div class="p-5 sm:p-8 lg:p-10">
						<!-- Category & Meta -->
						<div class="flex flex-wrap items-center gap-2.5 mb-4">
							<a href="<?php echo esc_url( $cat['url'] ); ?>" class="px-3 py-1 rounded-md text-xs font-bold uppercase tracking-wider <?php echo esc_attr( $cat['badge'] ); ?> shadow-xs">
								<?php echo esc_html( $cat['name'] ); ?>
							</a>
							<span class="text-xs text-neutral-500 dark:text-neutral-400 flex items-center gap-1">
								<?php echo defencepostind_icon( 'clock', 'w-3.5 h-3.5' ); ?>
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></time>
							</span>
							<span class="text-xs text-orange-600 dark:text-orange-400 font-semibold">&bull; <?php echo esc_html( defencepostind_read_time() ); ?></span>
						</div>

						<!-- Title -->
						<h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-serif text-neutral-950 dark:text-white leading-tight mb-5">
							<?php the_title(); ?>
						</h1>

						<?php if ( has_excerpt() ) : ?>
							<div class="text-base sm:text-lg text-neutral-600 dark:text-neutral-300 font-serif italic leading-relaxed mb-6 border-l-4 border-orange-600 pl-4">
								<?php the_excerpt(); ?>
							</div>
						<?php endif; ?>

						<!-- Featured Image -->
						<figure class="mt-6 mb-0 rounded-2xl overflow-hidden shadow-md border border-gray-200 dark:border-neutral-800 bg-neutral-900">
							<img src="<?php echo esc_url( $featured_img ); ?>" alt="<?php echo esc_attr( $post_title ); ?>" class="w-full max-h-[480px] object-cover">
							<?php if ( has_post_thumbnail() && get_the_post_thumbnail_caption() ) : ?>
								<figcaption class="p-3 text-xs text-neutral-500 dark:text-neutral-400 bg-gray-50 dark:bg-neutral-800/60 border-t border-gray-200 dark:border-neutral-700 italic">
									<?php echo esc_html( get_the_post_thumbnail_caption() ); ?>
								</figcaption>
							<?php endif; ?>
						</figure>

						<!-- Article Engagement Counter Bar (Views & Comments) -->
						<div class="dpi-article-stats-bar text-xs text-neutral-500 dark:text-neutral-400">
							<span class="flex items-center gap-1.5">
								<?php echo defencepostind_icon( 'eye', 'w-4 h-4' ); ?>
								<span><?php echo esc_html( defencepostind_get_views() ); ?> <?php esc_html_e( 'views', 'defencepostind' ); ?></span>
							</span>
							<a href="#comments" class="flex items-center gap-1.5 hover:text-orange-600 dark:hover:text-orange-400 transition-colors">
								<?php echo defencepostind_icon( 'message', 'w-4 h-4' ); ?>
								<span><?php echo esc_html( (string) get_comments_number() ); ?></span>
							</a>
						</div>

						<!-- Collapsible Auto Table of Contents (shown automatically by JS when article has 3+ headings) -->
						<details id="dpi-article-toc" class="dpi-article-toc hidden">
							<summary class="dpi-toc-summary">
								<span class="dpi-toc-title">
									<?php echo defencepostind_icon( 'list', 'w-4 h-4 text-orange-600 dark:text-orange-400 shrink-0' ); ?>
									<span><?php esc_html_e( 'In This Dossier', 'defencepostind' ); ?></span>
									<span id="dpi-toc-count" class="dpi-toc-count"></span>
								</span>
								<?php echo defencepostind_icon( 'chev-right', 'w-4 h-4 dpi-toc-chev' ); ?>
							</summary>
							<ol id="dpi-toc-list" class="dpi-toc-list"></ol>
						</details>

						<!-- Main WordPress Content (supports Gutenberg, Quizzes, Shortcodes, Embeds) -->
						<div id="dpi-article-body" data-font-size="base" class="dpi-prose text-neutral-800 dark:text-neutral-200 font-sans">
							<?php
							the_content();
							wp_link_pages(
								array(
									'before' => '<div class="mt-6 flex items-center gap-2 text-xs font-bold">' . esc_html__( 'Pages:', 'defencepostind' ),
									'after'  => '</div>',
								)
							);
							?>
						</div>

						<?php
						if ( function_exists( 'defencepostind_render_ad_slot' ) ) {
							$dpi_art_ad = defencepostind_render_ad_slot( 'in_article' );
							if ( '' !== $dpi_art_ad ) {
								echo '<div class="my-6">' . $dpi_art_ad . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
						}
						?>

						<!-- Tags -->
						<?php if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) : ?>
							<div class="my-8 pt-6 border-t border-gray-200 dark:border-neutral-800 flex flex-wrap items-center gap-2">
								<span class="text-xs font-bold text-neutral-400 flex items-center gap-1 mr-2">
									<?php echo defencepostind_icon( 'tag', 'w-3.5 h-3.5 text-orange-500' ); ?>
									<?php esc_html_e( 'Strategic Tags:', 'defencepostind' ); ?>
								</span>
								<?php foreach ( $tags as $t ) : ?>
									<a href="<?php echo esc_url( get_tag_link( $t->term_id ) ); ?>" class="px-3 py-1 rounded-lg text-xs font-medium bg-gray-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-orange-600 hover:text-white border border-gray-200 dark:border-neutral-700 transition-colors">
										#<?php echo esc_html( $t->name ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<!-- Author Bio -->
						<?php $bio = get_the_author_meta( 'description' ); ?>
						<div class="my-8 p-5 rounded-2xl bg-slate-50 dark:bg-[#0D131F] border border-gray-200 dark:border-neutral-800 flex flex-col sm:flex-row gap-4 items-center sm:items-start">
							<?php echo get_avatar( get_the_author_meta( 'ID' ), 64, '', '', array( 'class' => 'w-16 h-16 rounded-full object-cover ring-2 ring-orange-500 shrink-0' ) ); ?>
							<div class="flex-1 text-center sm:text-left">
								<h4 class="font-serif font-bold text-base text-neutral-900 dark:text-white mb-1"><?php echo esc_html( sprintf( __( 'About %s', 'defencepostind' ), get_the_author() ) ); ?></h4>
								<p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-300 leading-relaxed">
									<?php echo esc_html( $bio ? $bio : __( 'Verified contributor publishing defense and strategic analysis on DefencePostInd.', 'defencepostind' ) ); ?>
								</p>
							</div>
						</div>

						<!-- Previous / Next Dispatch Navigation -->
						<?php
						$dpi_prev_post = get_previous_post();
						$dpi_next_post = get_next_post();
						if ( $dpi_prev_post || $dpi_next_post ) :
							?>
							<nav class="dpi-post-nav" aria-label="<?php esc_attr_e( 'Dispatch Navigation', 'defencepostind' ); ?>">
								<?php if ( $dpi_prev_post ) : ?>
									<a href="<?php echo esc_url( get_permalink( $dpi_prev_post->ID ) ); ?>" class="dpi-post-nav-card is-prev">
										<span class="dpi-post-nav-kicker">&larr; <?php esc_html_e( 'Previous Dispatch', 'defencepostind' ); ?></span>
										<span class="dpi-post-nav-title"><?php echo esc_html( get_the_title( $dpi_prev_post->ID ) ); ?></span>
									</a>
								<?php else : ?>
									<div class="dpi-post-nav-spacer" aria-hidden="true"></div>
								<?php endif; ?>

								<?php if ( $dpi_next_post ) : ?>
									<a href="<?php echo esc_url( get_permalink( $dpi_next_post->ID ) ); ?>" class="dpi-post-nav-card is-next">
										<span class="dpi-post-nav-kicker"><?php esc_html_e( 'Next Dispatch', 'defencepostind' ); ?> &rarr;</span>
										<span class="dpi-post-nav-title"><?php echo esc_html( get_the_title( $dpi_next_post->ID ) ); ?></span>
									</a>
								<?php endif; ?>
							</nav>
						<?php endif; ?>

						<!-- Native WordPress Comments -->
						<?php
						if ( comments_open() || get_comments_number() ) :
							comments_template();
						endif;
						?>

						<!-- Related Intelligence Dossiers -->
						<?php if ( ! empty( $related ) ) : ?>
							<div class="mt-10 pt-8 border-t-2 border-orange-600">
								<h3 class="font-serif font-bold text-lg text-neutral-900 dark:text-white mb-5">
									<?php echo esc_html( sprintf( __( 'Related Intelligence Dossiers in %s', 'defencepostind' ), $cat['name'] ) ); ?>
								</h3>
								<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
									<?php foreach ( $related as $rel ) : ?>
										<a href="<?php echo esc_url( get_permalink( $rel->ID ) ); ?>" class="bg-gray-50 dark:bg-[#0D131F] rounded-xl overflow-hidden border border-gray-200 dark:border-neutral-800 group flex flex-col justify-between">
											<div class="h-32 overflow-hidden bg-neutral-900">
												<img src="<?php echo esc_url( defencepostind_post_image_url( $rel->ID, 'medium' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $rel->ID ) ); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
											</div>
											<div class="p-3 flex-1 flex flex-col justify-between">
												<h4 class="font-serif font-bold text-xs text-neutral-900 dark:text-white group-hover:text-orange-600 dark:group-hover:text-orange-400 line-clamp-2 leading-snug">
													<?php echo esc_html( get_the_title( $rel->ID ) ); ?>
												</h4>
												<span class="text-[11px] text-neutral-400 mt-2 block"><?php echo esc_html( defencepostind_read_time( $rel->ID ) ); ?></span>
											</div>
										</a>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>

					</div>
				</article>
			</div>

			<?php if ( $dpi_has_rails ) : ?>
				<!-- Right Sticky Ad Rail (160x600 desktop) -->
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Right Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_right_ad; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

		</div>
	<?php endwhile; ?>
</main>

<!-- Copy Toast -->
<div id="dpi-copy-toast" class="fixed bottom-6 right-6 z-50 hidden bg-neutral-900 text-white px-4 py-2.5 rounded-xl shadow-2xl items-center gap-2 text-xs font-semibold border border-neutral-700">
	<span><?php esc_html_e( 'Article URL copied to clipboard!', 'defencepostind' ); ?></span>
</div>

<?php
get_footer();
