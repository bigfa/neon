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

define( 'NEON_VERSION', '1.0.1' );
define( 'NEON_DIR', get_template_directory() );
define( 'NEON_URI', get_template_directory_uri() );

require_once NEON_DIR . '/inc/customizer.php';
require_once NEON_DIR . '/inc/category-layout.php';
require_once NEON_DIR . '/inc/template-tags.php';
require_once NEON_DIR . '/inc/microdata.php';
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
	$css_src  = NEON_DIR . '/assets/css/main.css';
	$css_min  = NEON_DIR . '/assets/css/main.min.css';
	$use_min  = file_exists( $css_min ) && ( ! file_exists( $css_src ) || filemtime( $css_min ) >= filemtime( $css_src ) );
	$css_file = $use_min ? 'main.min.css' : 'main.css';
	$css_path = $use_min ? $css_min : $css_src;
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : NEON_VERSION;

	wp_enqueue_style( 'neon-main', NEON_URI . '/assets/css/' . $css_file, array(), $css_ver );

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
 * Disable legacy WordPress frontend emoji polyfill scripts; modern browsers render Unicode emoji natively.
 */
function neon_disable_frontend_emojis(): void {
	if ( is_admin() ) {
		return;
	}

	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'neon_disable_frontend_emojis' );

/**
 * Output a concise meta description for SEO unless a dedicated SEO plugin manages it.
 */
function neon_output_meta_description(): void {
	if (
		defined( 'WPSEO_VERSION' ) ||
		defined( 'RANK_MATH_VERSION' ) ||
		defined( 'AIOSEO_VERSION' ) ||
		defined( 'SEOPRESS_VERSION' ) ||
		defined( 'THE_SEO_FRAMEWORK_PRESENT' )
	) {
		return;
	}

	$site_name = trim( html_entity_decode( get_bloginfo( 'name', 'display' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$site_desc = trim( html_entity_decode( get_bloginfo( 'description', 'display' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$raw       = '';

	if ( is_front_page() || is_home() ) {
		$intro = trim( (string) neon_get_option( 'home_intro' ) );
		$raw   = '' !== $intro ? $intro : ( '' !== $site_desc ? $site_desc : $site_name );
	} elseif ( is_singular() ) {
		$post_obj = get_queried_object();
		if ( $post_obj instanceof WP_Post && ! post_password_required( $post_obj ) ) {
			if ( '' !== trim( $post_obj->post_excerpt ) ) {
				$raw = $post_obj->post_excerpt;
			} else {
				$body = strip_shortcodes( $post_obj->post_content );
				$body = (string) preg_replace( '#</(p|div|li|blockquote|h[1-6]|figcaption)>|<br\s*/?>#i', ' ', $body );
				$body = (string) preg_replace( '#https?://\S+#i', ' ', $body );
				$raw  = trim( wp_strip_all_tags( $body ) );
			}
			if ( '' === $raw ) {
				$raw = '' !== $site_desc ? $site_desc : get_the_title( $post_obj );
			}
		} elseif ( '' !== $site_desc ) {
			$raw = $site_desc;
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term_desc = trim( wp_strip_all_tags( term_description() ) );
		$raw       = '' !== $term_desc ? $term_desc : trim( single_term_title( '', false ) . ( '' !== $site_name ? ' — ' . $site_name : '' ) );
	} elseif ( is_author() ) {
		$author_id  = (int) get_queried_object_id();
		$author_bio = $author_id > 0 ? trim( wp_strip_all_tags( (string) get_the_author_meta( 'description', $author_id ) ) ) : '';
		$raw        = '' !== $author_bio ? $author_bio : trim( (string) get_the_author_meta( 'display_name', $author_id ) . ( '' !== $site_name ? ' — ' . $site_name : '' ) );
	} else {
		$raw = '' !== $site_desc ? $site_desc : wp_get_document_title();
	}

	$plain = html_entity_decode( wp_strip_all_tags( $raw ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$plain = trim( (string) preg_replace( '/\s+/u', ' ', $plain ) );
	if ( '' !== $plain ) {
		$trimmed = neon_trim_by_width( $plain, 240 );
		$plain   = $trimmed['trimmed'] ? $trimmed['text'] . _x( '…', 'excerpt truncation ellipsis', 'neon' ) : $trimmed['text'];
	}

	$desc = trim( (string) apply_filters( 'neon_meta_description', $plain ) );
	if ( '' === $desc ) {
		return;
	}

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
}
add_action( 'wp_head', 'neon_output_meta_description', 2 );

/**
 * Emit preconnect and preload hints for the primary above-the-fold LCP image when present.
 */
function neon_output_lcp_hints(): void {
	$lcp_url     = '';
	$lcp_srcset  = '';
	$can_preload = false;

	if ( is_home() && ! is_paged() && (bool) neon_get_option( 'show_lead_post' ) && (bool) neon_get_option( 'show_thumbs' ) && 'index' !== (string) neon_get_option( 'home_layout' ) ) {
		global $wp_query;
		$first_post = $wp_query->posts[0] ?? null;
		if ( $first_post instanceof WP_Post && ! has_post_format( 'status', $first_post ) && ! post_password_required( $first_post ) ) {
			$lead_raw  = '';
			$is_direct = false;
			if ( has_post_thumbnail( $first_post ) ) {
				$lead_raw = (string) get_the_post_thumbnail_url( $first_post, 'full' );
				$lcp_url  = (string) get_the_post_thumbnail_url( $first_post, 'neon-lead-plate' );
			} elseif ( (bool) neon_get_option( 'fallback_first_image' ) ) {
				$img = neon_get_first_content_image( $first_post->post_content );
				if ( $img['attachment_id'] > 0 ) {
					$lead_raw = (string) wp_get_attachment_image_url( $img['attachment_id'], 'full' );
					$lcp_url  = (string) wp_get_attachment_image_url( $img['attachment_id'], 'neon-lead-plate' );
				} elseif ( '' !== $img['url'] ) {
					$lead_raw  = $img['url'];
					$lcp_url   = $img['url'];
					$is_direct = true;
				}
			}

			if ( '' !== $lead_raw ) {
				$spec   = neon_get_cdn_thumb_spec( 'neon-lead-plate' );
				$cdn_1x = neon_build_cdn_image_url( $lead_raw, $spec['width'], $spec['height'], $spec['crop'] );
				if ( $cdn_1x !== $lead_raw ) {
					$lcp_url     = $cdn_1x;
					$cdn_2x      = neon_build_cdn_image_url( $lead_raw, $spec['width'] * 2, $spec['height'] * 2, $spec['crop'] );
					$safe_1x     = esc_url( $cdn_1x );
					$safe_2x     = $cdn_2x !== $cdn_1x ? esc_url( $cdn_2x ) : '';
					$lcp_srcset  = '' !== $safe_2x ? sprintf( '%s 1x, %s 2x', $safe_1x, $safe_2x ) : '';
					$can_preload = true;
				} elseif ( $is_direct ) {
					$can_preload = true;
				}
			}
		}
	} elseif ( is_singular() ) {
		$post_obj = get_queried_object();
		if ( $post_obj instanceof WP_Post && ! post_password_required( $post_obj ) ) {
			if ( has_post_thumbnail( $post_obj ) ) {
				$lcp_url = (string) get_the_post_thumbnail_url( $post_obj, 'neon-lead-plate' );
			} else {
				$img = neon_get_first_content_image( $post_obj->post_content );
				if ( $img['attachment_id'] > 0 ) {
					$lcp_url = (string) wp_get_attachment_image_url( $img['attachment_id'], 'large' );
				} elseif ( '' !== $img['url'] ) {
					$lcp_url     = $img['url'];
					$can_preload = true;
				}
			}
		}
	}

	if ( '' === $lcp_url ) {
		return;
	}

	$resolved_url = str_starts_with( $lcp_url, '//' ) ? ( is_ssl() ? 'https:' : 'http:' ) . $lcp_url : $lcp_url;
	$img_host     = strtolower( (string) wp_parse_url( $resolved_url, PHP_URL_HOST ) );
	$site_host    = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$img_scheme   = strtolower( (string) wp_parse_url( $resolved_url, PHP_URL_SCHEME ) );

	if ( '' !== $img_host && $img_host !== $site_host && in_array( $img_scheme, array( 'http', 'https' ), true ) ) {
		printf( '<link rel="preconnect" href="%s">' . "\n", esc_url( $img_scheme . '://' . $img_host ) );
	}

	if ( $can_preload ) {
		$srcset_attr = '' !== $lcp_srcset ? ' imagesrcset="' . $lcp_srcset . '"' : '';
		printf( '<link rel="preload" as="image" href="%s"%s fetchpriority="high">' . "\n", esc_url( $lcp_url ), $srcset_attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URLs inside $lcp_srcset already escaped with esc_url().
	}
}
add_action( 'wp_head', 'neon_output_lcp_hints', 3 );

/**
 * Prioritize the first singular prose image for LCP and lazily load subsequent external/unsized images.
 */
function neon_optimize_content_images( string $content ): string {
	if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() || ! str_contains( $content, '<img' ) ) {
		return $content;
	}

	$post_id   = (int) get_the_ID();
	$img_index = ( $post_id > 0 && has_post_thumbnail( $post_id ) ) ? 1 : 0;
	$processor = new WP_HTML_Tag_Processor( $content );

	while ( $processor->next_tag( 'img' ) ) {
		$class = (string) $processor->get_attribute( 'class' );
		if ( str_contains( $class, 'wp-smiley' ) || str_contains( $class, 'emoji' ) ) {
			continue;
		}

		if ( null === $processor->get_attribute( 'decoding' ) ) {
			$processor->set_attribute( 'decoding', 'async' );
		}

		if ( 0 === $img_index ) {
			$processor->set_attribute( 'fetchpriority', 'high' );
			if ( 'lazy' === strtolower( (string) $processor->get_attribute( 'loading' ) ) ) {
				$processor->remove_attribute( 'loading' );
			}
		} elseif ( null === $processor->get_attribute( 'loading' ) ) {
			$processor->set_attribute( 'loading', 'lazy' );
		}

		++$img_index;
	}

	return $processor->get_updated_html();
}
add_filter( 'the_content', 'neon_optimize_content_images', 20 );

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
