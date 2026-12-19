<?php
/**
 * Sidebar: Exact 5-Card DefencePostInd Sidebar + Native WordPress Widgets Area
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$show_community    = (bool) get_theme_mod( 'dpi_show_community', 1 );
$show_top_dossiers = (bool) get_theme_mod( 'dpi_show_top_dossiers', 1 );
$show_newsletter   = (bool) get_theme_mod( 'dpi_show_newsletter', 1 );
$show_poll         = (bool) get_theme_mod( 'dpi_show_poll', 1 );
$show_tags         = (bool) get_theme_mod( 'dpi_show_tags', 1 );

$community_badge = get_theme_mod( 'dpi_community_badge', '500K+ READERS' );
$social_tiles    = array(
	array(
		'url'   => trim( (string) get_theme_mod( 'dpi_social_twitter', 'https://twitter.com' ) ),
		'count' => get_theme_mod( 'dpi_social_twitter_count', '140K' ),
		'label' => get_theme_mod( 'dpi_social_twitter_label', 'X / Intel Wire' ),
		'icon'  => 'twitter',
		'bg'    => 'bg-black',
	),
	array(
		'url'   => trim( (string) get_theme_mod( 'dpi_social_youtube', 'https://youtube.com' ) ),
		'count' => get_theme_mod( 'dpi_social_youtube_count', '280K' ),
		'label' => get_theme_mod( 'dpi_social_youtube_label', 'Warfare Docs' ),
		'icon'  => 'youtube',
		'bg'    => 'bg-[#FF0000]',
	),
	array(
		'url'   => trim( (string) get_theme_mod( 'dpi_social_facebook', 'https://facebook.com' ) ),
		'count' => get_theme_mod( 'dpi_social_facebook_count', '95K' ),
		'label' => get_theme_mod( 'dpi_social_facebook_label', 'Veterans Desk' ),
		'icon'  => 'facebook',
		'bg'    => 'bg-[#1877F2]',
	),
	array(
		'url'   => trim( (string) get_theme_mod( 'dpi_social_instagram', 'https://instagram.com' ) ),
		'count' => get_theme_mod( 'dpi_social_instagram_count', '115K' ),
		'label' => get_theme_mod( 'dpi_social_instagram_label', 'Visual Feed' ),
		'icon'  => 'instagram',
		'bg'    => 'bg-gradient-to-tr from-amber-500 to-rose-600',
	),
);
$social_tiles    = array_values(
	array_filter(
		$social_tiles,
		function ( $tile ) {
			return '' !== $tile['url'];
		}
	)
);

// Top Most Read Posts (falls back to recent posts if no views tracked yet).
$popular_posts = array();
if ( $show_top_dossiers ) {
	$top_count     = max( 1, min( 10, absint( get_theme_mod( 'dpi_top_dossiers_count', 5 ) ) ) );
	$popular_posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => $top_count,
			'meta_key'       => '_dpi_views',
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
		)
	);
	if ( empty( $popular_posts ) ) {
		$popular_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => $top_count,
			)
		);
	}
}

$tags = $show_tags ? get_tags( array( 'number' => 14, 'orderby' => 'count', 'order' => 'DESC' ) ) : array();
?>

<aside id="defencepost-sidebar" class="flex flex-col gap-6">

	<!-- Dynamic WordPress Widgets (Quiz widgets, Polls, AdSense, Newsletter plugins) -->
	<?php if ( is_active_sidebar( 'primary-sidebar' ) ) : ?>
		<?php dynamic_sidebar( 'primary-sidebar' ); ?>
	<?php endif; ?>

	<!-- 1. Strategic Community & Social Bento Widget (exact Sidebar.tsx) -->
	<?php if ( $show_community && ! empty( $social_tiles ) ) : ?>
		<div class="bg-white dark:bg-[#0A0E17] rounded-2xl p-5 border border-gray-200 dark:border-neutral-800 shadow-sm">
			<div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-neutral-800">
				<h3 class="font-extrabold text-sm text-[#111827] dark:text-white flex items-center gap-2 tracking-tight">
					<?php echo defencepostind_icon( 'radio', 'w-4 h-4 text-orange-600' ); ?>
					<span><?php esc_html_e( 'Strategic Community', 'defencepostind' ); ?></span>
				</h3>
				<?php if ( '' !== trim( (string) $community_badge ) ) : ?>
					<span class="text-[10px] font-mono font-bold text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/60 px-2 py-0.5 rounded">
						<?php echo esc_html( $community_badge ); ?>
					</span>
				<?php endif; ?>
			</div>

			<div class="grid grid-cols-2 gap-2.5">
				<?php foreach ( $social_tiles as $tile ) : ?>
					<a href="<?php echo esc_url( $tile['url'] ); ?>" target="_blank" rel="noreferrer" class="flex items-center gap-2.5 p-2.5 rounded-xl bg-gray-50 dark:bg-neutral-900 text-[#111827] dark:text-neutral-200 hover:bg-orange-50 dark:hover:bg-neutral-800 border border-gray-200/70 dark:border-neutral-700/60 transition-colors">
						<div class="p-1.5 <?php echo esc_attr( $tile['bg'] ); ?> text-white rounded-lg"><?php echo defencepostind_icon( $tile['icon'], 'w-4 h-4' ); ?></div>
						<div class="text-xs min-w-0"><span class="font-bold block truncate"><?php echo esc_html( $tile['count'] ); ?></span><span class="text-[10px] text-neutral-600 dark:text-neutral-400 block truncate"><?php echo esc_html( $tile['label'] ); ?></span></div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- 2. Top Strategic Dossiers -->
	<?php if ( $show_top_dossiers && ! empty( $popular_posts ) ) : ?>
		<div class="bg-white dark:bg-[#0A0E17] rounded-2xl p-5 border border-gray-200 dark:border-neutral-800 shadow-sm">
			<div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-neutral-800">
				<h3 class="font-extrabold text-sm text-[#111827] dark:text-white flex items-center gap-2 tracking-tight">
					<?php echo defencepostind_icon( 'trending', 'w-4 h-4 text-orange-600' ); ?>
					<span><?php esc_html_e( 'Top Strategic Dossiers', 'defencepostind' ); ?></span>
				</h3>
				<span class="text-[10px] font-mono font-bold text-neutral-600 dark:text-neutral-400">24H RANK</span>
			</div>

			<div class="flex flex-col divide-y divide-gray-100 dark:divide-neutral-800">
				<?php foreach ( $popular_posts as $idx => $ppost ) :
					$pcat = defencepostind_get_post_category_meta( $ppost->ID );
					$pimg = defencepostind_post_image_url( $ppost->ID, 'thumbnail' );
					?>
					<a href="<?php echo esc_url( get_permalink( $ppost->ID ) ); ?>" class="py-3 flex items-center gap-3.5 group">
						<span class="w-7 h-7 rounded-xl flex items-center justify-center font-mono font-bold text-xs shrink-0 bg-gray-100 dark:bg-neutral-800 text-gray-700 dark:text-neutral-300 border border-gray-200/60 dark:border-neutral-700/50">
							<?php echo esc_html( (string) ( $idx + 1 ) ); ?>
						</span>
						<div class="w-14 h-14 rounded-xl overflow-hidden shrink-0 bg-gray-100 dark:bg-neutral-800">
							<img src="<?php echo esc_url( $pimg ); ?>" alt="<?php echo esc_attr( get_the_title( $ppost->ID ) ); ?>" width="56" height="56" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
						</div>
						<div class="min-w-0 flex-1">
							<h4 class="text-xs font-bold text-[#111827] dark:text-neutral-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors line-clamp-2 leading-snug tracking-tight">
								<?php echo esc_html( get_the_title( $ppost->ID ) ); ?>
							</h4>
							<div class="flex items-center gap-2 text-[10px] text-neutral-600 dark:text-neutral-400 mt-1">
								<span class="font-bold text-orange-600 dark:text-orange-400 uppercase tracking-wider text-[9px]"><?php echo esc_html( $pcat['name'] ); ?></span>
								<span>&bull;</span>
								<span class="flex items-center gap-0.5">
									<?php echo defencepostind_icon( 'eye', 'w-3 h-3' ); ?>
									<?php echo esc_html( defencepostind_get_views( $ppost->ID ) ); ?>
								</span>
							</div>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- 3. Daily Strategic Briefing Newsletter Card -->
	<?php if ( $show_newsletter ) : ?>
		<div id="dpi-newsletter-card" class="bg-white dark:bg-[#0A0E17] text-neutral-900 dark:text-white rounded-2xl p-6 shadow-sm border border-orange-200/60 dark:border-neutral-800 relative overflow-hidden flex flex-col justify-between">
			<div class="flex items-center gap-2 text-orange-600 text-[10px] font-black uppercase tracking-widest mb-2">
				<?php echo defencepostind_icon( 'mail', 'w-4 h-4' ); ?>
				<span><?php esc_html_e( 'Strategic Daily Dispatch', 'defencepostind' ); ?></span>
			</div>
			<h3 class="font-extrabold text-base text-neutral-900 dark:text-white mb-2 leading-snug tracking-tight">
				<?php echo esc_html( get_theme_mod( 'dpi_nl_heading', 'Receive the daily 06:00 Military & Aerospace intelligence briefing.' ) ); ?>
			</h3>
			<p class="text-xs text-neutral-600 dark:text-neutral-400 mb-4 leading-relaxed">
				<?php echo esc_html( get_theme_mod( 'dpi_nl_subtext', 'Join 85,000+ defense officials, strategists, aerospace engineers, and industry leaders worldwide.' ) ); ?>
			</p>
			<form id="dpi-newsletter-form" class="flex flex-col gap-2.5">
				<input type="email" required placeholder="<?php esc_attr_e( 'Enter institutional / personal email...', 'defencepostind' ); ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-neutral-800/90 text-neutral-900 dark:text-white text-xs placeholder-neutral-400 dark:placeholder-neutral-500 border border-slate-200 dark:border-neutral-700 focus:outline-none focus:border-orange-500 transition-colors">
				<button type="submit" class="w-full py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs transition-colors shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
					<span><?php esc_html_e( 'Subscribe to Daily Dispatch', 'defencepostind' ); ?></span>
					<?php echo defencepostind_icon( 'arrow-right', 'w-3.5 h-3.5' ); ?>
				</button>
				<span class="text-[10px] text-neutral-500 text-center"><?php esc_html_e( 'Unclassified Open Source Intelligence. Unsubscribe anytime.', 'defencepostind' ); ?></span>
			</form>
			<div id="dpi-newsletter-msg" class="hidden flex items-center gap-2 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/80 border border-emerald-300 dark:border-emerald-600 text-emerald-800 dark:text-emerald-300 text-xs font-medium">
				<?php echo defencepostind_icon( 'check', 'w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0' ); ?>
				<span><?php esc_html_e( 'Subscribed! Check your inbox for the daily morning dispatch.', 'defencepostind' ); ?></span>
			</div>
		</div>
	<?php endif; ?>

	<!-- 4. Strategic Readiness Poll -->
	<?php
	if ( $show_poll ) :
		$poll_defaults = array(
			1 => array( 'AMCA 5.5-Gen Stealth Multi-Role Combat Fighter', 4120 ),
			2 => array( 'Project 75-Alpha Indigenous Nuclear Attack Submarines (SSN)', 2780 ),
			3 => array( 'Long-Range Directed Energy Weapons (Laser/Microwave DEWs)', 1240 ),
			4 => array( 'Multi-Tier National Air Defense & BMD Shield (Project Kusha)', 800 ),
		);
		$poll_opts  = array();
		$poll_total = 0;
		foreach ( $poll_defaults as $idx => $def ) {
			$opt_label = trim( (string) get_theme_mod( 'dpi_poll_opt_' . $idx, $def[0] ) );
			if ( '' !== $opt_label ) {
				$opt_votes   = absint( get_theme_mod( 'dpi_poll_votes_' . $idx, $def[1] ) );
				$poll_opts[] = array( 'opt-' . $idx, $opt_label, $opt_votes );
				$poll_total += $opt_votes;
			}
		}
		if ( ! empty( $poll_opts ) ) :
			?>
			<div id="dpi-sidebar-poll" class="bg-white dark:bg-[#0A0E17] rounded-2xl p-5 border border-gray-200 dark:border-neutral-800 shadow-sm">
				<div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-neutral-800">
					<h3 class="font-extrabold text-sm text-[#111827] dark:text-white flex items-center gap-2 tracking-tight">
						<?php echo defencepostind_icon( 'bar-chart', 'w-4 h-4 text-orange-600' ); ?>
						<span><?php esc_html_e( 'Strategic Readiness Poll', 'defencepostind' ); ?></span>
					</h3>
					<span id="dpi-poll-total" class="text-[11px] text-neutral-600 dark:text-neutral-400 font-mono"><?php echo esc_html( (string) $poll_total ); ?> votes</span>
				</div>
				<p class="text-xs sm:text-sm font-bold text-[#111827] dark:text-neutral-200 mb-4 leading-snug tracking-tight">
					<?php echo esc_html( get_theme_mod( 'dpi_poll_question', 'Which next-generation platform is most critical for multi-domain deterrence by 2030?' ) ); ?>
				</p>
				<div class="flex flex-col gap-2.5">
					<?php foreach ( $poll_opts as $po ) : ?>
						<button type="button" data-poll-opt="<?php echo esc_attr( $po[0] ); ?>" data-votes="<?php echo esc_attr( (string) $po[2] ); ?>" class="dpi-poll-opt w-full text-left p-3 rounded-xl border border-gray-200 dark:border-neutral-800 hover:border-orange-400 cursor-pointer bg-gray-50/40 dark:bg-neutral-800/30 transition-all">
							<div class="flex items-center justify-between text-xs gap-2">
								<span class="font-medium text-[#111827] dark:text-neutral-200"><?php echo esc_html( $po[1] ); ?></span>
								<span class="dpi-poll-pct hidden font-bold font-mono text-[#111827] dark:text-white shrink-0 tabular-nums"></span>
							</div>
							<div class="dpi-poll-bar hidden w-full bg-gray-200 dark:bg-neutral-700 h-1.5 rounded-full overflow-hidden mt-1.5">
								<div class="dpi-poll-fill h-full bg-orange-600 transition-all duration-500" style="width: 0%;"></div>
							</div>
						</button>
					<?php endforeach; ?>
				</div>
				<p id="dpi-poll-note" class="text-[11px] text-neutral-600 dark:text-neutral-400 mt-3 text-center">
					<?php esc_html_e( 'Cast your vote to see real-time defense community results.', 'defencepostind' ); ?>
				</p>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<!-- 5. Key Weapon Systems & Tags -->
	<?php if ( $show_tags ) : ?>
		<div class="bg-white dark:bg-[#0A0E17] rounded-2xl p-5 border border-gray-200 dark:border-neutral-800 shadow-sm">
			<div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-neutral-800">
				<h3 class="font-extrabold text-sm text-[#111827] dark:text-white flex items-center gap-2 tracking-tight">
					<?php echo defencepostind_icon( 'tag', 'w-4 h-4 text-orange-600' ); ?>
					<span><?php esc_html_e( 'Key Weapon Systems & Tags', 'defencepostind' ); ?></span>
				</h3>
			</div>
			<div class="flex flex-wrap gap-1.5">
				<?php if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) : ?>
					<?php foreach ( $tags as $t ) : ?>
						<a href="<?php echo esc_url( get_tag_link( $t->term_id ) ); ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-neutral-800 text-gray-700 dark:text-neutral-300 hover:bg-orange-600 hover:text-white dark:hover:bg-orange-600 transition-all border border-gray-200/60 dark:border-neutral-700/50">
							#<?php echo esc_html( $t->name ); ?>
						</a>
					<?php endforeach; ?>
				<?php else : ?>
					<?php foreach ( array( 'AMCA', 'Stealth Fighter', 'P75I', 'Zorawar', 'Project Kusha', 'S-400', 'BrahMos', 'DRDO', 'ISRO', 'MARCOS' ) as $ftag ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 's', $ftag, home_url( '/' ) ) ); ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-neutral-800 text-gray-700 dark:text-neutral-300 hover:bg-orange-600 hover:text-white dark:hover:bg-orange-600 transition-all border border-gray-200/60 dark:border-neutral-700/50">
							#<?php echo esc_html( $ftag ); ?>
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>

</aside>
