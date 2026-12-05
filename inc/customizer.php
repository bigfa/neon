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
		'accent_color'    => '#9e3b33',
		'paper_tone'      => 'washi',
		'font_preset'     => 'system',
		'home_layout'     => 'editorial',
		'home_intro'      => '',
		'show_lead_post'  => true,
		'show_excerpts'   => true,
		'show_thumbs'          => true,
		'fallback_first_image' => true,
		'show_serial_num'      => true,
		'show_toc'             => true,
		'show_author_box'      => true,
		'show_related_posts'   => true,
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
			'muted'     => '#6e6b64',
			'faint'     => '#99958c',
		),
		'shiro' => array(
			'label'     => __( 'Shiro White', 'neon' ),
			'paper'     => '#fbfbfa',
			'paper_alt' => '#f3f2ef',
			'surface'   => '#ffffff',
			'rule'      => '#e1dfd9',
			'rule_soft' => '#eceae5',
			'ink'       => '#1d1d1b',
			'ink_soft'  => '#40403c',
			'muted'     => '#6a6963',
			'faint'     => '#9a9891',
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
			'muted'     => '#636c68',
			'faint'     => '#8f9894',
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

	$accent_raw = (string) neon_get_option( 'accent_color' );
	$accent     = sanitize_hex_color( $accent_raw ) ?: '#9e3b33';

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
		'--neon-accent'       => $accent,
		'--neon-font-display' => $font['display'],
		'--neon-font-body'    => $font['body'],
		'--neon-font-ui'      => $font['ui'],
	);

	$declarations = array();
	foreach ( $vars as $prop => $val ) {
		$declarations[] = sprintf( '%s: %s;', $prop, $val );
	}

	return ':root { ' . implode( ' ', $declarations ) . ' }';
}
