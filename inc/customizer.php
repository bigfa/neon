<?php
/**
 * WordPress Customizer settings and dynamic CSS variables.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default non-translated values for theme options.
 *
 * @return array<string, mixed>
 */
function neon_default_options(): array {
	return array(
		'accent_color'      => '#85ced1',
		'paper_tone'        => 'washi',
		'color_scheme'      => 'auto',
		'show_theme_toggle' => true,
		'font_preset'       => 'system',
		'home_layout'     => 'editorial',
		'home_intro'      => '',
		'show_lead_post'  => true,
		'show_excerpts'   => true,
		'show_thumbs'          => true,
		'fallback_first_image' => true,
		'thumb_cdn_provider'    => 'none',
		'thumb_cdn_hosts'       => '',
		'thumb_cdn_upyun_sep'   => '!',
		'thumb_cdn_custom_rule' => '',
		'thumb_cdn_quality'     => 82,
		'thumb_cdn_webp'        => true,
		'show_serial_num'      => true,
		'show_toc'             => true,
		'show_author_box'      => true,
		'show_related_posts'   => true,
		'microdata'            => true,
		'vertical_mark'        => '',
		'footer_note'          => '',
		'show_rss_link'        => true,
		'sns_github'           => '',
		'sns_x'                => '',
		'sns_instagram'        => '',
		'sns_threads'          => '',
		'sns_telegram'         => '',
		'sns_mastodon'         => '',
		'sns_bluesky'          => '',
		'sns_weibo'            => '',
		'sns_douban'           => '',
		'sns_bilibili'         => '',
		'sns_email'            => '',
	);
}

/**
 * Retrieve a single Neon theme option with fallback to its default value.
 *
 * @param string $key Option key without the neon_ prefix.
 * @return mixed
 */
function neon_get_option( string $key ) {
	$defaults = neon_default_options();
	$default  = $defaults[ $key ] ?? null;

	// Translate default margin mark lazily (after after_setup_theme) so switching locales updates unsaved defaults.
	if ( 'vertical_mark' === $key ) {
		$default = __( 'Essay Notes', 'neon' );
	}

	return get_theme_mod( 'neon_' . $key, $default );
}

/**
 * Paper palette definitions.
 *
 * @return array<string, array<string, string>>
 */
function neon_paper_palettes(): array {
	return array(
		'washi' => array(
			'label'     => __( 'Washi Cream (Default)', 'neon' ),
			'paper'     => '#f7f5f0',
			'paper_alt' => '#efece5',
			'surface'   => '#fbfaf6',
			'rule'      => '#dcd8ce',
			'rule_soft' => '#e8e4dc',
			'ink'       => '#22211e',
			'ink_soft'  => '#45433e',
			'muted'     => '#5b5851',
			'faint'     => '#6e6a62',
		),
		'shiro' => array(
			'label'     => __( 'Shiro White', 'neon' ),
			'paper'     => '#ffffff',
			'paper_alt' => '#f5f5f5',
			'surface'   => '#ffffff',
			'rule'      => '#e0e0e0',
			'rule_soft' => '#eeeeee',
			'ink'       => '#171717',
			'ink_soft'  => '#3d3d3d',
			'muted'     => '#595959',
			'faint'     => '#6b6b6b',
		),
		'asagi' => array(
			'label'     => __( 'Asagi Mist', 'neon' ),
			'paper'     => '#f2f4f3',
			'paper_alt' => '#e8ecea',
			'surface'   => '#f8faf9',
			'rule'      => '#d3dad6',
			'rule_soft' => '#e1e7e4',
			'ink'       => '#1f2422',
			'ink_soft'  => '#3f4744',
			'muted'     => '#525b57',
			'faint'     => '#616a66',
		),
	);
}

/**
 * Font preset definitions using clean native web sans-serif stacks (zero serif, zero CDN).
 *
 * @return array<string, array<string, string>>
 */
function neon_font_presets(): array {
	$default_stack = '"Open Sans", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", STHeiti, "WenQuanYi Micro Hei", Helvetica, Arial, sans-serif';

	return array(
		'system'    => array(
			'label'   => __( 'Standard Sans (Open Sans / PingFang · Default)', 'neon' ),
			'display' => $default_stack,
			'body'    => $default_stack,
			'ui'      => $default_stack,
		),
		'mono-meta' => array(
			'label'   => __( 'Standard Sans + Monospace Dates & Index', 'neon' ),
			'display' => $default_stack,
			'body'    => $default_stack,
			'ui'      => $default_stack,
		),
	);
}

/**
 * Sanitize choices against allowed keys.
 */
function neon_sanitize_paper_tone( string $value ): string {
	$palettes = neon_paper_palettes();
	return isset( $palettes[ $value ] ) ? $value : 'washi';
}

function neon_sanitize_color_scheme( string $value ): string {
	return in_array( $value, array( 'auto', 'light', 'dark' ), true ) ? $value : 'auto';
}

function neon_sanitize_font_preset( string $value ): string {
	$presets = neon_font_presets();
	return isset( $presets[ $value ] ) ? $value : 'system';
}

function neon_sanitize_home_layout( string $value ): string {
	return in_array( $value, array( 'editorial', 'index' ), true ) ? $value : 'editorial';
}

function neon_sanitize_checkbox( $value ): bool {
	return (bool) $value;
}

/**
 * Supported CDN providers for dynamic thumbnail resizing and format conversion.
 *
 * @return array<string, string>
 */
function neon_thumb_cdn_providers(): array {
	return array(
		'none'   => __( 'Disabled (use original image URL)', 'neon' ),
		'upyun'  => __( 'Upyun (USS · !/both/…)', 'neon' ),
		'qiniu'  => __( 'Qiniu Cloud (imageView2)', 'neon' ),
		'oss'    => __( 'Alibaba Cloud OSS (x-oss-process)', 'neon' ),
		'cos'    => __( 'Tencent Cloud COS (imageView2)', 'neon' ),
		'custom' => __( 'Custom URL template', 'neon' ),
	);
}

function neon_sanitize_thumb_cdn_provider( string $value ): string {
	$allowed = array( 'none', 'upyun', 'qiniu', 'oss', 'cos', 'custom' );
	return in_array( $value, $allowed, true ) ? $value : 'none';
}

/**
 * Sanitize comma/newline-separated CDN hostnames (supports optional *. wildcard prefix).
 */
function neon_sanitize_thumb_cdn_hosts( string $value ): string {
	$parts = preg_split( '/[\s,;]+/', trim( $value ) );
	if ( ! is_array( $parts ) || empty( $parts ) ) {
		return '';
	}

	$clean = array();
	foreach ( $parts as $raw ) {
		$host = strtolower( trim( $raw ) );
		if ( '' === $host ) {
			continue;
		}
		$host = (string) preg_replace( '#^(?:https?:)?//+#i', '', $host );
		$host = (string) preg_replace( '#[/\?\#:].*$#', '', $host );
		$host = rtrim( $host, '.' );
		if ( 1 === preg_match( '/^(?:\*\.)?[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/', $host ) ) {
			$clean[ $host ] = $host;
		}
	}

	return implode( "\n", array_values( $clean ) );
}

function neon_sanitize_thumb_cdn_upyun_sep( string $value ): string {
	return in_array( $value, array( '!', '-', '_' ), true ) ? $value : '!';
}

function neon_sanitize_thumb_cdn_quality( $value ): int {
	return max( 40, min( 100, (int) $value ) );
}

function neon_sanitize_thumb_cdn_custom_rule( string $value ): string {
	$clean = trim( (string) preg_replace( '/[\x00-\x20\x7f<>"\'`]/', '', $value ) );
	return $clean;
}

/**
 * Sanitize optional email address (accepts raw address or mailto: prefixed value).
 */
function neon_sanitize_sns_email( string $value ): string {
	$trimmed = trim( $value );
	if ( '' === $trimmed ) {
		return '';
	}
	$stripped = (string) preg_replace( '/^mailto:/i', '', $trimmed );
	return sanitize_email( $stripped );
}

/**
 * Register Neon Customizer panel, sections, settings and controls.
 */
function neon_customize_register( WP_Customize_Manager $wp_customize ): void {
	$defaults = neon_default_options();

	$wp_customize->add_panel(
		'neon_theme_panel',
		array(
			'title'       => __( 'Neon Editorial Settings', 'neon' ),
			'description' => __( 'Adjust paper tone, accent colour, typography, homepage layout and footer colophon.', 'neon' ),
			'priority'    => 30,
		)
	);

	// 1. Visual & Typography section.
	$wp_customize->add_section(
		'neon_appearance',
		array(
			'title'    => __( 'Paper & Typography', 'neon' ),
			'panel'    => 'neon_theme_panel',
			'priority' => 10,
		)
	);

	$paper_choices = array();
	foreach ( neon_paper_palettes() as $key => $palette ) {
		$paper_choices[ $key ] = $palette['label'];
	}

	$wp_customize->add_setting(
		'neon_paper_tone',
		array(
			'default'           => $defaults['paper_tone'],
			'sanitize_callback' => 'neon_sanitize_paper_tone',
		)
	);
	$wp_customize->add_control(
		'neon_paper_tone',
		array(
			'label'   => __( 'Paper Tone', 'neon' ),
			'section' => 'neon_appearance',
			'type'    => 'radio',
			'choices' => $paper_choices,
		)
	);

	$wp_customize->add_setting(
		'neon_color_scheme',
		array(
			'default'           => $defaults['color_scheme'],
			'sanitize_callback' => 'neon_sanitize_color_scheme',
		)
	);
	$wp_customize->add_control(
		'neon_color_scheme',
		array(
			'label'   => __( 'Color Scheme', 'neon' ),
			'section' => 'neon_appearance',
			'type'    => 'radio',
			'choices' => array(
				'auto'  => __( 'Auto (Follow System)', 'neon' ),
				'light' => __( 'Light Paper', 'neon' ),
				'dark'  => __( 'Dark Sumi Ink', 'neon' ),
			),
		)
	);

	$wp_customize->add_setting(
		'neon_show_theme_toggle',
		array(
			'default'           => $defaults['show_theme_toggle'],
			'sanitize_callback' => 'neon_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'neon_show_theme_toggle',
		array(
			'label'   => __( 'Show light/dark theme toggle in header', 'neon' ),
			'section' => 'neon_appearance',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'neon_accent_color',
		array(
			'default'           => $defaults['accent_color'],
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'neon_accent_color',
			array(
				'label'       => __( 'Accent Colour (Seal / Rules / Links)', 'neon' ),
				'description' => __( 'Suggestions: Vermilion #9e3b33, Indigo #2b4c6f, Moss #465c47, Umber #6b4f3b.', 'neon' ),
				'section'     => 'neon_appearance',
			)
		)
	);

	$font_choices = array();
	foreach ( neon_font_presets() as $key => $preset ) {
		$font_choices[ $key ] = $preset['label'];
	}

	$wp_customize->add_setting(
		'neon_font_preset',
		array(
			'default'           => $defaults['font_preset'],
			'sanitize_callback' => 'neon_sanitize_font_preset',
		)
	);
	$wp_customize->add_control(
		'neon_font_preset',
		array(
			'label'       => __( 'Font Pairing', 'neon' ),
			'description' => __( 'Uses local web sans-serif stacks with zero external font CDN calls.', 'neon' ),
			'section'     => 'neon_appearance',
			'type'        => 'radio',
			'choices'     => $font_choices,
		)
	);

	$wp_customize->add_setting(
		'neon_vertical_mark',
		array(
			'default'           => __( 'Essay Notes', 'neon' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'neon_vertical_mark',
		array(
			'label'       => __( 'Vertical Margin Mark (Leave empty to hide)', 'neon' ),
			'description' => __( 'Subtle vertical publication text along the outer page margin on wide screens.', 'neon' ),
			'section'     => 'neon_appearance',
			'type'        => 'text',
		)
	);

	// 2. Editorial Layout section.
	$wp_customize->add_section(
		'neon_layout',
		array(
			'title'    => __( 'Homepage & Reading Layout', 'neon' ),
			'panel'    => 'neon_theme_panel',
			'priority' => 20,
		)
	);

	$wp_customize->add_setting(
		'neon_home_layout',
		array(
			'default'           => $defaults['home_layout'],
			'sanitize_callback' => 'neon_sanitize_home_layout',
		)
	);
	$wp_customize->add_control(
		'neon_home_layout',
		array(
			'label'   => __( 'Homepage List Style', 'neon' ),
			'section' => 'neon_layout',
			'type'    => 'radio',
			'choices' => array(
				'editorial' => __( 'Editorial Stream (dates, issue numbers, excerpts & optional thumbnails)', 'neon' ),
				'index'     => __( 'Pure Index Table (single-line catalogue grouped by year)', 'neon' ),
			),
		)
	);

	$wp_customize->add_setting(
		'neon_home_intro',
		array(
			'default'           => $defaults['home_intro'],
			'sanitize_callback' => 'wp_kses_post',
		)
	);
	$wp_customize->add_control(
		'neon_home_intro',
		array(
			'label'       => __( 'Homepage Opening Note (Optional)', 'neon' ),
			'description' => __( 'A brief one- or two-sentence note displayed at the top of page 1.', 'neon' ),
			'section'     => 'neon_layout',
			'type'        => 'textarea',
		)
	);

	$toggles = array(
		'show_lead_post'       => __( 'Feature the first post as an opening spread in Editorial Stream mode', 'neon' ),
		'show_excerpts'        => __( 'Show post excerpts in Editorial Stream', 'neon' ),
		'show_thumbs'          => __( 'Show compact featured images in Editorial Stream', 'neon' ),
		'fallback_first_image' => __( 'Use the first post image when no featured image is set', 'neon' ),
		'show_serial_num'      => __( 'Show sequential issue numbers (e.g. No. 012)', 'neon' ),
		'show_toc'             => __( 'Generate Table of Contents (TOC) automatically on single posts', 'neon' ),
		'show_author_box'      => __( 'Show author bio box on single posts', 'neon' ),
		'show_related_posts'   => __( 'Show related essays on single posts', 'neon' ),
		'microdata'            => __( 'Output Schema.org microdata', 'neon' ),
	);

	foreach ( $toggles as $key => $label ) {
		$wp_customize->add_setting(
			'neon_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'neon_sanitize_checkbox',
			)
		);
		$control_args = array(
			'label'   => $label,
			'section' => 'neon_layout',
			'type'    => 'checkbox',
		);
		if ( 'fallback_first_image' === $key ) {
			$control_args['active_callback'] = static fn(): bool => (bool) neon_get_option( 'show_thumbs' );
		}
		$wp_customize->add_control( 'neon_' . $key, $control_args );
	}

	// 2b. Thumbnail CDN section.
	$wp_customize->add_section(
		'neon_thumb_cdn',
		array(
			'title'       => __( 'Thumbnail CDN', 'neon' ),
			'description' => __( 'Append dynamic resize, crop and WebP parameters to list thumbnails hosted on matching CDN domains (supports Upyun, Qiniu, Aliyun OSS, Tencent COS and custom templates).', 'neon' ),
			'panel'       => 'neon_theme_panel',
			'priority'    => 25,
		)
	);

	$is_cdn_enabled = static fn(): bool => 'none' !== (string) neon_get_option( 'thumb_cdn_provider' );

	$wp_customize->add_setting(
		'neon_thumb_cdn_provider',
		array(
			'default'           => $defaults['thumb_cdn_provider'],
			'sanitize_callback' => 'neon_sanitize_thumb_cdn_provider',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_provider',
		array(
			'label'   => __( 'CDN Image Provider', 'neon' ),
			'section' => 'neon_thumb_cdn',
			'type'    => 'select',
			'choices' => neon_thumb_cdn_providers(),
		)
	);

	$wp_customize->add_setting(
		'neon_thumb_cdn_hosts',
		array(
			'default'           => $defaults['thumb_cdn_hosts'],
			'sanitize_callback' => 'neon_sanitize_thumb_cdn_hosts',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_hosts',
		array(
			'label'           => __( 'CDN Domain Allowlist (Required)', 'neon' ),
			'description'     => __( 'Enter image hostnames separated by commas or new lines (e.g. static.example.com or *.example.com). Only matching hosts are rewritten so local uploads and other external images stay safe.', 'neon' ),
			'section'         => 'neon_thumb_cdn',
			'type'            => 'textarea',
			'input_attrs'     => array(
				'placeholder' => 'static.example.com',
				'rows'        => 3,
			),
			'active_callback' => $is_cdn_enabled,
		)
	);

	$wp_customize->add_setting(
		'neon_thumb_cdn_upyun_sep',
		array(
			'default'           => $defaults['thumb_cdn_upyun_sep'],
			'sanitize_callback' => 'neon_sanitize_thumb_cdn_upyun_sep',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_upyun_sep',
		array(
			'label'           => __( 'Upyun Delimiter', 'neon' ),
			'description'     => __( 'Must match the version delimiter configured in your Upyun bucket (default: !).', 'neon' ),
			'section'         => 'neon_thumb_cdn',
			'type'            => 'select',
			'choices'         => array(
				'!' => __( '! (Default)', 'neon' ),
				'-' => '-',
				'_' => '_',
			),
			'active_callback' => static fn(): bool => 'upyun' === (string) neon_get_option( 'thumb_cdn_provider' ),
		)
	);

	$wp_customize->add_setting(
		'neon_thumb_cdn_custom_rule',
		array(
			'default'           => $defaults['thumb_cdn_custom_rule'],
			'sanitize_callback' => 'neon_sanitize_thumb_cdn_custom_rule',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_custom_rule',
		array(
			'label'           => __( 'Custom Thumbnail URL Template', 'neon' ),
			'description'     => __( 'Must include {url}. Optional placeholders: {w}, {h}, {q}. Example: {url}?w={w}&h={h}&q={q}&format=webp or {url}!thumb', 'neon' ),
			'section'         => 'neon_thumb_cdn',
			'type'            => 'text',
			'input_attrs'     => array(
				'placeholder' => '{url}?w={w}&h={h}&q={q}&format=webp',
			),
			'active_callback' => static fn(): bool => 'custom' === (string) neon_get_option( 'thumb_cdn_provider' ),
		)
	);

	$wp_customize->add_setting(
		'neon_thumb_cdn_quality',
		array(
			'default'           => $defaults['thumb_cdn_quality'],
			'sanitize_callback' => 'neon_sanitize_thumb_cdn_quality',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_quality',
		array(
			'label'           => __( 'Thumbnail Quality (40–100)', 'neon' ),
			'section'         => 'neon_thumb_cdn',
			'type'            => 'number',
			'input_attrs'     => array(
				'min'  => 40,
				'max'  => 100,
				'step' => 1,
			),
			'active_callback' => $is_cdn_enabled,
		)
	);

	$wp_customize->add_setting(
		'neon_thumb_cdn_webp',
		array(
			'default'           => $defaults['thumb_cdn_webp'],
			'sanitize_callback' => 'neon_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'neon_thumb_cdn_webp',
		array(
			'label'           => __( 'Convert CDN thumbnails to WebP', 'neon' ),
			'section'         => 'neon_thumb_cdn',
			'type'            => 'checkbox',
			'active_callback' => static fn(): bool => in_array( (string) neon_get_option( 'thumb_cdn_provider' ), array( 'upyun', 'qiniu', 'oss', 'cos' ), true ),
		)
	);

	// 3. Footer Colophon section.
	$wp_customize->add_section(
		'neon_footer',
		array(
			'title'    => __( 'Footer Colophon', 'neon' ),
			'panel'    => 'neon_theme_panel',
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'neon_footer_note',
		array(
			'default'           => $defaults['footer_note'],
			'sanitize_callback' => 'wp_kses_post',
		)
	);
	$wp_customize->add_control(
		'neon_footer_note',
		array(
			'label'       => __( 'Colophon Note / Licence / Imprint', 'neon' ),
			'description' => __( 'Supports basic HTML links (e.g. Creative Commons licence or imprint).', 'neon' ),
			'section'     => 'neon_footer',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'neon_show_rss_link',
		array(
			'default'           => $defaults['show_rss_link'],
			'sanitize_callback' => 'neon_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'neon_show_rss_link',
		array(
			'label'   => __( 'Show RSS feed link in footer', 'neon' ),
			'section' => 'neon_footer',
			'type'    => 'checkbox',
		)
	);

	// 4. Social Links (Footer Icons) section.
	$wp_customize->add_section(
		'neon_social',
		array(
			'title'       => __( 'Social Links', 'neon' ),
			'description' => __( 'Enter full URLs (or an email address for Email). Leave blank to hide an icon in the footer.', 'neon' ),
			'panel'       => 'neon_theme_panel',
			'priority'    => 35,
		)
	);

	foreach ( neon_social_networks() as $slug => $network ) {
		$setting_id = 'neon_sns_' . $slug;
		$is_email   = 'email' === $slug;

		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => '',
				'sanitize_callback' => $is_email ? 'neon_sanitize_sns_email' : 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			$setting_id,
			array(
				'label'       => $network['label'],
				'section'     => 'neon_social',
				'type'        => $is_email ? 'email' : 'url',
				'input_attrs' => array(
					'placeholder' => $network['placeholder'],
				),
			)
		);
	}
}
add_action( 'customize_register', 'neon_customize_register' );

/**
 * Compile custom CSS custom properties from active Customizer settings.
 */
function neon_get_customizer_css(): string {
	$palettes  = neon_paper_palettes();
	$paper_key = neon_sanitize_paper_tone( (string) neon_get_option( 'paper_tone' ) );
	$palette   = $palettes[ $paper_key ];

	$fonts    = neon_font_presets();
	$font_key = neon_sanitize_font_preset( (string) neon_get_option( 'font_preset' ) );
	$font     = $fonts[ $font_key ];

	$accent_raw = neon_get_option( 'accent_color' );
	$accent     = is_string( $accent_raw ) ? sanitize_hex_color( $accent_raw ) : null;

	$vars = array(
		'--neon-paper'        => $palette['paper'],
		'--neon-paper-alt'    => $palette['paper_alt'],
		'--neon-surface'      => $palette['surface'],
		'--neon-rule'         => $palette['rule'],
		'--neon-rule-soft'    => $palette['rule_soft'],
		'--neon-ink'          => $palette['ink'],
		'--neon-ink-soft'     => $palette['ink_soft'],
		'--neon-muted'        => $palette['muted'],
		'--neon-faint'        => $palette['faint'],
		'--neon-font-display' => $font['display'],
		'--neon-font-body'    => $font['body'],
		'--neon-font-ui'      => $font['ui'],
	);

	if ( $accent && 0 !== strcasecmp( $accent, neon_default_options()['accent_color'] ) ) {
		$vars['--neon-accent']      = $accent;
		$vars['--neon-accent-ink']  = $accent;
		// Preserve the dark shade for explicitly saved vermilion accents.
		$vars['--neon-accent-dark'] = '#9e3b33' === strtolower( $accent )
			? '#db6d62'
			: sprintf( 'color-mix(in srgb, %s 64%%, #ffffff)', $accent );
		$vars['--neon-on-accent']   = 'var(--neon-surface)';
	}

	$declarations = array();
	foreach ( $vars as $prop => $val ) {
		$declarations[] = sprintf( '%s: %s;', $prop, $val );
	}

	return ':root { ' . implode( ' ', $declarations ) . ' }';
}
