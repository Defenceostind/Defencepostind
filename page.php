<?php
/**
 * Standard Page Template (supports Quiz plugins, Contact Forms, About, Gutenberg blocks)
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

		<div class="lg:col-span-8 min-w-0">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-sm p-5 sm:p-8 lg:p-10' ); ?>>
					<header class="pb-5 mb-6 border-b border-gray-200 dark:border-neutral-800">
						<h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-serif text-neutral-950 dark:text-white leading-tight">
							<?php the_title(); ?>
						</h1>
					</header>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="mb-6 rounded-2xl overflow-hidden border border-gray-200 dark:border-neutral-800">
							<?php the_post_thumbnail( 'large', array( 'class' => 'w-full max-h-[420px] object-cover' ) ); ?>
						</div>
					<?php endif; ?>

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

		<div class="lg:col-span-4">
			<div class="sticky top-20">
				<?php get_sidebar(); ?>
			</div>
		</div>

	</div>
</main>

<?php
get_footer();
