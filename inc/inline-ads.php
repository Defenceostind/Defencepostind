<?php
/**
 * DefencePostInd Author-Placed Inline Ad Space Block, Shortcode & Auto-Sync Engine
 *
 * Lets writers drop a customizable `DPI Ad Space` Gutenberg block (or `[dpi_ad]` shortcode)
 * anywhere inside a blog post before publishing:
 * - Mode: `shared` (reuses the single `mid_article` Dashboard slot across many posts)
 *         or `dedicated` (auto-registers its own unique slot in WP Admin Dashboard -> Ads & Monetization).
 * - Customizable Size: presets (`fluid`, `728x90`, `336x280`, `300x250`, `300x400`) or `custom` W x H px.
 * - Adapts seamlessly via CSS Container Queries to desktops, tablets, phones & foldable cover screens.
 * - Security: Authors place markers only; only Admins (`manage_options`) can inject ad/sponsor HTML code.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPI_INLINE_ADS_OPTION', 'dpi_inline_ad_slots_v1' );

/**
 * Available ad size presets for the block inspector & frontend renderer.
 *
 * @return array<string, array{label:string,width:int,height:int,kind:string}>
 */
function defencepostind_inline_ad_presets() {
	return array(
		'fluid'   => array(
			'label'  => __( 'Fluid / Responsive (Auto Width)', 'defencepostind' ),
			'width'  => 0,
			'height' => 110,
			'kind'   => 'banner',
		),
		'728x90'  => array(
			'label'  => __( 'Leaderboard Banner (728 × 90)', 'defencepostind' ),
			'width'  => 728,
			'height' => 90,
			'kind'   => 'banner',
		),
		'336x280' => array(
			'label'  => __( 'Large Rectangle (336 × 280)', 'defencepostind' ),
			'width'  => 336,
			'height' => 280,
			'kind'   => 'rect',
		),
		'300x250' => array(
			'label'  => __( 'Medium Rectangle (300 × 250)', 'defencepostind' ),
			'width'  => 300,
			'height' => 250,
			'kind'   => 'rect',
		),
		'300x400' => array(
			'label'  => __( 'Vertical Card (300 × 400)', 'defencepostind' ),
			'width'  => 300,
			'height' => 400,
			'kind'   => 'rect',
		),
		'custom'  => array(
			'label'  => __( 'Custom Size (Width × Height px)', 'defencepostind' ),
			'width'  => 728,
			'height' => 90,
			'kind'   => 'banner',
		),
	);
}

/**
 * Resolve sanitized width, height, size label & visual layout kind from block/shortcode attrs.
 *
 * @param string $preset        Preset slug.
 * @param int    $custom_width  Custom width in px.
 * @param int    $custom_height Custom height in px.
 * @return array{preset:string,width:int,height:int,size_label:string,kind:string}
 */
function defencepostind_inline_ad_resolve_dims( $preset, $custom_width = 728, $custom_height = 90 ) {
	$presets = defencepostind_inline_ad_presets();
	$preset  = sanitize_key( (string) $preset );
	if ( ! isset( $presets[ $preset ] ) ) {
		$preset = 'fluid';
	}

	if ( 'custom' === $preset ) {
		$w    = max( 180, min( 1200, absint( $custom_width ) ?: 728 ) );
		$h    = max( 50, min( 600, absint( $custom_height ) ?: 90 ) );
		$kind = ( $w <= 420 && $h >= 180 ) ? 'rect' : 'banner';
		return array(
			'preset'     => 'custom',
			'width'      => $w,
			'height'     => $h,
			'size_label' => sprintf( '%d × %d', $w, $h ),
			'kind'       => $kind,
		);
	}

	$meta       = $presets[ $preset ];
	$size_label = 0 === $meta['width'] ? __( 'Responsive / Fluid', 'defencepostind' ) : sprintf( '%d × %d', $meta['width'], $meta['height'] );
	return array(
		'preset'     => $preset,
		'width'      => (int) $meta['width'],
		'height'     => (int) $meta['height'],
		'size_label' => $size_label,
		'kind'       => $meta['kind'],
	);
}

/**
 * Build deterministic option key for a dedicated post-embedded slot.
 *
 * @param int    $post_id Post ID.
 * @param string $slot_id Block/shortcode slot ID.
 * @return string
 */
function defencepostind_inline_ad_key( $post_id, $slot_id ) {
	$clean_id = preg_replace( '/[^a-z0-9_]/', '', strtolower( str_replace( '-', '_', (string) $slot_id ) ) );
	$clean_id = substr( (string) $clean_id, 0, 32 );
	if ( '' === $clean_id ) {
		$clean_id = 'ad1';
	}
	return 'post_' . absint( $post_id ) . '_' . $clean_id;
}

/**
 * Retrieve all registered dedicated post-embedded ad slots.
 *
 * @return array<string, array<string, mixed>>
 */
function defencepostind_inline_ads_get_all() {
	$slots = get_option( DPI_INLINE_ADS_OPTION, array() );
	if ( ! is_array( $slots ) ) {
		return array();
	}
	return $slots;
}

/**
 * Register the `defencepostind/ad-space` dynamic Gutenberg block and editor script.
 */
function defencepostind_register_inline_ad_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'dpi-ad-block-editor',
		get_template_directory_uri() . '/assets/js/dpi-ad-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		DPI_THEME_VERSION,
		true
	);

	wp_localize_script(
		'dpi-ad-block-editor',
		'dpiAdBlockConfig',
		array(
			'presets'      => defencepostind_inline_ad_presets(),
			'dashboardUrl' => admin_url( 'index.php#dpi-ops-ads' ),
		)
	);

	register_block_type(
		'defencepostind/ad-space',
		array(
			'api_version'     => 2,
			'editor_script'   => 'dpi-ad-block-editor',
			'render_callback' => 'defencepostind_render_inline_ad_block',
			'attributes'      => array(
				'mode'         => array(
					'type'    => 'string',
					'default' => 'dedicated',
				),
				'slotId'       => array(
					'type'    => 'string',
					'default' => '',
				),
				'label'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'preset'       => array(
					'type'    => 'string',
					'default' => 'fluid',
				),
				'customWidth'  => array(
					'type'    => 'number',
					'default' => 728,
				),
				'customHeight' => array(
					'type'    => 'number',
					'default' => 90,
				),
				'align'        => array(
					'type'    => 'string',
					'default' => 'center',
				),
			),
		)
	);
}
add_action( 'init', 'defencepostind_register_inline_ad_block' );

/**
 * Block render callback.
 *
 * @param array<string, mixed> $attrs Block attributes.
 * @return string
 */
function defencepostind_render_inline_ad_block( $attrs ) {
	$post_id = get_the_ID() ? (int) get_the_ID() : 0;
	return defencepostind_render_inline_ad( is_array( $attrs ) ? $attrs : array(), $post_id );
}

/**
 * Shortcode `[dpi_ad]` support for classic editor / manual placement.
 * Example: [dpi_ad mode="dedicated" id="amca-specs" label="After Specs Table" size="336x280" align="center"]
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 * @return string
 */
function defencepostind_inline_ad_shortcode( $atts ) {
	$pairs = shortcode_atts(
		array(
			'mode'   => 'shared',
			'id'     => '',
			'label'  => '',
			'size'   => 'fluid',
			'width'  => '0',
			'height' => '0',
			'align'  => 'center',
		),
		is_array( $atts ) ? $atts : array(),
		'dpi_ad'
	);

	$preset = sanitize_key( $pairs['size'] );
	$cw     = absint( $pairs['width'] );
	$ch     = absint( $pairs['height'] );
	if ( $cw > 0 || $ch > 0 ) {
		$preset = 'custom';
	}

	$post_id = get_the_ID() ? (int) get_the_ID() : 0;
	return defencepostind_render_inline_ad(
		array(
			'mode'         => 'dedicated' === sanitize_key( $pairs['mode'] ) ? 'dedicated' : 'shared',
			'slotId'       => sanitize_key( $pairs['id'] ),
			'label'        => sanitize_text_field( $pairs['label'] ),
			'preset'       => $preset,
			'customWidth'  => $cw ?: 728,
			'customHeight' => $ch ?: 90,
			'align'        => sanitize_key( $pairs['align'] ),
		),
		$post_id
	);
}
add_shortcode( 'dpi_ad', 'defencepostind_inline_ad_shortcode' );

/**
 * Render an inline responsive ad container (Container-Query adaptive across desktop, tablet, phone & foldables).
 *
 * @param array<string, mixed> $attrs   Normalized block/shortcode attrs.
 * @param int                  $post_id Post ID.
 * @return string
 */
function defencepostind_render_inline_ad( $attrs, $post_id = 0 ) {
	$mode   = ( isset( $attrs['mode'] ) && 'shared' === $attrs['mode'] ) ? 'shared' : 'dedicated';
	$align  = isset( $attrs['align'] ) && in_array( $attrs['align'], array( 'left', 'center', 'right' ), true ) ? $attrs['align'] : 'center';
	$preset = isset( $attrs['preset'] ) ? (string) $attrs['preset'] : 'fluid';
	$cw     = isset( $attrs['customWidth'] ) ? (int) $attrs['customWidth'] : 728;
	$ch     = isset( $attrs['customHeight'] ) ? (int) $attrs['customHeight'] : 90;
	$dims   = defencepostind_inline_ad_resolve_dims( $preset, $cw, $ch );

	$label = isset( $attrs['label'] ) ? trim( sanitize_text_field( (string) $attrs['label'] ) ) : '';
	if ( '' === $label ) {
		$label = 'dedicated' === $mode
			? __( 'Sponsored Article Placement', 'defencepostind' )
			: __( 'Mid-Article Advertisement', 'defencepostind' );
	}

	$cfg     = function_exists( 'defencepostind_ads_get_settings' ) ? defencepostind_ads_get_settings() : array( 'cta_url' => home_url( '/contact/' ), 'slots' => array() );
	$cta_url = ! empty( $cfg['cta_url'] ) ? $cfg['cta_url'] : home_url( '/contact/' );

	$placeholder_on = 1;
	$ad_code        = '';
	$slot_attr      = 'mid_article';

	if ( 'dedicated' === $mode && $post_id > 0 ) {
		$raw_id    = ! empty( $attrs['slotId'] ) ? (string) $attrs['slotId'] : 'ad1';
		$slot_key  = defencepostind_inline_ad_key( $post_id, $raw_id );
		$slot_attr = $slot_key;
		$all       = defencepostind_inline_ads_get_all();
		$slot_data = isset( $all[ $slot_key ] ) && is_array( $all[ $slot_key ] )
			? $all[ $slot_key ]
			: array( 'placeholder' => 1, 'use_global' => 1, 'sponsor_img' => '', 'sponsor_url' => '', 'code' => '' );
		$placeholder_on = ! empty( $slot_data['placeholder'] ) ? 1 : 0;
		if ( ! empty( $slot_data['label'] ) && empty( $attrs['label'] ) ) {
			$label = (string) $slot_data['label'];
		}
	} else {
		$slot_data      = isset( $cfg['slots']['mid_article'] ) ? $cfg['slots']['mid_article'] : array( 'placeholder' => 1, 'use_global' => 1, 'sponsor_img' => '', 'sponsor_url' => '', 'code' => '' );
		$placeholder_on = ! empty( $slot_data['placeholder'] ) ? 1 : 0;
	}

	if ( function_exists( 'defencepostind_resolve_slot_ad_output' ) ) {
		$resolved = defencepostind_resolve_slot_ad_output( $slot_data, $dims['kind'] );
		$ad_code  = $resolved['html'];
	} else {
		$ad_code = isset( $slot_data['code'] ) ? trim( (string) $slot_data['code'] ) : '';
	}

	$w_css     = 0 === $dims['width'] ? '100%' : $dims['width'] . 'px';
	$style_var = sprintf( '--dpi-ad-w:%s;--dpi-ad-h:%dpx;', esc_attr( $w_css ), (int) $dims['height'] );
	$wrap_cls  = sprintf(
		'dpi-inline-ad-wrap dpi-inline-ad-align-%s dpi-inline-ad-kind-%s',
		esc_attr( $align ),
		esc_attr( $dims['kind'] )
	);

	// 1. Live AdSense / Sponsor HTML takes priority.
	if ( '' !== $ad_code ) {
		return '<div class="' . $wrap_cls . '" style="' . $style_var . '" data-ad-slot="' . esc_attr( $slot_attr ) . '">'
			. '<div class="dpi-ad-slot-live dpi-inline-ad-live">' . $ad_code . '</div>'
			. '</div>';
	}

	// 2. Hidden when placeholder switch is OFF in Dashboard.
	if ( ! $placeholder_on ) {
		return '';
	}

	// 3. Responsive fluid placeholder (adapts via CSS Container Queries to foldables, phones, tablets & desktops).
	ob_start();
	?>
	<div class="<?php echo esc_attr( $wrap_cls ); ?>" style="<?php echo esc_attr( $style_var ); ?>" data-ad-slot="<?php echo esc_attr( $slot_attr ); ?>">
		<div class="dpi-ad-ph dpi-ad-ph-inline dpi-ad-ph-inline-<?php echo esc_attr( $dims['kind'] ); ?>">
			<div class="dpi-inline-ad-row">
				<div class="dpi-inline-ad-ico" aria-hidden="true">
					<?php echo defencepostind_icon( 'megaphone', 'w-5 h-5 text-orange-600 dark:text-orange-400' ); ?>
				</div>
				<div class="dpi-inline-ad-body">
					<div class="dpi-inline-ad-meta">
						<span class="dpi-ad-ph-tag"><?php esc_html_e( 'Advertisement', 'defencepostind' ); ?></span>
						<span class="dpi-ad-ph-size dpi-inline-size-full"><?php echo esc_html( $dims['size_label'] ); ?></span>
						<span class="dpi-ad-ph-size dpi-inline-size-compact"><?php esc_html_e( 'Responsive', 'defencepostind' ); ?></span>
					</div>
					<strong class="dpi-ad-ph-title"><?php echo esc_html( $label ); ?></strong>
					<p class="dpi-ad-ph-desc"><?php esc_html_e( 'Reserved sponsor & display placement inside this intelligence dispatch.', 'defencepostind' ); ?></p>
				</div>
			</div>
			<a href="<?php echo esc_url( $cta_url ); ?>" class="dpi-ad-ph-cta dpi-inline-ad-cta"><?php esc_html_e( 'Book Ad Slot', 'defencepostind' ); ?> &nearr;</a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Recursively collect all `defencepostind/ad-space` blocks inside parsed Gutenberg blocks.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks tree.
 * @param array<int, array<string, mixed>> $found  Collector passed by reference.
 */
function defencepostind_collect_inline_ad_blocks( $blocks, &$found ) {
	if ( ! is_array( $blocks ) ) {
		return;
	}
	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}
		if ( isset( $block['blockName'] ) && 'defencepostind/ad-space' === $block['blockName'] ) {
			$found[] = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		}
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			defencepostind_collect_inline_ad_blocks( $block['innerBlocks'], $found );
		}
	}
}

/**
 * Automatically scan & sync dedicated inline ad slots whenever a post/page is saved.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function defencepostind_sync_post_inline_ads( $post_id, $post ) {
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	if ( 'auto-draft' === $post->post_status ) {
		return;
	}

	$content = (string) $post->post_content;
	$raw_ads = array();

	// 1. Parse Gutenberg `defencepostind/ad-space` blocks (including nested inside Group/Columns).
	if ( function_exists( 'parse_blocks' ) && false !== strpos( $content, 'defencepostind/ad-space' ) ) {
		$parsed = parse_blocks( $content );
		defencepostind_collect_inline_ad_blocks( $parsed, $raw_ads );
	}

	// 2. Parse `[dpi_ad ...]` shortcodes.
	if ( false !== strpos( $content, '[dpi_ad' ) ) {
		$pattern = get_shortcode_regex( array( 'dpi_ad' ) );
		if ( preg_match_all( '/' . $pattern . '/s', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$sc_atts = shortcode_parse_atts( $m[3] );
				$sc_atts = is_array( $sc_atts ) ? $sc_atts : array();
				$cw      = isset( $sc_atts['width'] ) ? absint( $sc_atts['width'] ) : 0;
				$ch      = isset( $sc_atts['height'] ) ? absint( $sc_atts['height'] ) : 0;
				$raw_ads[] = array(
					'mode'         => isset( $sc_atts['mode'] ) ? sanitize_key( $sc_atts['mode'] ) : 'shared',
					'slotId'       => isset( $sc_atts['id'] ) ? sanitize_key( $sc_atts['id'] ) : '',
					'label'        => isset( $sc_atts['label'] ) ? sanitize_text_field( $sc_atts['label'] ) : '',
					'preset'       => ( $cw > 0 || $ch > 0 ) ? 'custom' : ( isset( $sc_atts['size'] ) ? sanitize_key( $sc_atts['size'] ) : 'fluid' ),
					'customWidth'  => $cw ?: 728,
					'customHeight' => $ch ?: 90,
					'align'        => isset( $sc_atts['align'] ) ? sanitize_key( $sc_atts['align'] ) : 'center',
				);
			}
		}
	}

	$existing     = defencepostind_inline_ads_get_all();
	$updated      = $existing;
	$post_prefix  = 'post_' . absint( $post_id ) . '_';
	$kept_keys    = array();
	$short_title  = wp_trim_words( wp_strip_all_tags( (string) $post->post_title ), 5, '…' );
	$seq          = 0;

	foreach ( $raw_ads as $attrs ) {
		// Gutenberg omits attributes that equal the schema default (`mode` defaults to 'dedicated').
		$mode = ( isset( $attrs['mode'] ) && 'shared' === sanitize_key( (string) $attrs['mode'] ) ) ? 'shared' : 'dedicated';
		if ( 'dedicated' !== $mode ) {
			continue;
		}
		$seq++;
		$raw_id   = ! empty( $attrs['slotId'] ) ? (string) $attrs['slotId'] : ( 'ad' . $seq );
		$slot_key = defencepostind_inline_ad_key( $post_id, $raw_id );
		$kept_keys[ $slot_key ] = true;

		$preset = isset( $attrs['preset'] ) ? (string) $attrs['preset'] : 'fluid';
		$cw     = isset( $attrs['customWidth'] ) ? (int) $attrs['customWidth'] : 728;
		$ch     = isset( $attrs['customHeight'] ) ? (int) $attrs['customHeight'] : 90;
		$dims   = defencepostind_inline_ad_resolve_dims( $preset, $cw, $ch );
		$align  = isset( $attrs['align'] ) && in_array( $attrs['align'], array( 'left', 'center', 'right' ), true ) ? $attrs['align'] : 'center';
		$label  = isset( $attrs['label'] ) ? trim( sanitize_text_field( (string) $attrs['label'] ) ) : '';
		if ( '' === $label ) {
			$label = sprintf( '%s — Ad #%d', $short_title ? $short_title : ( 'Post #' . $post_id ), $seq );
		}

		$prev = isset( $existing[ $slot_key ] ) && is_array( $existing[ $slot_key ] ) ? $existing[ $slot_key ] : array();

		$has_prev_custom = ! empty( $prev['code'] ) || ! empty( $prev['sponsor_img'] );
		$updated[ $slot_key ] = array(
			'key'         => $slot_key,
			'post_id'     => (int) $post_id,
			'label'       => $label,
			'preset'      => $dims['preset'],
			'width'       => $dims['width'],
			'height'      => $dims['height'],
			'size_label'  => $dims['size_label'],
			'kind'        => $dims['kind'],
			'align'       => $align,
			'placeholder' => isset( $prev['placeholder'] ) ? (int) (bool) $prev['placeholder'] : 1,
			'use_global'  => isset( $prev['use_global'] ) ? (int) (bool) $prev['use_global'] : ( $has_prev_custom ? 0 : 1 ),
			'sponsor_img' => isset( $prev['sponsor_img'] ) ? (string) $prev['sponsor_img'] : '',
			'sponsor_url' => isset( $prev['sponsor_url'] ) ? (string) $prev['sponsor_url'] : '',
			'code'        => isset( $prev['code'] ) ? (string) $prev['code'] : '',
			'updated_at'  => current_time( 'mysql' ),
		);
	}

	// Prune dedicated slots removed from this post.
	foreach ( array_keys( $updated ) as $k ) {
		if ( 0 === strpos( $k, $post_prefix ) && ! isset( $kept_keys[ $k ] ) ) {
			unset( $updated[ $k ] );
		}
	}

	if ( $updated !== $existing ) {
		update_option( DPI_INLINE_ADS_OPTION, $updated, false );
		if ( 'publish' === $post->post_status ) {
			do_action( 'litespeed_purge_all' );
		}
	}
}
add_action( 'save_post', 'defencepostind_sync_post_inline_ads', 20, 2 );

/**
 * Also run sync on Gutenberg REST API saves/updates for posts & pages.
 *
 * @param WP_Post $post Post object.
 */
function defencepostind_rest_sync_inline_ads( $post ) {
	if ( $post instanceof WP_Post ) {
		defencepostind_sync_post_inline_ads( $post->ID, $post );
	}
}
add_action( 'rest_after_insert_post', 'defencepostind_rest_sync_inline_ads', 20, 1 );
add_action( 'rest_after_insert_page', 'defencepostind_rest_sync_inline_ads', 20, 1 );

/**
 * On-demand rescan of all posts & pages from Dashboard ("Rescan Posts Now").
 */
function defencepostind_handle_rescan_inline_ads() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_rescan_inline_ads' );

	$posts = get_posts(
		array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 500,
		)
	);
	foreach ( $posts as $p ) {
		defencepostind_sync_post_inline_ads( $p->ID, $p );
	}
	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=ads_saved#dpi-ops-ads' ) );
	exit;
}
add_action( 'admin_post_dpi_rescan_inline_ads', 'defencepostind_handle_rescan_inline_ads' );

/**
 * Remove dedicated inline ad slots when a post is trashed or permanently deleted.
 *
 * @param int $post_id Post ID.
 */
function defencepostind_cleanup_post_inline_ads( $post_id ) {
	$existing = defencepostind_inline_ads_get_all();
	if ( empty( $existing ) ) {
		return;
	}
	$prefix  = 'post_' . absint( $post_id ) . '_';
	$changed = false;
	foreach ( array_keys( $existing ) as $k ) {
		if ( 0 === strpos( $k, $prefix ) ) {
			unset( $existing[ $k ] );
			$changed = true;
		}
	}
	if ( $changed ) {
		update_option( DPI_INLINE_ADS_OPTION, $existing, false );
		do_action( 'litespeed_purge_all' );
	}
}
add_action( 'wp_trash_post', 'defencepostind_cleanup_post_inline_ads', 10, 1 );
add_action( 'before_delete_post', 'defencepostind_cleanup_post_inline_ads', 10, 1 );
