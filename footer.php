<?php
/**
 * Theme Footer: Exact 4-Column DefencePostInd Footer + Search Modal + Bookmarks Drawer
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dpi_uri       = get_template_directory_uri();
$dpi_desks     = defencepostind_default_desks();
$dpi_twitter   = get_theme_mod( 'dpi_social_twitter', 'https://twitter.com' );
$dpi_youtube   = get_theme_mod( 'dpi_social_youtube', 'https://youtube.com' );
$dpi_facebook  = get_theme_mod( 'dpi_social_facebook', 'https://facebook.com' );
$dpi_instagram = get_theme_mod( 'dpi_social_instagram', 'https://instagram.com' );
$dpi_recent    = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
	)
);
$about_page   = get_page_by_path( 'about' );
$contact_page = get_page_by_path( 'contact' );
$quizzes_page = get_page_by_path( 'quizzes' );
?>

	<!-- 4-Column Rich Footer (exact Footer.tsx) -->
	<footer id="defencepost-footer" class="bg-slate-50 dark:bg-[#0A0E17] text-neutral-700 dark:text-neutral-300 border-t border-gray-200 dark:border-neutral-800 transition-colors duration-200 mt-10">
		<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 lg:py-16">
			<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8">

				<!-- Column 1: Brand & Mission -->
				<div class="lg:col-span-3 flex flex-col justify-between gap-6">
					<div class="flex flex-col gap-3 sm:gap-4">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-block">
							<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-full.svg' ); ?>" alt="DEFENCEPOSTIND" width="210" height="56" loading="lazy" class="h-12 sm:h-14 w-auto object-contain drop-shadow-lg">
						</a>
						<p class="text-xs text-neutral-600 dark:text-neutral-400 leading-relaxed">
							<?php esc_html_e( "India's authoritative defence and national security blogging platform delivering tactical intelligence, aerospace analysis, weapon system reviews, and strategic geopolitical dispatches.", 'defencepostind' ); ?>
						</p>
						<div class="flex items-center gap-2 p-2.5 rounded-xl bg-white dark:bg-neutral-900/90 border border-gray-200 dark:border-neutral-800 text-[11px] text-neutral-700 dark:text-neutral-300 shadow-xs">
							<?php echo defencepostind_icon( 'shield', 'w-4 h-4 text-orange-600 dark:text-orange-500 shrink-0' ); ?>
							<span><?php esc_html_e( 'Verified Strategic Standards • Unclassified OSINT Desk', 'defencepostind' ); ?></span>
						</div>
					</div>

					<div class="flex flex-col gap-2">
						<span class="text-[10px] font-bold text-neutral-500 dark:text-neutral-400 uppercase tracking-wider"><?php esc_html_e( 'Connect With Intelligence Desk', 'defencepostind' ); ?></span>
						<div class="flex items-center gap-2.5">
							<a href="<?php echo esc_url( $dpi_twitter ); ?>" target="_blank" rel="noreferrer" aria-label="X / Twitter" class="w-8 h-8 rounded-lg bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 hover:bg-gray-100 dark:hover:bg-neutral-800 hover:text-black dark:hover:text-white flex items-center justify-center transition-all hover:scale-105 border border-gray-200 dark:border-neutral-800 shadow-xs">
								<?php echo defencepostind_icon( 'twitter', 'w-4 h-4' ); ?>
							</a>
							<a href="<?php echo esc_url( $dpi_youtube ); ?>" target="_blank" rel="noreferrer" aria-label="YouTube" class="w-8 h-8 rounded-lg bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 hover:bg-red-600 hover:text-white flex items-center justify-center transition-all hover:scale-105 border border-gray-200 dark:border-neutral-800 shadow-xs">
								<?php echo defencepostind_icon( 'youtube', 'w-4 h-4' ); ?>
							</a>
							<a href="<?php echo esc_url( $dpi_facebook ); ?>" target="_blank" rel="noreferrer" aria-label="Facebook" class="w-8 h-8 rounded-lg bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 hover:bg-blue-600 hover:text-white flex items-center justify-center transition-all hover:scale-105 border border-gray-200 dark:border-neutral-800 shadow-xs">
								<?php echo defencepostind_icon( 'facebook', 'w-4 h-4' ); ?>
							</a>
							<a href="<?php echo esc_url( $dpi_instagram ); ?>" target="_blank" rel="noreferrer" aria-label="Instagram" class="w-8 h-8 rounded-lg bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 hover:bg-orange-600 hover:text-white flex items-center justify-center transition-all hover:scale-105 border border-gray-200 dark:border-neutral-800 shadow-xs">
								<?php echo defencepostind_icon( 'instagram', 'w-4 h-4' ); ?>
							</a>
						</div>
					</div>
				</div>

				<!-- Column 2: Defense Desks & Domains -->
				<div class="lg:col-span-4 flex flex-col justify-between gap-4">
					<div>
						<div class="flex items-center justify-between pb-3 mb-3 sm:mb-4 border-b border-gray-200 dark:border-neutral-800">
							<h4 class="font-serif font-bold text-sm tracking-wide text-neutral-900 dark:text-white uppercase"><?php esc_html_e( 'Defense Desks & Domains', 'defencepostind' ); ?></h4>
							<span class="w-6 h-0.5 bg-orange-600 rounded-full"></span>
						</div>
						<div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
							<?php
							foreach ( $dpi_desks as $slug => $meta ) :
								$term = get_category_by_slug( $slug );
								$url  = $term ? get_category_link( $term->term_id ) : home_url( '/category/' . $slug . '/' );
								?>
								<a href="<?php echo esc_url( $url ); ?>" class="group flex items-center gap-1.5 py-1.5 px-2 rounded-lg text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
									<span class="w-1.5 h-1.5 rounded-full bg-neutral-400 dark:bg-neutral-600 group-hover:bg-orange-600 dark:group-hover:bg-orange-500 transition-colors shrink-0"></span>
									<span class="truncate text-[11px] sm:text-xs"><?php echo esc_html( $meta['footer'] ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					</div>

					<a href="<?php echo esc_url( $quizzes_page ? get_permalink( $quizzes_page ) : home_url( '/' ) ); ?>" class="w-full group flex items-center justify-between p-2.5 rounded-xl bg-orange-50/90 hover:bg-orange-100/90 dark:bg-orange-950/30 dark:hover:bg-orange-950/50 border border-orange-200 dark:border-orange-900/50 text-orange-950 dark:text-orange-200 transition-all shadow-xs">
						<div class="flex items-center gap-2.5 min-w-0">
							<div class="w-7 h-7 rounded-lg bg-orange-600 text-white flex items-center justify-center shrink-0">
								<?php echo defencepostind_icon( 'award', 'w-3.5 h-3.5' ); ?>
							</div>
							<div class="flex flex-col min-w-0">
								<span class="font-bold text-xs text-orange-950 dark:text-orange-300 group-hover:text-orange-600 truncate"><?php esc_html_e( 'Defence Quizzes & Archives', 'defencepostind' ); ?></span>
								<span class="text-[10px] text-orange-800 dark:text-orange-300 truncate"><?php esc_html_e( 'Test Strategic Knowledge & Read Dossiers', 'defencepostind' ); ?></span>
							</div>
						</div>
						<span class="px-2 py-0.5 text-[9px] font-black uppercase rounded bg-orange-600 text-white shrink-0 ml-2"><?php esc_html_e( 'Open', 'defencepostind' ); ?></span>
					</a>
				</div>

				<!-- Column 3: Editorial & Intelligence -->
				<div class="lg:col-span-3 flex flex-col">
					<div class="flex items-center justify-between pb-3 mb-3 sm:mb-4 border-b border-gray-200 dark:border-neutral-800">
						<h4 class="font-serif font-bold text-sm tracking-wide text-neutral-900 dark:text-white uppercase"><?php esc_html_e( 'Editorial & Intelligence', 'defencepostind' ); ?></h4>
						<span class="w-6 h-0.5 bg-orange-600 rounded-full"></span>
					</div>

					<?php if ( has_nav_menu( 'footer' ) ) : ?>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'menu_class'     => 'flex flex-col gap-1 text-xs list-none p-0 m-0',
							)
						);
						?>
					<?php else : ?>
						<div class="flex flex-col gap-1 text-xs">
							<a href="<?php echo esc_url( $about_page ? get_permalink( $about_page ) : home_url( '/' ) ); ?>" class="group flex items-center justify-between py-2 px-2.5 rounded-lg text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
								<span class="flex items-center gap-2.5"><?php echo defencepostind_icon( 'info', 'w-3.5 h-3.5 text-neutral-500 group-hover:text-orange-600' ); ?><span class="font-medium"><?php esc_html_e( 'About DefencePostInd', 'defencepostind' ); ?></span></span>
								<?php echo defencepostind_icon( 'chev-right', 'w-3.5 h-3.5 text-neutral-400' ); ?>
							</a>
							<a href="<?php echo esc_url( $contact_page ? get_permalink( $contact_page ) : home_url( '/' ) ); ?>" class="group flex items-center justify-between py-2 px-2.5 rounded-lg text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
								<span class="flex items-center gap-2.5"><?php echo defencepostind_icon( 'send', 'w-3.5 h-3.5 text-neutral-500 group-hover:text-orange-600' ); ?><span class="font-medium"><?php esc_html_e( 'Confidential Strategic Tips', 'defencepostind' ); ?></span></span>
								<span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-orange-100 dark:bg-orange-950 text-orange-700 dark:text-orange-400 border border-orange-200 dark:border-orange-800/60">Encrypted</span>
							</a>
							<a href="#dpi-newsletter-card" class="group flex items-center justify-between py-2 px-2.5 rounded-lg text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
								<span class="flex items-center gap-2.5"><?php echo defencepostind_icon( 'mail', 'w-3.5 h-3.5 text-neutral-500 group-hover:text-orange-600' ); ?><span class="font-medium"><?php esc_html_e( 'Morning 06:00 Dispatch', 'defencepostind' ); ?></span></span>
								<span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">Daily</span>
							</a>
							<?php if ( $quizzes_page ) : ?>
								<a href="<?php echo esc_url( get_permalink( $quizzes_page ) ); ?>" class="group flex items-center justify-between py-2 px-2.5 rounded-lg text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
									<span class="flex items-center gap-2.5"><?php echo defencepostind_icon( 'award', 'w-3.5 h-3.5 text-orange-600' ); ?><span class="font-medium"><?php esc_html_e( 'Defence Quiz Arena', 'defencepostind' ); ?></span></span>
									<span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-orange-600 text-white">Live</span>
								</a>
							<?php endif; ?>
							<a href="<?php echo esc_url( admin_url() ); ?>" class="group flex items-center justify-between py-2 px-2.5 rounded-lg text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-all">
								<span class="flex items-center gap-2.5"><?php echo defencepostind_icon( 'shield', 'w-3.5 h-3.5 text-orange-600 dark:text-orange-400' ); ?><span class="font-medium"><?php esc_html_e( 'Editorial Writer Portal', 'defencepostind' ); ?></span></span>
								<span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300 border border-sky-200 dark:border-sky-800/60">CMS</span>
							</a>
						</div>
					<?php endif; ?>
				</div>

				<!-- Column 4: Flash Briefs -->
				<div class="lg:col-span-2 flex flex-col">
					<div class="flex items-center justify-between pb-3 mb-3 sm:mb-4 border-b border-gray-200 dark:border-neutral-800">
						<h4 class="font-serif font-bold text-sm tracking-wide text-neutral-900 dark:text-white uppercase"><?php esc_html_e( 'Flash Briefs', 'defencepostind' ); ?></h4>
						<span class="w-6 h-0.5 bg-orange-600 rounded-full"></span>
					</div>
					<div class="flex flex-col gap-3">
						<?php foreach ( $dpi_recent as $rpost ) : ?>
							<a href="<?php echo esc_url( get_permalink( $rpost->ID ) ); ?>" class="flex items-start gap-2.5 group p-1.5 -m-1 rounded-lg hover:bg-gray-200/60 dark:hover:bg-neutral-900 transition-colors">
								<img src="<?php echo esc_url( defencepostind_post_image_url( $rpost->ID, 'thumbnail' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $rpost->ID ) ); ?>" width="48" height="44" loading="lazy" decoding="async" class="w-12 h-11 rounded-lg object-cover shrink-0 group-hover:scale-105 transition-transform border border-gray-200 dark:border-neutral-800">
								<div class="min-w-0 flex-1">
									<h5 class="font-serif font-bold text-[11px] text-neutral-900 dark:text-neutral-300 group-hover:text-orange-600 dark:group-hover:text-orange-400 line-clamp-2 leading-tight"><?php echo esc_html( get_the_title( $rpost->ID ) ); ?></h5>
									<span class="text-[10px] text-neutral-500 mt-0.5 block"><?php echo esc_html( defencepostind_time_ago( $rpost->ID ) ); ?></span>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</div>

			</div>
		</div>

		<!-- Bottom Legal Bar -->
		<div class="border-t border-gray-200 dark:border-neutral-900 bg-slate-100 dark:bg-black/60 py-4 sm:py-5 text-[11px] sm:text-xs text-neutral-600 dark:text-neutral-400">
			<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-3 sm:gap-4 text-center md:text-left">
				<div class="flex flex-col sm:flex-row flex-wrap items-center justify-center md:justify-start gap-x-3 gap-y-1.5">
					<span class="font-medium">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> (DPI). Indian Defence &bull; Aerospace &bull; Strategic Intelligence.</span>
				</div>
				<button type="button" id="dpi-back-to-top" class="inline-flex items-center gap-1.5 text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white font-semibold bg-white dark:bg-neutral-900 hover:bg-gray-100 dark:hover:bg-neutral-800 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-neutral-800 shadow-xs cursor-pointer text-xs">
					<span><?php esc_html_e( 'Back to top', 'defencepostind' ); ?></span>
					<?php echo defencepostind_icon( 'arrow-up', 'w-3.5 h-3.5 text-orange-600 dark:text-orange-400' ); ?>
				</button>
			</div>
		</div>
	</footer>

</div>

<!-- Search Overlay Modal (Live Search-as-You-Type via WP REST API) -->
<div id="dpi-search-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search strategic dossiers', 'defencepostind' ); ?>" data-rest-base="<?php echo esc_url( rest_url( 'wp/v2/' ) ); ?>" data-photos-base="<?php echo esc_url( $dpi_uri . '/assets/images/photos/' ); ?>" class="fixed inset-0 z-50 hidden items-start justify-center pt-16 sm:pt-24 px-4 bg-neutral-950/85 backdrop-blur-md">
	<div class="w-full max-w-3xl bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-2xl overflow-hidden flex flex-col max-h-[82vh]">
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-3 p-4 sm:p-5 border-b border-gray-200 dark:border-neutral-800 bg-white dark:bg-[#0E1422] shrink-0">
			<?php echo defencepostind_icon( 'search', 'w-5 h-5 text-orange-600 shrink-0' ); ?>
			<input id="dpi-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search defense dossiers, weapon systems, quizzes...', 'defencepostind' ); ?>" class="flex-1 bg-transparent text-sm sm:text-base text-neutral-900 dark:text-white placeholder-neutral-400 focus:outline-none font-medium" autocomplete="off">
			<button type="submit" class="px-4 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer"><?php esc_html_e( 'Search', 'defencepostind' ); ?></button>
			<button type="button" id="dpi-close-search" aria-label="<?php esc_attr_e( 'Close search', 'defencepostind' ); ?>" class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 text-xs font-bold cursor-pointer">ESC</button>
		</form>
		<div class="px-4 sm:px-5 py-2.5 bg-gray-50 dark:bg-[#060910] border-b border-gray-200 dark:border-neutral-800 flex flex-wrap items-center gap-2 text-xs text-neutral-600 dark:text-neutral-400 shrink-0">
			<span class="font-semibold"><?php esc_html_e( 'Tactical Leads:', 'defencepostind' ); ?></span>
			<?php foreach ( array( 'AMCA', 'Project 75', 'Zorawar', 'BrahMos', 'Project Kusha', 'Quizzes' ) as $lead ) : ?>
				<button type="button" data-search-lead="<?php echo esc_attr( $lead ); ?>" class="dpi-search-lead px-2.5 py-1 rounded-md bg-gray-200/80 dark:bg-[#151C2C] text-neutral-700 dark:text-neutral-300 hover:bg-orange-100 hover:text-orange-600 dark:hover:bg-neutral-800 dark:hover:text-orange-400 font-medium cursor-pointer transition-colors"><?php echo esc_html( $lead ); ?></button>
			<?php endforeach; ?>
		</div>
		<div id="dpi-search-results" class="flex-1 min-h-0 overflow-y-auto px-4 sm:px-5 divide-y divide-gray-100 dark:divide-neutral-800 bg-white dark:bg-[#0A0E17]"></div>
		<div class="px-4 sm:px-5 py-2.5 bg-gray-50 dark:bg-[#060910] border-t border-gray-200 dark:border-neutral-800 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400 shrink-0">
			<span id="dpi-search-status"><?php esc_html_e( 'Start typing to search live dispatches & quizzes', 'defencepostind' ); ?></span>
			<span class="hidden sm:inline"><?php esc_html_e( 'Enter for all results • ESC to close', 'defencepostind' ); ?></span>
		</div>
	</div>
</div>

<!-- Bookmarks Slide-Over Drawer (matching BookmarksDrawer.tsx) -->
<div id="dpi-bookmarks-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Saved Strategic Dossiers', 'defencepostind' ); ?>" class="fixed inset-0 z-50 hidden justify-end bg-neutral-950/75 backdrop-blur-sm">
	<div class="w-full max-w-md bg-white dark:bg-[#0A0E17] h-full shadow-2xl flex flex-col justify-between border-l border-gray-200 dark:border-neutral-800 overflow-hidden">
		<div class="p-5 border-b border-gray-200 dark:border-neutral-800 flex items-center justify-between shrink-0">
			<div class="flex items-center gap-2.5">
				<div class="p-1.5 bg-orange-600 text-white rounded-lg">
					<?php echo defencepostind_icon( 'bookmark', 'w-4 h-4' ); ?>
				</div>
				<div>
					<h3 class="font-serif font-bold text-lg text-neutral-900 dark:text-white"><?php esc_html_e( 'Saved Strategic Dossiers', 'defencepostind' ); ?></h3>
					<span id="dpi-bookmarks-subtitle" class="text-xs text-neutral-400">0 dossiers archived</span>
				</div>
			</div>
			<button type="button" id="dpi-close-bookmarks" aria-label="Close bookmarks" class="p-2 rounded-lg text-neutral-500 hover:bg-gray-100 dark:hover:bg-neutral-800 cursor-pointer">
				<?php echo defencepostind_icon( 'x', 'w-5 h-5' ); ?>
			</button>
		</div>
		<div id="dpi-bookmarks-list" class="flex-1 overflow-y-auto p-5 divide-y divide-gray-100 dark:divide-neutral-800"></div>
		<div class="p-4 border-t border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-950 flex items-center justify-between shrink-0">
			<button type="button" id="dpi-clear-bookmarks" class="text-xs text-orange-600 dark:text-orange-400 hover:underline font-semibold cursor-pointer"><?php esc_html_e( 'Clear All Archived', 'defencepostind' ); ?></button>
			<span class="text-[11px] text-neutral-400"><?php esc_html_e( 'Saved locally in browser', 'defencepostind' ); ?></span>
		</div>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
