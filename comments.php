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
		$dpi_commenter = wp_get_current_commenter();
		$dpi_req       = (bool) get_option( 'require_name_email' );
		$dpi_req_attr  = $dpi_req ? ' required' : '';
		$dpi_req_mark  = $dpi_req ? ' <span class="text-orange-600">*</span>' : '';

		comment_form(
			array(
				'class_container'      => 'dpi-comment-respond p-5 sm:p-6 rounded-2xl bg-gray-50 dark:bg-[#0D131F] border border-gray-200 dark:border-neutral-800',
				'title_reply_before'   => '<h4 id="reply-title" class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300 mb-2">',
				'title_reply_after'    => '</h4>',
				'comment_notes_before' => '<p class="text-xs text-neutral-500 dark:text-neutral-400 mb-4">' . esc_html__( 'Your email address will not be published. Required fields are marked *', 'defencepostind' ) . '</p>',
				'class_submit'         => 'px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs transition-colors cursor-pointer shadow-xs',
				'label_submit'         => __( 'Post Strategic Comment', 'defencepostind' ),
				'comment_field'        => '<div class="mb-3.5"><label for="comment" class="dpi-comment-label">' . esc_html__( 'Comment', 'defencepostind' ) . ' <span class="text-orange-600">*</span></label><textarea id="comment" name="comment" rows="4" required placeholder="' . esc_attr__( 'Share your strategic perspective...', 'defencepostind' ) . '" class="dpi-comment-input"></textarea></div>',
				'fields'               => array(
					'author'  => '<div class="dpi-comment-grid"><div class="dpi-comment-field"><label for="author" class="dpi-comment-label">' . esc_html__( 'Name', 'defencepostind' ) . $dpi_req_mark . '</label><input id="author" name="author" type="text" value="' . esc_attr( $dpi_commenter['comment_author'] ) . '" placeholder="' . esc_attr__( 'Your name or callsign', 'defencepostind' ) . '" class="dpi-comment-input"' . $dpi_req_attr . '></div>',
					'email'   => '<div class="dpi-comment-field"><label for="email" class="dpi-comment-label">' . esc_html__( 'Email', 'defencepostind' ) . $dpi_req_mark . '</label><input id="email" name="email" type="email" value="' . esc_attr( $dpi_commenter['comment_author_email'] ) . '" placeholder="' . esc_attr__( 'you@example.com', 'defencepostind' ) . '" class="dpi-comment-input"' . $dpi_req_attr . '></div></div>',
					'url'     => '',
					'cookies' => '<label for="wp-comment-cookies-consent" class="dpi-comment-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . ( empty( $dpi_commenter['comment_author_email'] ) ? '' : ' checked="checked"' ) . '><span>' . esc_html__( 'Save my name and email in this browser for the next time I comment.', 'defencepostind' ) . '</span></label>',
				),
			)
		);
	endif;
	?>
</section>
