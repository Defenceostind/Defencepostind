<?php
/**
 * Standard Page Template (About, Contact Us, Privacy Policy, Terms & Conditions)
 * Uses the unified 56px Focused Header (DPI shield + Theme Toggle + Back to Home)
 * aligned pixel-for-pixel with the middle content column, flanked by optional
 * Left & Right Sticky Ad Rails.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dpi_uri                        = get_template_directory_uri();
$dpi_rails                      = function_exists( 'defencepostind_get_rail_ads' ) ? defencepostind_get_rail_ads( 'page_left', 'page_right' ) : array( 'left' => '', 'right' => '', 'has_rails' => false );
$GLOBALS['dpi_focus_has_rails'] = ! empty( $dpi_rails['has_rails'] );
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

	<!-- Focused Distraction-Free Header (identical to Quiz Arena & Archives, aligned with middle column) -->
	<header id="defencepost-primary-navbar" class="dpi-focus-header w-full sticky top-0 z-40 bg-white/95 dark:bg-[#0A0E17]/95 backdrop-blur-md border-b border-gray-200 dark:border-neutral-800 shadow-xs transition-colors duration-200">
		<div class="dpi-focus-header-inner<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-focus-header-brand" aria-label="<?php esc_attr_e( 'DefencePostInd Home', 'defencepostind' ); ?>">
				<img src="<?php echo esc_url( $dpi_uri . '/assets/images/logos/defencepost-logo-shield.svg?ver=' . DPI_THEME_VERSION ); ?>" alt="DPI" width="32" height="32" class="w-8 h-8 object-contain shrink-0">
			</a>

			<div class="dpi-focus-header-actions">
				<button type="button" id="dpi-theme-toggle" title="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'defencepostind' ); ?>" aria-label="<?php esc_attr_e( 'Toggle theme', 'defencepostind' ); ?>" class="dpi-focus-theme-btn">
					<span class="dpi-focus-icon-sun"><?php echo defencepostind_icon( 'sun', 'w-4 h-4' ); ?></span>
					<span class="dpi-focus-icon-moon"><?php echo defencepostind_icon( 'moon', 'w-4 h-4' ); ?></span>
				</button>

				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dpi-focus-home-btn">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="dpi-focus-home-arrow"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
					<span><span class="dpi-home-prefix"><?php esc_html_e( 'Back to ', 'defencepostind' ); ?></span><?php esc_html_e( 'Home', 'defencepostind' ); ?></span>
				</a>
			</div>
		</div>
	</header>

	<main class="dpi-single-layout flex-1 w-full">
		<div class="dpi-single-grid<?php echo $dpi_rails['has_rails'] ? ' has-ad-rails' : ''; ?>">

			<?php if ( $dpi_rails['has_rails'] ) : ?>
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Left Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_rails['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

			<div class="dpi-single-center min-w-0">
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

			<?php if ( $dpi_rails['has_rails'] ) : ?>
				<aside class="dpi-single-ad-rail" aria-label="<?php esc_attr_e( 'Right Advertisement Rail', 'defencepostind' ); ?>">
					<?php echo $dpi_rails['right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			<?php endif; ?>

		</div>
	</main>

<?php
get_footer();
