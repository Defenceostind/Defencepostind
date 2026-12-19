<?php
/**
 * Native WordPress Comments Template styled for DefencePostInd
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
	return;
}
?>

<section id="comments" class="my-10 pt-8 border-t border-gray-200 dark:border-neutral-800">
	<div class="flex items-center justify-between mb-6">
		<h3 class="font-serif font-bold text-lg sm:text-xl text-neutral-900 dark:text-white flex items-center gap-2">
			<?php echo defencepostind_icon( 'message', 'w-5 h-5 text-orange-600' ); ?>
			<span>
				<?php
				printf(
					/* translators: %s: comment count */
					esc_html__( 'Defense Community Discussion (%s)', 'defencepostind' ),
					esc_html( number_format_i18n( get_comments_number() ) )
				);
				?>
			</span>
		</h3>
	</div>

	<?php if ( have_comments() ) : ?>
		<ol class="flex flex-col gap-4 list-none p-0 m-0 mb-8">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 36,
					'callback'    => function ( $comment, $args, $depth ) {
						?>
						<li <?php comment_class( 'p-4 rounded-xl bg-gray-50 dark:bg-[#0D131F] border border-gray-200 dark:border-neutral-800' ); ?> id="comment-<?php comment_ID(); ?>">
							<div class="flex items-center justify-between gap-2 mb-2">
								<div class="flex items-center gap-2.5">
									<?php echo get_avatar( $comment, 32, '', '', array( 'class' => 'w-8 h-8 rounded-full object-cover' ) ); ?>
									<div>
										<span class="font-bold text-xs text-neutral-900 dark:text-white block"><?php comment_author_link(); ?></span>
										<span class="text-[10px] text-neutral-400"><?php echo esc_html( get_comment_date() . ' ' . get_comment_time() ); ?></span>
									</div>
								</div>
								<div class="text-xs font-semibold text-orange-600">
									<?php
									comment_reply_link(
										array_merge(
											$args,
											array(
												'depth'     => $depth,
												'max_depth' => $args['max_depth'],
											)
										)
									);
									?>
								</div>
							</div>
							<div class="text-xs sm:text-sm text-neutral-700 dark:text-neutral-300 pl-10 dpi-prose">
								<?php comment_text(); ?>
							</div>
						</li>
						<?php
					},
				)
			);
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php
	if ( comments_open() ) :
		comment_form(
			array(
				'class_container'      => 'p-5 rounded-2xl bg-gray-50 dark:bg-[#0D131F] border border-gray-200 dark:border-neutral-800',
				'title_reply_before'   => '<h4 id="reply-title" class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300 mb-3">',
				'title_reply_after'    => '</h4>',
				'class_submit'         => 'px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs transition-colors cursor-pointer',
				'label_submit'         => __( 'Post Strategic Comment', 'defencepostind' ),
				'comment_field'        => '<p class="mb-3"><label for="comment" class="screen-reader-text">' . esc_html__( 'Comment', 'defencepostind' ) . '</label><textarea id="comment" name="comment" rows="3" required placeholder="' . esc_attr__( 'Share your strategic perspective...', 'defencepostind' ) . '" class="w-full px-3.5 py-2.5 rounded-xl text-xs sm:text-sm bg-white dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 text-neutral-900 dark:text-white focus:outline-none focus:border-orange-500"></textarea></p>',
			)
		);
	endif;
	?>
</section>
