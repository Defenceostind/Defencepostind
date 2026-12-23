<?php
/**
 * Theme Header: Exact DefencePostInd TopBar + MainHeader + Sticky Primary Navbar
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dpi_uri       = get_template_directory_uri();
$dpi_defcon    = get_theme_mod( 'dpi_defcon_label', 'DEFCON: NORMAL' );
$dpi_twitter   = get_theme_mod( 'dpi_social_twitter', 'https://twitter.com' );
$dpi_youtube   = get_theme_mod( 'dpi_social_youtube', 'https://youtube.com' );
$dpi_facebook  = get_theme_mod( 'dpi_social_facebook', 'https://facebook.com' );
$dpi_instagram = get_theme_mod( 'dpi_social_instagram', 'https://instagram.com' );
$dpi_ad_cta    = get_theme_mod( 'dpi_ad_cta_url', '' );
if ( empty( $dpi_ad_cta ) ) {
	$contact_page = get_page_by_path( 'contact' );
	$dpi_ad_cta   = $contact_page ? get_permalink( $contact_page ) : home_url( '/' );
}
$dpi_desks      = defencepostind_default_desks();
$dpi_quiz_page  = get_page_by_path( 'quizzes' );
if ( ! $dpi_quiz_page ) {
	$dpi_quiz_page = get_page_by_path( 'quiz' );
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $dpi_uri . '/assets/images/icons/favicon.svg' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-[#F3F4F6] text-[#111827] dark:bg-[#0B0F17] dark:text-neutral-100 antialiased selection:bg-orange-600 selection:text-white transition-colors duration-200' ); ?>>
<?php wp_body_open(); ?>

<div class="min-h-screen w-full max-w-full overflow-x-clip flex flex-col bg-[#F3F4F6] dark:bg-[#0B0F17] text-[#111827] dark:text-neutral-100 transition-colors duration-200">

	<!-- 1. Real-time Top Bar (exact TopBar.tsx) -->
	<div id="newsgo-topbar" class="w-full max-w-full overflow-hidden bg-slate-100/90 dark:bg-[#090D16] text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800/80 transition-colors duration-200 select-none">
		<div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-1 flex items-center justify-between gap-2 sm:gap-3 min-h-[34px]">
			<div class="flex items-center min-w-0">
				<div class="bg-[#E11D48] text-white font-semibold px-2 xs:px-2.5 py-0.5 rounded text-[10px] xs:text-[11px] sm:text-xs tracking-tight flex items-center gap-1 xs:gap-1.5 shadow-xs tabular-nums">
					<?php echo defencepostind_icon( 'clock', 'w-3 h-3 shrink-0 opacity-95 hidden xs:inline-block' ); ?>
					<span id="dpi-live-date" class="font-sans whitespace-nowrap"><?php echo esc_html( wp_date( 'D. M jS, Y' ) ); ?></span>
					<span class="opacity-60 text-[10px]">|</span>
					<span id="dpi-live-time" class="font-mono font-bold tracking-tight whitespace-nowrap text-white"><?php echo esc_html( wp_date( 'h:i:s A' ) ); ?></span>
				</div>
			</div>

			<?php if ( '' !== trim( (string) $dpi_facebook ) || '' !== trim( (string) $dpi_twitter ) || '' !== trim( (string) $dpi_youtube ) || '' !== trim( (string) $dpi_instagram ) ) : ?>
				<div class="flex items-center gap-2 text-slate-500 dark:text-slate-400 text-xs shrink-0">
					<span class="text-[11px] font-medium text-slate-600 dark:text-slate-400 hidden sm:inline"><?php esc_html_e( 'Follow Us:', 'defencepostind' ); ?></span>
					<div class="flex items-center gap-1">
						<?php if ( '' !== trim( (string) $dpi_facebook ) ) : ?>
							<a href="<?php echo esc_url( $dpi_facebook ); ?>" target="_blank" rel="noreferrer" aria-label="Facebook" class="dpi-footer-social-fb p-1 rounded transition-colors">
								<?php echo defencepostind_icon( 'facebook', 'w-3 h-3' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( '' !== trim( (string) $dpi_twitter ) ) : ?>
							<a href="<?php echo esc_url( $dpi_twitter ); ?>" target="_blank" rel="noreferrer" aria-label="Twitter" class="dpi-footer-social-tw p-1 rounded transition-colors">
								<?php echo defencepostind_icon( 'twitter', 'w-3 h-3' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( '' !== trim( (string) $dpi_youtube ) ) : ?>
							<a href="<?php echo esc_url( $dpi_youtube ); ?>" target="_blank" rel="noreferrer" aria-label="YouTube" class="dpi-footer-social-yt p-1 rounded transition-colors">
								<?php echo defencepostind_icon( 'youtube', 'w-3.5 h-3.5' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( '' !== trim( (string) $dpi_instagram ) ) : ?>
							<a href="<?php echo esc_url( $dpi_instagram ); ?>" target="_blank" rel="noreferrer" aria-label="Instagram" class="dpi-footer-social-ig p-1 rounded transition-colors">
								<?php echo defencepostind_icon( 'instagram', 'w-3 h-3' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- 2. Main Brand Header with Weather & Multipurpose Strategic Desk Card (exact MainHeader.tsx) -->
	<header id="defencepost-main-header" class="w-full max-w-full bg-white dark:bg-[#070A10] border-b border-gray-200 dark:border-neutral-800/90 transition-colors duration-200 relative z-[45]">
		<div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2.5 sm:py-3.5">
			<div class="flex flex-col lg:flex-row items-center lg:items-center justify-between gap-3 lg:gap-5 w-full max-w-full">

				<!-- LEFT: Brand Identity & Quick Strategic Context -->
				<div class="flex flex-col items-center lg:items-start shrink-0">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center group focus:outline-none text-left transition-transform hover:scale-[1.01]" title="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						<?php if ( has_custom_logo() ) : ?>
							<div class="h-12 sm:h-14 flex items-center [&>img]:max-h-14 [&>img]:w-auto">
								<?php the_custom_logo(); ?>
							</div>
						<?php else : ?>
							<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-full.svg?ver=' . DPI_THEME_VERSION ); ?>" alt="DEFENCEPOSTIND - NEWS - ANALYSIS - STRATEGY" width="210" height="56" class="h-12 sm:h-14 w-auto max-w-full object-contain">
						<?php endif; ?>
					</a>

					<!-- Strategic Context Strip: DEFCON + Desk Date + Interactive Weather Pill -->
					<div class="flex flex-wrap items-center justify-center lg:justify-start gap-1.5 sm:gap-2 mt-1.5 text-xs">
						<div class="flex items-center gap-1.5 px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-900/60 text-[11px] font-bold">
							<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
							<span><?php echo esc_html( $dpi_defcon ); ?></span>
						</div>

						<span class="text-neutral-300 dark:text-neutral-700 hidden sm:inline">&bull;</span>

						<div class="hidden sm:flex items-center gap-1.5 text-[11px] font-semibold text-neutral-500 dark:text-neutral-400">
							<?php echo defencepostind_icon( 'radio', 'w-3.5 h-3.5 text-orange-500' ); ?>
							<span><?php esc_html_e( 'Global Strategic Desk', 'defencepostind' ); ?></span>
						</div>

						<!-- Interactive Weather Pill + Dropdown Flyout -->
						<div class="relative z-50" id="dpi-weather-wrap">
							<button type="button" id="dpi-weather-trigger" aria-expanded="false" title="<?php esc_attr_e( 'Toggle local command weather', 'defencepostind' ); ?>" class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-gray-100 dark:bg-[#121824] hover:bg-gray-200 dark:hover:bg-neutral-800 border border-gray-200/80 dark:border-neutral-800 transition-colors cursor-pointer group">
								<?php echo defencepostind_icon( 'cloud-sun', 'w-3.5 h-3.5 text-amber-500 shrink-0' ); ?>
								<span id="dpi-weather-temp" class="font-bold text-[11px] text-neutral-800 dark:text-neutral-200">28&deg;C</span>
								<span id="dpi-weather-city" class="text-[10px] text-neutral-600 dark:text-neutral-400 font-medium truncate max-w-[95px] sm:max-w-[120px]">New Delhi (HQ)</span>
								<span id="dpi-weather-caret" aria-hidden="true" class="text-[9px] text-neutral-500 group-hover:text-orange-600 transition-transform duration-200">&#9660;</span>
							</button>

							<div id="dpi-weather-flyout" class="hidden fixed inset-x-3.5 top-20 sm:absolute sm:inset-x-auto sm:top-full sm:left-0 sm:mt-2.5 w-auto sm:w-80 bg-white dark:bg-[#0C111C] rounded-2xl shadow-2xl border border-gray-200 dark:border-neutral-700/80 p-4 z-50">
								<div class="flex items-start justify-between gap-2 pb-3 border-b border-gray-100 dark:border-neutral-800/80">
									<div class="min-w-0">
										<div class="flex items-center gap-1.5">
											<?php echo defencepostind_icon( 'map-pin', 'w-3.5 h-3.5 text-orange-600 dark:text-orange-400 shrink-0' ); ?>
											<h4 id="dpi-wf-city" class="font-bold text-sm text-neutral-900 dark:text-white truncate">New Delhi (HQ)</h4>
										</div>
										<p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5 flex items-center gap-1.5">
											<span id="dpi-wf-cond">Partly Cloudy</span>
											<span>&bull;</span>
											<span id="dpi-wf-status" class="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">Command Telemetry</span>
										</p>
									</div>
									<div class="flex items-center gap-0.5 shrink-0">
										<button type="button" id="dpi-weather-locate" class="p-1 rounded-lg text-neutral-500 hover:text-orange-600 dark:hover:text-orange-400 cursor-pointer" aria-label="Detect my location" title="<?php esc_attr_e( 'Use my exact location', 'defencepostind' ); ?>">
											<?php echo defencepostind_icon( 'crosshair', 'w-3.5 h-3.5' ); ?>
										</button>
										<button type="button" id="dpi-weather-close" class="p-1 rounded-lg text-neutral-500 hover:text-neutral-700 dark:hover:text-white cursor-pointer" aria-label="Close weather">
											<?php echo defencepostind_icon( 'x', 'w-3.5 h-3.5' ); ?>
										</button>
									</div>
								</div>
								<div class="flex items-center justify-between my-3">
									<div class="flex items-center gap-3">
										<div class="p-2.5 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 border border-orange-200/50 dark:border-orange-900/40">
											<?php echo defencepostind_icon( 'cloud-sun', 'w-5 h-5 text-amber-500' ); ?>
										</div>
										<div>
											<div id="dpi-wf-temp" class="text-2xl font-black text-neutral-900 dark:text-white leading-none">28&deg;C</div>
											<span id="dpi-wf-hl" class="text-[11px] text-neutral-400 font-medium mt-0.5 block">H: 32&deg; &bull; L: 24&deg;</span>
										</div>
									</div>
									<div class="text-right text-[11px] text-neutral-500 dark:text-neutral-400 space-y-0.5">
										<div>Humidity: <span id="dpi-wf-hum" class="font-semibold text-neutral-900 dark:text-white">54%</span></div>
										<div>Wind: <span id="dpi-wf-wind" class="font-semibold text-neutral-900 dark:text-white">11 km/h</span></div>
									</div>
								</div>
								<div class="pt-2.5 border-t border-gray-100 dark:border-neutral-800/80">
									<div class="flex items-center justify-between mb-2">
										<span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider">4-Day Weather Forecast</span>
										<span class="text-[9px] text-orange-500 font-semibold">Live Feed</span>
									</div>
									<div id="dpi-wf-days" class="grid grid-cols-4 gap-1.5 text-center">
										<div class="p-1.5 rounded-lg bg-gray-50 dark:bg-[#121824] border border-gray-100 dark:border-neutral-800 text-[10px]"><span class="text-neutral-500 block">Thu</span><span class="font-bold text-neutral-900 dark:text-white">30&deg;</span></div>
										<div class="p-1.5 rounded-lg bg-gray-50 dark:bg-[#121824] border border-gray-100 dark:border-neutral-800 text-[10px]"><span class="text-neutral-500 block">Fri</span><span class="font-bold text-neutral-900 dark:text-white">29&deg;</span></div>
										<div class="p-1.5 rounded-lg bg-gray-50 dark:bg-[#121824] border border-gray-100 dark:border-neutral-800 text-[10px]"><span class="text-neutral-500 block">Sat</span><span class="font-bold text-neutral-900 dark:text-white">27&deg;</span></div>
										<div class="p-1.5 rounded-lg bg-gray-50 dark:bg-[#121824] border border-gray-100 dark:border-neutral-800 text-[10px]"><span class="text-neutral-500 block">Sun</span><span class="font-bold text-neutral-900 dark:text-white">31&deg;</span></div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- RIGHT: Multipurpose Strategic Desk Card -->
				<?php
				$dpi_header_ad_html = function_exists( 'defencepostind_render_ad_slot' ) ? defencepostind_render_ad_slot( 'header_leaderboard' ) : '';
				$dpi_show_ad_tab    = '' !== trim( $dpi_header_ad_html );
				$dpi_show_expo      = 1 === (int) get_theme_mod( 'dpi_expo_enabled', 1 );
				$dpi_expo_tab_label = trim( (string) get_theme_mod( 'dpi_expo_tab_label', 'Defense Expo' ) ) ?: __( 'Defense Expo', 'defencepostind' );
				$dpi_show_spot2     = 1 === (int) get_theme_mod( 'dpi_spot2_enabled', 1 );
				$dpi_spot2_label    = trim( (string) get_theme_mod( 'dpi_spot2_tab_label', 'Strategic Spotlight' ) ) ?: __( 'Strategic Spotlight', 'defencepostind' );
				?>
				<div id="dpi-header-desk-wrap" class="w-full flex-1 max-w-full lg:max-w-2xl xl:max-w-3xl min-w-0 flex flex-col gap-1.5">
					<div class="flex items-center justify-between gap-2 overflow-x-auto no-scrollbar py-0.5">
						<div class="flex items-center gap-1 text-xs shrink-0" role="tablist" aria-label="Header Desk Switcher">
							<?php if ( $dpi_show_ad_tab ) : ?>
								<button type="button" role="tab" data-slot-tab="adSlot" aria-selected="true" class="dpi-slot-tab px-2 xl:px-2.5 py-1 rounded-md text-[11px] xl:text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap bg-orange-600 text-white shadow-xs">
									<?php echo defencepostind_icon( 'megaphone', 'w-3 h-3 shrink-0' ); ?>
									<span><?php esc_html_e( 'Ad Space', 'defencepostind' ); ?></span>
								</button>
							<?php endif; ?>
							<button type="button" role="tab" data-slot-tab="market" aria-selected="<?php echo $dpi_show_ad_tab ? 'false' : 'true'; ?>" class="dpi-slot-tab px-2 xl:px-2.5 py-1 rounded-md text-[11px] xl:text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap <?php echo $dpi_show_ad_tab ? 'bg-gray-100 dark:bg-[#121824] text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white' : 'bg-orange-600 text-white shadow-xs'; ?>">
								<?php echo defencepostind_icon( 'trending', 'w-3 h-3 shrink-0 text-emerald-600 dark:text-emerald-400' ); ?>
								<span><?php esc_html_e( 'Defense Stocks', 'defencepostind' ); ?></span>
							</button>
							<?php if ( $dpi_show_expo ) : ?>
								<button type="button" role="tab" data-slot-tab="expo" aria-selected="false" class="dpi-slot-tab px-2 xl:px-2.5 py-1 rounded-md text-[11px] xl:text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap bg-gray-100 dark:bg-[#121824] text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white">
									<?php echo defencepostind_icon( 'sparkles', 'w-3 h-3 shrink-0 text-amber-600 dark:text-amber-400' ); ?>
									<span><?php echo esc_html( $dpi_expo_tab_label ); ?></span>
								</button>
							<?php endif; ?>
							<?php if ( $dpi_show_spot2 ) : ?>
								<button type="button" role="tab" data-slot-tab="spot2" aria-selected="false" class="dpi-slot-tab px-2 xl:px-2.5 py-1 rounded-md text-[11px] xl:text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap bg-gray-100 dark:bg-[#121824] text-neutral-700 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white">
									<?php echo defencepostind_icon( 'award', 'w-3 h-3 shrink-0 text-orange-600 dark:text-orange-400' ); ?>
									<span><?php echo esc_html( $dpi_spot2_label ); ?></span>
								</button>
							<?php endif; ?>
						</div>
					</div>

					<div id="header-multipurpose-slot" class="w-full bg-slate-50/90 dark:bg-[#0A0E17] rounded-xl border border-gray-200/90 dark:border-neutral-800 p-2 sm:p-2.5 relative overflow-hidden transition-all duration-200 min-h-[72px] flex items-center shadow-xs">
						<?php if ( $dpi_show_ad_tab ) : ?>
							<!-- Panel 1: Ad Space -->
							<div role="tabpanel" data-slot-panel="adSlot" class="w-full">
								<?php echo $dpi_header_ad_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>

						<!-- Panel 2: Defense Stocks (Geo-Based Top Performers + Manual Fallback) -->
						<?php
						$dpi_stk_cfg  = function_exists( 'defencepostind_stocks_get_settings' ) ? defencepostind_stocks_get_settings() : array( 'mode' => 'manual', 'default_region' => 'IN' );
						$dpi_stk_init = null;
						if ( 'auto' === $dpi_stk_cfg['mode'] ) {
							$dpi_stk_cached = get_transient( 'dpi_stocks_cache_' . $dpi_stk_cfg['default_region'] );
							if ( is_array( $dpi_stk_cached ) && ! empty( $dpi_stk_cached['items'] ) ) {
								$dpi_stk_init = $dpi_stk_cached;
							} else {
								$dpi_stk_stale = get_option( 'dpi_stocks_stale_' . $dpi_stk_cfg['default_region'], null );
								if ( is_array( $dpi_stk_stale ) && ! empty( $dpi_stk_stale['items'] ) ) {
									$dpi_stk_init = $dpi_stk_stale;
								}
							}
						}
						$dpi_stk_items = ( is_array( $dpi_stk_init ) && ! empty( $dpi_stk_init['items'] ) )
							? $dpi_stk_init['items']
							: ( function_exists( 'defencepostind_stocks_manual_items' ) ? defencepostind_stocks_manual_items() : array() );
						$dpi_stk_title = ( is_array( $dpi_stk_init ) && ! empty( $dpi_stk_init['regionLabel'] ) )
							? $dpi_stk_init['regionLabel'] . ' — Top Performers'
							: __( 'Defense & Aerospace Equities Benchmark', 'defencepostind' );
						$dpi_stk_exch  = ( is_array( $dpi_stk_init ) && ! empty( $dpi_stk_init['exchanges'] ) )
							? $dpi_stk_init['exchanges']
							: 'BSE · NSE · NYSE';
						?>
						<div role="tabpanel" data-slot-panel="market" id="dpi-stocks-panel" data-stocks-mode="<?php echo esc_attr( $dpi_stk_cfg['mode'] ); ?>" data-stocks-region="<?php echo esc_attr( $dpi_stk_cfg['default_region'] ); ?>" class="w-full<?php echo $dpi_show_ad_tab ? ' hidden' : ''; ?>">
							<div class="flex items-center justify-between gap-2 mb-1.5">
								<div class="flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400 min-w-0">
									<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
									<?php echo defencepostind_icon( 'trending', 'w-3.5 h-3.5 shrink-0' ); ?>
									<span id="dpi-stocks-heading" class="truncate"><?php echo esc_html( $dpi_stk_title ); ?></span>
								</div>
								<span id="dpi-stocks-meta" class="text-[10px] text-neutral-500 dark:text-neutral-400 font-medium shrink-0"><?php echo esc_html( $dpi_stk_exch ); ?></span>
							</div>
							<div id="dpi-stocks-grid" class="dpi-stocks-vscroll">
								<?php foreach ( $dpi_stk_items as $st ) : ?>
									<?php $is_neg = ! empty( $st['isNeg'] ); ?>
									<div class="bg-white dark:bg-[#121824] p-1.5 sm:p-2 rounded-lg border border-gray-200/70 dark:border-neutral-800/90 text-center flex flex-col justify-center tabular-nums">
										<div class="text-[10px] font-semibold text-neutral-500 dark:text-neutral-400 truncate"><?php echo esc_html( $st['label'] ); ?></div>
										<div class="text-xs sm:text-[13px] font-bold text-neutral-900 dark:text-white leading-tight my-0.5"><?php echo esc_html( $st['price'] ); ?></div>
										<div class="text-[10px] font-bold <?php echo $is_neg ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'; ?>"><?php echo esc_html( $st['change'] ); ?></div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Panels 3 & 4: Customizable Header Spotlights (Defense Expo + Spotlight #2) -->
						<?php
						$dpi_fallback_post_url = '';
						$dpi_spotlights        = array();
						if ( $dpi_show_expo ) {
							$dpi_spotlights['expo'] = array(
								'icon'      => 'shield',
								'grad'      => 'from-orange-600 via-amber-600 to-slate-900',
								'badge'     => get_theme_mod( 'dpi_expo_badge', 'Strategic Partner' ),
								'title'     => get_theme_mod( 'dpi_expo_title', 'DefExpo & Aero India Strategic Industry Summit 2026' ),
								'desc'      => get_theme_mod( 'dpi_expo_desc', 'Showcasing next-generation indigenous aerospace platforms, unmanned systems, and naval technologies.' ),
								'cta_label' => get_theme_mod( 'dpi_expo_cta_label', 'Read Special Dossier' ),
								'cta_url'   => trim( (string) get_theme_mod( 'dpi_expo_cta_url', '' ) ),
								'sub_1'     => __( 'Over 800 Global Defense Exhibitors', 'defencepostind' ),
								'sub_2'     => __( 'Make in India Defense Pavilion', 'defencepostind' ),
							);
						}
						if ( $dpi_show_spot2 ) {
							$dpi_spotlights['spot2'] = array(
								'icon'      => 'award',
								'grad'      => 'from-sky-600 via-indigo-700 to-slate-900',
								'badge'     => get_theme_mod( 'dpi_spot2_badge', 'Featured Briefing' ),
								'title'     => get_theme_mod( 'dpi_spot2_title', 'Indian Defence & Aerospace Capabilities 2026' ),
								'desc'      => get_theme_mod( 'dpi_spot2_desc', 'Explore interactive defence quizzes, tactical fleet analyses, and verified OSINT dispatches.' ),
								'cta_label' => get_theme_mod( 'dpi_spot2_cta_label', 'Explore Quizzes' ),
								'cta_url'   => trim( (string) get_theme_mod( 'dpi_spot2_cta_url', '' ) ) ?: home_url( '/quizzes/' ),
								'sub_1'     => __( 'Verified Open-Source Intelligence', 'defencepostind' ),
								'sub_2'     => __( 'Daily Strategic Updates', 'defencepostind' ),
							);
						}

						foreach ( $dpi_spotlights as $sp_key => $sp ) :
							if ( '' === $sp['cta_url'] ) {
								if ( '' === $dpi_fallback_post_url ) {
									$dpi_latest_expo       = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) );
									$dpi_fallback_post_url = ! empty( $dpi_latest_expo[0] ) ? get_permalink( $dpi_latest_expo[0] ) : home_url( '/' );
								}
								$sp['cta_url'] = $dpi_fallback_post_url;
							}
							?>
							<div role="tabpanel" data-slot-panel="<?php echo esc_attr( $sp_key ); ?>" class="w-full hidden">
								<div class="w-full flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5 sm:gap-3 min-w-0">
									<div class="w-full flex items-start sm:items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
										<div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br <?php echo esc_attr( $sp['grad'] ); ?> flex items-center justify-center text-white shrink-0 shadow-sm">
											<?php echo defencepostind_icon( $sp['icon'], 'w-5 h-5 sm:w-6 sm:h-6' ); ?>
										</div>
										<div class="min-w-0 flex-1">
											<div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
												<span class="text-[9px] uppercase font-black text-orange-600 dark:text-orange-400 tracking-wider bg-orange-100 dark:bg-orange-950/80 px-1.5 py-0.5 rounded shrink-0"><?php echo esc_html( $sp['badge'] ); ?></span>
												<span class="text-xs sm:text-sm font-bold text-neutral-900 dark:text-white leading-snug break-words"><?php echo esc_html( $sp['title'] ); ?></span>
											</div>
											<p class="text-[11px] sm:text-xs text-neutral-500 dark:text-neutral-400 leading-snug break-words mt-0.5"><?php echo esc_html( $sp['desc'] ); ?></p>
											<div class="hidden md:flex items-center gap-3 mt-1 text-[10px] text-neutral-500 dark:text-neutral-400 font-medium">
												<span class="flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
													<?php echo defencepostind_icon( 'check', 'w-3 h-3' ); ?> <?php echo esc_html( $sp['sub_1'] ); ?>
												</span>
												<span>&bull;</span>
												<span><?php echo esc_html( $sp['sub_2'] ); ?></span>
											</div>
										</div>
									</div>
									<a href="<?php echo esc_url( $sp['cta_url'] ); ?>" class="shrink-0 self-end sm:self-center bg-orange-600 hover:bg-orange-700 text-white font-bold text-[11px] sm:text-xs px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg flex items-center gap-1.5 transition-colors shadow-xs">
										<span><?php echo esc_html( $sp['cta_label'] ); ?></span>
										<?php echo defencepostind_icon( 'ext', 'w-3 h-3' ); ?>
									</a>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

			</div>
		</div>
	</header>

	<!-- 3. Primary Sticky Navbar (exact Navbar.tsx) -->
	<nav id="defencepost-primary-navbar" class="w-full max-w-full bg-white dark:bg-[#080B11] text-neutral-900 dark:text-white sticky top-0 z-40 border-b border-gray-200 dark:border-neutral-800 shadow-xs transition-all duration-300">
		<div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
			<div class="flex items-center justify-between h-14 gap-2">

				<!-- Left: Brand Emblem (on Homepage: hidden on mobile & desktop until big header logo scrolls off; on inner pages: visible on <lg and sticky on lg+) + Category Links -->
				<?php $dpi_is_home_page = is_front_page() || is_home(); ?>
				<div class="flex items-center gap-1.5 min-w-0 flex-1 overflow-hidden">
					<a id="dpi-sticky-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo $dpi_is_home_page ? ' data-home-sticky="1"' : ''; ?> class="<?php echo $dpi_is_home_page ? 'hidden' : 'flex lg:hidden'; ?> items-center mr-1 sm:mr-2 shrink-0" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-shield.svg?ver=' . DPI_THEME_VERSION ); ?>" alt="DPI" width="32" height="32" class="w-8 h-8 object-contain">
					</a>

					<!-- Desktop Scrollable Navigation Container with Non-Overlapping Scroll Arrows (hidden on <lg; mobile uses pills below Hero) -->
					<div class="hidden lg:flex items-center gap-1.5 min-w-0 flex-1 overflow-hidden">
						<button type="button" id="dpi-nav-left" aria-label="Scroll categories left" class="hidden shrink-0 w-7 h-7 rounded-full bg-white dark:bg-[#0E131F] text-neutral-700 dark:text-neutral-200 hover:text-orange-600 hover:border-orange-400 shadow-xs border border-gray-200 dark:border-neutral-700 items-center justify-center cursor-pointer transition-colors">
							<?php echo defencepostind_icon( 'chev-left', 'w-4 h-4' ); ?>
						</button>

						<div id="dpi-nav-scroll" class="flex-1 min-w-0 flex items-center justify-between gap-1 overflow-x-auto no-scrollbar py-0.5 scroll-smooth">
							<?php if ( has_nav_menu( 'primary' ) ) : ?>
								<?php
								wp_nav_menu(
									array(
										'theme_location' => 'primary',
										'container'      => false,
										'items_wrap'     => '<ul class="w-full flex items-center justify-between gap-1 m-0 p-0 list-none">%3$s</ul>',
										'link_before'    => '<span class="flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[13px] xl:text-sm font-bold tracking-wide whitespace-nowrap text-neutral-700 dark:text-neutral-300 hover:text-orange-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-neutral-800 transition-all">',
										'link_after'     => '</span>',
									)
								);
								?>
							<?php else : ?>
								<?php $is_home_active = is_front_page() || is_home(); ?>
								<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex-1 flex items-center justify-center gap-1.5 px-2 py-1.5 rounded-lg text-[13px] xl:text-sm font-bold whitespace-nowrap transition-all <?php echo $is_home_active ? 'bg-orange-600 text-white shadow-xs' : 'text-neutral-700 dark:text-neutral-300 hover:text-orange-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-neutral-800'; ?>">
									<?php echo defencepostind_icon( 'radar', 'w-4 h-4 shrink-0 ' . ( $is_home_active ? 'text-white' : 'text-orange-500 dark:text-orange-400' ) ); ?>
									<span class="hidden xl:inline"><?php esc_html_e( 'All Intel', 'defencepostind' ); ?></span>
									<span class="xl:hidden"><?php esc_html_e( 'All', 'defencepostind' ); ?></span>
								</a>
								<?php
								foreach ( $dpi_desks as $slug => $meta ) :
									$term   = get_category_by_slug( $slug );
									$href   = $term ? get_category_link( $term->term_id ) : home_url( '/category/' . $slug . '/' );
									$active = $term && is_category( $term->term_id );
									$icon   = isset( $meta['icon'] ) ? $meta['icon'] : 'shield';
									?>
									<a href="<?php echo esc_url( $href ); ?>" class="flex-1 flex items-center justify-center gap-1.5 px-2 py-1.5 rounded-lg text-[13px] xl:text-sm font-bold whitespace-nowrap transition-all <?php echo $active ? 'bg-orange-600 text-white shadow-xs' : 'text-neutral-700 dark:text-neutral-300 hover:text-orange-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-neutral-800'; ?>">
										<?php echo defencepostind_icon( $icon, 'w-4 h-4 shrink-0 ' . ( $active ? 'text-white' : $meta['color'] ) ); ?>
										<span><?php echo esc_html( $meta['short'] ); ?></span>
									</a>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

						<button type="button" id="dpi-nav-right" aria-label="Scroll categories right" class="hidden shrink-0 w-7 h-7 rounded-full bg-white dark:bg-[#0E131F] text-neutral-700 dark:text-neutral-200 hover:text-orange-600 hover:border-orange-400 shadow-xs border border-gray-200 dark:border-neutral-700 items-center justify-center cursor-pointer transition-colors">
							<?php echo defencepostind_icon( 'chev-right', 'w-4 h-4' ); ?>
						</button>
					</div>
				</div>

				<!-- Vertical Separator -->
				<div class="hidden lg:flex items-center self-stretch px-1 shrink-0 py-2" aria-hidden="true">
					<div class="h-6 w-[1.5px] bg-gray-300 dark:bg-neutral-700/80 rounded-full"></div>
				</div>

				<!-- Right Action Icons: Quizzes, Bookmarks, Search, Theme, List/Grid -->
				<div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
					<?php
					$dpi_quiz_url    = $dpi_quiz_page ? get_permalink( $dpi_quiz_page ) : home_url( '/quizzes/' );
					$dpi_quiz_active = $dpi_quiz_page && is_page( $dpi_quiz_page->ID );
					?>
					<a href="<?php echo esc_url( $dpi_quiz_url ); ?>" title="<?php esc_attr_e( 'Defence Quizzes', 'defencepostind' ); ?>" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[13px] font-semibold transition-colors border <?php echo $dpi_quiz_active ? 'bg-orange-600 text-white border-orange-600 shadow-xs' : 'bg-orange-50 hover:bg-orange-100 dark:bg-[#151C2C] dark:hover:bg-[#1C253B] text-orange-800 dark:text-orange-300 border-orange-200/80 dark:border-neutral-700/60'; ?>">
						<?php echo defencepostind_icon( 'award', 'w-4 h-4 ' . ( $dpi_quiz_active ? 'text-white' : 'text-orange-600 dark:text-orange-400' ) ); ?>
						<span><?php esc_html_e( 'Quizzes', 'defencepostind' ); ?></span>
					</a>

					<button type="button" id="dpi-open-bookmarks" title="<?php esc_attr_e( 'Saved Intelligence Dossiers', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Saved Dossiers', 'defencepostind' ); ?>" class="relative p-1.5 sm:p-2 rounded-lg text-neutral-600 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-neutral-800 transition-colors cursor-pointer">
						<?php echo defencepostind_icon( 'bookmark', 'w-4 h-4 text-orange-500' ); ?>
						<span id="dpi-bookmarks-count" class="hidden absolute -top-1 -right-1 bg-orange-600 text-white text-[10px] font-bold w-4 h-4 rounded-full items-center justify-center shadow">0</span>
					</button>

					<button type="button" id="dpi-open-search" title="<?php esc_attr_e( 'Search dossiers & intel (Press /)', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Search', 'defencepostind' ); ?>" class="flex items-center gap-1.5 p-1.5 sm:px-2.5 sm:py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-[#121824] dark:hover:bg-[#1A2234] text-neutral-700 dark:text-neutral-200 transition-colors border border-gray-200 dark:border-neutral-800 cursor-pointer">
						<?php echo defencepostind_icon( 'search', 'w-4 h-4 text-orange-600 dark:text-orange-500' ); ?>
						<span class="text-[13px] font-medium hidden sm:inline"><?php esc_html_e( 'Search', 'defencepostind' ); ?></span>
						<kbd class="hidden sm:inline-block text-[11px] bg-white dark:bg-[#0E131F] text-neutral-500 dark:text-neutral-400 px-1.5 py-0.5 rounded font-mono border border-gray-200 dark:border-neutral-700/80">/</kbd>
					</button>

					<button type="button" id="dpi-theme-toggle" title="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Toggle theme', 'defencepostind' ); ?>" class="p-1.5 sm:p-2 rounded-lg text-neutral-600 dark:text-neutral-300 hover:text-neutral-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-neutral-800 transition-colors cursor-pointer">
						<span class="hidden dark:inline"><?php echo defencepostind_icon( 'sun', 'w-4 h-4 text-amber-400' ); ?></span>
						<span class="inline dark:hidden"><?php echo defencepostind_icon( 'moon', 'w-4 h-4 text-orange-600' ); ?></span>
					</button>

					<?php if ( ! is_singular() ) : ?>
						<div class="flex items-center bg-gray-100 dark:bg-[#121824] rounded-lg p-0.5 border border-gray-200 dark:border-neutral-800">
							<button type="button" data-view-btn="list" aria-pressed="true" aria-label="<?php esc_attr_e( 'List View', 'defencepostind' ); ?>" class="dpi-view-btn flex items-center gap-1 px-1.5 py-1 sm:px-2 rounded-md text-xs font-bold transition-all cursor-pointer bg-orange-600 text-white">
								<?php echo defencepostind_icon( 'list', 'w-3.5 h-3.5' ); ?>
								<span class="hidden md:inline text-xs"><?php esc_html_e( 'List', 'defencepostind' ); ?></span>
							</button>
							<button type="button" data-view-btn="grid" aria-pressed="false" aria-label="<?php esc_attr_e( 'Grid View', 'defencepostind' ); ?>" class="dpi-view-btn flex items-center gap-1 px-1.5 py-1 sm:px-2 rounded-md text-xs font-bold transition-all cursor-pointer text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white">
								<?php echo defencepostind_icon( 'grid', 'w-3.5 h-3.5' ); ?>
								<span class="hidden md:inline text-xs"><?php esc_html_e( 'Grid', 'defencepostind' ); ?></span>
							</button>
						</div>
					<?php endif; ?>
				</div>

			</div>
		</div>
	</nav>
