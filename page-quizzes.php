<?php
/**
 * Template Name: Defence Quiz Arena
 * Description: Distraction-free DefencePostInd Quiz Arena powered by WordPress Defence Quizzes (custom categories, timers, scheduled live contests & leaderboards) with HD Quiz shortcode compatibility.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dpi_uri          = get_template_directory_uri();
$dpi_quiz_payload = defencepostind_get_quizzes_payload( 0 );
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

	<!-- Focused Distraction-Free Quiz Arena Header -->
	<header id="defencepost-primary-navbar" class="dpi-qa-header w-full sticky top-0 z-40 bg-white/95 dark:bg-[#0A0E17]/95 backdrop-blur-md border-b border-gray-200 dark:border-neutral-800 shadow-xs transition-colors duration-200">
		<div class="dpi-qa-header-inner">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-qa-header-brand hover:scale-[1.02] transition-transform" aria-label="<?php esc_attr_e( 'DefencePostInd Home', 'defencepostind' ); ?>">
				<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-shield.svg?ver=' . DPI_THEME_VERSION ); ?>" alt="DPI" width="36" height="36" class="w-9 h-9 object-contain shrink-0 sm:mr-2">
				<div class="hidden sm:flex flex-col text-left leading-tight">
					<div class="flex items-center text-sm font-black tracking-tight uppercase">
						<span class="text-neutral-900 dark:text-neutral-100">DEFENCE</span>
						<span class="text-orange-600 dark:text-orange-500 ml-0.5">POSTIND</span>
					</div>
					<span class="text-[8px] text-neutral-500 dark:text-neutral-400 font-bold uppercase tracking-wider">NEWS - ANALYSIS - STRATEGY</span>
				</div>
			</a>
			<div class="dpi-qa-header-actions">
				<?php if ( is_user_logged_in() ) : ?>
					<?php
					$dpi_qu      = wp_get_current_user();
					$dpi_q_name  = trim( (string) $dpi_qu->display_name ) ?: trim( (string) $dpi_qu->user_login );
					$dpi_q_first = explode( ' ', $dpi_q_name )[0];
					?>
					<div class="dpi-qa-user-chip" title="<?php echo esc_attr( $dpi_q_name ); ?>">
						<?php echo get_avatar( $dpi_qu->ID, 24, '', '', array( 'class' => 'dpi-qa-user-av' ) ); ?>
						<span class="dpi-qa-user-name"><?php echo esc_html( $dpi_q_first ); ?></span>
						<a href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>" class="dpi-qa-user-out" title="<?php esc_attr_e( 'Sign out', 'defencepostind' ); ?>">&times;</a>
					</div>
				<?php elseif ( function_exists( 'defencepostind_render_google_btn' ) && defencepostind_google_auth_is_ready() ) : ?>
					<?php echo defencepostind_render_google_btn( __( 'Sign in', 'defencepostind' ), get_permalink(), 'dpi-google-btn-compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
				<button type="button" id="dpi-theme-toggle" title="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Toggle theme', 'defencepostind' ); ?>" class="dpi-qa-theme-btn">
					<span class="dpi-qa-icon-sun"><?php echo defencepostind_icon( 'sun', 'w-4 h-4' ); ?></span>
					<span class="dpi-qa-icon-moon"><?php echo defencepostind_icon( 'moon', 'w-4 h-4' ); ?></span>
				</button>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-qa-home-btn">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="dpi-qa-home-arrow"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
					<span><span class="dpi-home-prefix"><?php esc_html_e( 'Back to ', 'defencepostind' ); ?></span><?php esc_html_e( 'Home', 'defencepostind' ); ?></span>
				</a>
			</div>
		</div>
	</header>

	<?php
	$dpi_quiz_rails = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'quiz_left', 'quiz_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
	?>
	<main class="dpi-qa-page-layout<?php echo $dpi_quiz_rails['has_rails'] ? ' has-ad-rails' : ''; ?> flex-1 w-full">
		<?php if ( $dpi_quiz_rails['has_rails'] ) : ?>
			<aside class="dpi-qa-ad-rail dpi-qa-ad-rail-left" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
				<?php echo $dpi_quiz_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>
		<?php endif; ?>

		<div class="dpi-qa-center-col">
			<?php
			while ( have_posts() ) :
				the_post();
				$raw_content = trim( (string) get_the_content() );
				// Detect if admin placed custom blocks/shortcodes (e.g. HD Quiz) beyond the old starter placeholder tip.
				$has_custom_content = '' !== $raw_content && false === strpos( $raw_content, 'Admin Tip: Install any WordPress quiz plugin' );
				?>

				<section class="dpi-qa-shell" aria-label="<?php esc_attr_e( 'Defence Quiz Arena', 'defencepostind' ); ?>">
					<div id="dpi-quiz-arena-main" class="dpi-quiz-root" data-dpi-quiz-config="<?php echo esc_attr( wp_json_encode( $dpi_quiz_payload ) ); ?>">
						<noscript>
							<div class="dpi-qa-noscript">
								<?php esc_html_e( 'Please enable JavaScript to use the interactive DefencePostInd Quiz Arena.', 'defencepostind' ); ?>
							</div>
						</noscript>
					</div>

					<?php if ( $has_custom_content ) : ?>
						<div class="dpi-qa-extra-content dpi-prose bg-white dark:bg-[#0A0E17] rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-sm p-5 sm:p-8 mt-6">
							<?php
							the_content();
							wp_link_pages();
							?>
						</div>
					<?php endif; ?>
				</section>

			<?php endwhile; ?>
		</div>

		<?php if ( $dpi_quiz_rails['has_rails'] ) : ?>
			<aside class="dpi-qa-ad-rail dpi-qa-ad-rail-right" aria-label="<?php esc_attr_e( 'Right Advertisement Rail', 'defencepostind' ); ?>">
				<?php echo $dpi_quiz_rails['right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>
		<?php endif; ?>
	</main>

<?php
get_footer();
