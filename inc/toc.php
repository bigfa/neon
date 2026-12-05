<?php
/**
 * Server-side Table of Contents generator & heading anchor injector.
 * Works cleanly with zero JavaScript required.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse H2 and H3 headings in HTML content while skipping code/pre blocks.
 *
 * @param string $content Rendered post HTML.
 * @return array{content: string, items: array<int, array{id: string, level: int, text: string, num: string}>}
 */
function neon_process_toc_content( string $content ): array {
	// Protect <pre> blocks so literal HTML examples inside code snippets are never touched.
	$placeholders = array();
	$protected    = (string) preg_replace_callback(
		'/<pre\b[^>]*>.*?<\/pre>/is',
		static function ( array $match ) use ( &$placeholders ): string {
			$token                  = '<!--NEON_PRE_' . count( $placeholders ) . '-->';
			$placeholders[ $token ] = $match[0];
			return $token;
		},
		$content
	);

	$items     = array();
	$used_ids  = array();
	$h2_index  = 0;
	$h3_index  = 0;
	$seq_index = 0;

	$updated = (string) preg_replace_callback(
		'/<h([23])(\b[^>]*)>(.*?)<\/h\1>/is',
		static function ( array $match ) use ( &$items, &$used_ids, &$h2_index, &$h3_index, &$seq_index ): string {
			$level = (int) $match[1];
			$attrs = $match[2];
			$inner = $match[3];

			$plain = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' === $plain ) {
				return $match[0];
			}

			++$seq_index;

			if ( 2 === $level ) {
				++$h2_index;
				$h3_index = 0;
				$num      = sprintf( '%02d', $h2_index );
			} else {
				++$h3_index;
				$num = $h2_index > 0
					? sprintf( '%02d.%d', $h2_index, $h3_index )
					: sprintf( '%02d', $h3_index );
			}

			// Respect an existing heading id if already assigned in the editor.
			if ( preg_match( '/\bid\s*=\s*(["\'])(.*?)\1/i', $attrs, $id_match ) && '' !== trim( $id_match[2] ) ) {
				$id        = trim( $id_match[2] );
				$has_id    = true;
				$used_ids[ $id ] = true;
			} else {
				$has_id = false;
				$base   = 'section-' . $seq_index;
				$id     = $base;
				$suffix = 2;
				while ( isset( $used_ids[ $id ] ) ) {
					$id = $base . '-' . $suffix;
					++$suffix;
				}
				$used_ids[ $id ] = true;
			}

			$items[] = array(
				'id'    => $id,
				'level' => $level,
				'text'  => $plain,
				'num'   => $num,
			);

			if ( $has_id ) {
				return $match[0];
			}

			return sprintf(
				'<h%d id="%s"%s>%s</h%d>',
				$level,
				esc_attr( $id ),
				$attrs,
				$inner,
				$level
			);
		},
		$protected
	);

	if ( ! empty( $placeholders ) ) {
		$updated = strtr( $updated, $placeholders );
	}

	return array(
		'content' => $updated,
		'items'   => $items,
	);
}

/**
 * Retrieve cached TOC items & anchored content for a given post.
 *
 * @return array{content: string, items: array<int, array{id: string, level: int, text: string, num: string}>}
 */
function neon_get_post_toc_data( ?int $post_id = null ): array {
	static $cache = array();

	$id = $post_id ?? get_the_ID();
	if ( ! $id || ! neon_get_option( 'show_toc' ) ) {
		return array(
			'content' => '',
			'items'   => array(),
		);
	}

	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}

	$post = get_post( $id );
	if ( ! $post instanceof WP_Post ) {
		return array(
			'content' => '',
			'items'   => array(),
		);
	}

	// Parse raw post blocks/content for headings cleanly without infinite filter recursion.
	$raw_html = function_exists( 'do_blocks' ) ? do_blocks( $post->post_content ) : $post->post_content;
	$parsed   = neon_process_toc_content( $raw_html );

	// Only activate TOC when a piece actually contains at least 2 headings.
	if ( count( $parsed['items'] ) < 2 ) {
		$parsed['items'] = array();
	}

	$cache[ $id ] = $parsed;
	return $parsed;
}

/**
 * Check whether the current singular post should display a TOC.
 */
function neon_has_toc( ?int $post_id = null ): bool {
	$id = $post_id ?? get_the_ID();
	if ( $id && has_post_format( 'status', $id ) ) {
		return false;
	}

	$data = neon_get_post_toc_data( $id ?: null );
	return count( $data['items'] ) >= 2;
}

/**
 * Inject matching heading ids into rendered single-post HTML via the_content filter.
 */
function neon_inject_heading_ids( string $content ): string {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	if ( ! neon_get_option( 'show_toc' ) || has_post_format( 'status' ) ) {
		return $content;
	}

	$parsed = neon_process_toc_content( $content );
	if ( count( $parsed['items'] ) < 2 ) {
		return $content;
	}

	return $parsed['content'];
}
add_filter( 'the_content', 'neon_inject_heading_ids', 12 );

/**
 * Output the Table of Contents markup.
 *
 * @param string $variant Either 'rail' (desktop sticky sidebar) or 'inline' (collapsible mobile details).
 */
function neon_render_toc( string $variant = 'rail', ?int $post_id = null ): void {
	$data  = neon_get_post_toc_data( $post_id );
	$items = $data['items'];

	if ( count( $items ) < 2 ) {
		return;
	}

	$list_markup = '<ol class="neon-toc-list">';
	foreach ( $items as $item ) {
		$list_markup .= sprintf(
			'<li class="neon-toc-item is-level-%d"><a class="neon-toc-link" href="#%s"><span class="neon-toc-num">%s</span><span class="neon-toc-text">%s</span></a></li>',
			(int) $item['level'],
			esc_attr( $item['id'] ),
			esc_html( $item['num'] ),
			esc_html( $item['text'] )
		);
	}
	$list_markup .= '</ol>';

	$count = count( $items );

	if ( 'inline' === $variant ) {
		printf(
			'<details class="neon-toc-inline"><summary class="neon-toc-summary"><span class="neon-toc-heading">%s</span><span class="neon-toc-count">%s</span></summary><nav aria-label="%s">%s</nav></details>',
			esc_html__( 'Contents', 'neon' ),
			esc_html(
				sprintf(
					/* translators: %d: number of section headings */
					_n( '%d section', '%d sections', $count, 'neon' ),
					$count
				)
			),
			esc_attr__( 'Table of contents', 'neon' ),
			$list_markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
		return;
	}

	$primary_label   = __( 'Contents', 'neon' );
	$secondary_label = _x( 'CONTENTS', 'subtle uppercase decorative label on desktop TOC rail', 'neon' );
	$secondary_html  = 0 !== strcasecmp( $primary_label, $secondary_label )
		? sprintf( '<span class="neon-toc-label-en" aria-hidden="true">%s</span>', esc_html( $secondary_label ) )
		: '';

	printf(
		'<aside class="neon-toc-rail" aria-label="%s"><div class="neon-toc-sticky"><p class="neon-toc-label"><span>%s</span>%s</p><nav>%s</nav></div></aside>',
		esc_attr__( 'Table of contents', 'neon' ),
		esc_html( $primary_label ),
		$secondary_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		$list_markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	);
}
