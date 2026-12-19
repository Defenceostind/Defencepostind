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

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-2 flex-1 w-full">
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
		<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

			<!-- Article Column (8 cols) -->
			<div class="lg:col-span-8 min-w-0">
				<article <?php post_class( 'bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-sm overflow-hidden' ); ?>>

					<!-- Reader Action Toolbar -->
					<div class="px-4 sm:px-8 py-3 bg-slate-50/90 dark:bg-[#0D131F] border-b border-gray-200 dark:border-neutral-800 flex items-center justify-between gap-2">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:text-orange-600 font-semibold text-xs border border-gray-200 dark:border-neutral-700 transition-colors">
							<?php echo defencepostind_icon( 'arrow-left', 'w-3.5 h-3.5' ); ?>
							<span><?php esc_html_e( 'Back to Portal', 'defencepostind' ); ?></span>
						</a>

						<div class="flex items-center gap-2">
							<div class="flex items-center bg-white dark:bg-neutral-800 rounded-lg p-0.5 border border-gray-200 dark:border-neutral-700 text-xs">
								<button type="button" data-font-btn="sm" class="dpi-font-btn px-2 py-0.5 rounded font-bold text-neutral-500 hover:text-orange-600 cursor-pointer">A-</button>
								<button type="button" data-font-btn="base" class="dpi-font-btn px-2 py-0.5 rounded font-bold bg-orange-600 text-white cursor-pointer">A</button>
								<button type="button" data-font-btn="lg" class="dpi-font-btn px-2 py-0.5 rounded font-bold text-neutral-500 hover:text-orange-600 cursor-pointer">A+</button>
							</div>
							<button type="button" id="dpi-copy-link" data-url="<?php echo esc_url( $permalink ); ?>" class="p-1.5 rounded-lg bg-white dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:text-orange-600 border border-gray-200 dark:border-neutral-700 cursor-pointer" title="<?php esc_attr_e( 'Copy article link', 'defencepostind' ); ?>">
								<?php echo defencepostind_icon( 'share', 'w-4 h-4' ); ?>
							</button>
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

						<!-- Author Byline -->
						<div class="flex flex-wrap items-center justify-between gap-4 py-4 my-5 border-y border-gray-200 dark:border-neutral-800">
							<div class="flex items-center gap-3">
								<?php echo get_avatar( get_the_author_meta( 'ID' ), 44, '', '', array( 'class' => 'w-11 h-11 rounded-full ring-2 ring-orange-500 object-cover' ) ); ?>
								<div>
									<div class="font-bold text-sm text-neutral-900 dark:text-white"><?php the_author(); ?></div>
									<div class="text-xs text-neutral-500 dark:text-neutral-400"><?php esc_html_e( 'DefencePostInd Editorial Desk', 'defencepostind' ); ?></div>
								</div>
							</div>
							<div class="flex items-center gap-4 text-xs text-neutral-500 dark:text-neutral-400">
								<span class="flex items-center gap-1">
									<?php echo defencepostind_icon( 'eye', 'w-4 h-4' ); ?>
									<?php echo esc_html( defencepostind_get_views() ); ?> <?php esc_html_e( 'views', 'defencepostind' ); ?>
								</span>
								<span class="flex items-center gap-1">
									<?php echo defencepostind_icon( 'message', 'w-4 h-4' ); ?>
									<?php echo esc_html( (string) get_comments_number() ); ?>
								</span>
							</div>
						</div>

						<!-- Featured Image -->
						<figure class="my-6 rounded-2xl overflow-hidden shadow-md border border-gray-200 dark:border-neutral-800 bg-neutral-900">
							<img src="<?php echo esc_url( $featured_img ); ?>" alt="<?php echo esc_attr( $post_title ); ?>" class="w-full max-h-[480px] object-cover">
							<?php if ( has_post_thumbnail() && get_the_post_thumbnail_caption() ) : ?>
								<figcaption class="p-3 text-xs text-neutral-500 dark:text-neutral-400 bg-gray-50 dark:bg-neutral-800/60 border-t border-gray-200 dark:border-neutral-700 italic">
									<?php echo esc_html( get_the_post_thumbnail_caption() ); ?>
								</figcaption>
							<?php endif; ?>
						</figure>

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

						<!-- Share Strip -->
						<div class="my-6 p-4 rounded-2xl bg-gray-50 dark:bg-neutral-900/70 border border-gray-200 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3">
							<span class="text-xs font-bold text-neutral-600 dark:text-neutral-300"><?php esc_html_e( 'Share this strategic dossier:', 'defencepostind' ); ?></span>
							<div class="flex items-center gap-2">
								<a href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( $permalink ) . '&text=' . rawurlencode( $post_title ) ); ?>" target="_blank" rel="noreferrer" class="px-3 py-1.5 rounded-lg bg-white dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:text-sky-500 border border-gray-200 dark:border-neutral-700">X / Twitter</a>
								<a href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $permalink ) ); ?>" target="_blank" rel="noreferrer" class="px-3 py-1.5 rounded-lg bg-white dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:text-blue-600 border border-gray-200 dark:border-neutral-700">Facebook</a>
								<a href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $permalink ) ); ?>" target="_blank" rel="noreferrer" class="px-3 py-1.5 rounded-lg bg-white dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:text-blue-500 border border-gray-200 dark:border-neutral-700">LinkedIn</a>
							</div>
						</div>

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

			<!-- Sticky Sidebar (4 cols) -->
			<div class="lg:col-span-4">
				<div class="sticky top-20">
					<?php get_sidebar(); ?>
				</div>
			</div>

		</div>
	<?php endwhile; ?>
</main>

<!-- Copy Toast -->
<div id="dpi-copy-toast" class="fixed bottom-6 right-6 z-50 hidden bg-neutral-900 text-white px-4 py-2.5 rounded-xl shadow-2xl items-center gap-2 text-xs font-semibold border border-neutral-700">
	<span><?php esc_html_e( 'Article URL copied to clipboard!', 'defencepostind' ); ?></span>
</div>

<?php
get_footer();
