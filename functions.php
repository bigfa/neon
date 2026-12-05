<?php
/**
 * Neon theme bootstrap and WordPress feature integration.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEON_VERSION', '1.0.0' );
define( 'NEON_DIR', get_template_directory() );
define( 'NEON_URI', get_template_directory_uri() );

require_once NEON_DIR . '/inc/customizer.php';
require_once NEON_DIR . '/inc/template-tags.php';
require_once NEON_DIR . '/inc/toc.php';

/**
 * Configure theme defaults and register WordPress features.
 */
function neon_setup(): void {
	load_theme_textdomain( 'neon', NEON_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'post-formats', array( 'status' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 72,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Editorial image proportions.
	set_post_thumbnail_size( 1200, 750, false );
	add_image_size( 'neon-entry-thumb', 480, 340, true );
	add_image_size( 'neon-lead-plate', 1440, 900, false );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Navigation (Header)', 'neon' ),
			'footer'  => __( 'Footer Navigation (Colophon)', 'neon' ),
		)
	);

	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor-style.css' );

	// Allow optional editorial deck/excerpt on static pages (About, Now, Links, Archives).
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'after_setup_theme', 'neon_setup' );

/**
 * Set global content width matching the book reading measure.
 */
function neon_content_width(): void {
	$GLOBALS['content_width'] = 720;
}
add_action( 'after_setup_theme', 'neon_content_width', 0 );

/**
 * Enqueue handcrafted stylesheets and minimal progressive-enhancement script.
 */
function neon_enqueue_assets(): void {
	$css_path = NEON_DIR . '/assets/css/main.css';
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : NEON_VERSION;

	wp_enqueue_style( 'neon-main', NEON_URI . '/assets/css/main.css', array(), $css_ver );

	$inline_vars = neon_get_customizer_css();
	if ( '' !== $inline_vars ) {
		wp_add_inline_style( 'neon-main', $inline_vars );
	}

	if ( is_rtl() ) {
		$rtl_path = NEON_DIR . '/rtl.css';
		$rtl_ver  = file_exists( $rtl_path ) ? (string) filemtime( $rtl_path ) : NEON_VERSION;
		wp_enqueue_style( 'neon-rtl', NEON_URI . '/rtl.css', array( 'neon-main' ), $rtl_ver );
	}

	$js_path = NEON_DIR . '/assets/js/neon.js';
	$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : NEON_VERSION;

	wp_enqueue_script(
		'neon-enhance',
		NEON_URI . '/assets/js/neon.js',
		array(),
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'neon_enqueue_assets' );

/**
 * Output minimalist paper-and-seal fallback favicons when no WordPress Site Icon is configured.
 */
function neon_output_fallback_favicon(): void {
	if ( has_site_icon() ) {
		return;
	}

	$base = NEON_URI . '/assets/images';
	$ver  = rawurlencode( NEON_VERSION );

	printf(
		'<link rel="icon" href="%1$s/favicon.ico?ver=%2$s" sizes="any">' . "\n" .
		'<link rel="icon" href="%1$s/favicon-32x32.png?ver=%2$s" sizes="32x32" type="image/png">' . "\n" .
		'<link rel="icon" href="%1$s/favicon.svg?ver=%2$s" type="image/svg+xml">' . "\n" .
		'<link rel="apple-touch-icon" href="%1$s/apple-touch-icon.png?ver=%2$s" sizes="180x180">' . "\n",
		esc_url( $base ),
		esc_attr( $ver )
	);
}
add_action( 'wp_head', 'neon_output_fallback_favicon', 5 );

/**
 * Add concise body classes reflecting Customizer typography and paper choices.
 *
 * @param array<int, string> $classes Existing body classes.
 * @return array<int, string>
 */
function neon_body_classes( array $classes ): array {
	$paper = neon_get_option( 'paper_tone' );
	$font  = neon_get_option( 'font_preset' );

	$classes[] = 'neon-paper-' . sanitize_html_class( (string) $paper );
	$classes[] = 'neon-font-' . sanitize_html_class( (string) $font );

	if ( is_singular( 'post' ) && neon_has_toc() ) {
		$classes[] = 'has-neon-toc';
	}

	if ( ! is_singular() ) {
		$classes[] = 'is-neon-listing';
	}

	return $classes;
}
add_filter( 'body_class', 'neon_body_classes' );

/**
 * Provide enough buffer for wp_trim_words() before visual-width CJK/Latin trimming.
 */
function neon_excerpt_length( int $length ): int {
	if ( is_admin() ) {
		return $length;
	}

	return 160;
}
add_filter( 'excerpt_length', 'neon_excerpt_length' );

/**
 * Replace default bracketed ellipsis with a refined horizontal ellipsis.
 */
function neon_excerpt_more( string $more ): string {
	if ( is_admin() ) {
		return $more;
	}

	return _x( '…', 'excerpt truncation ellipsis', 'neon' );
}
add_filter( 'excerpt_more', 'neon_excerpt_more' );

/**
 * Constrain auto-generated excerpts by visual width (~75 CJK chars / ~150 Latin chars)
 * regardless of WordPress locale word-count mode. Manual excerpts remain untouched.
 */
function neon_trim_auto_excerpt( string $text, string $raw_excerpt = '' ): string {
	if ( is_admin() || '' !== trim( $raw_excerpt ) || '' === trim( $text ) ) {
		return $text;
	}

	$plain = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$plain = trim( (string) preg_replace( '/\s+/u', ' ', $plain ) );
	if ( '' === $plain ) {
		return '';
	}

	$ellipsis    = _x( '…', 'excerpt truncation ellipsis', 'neon' );
	$was_trimmed = str_ends_with( $plain, $ellipsis );
	$core        = $was_trimmed ? rtrim( mb_substr( $plain, 0, -mb_strlen( $ellipsis, 'UTF-8' ), 'UTF-8' ) ) : $plain;
	$res         = neon_trim_by_width( $core, 150 );

	if ( ! $res['trimmed'] && ! $was_trimmed ) {
		return $text;
	}

	$clean = $res['trimmed']
		? $res['text']
		: (string) preg_replace( '/[\s，、；：,;:—–\-·（「《【(\[“‘]+$/u', '', $res['text'] );

	return esc_html( $clean ) . $ellipsis;
}
add_filter( 'wp_trim_excerpt', 'neon_trim_auto_excerpt', 10, 2 );

/**
 * Strip noisy default prefixes from archive titles so templates can style labels separately.
 */
function neon_archive_title_prefix( string $prefix ): string {
	return '';
}
add_filter( 'get_the_archive_title_prefix', 'neon_archive_title_prefix' );

/**
 * Flush cached archive statistics whenever a post is published, updated or removed.
 */
function neon_flush_site_caches(): void {
	delete_transient( 'neon_post_serial_map' );
	delete_transient( 'neon_archive_stats' );
	delete_transient( 'neon_first_post_year' );
}
add_action( 'save_post_post', 'neon_flush_site_caches' );
add_action( 'deleted_post', 'neon_flush_site_caches' );
add_action( 'trashed_post', 'neon_flush_site_caches' );
add_action( 'untrashed_post', 'neon_flush_site_caches' );

/**
 * Flush caches when a post's format taxonomy is changed via Quick Edit or REST API.
 *
 * @param int                 $object_id Object ID.
 * @param array<int, mixed>   $terms     Assigned terms.
 * @param array<int, int>     $tt_ids    Term taxonomy IDs.
 * @param string              $taxonomy  Taxonomy slug.
 */
function neon_flush_on_format_change( int $object_id, array $terms, array $tt_ids, string $taxonomy ): void {
	if ( 'post_format' === $taxonomy ) {
		neon_flush_site_caches();
	}
}
add_action( 'set_object_terms', 'neon_flush_on_format_change', 10, 4 );

/**
 * Provide a readable browser <title> for titleless status posts.
 *
 * @param array<string, string> $parts Document title parts.
 * @return array<string, string>
 */
function neon_status_document_title( array $parts ): array {
	if ( is_singular( 'post' ) && has_post_format( 'status' ) ) {
		$post_id = get_queried_object_id();
		if ( $post_id > 0 && '' === trim( get_the_title( $post_id ) ) ) {
			$parts['title'] = neon_get_post_label( $post_id, 56 );
		}
	}

	return $parts;
}
add_filter( 'document_title_parts', 'neon_status_document_title' );

/**
 * Output graceful fallback menu when no primary menu has been assigned yet.
 */
function neon_primary_menu_fallback(): void {
	echo '<ul class="site-nav-list">';

	$home_current = ( is_front_page() || is_home() ) ? ' aria-current="page"' : '';
	printf(
		'<li class="menu-item%s"><a href="%s"%s>%s</a></li>',
		$home_current ? ' current-menu-item' : '',
		esc_url( home_url( '/' ) ),
		$home_current,
		esc_html__( 'Home', 'neon' )
	);

	wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
			'number'   => 6,
		)
	);

	echo '</ul>';
}
