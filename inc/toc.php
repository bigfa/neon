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
 * Build the TOC and matching anchors from the same rendered page of content.
 *
 * @param string $content Rendered post HTML.
 * @return array{content: string, items: array<int, array{id: string, level: int, text: string, num: string}>}
 */
function neon_process_toc_content( string $content ): array {
	$result = array( 'content' => $content, 'items' => array() );

	// Find heading boundaries without treating comments, code samples or quoted attributes as markup.
	$pattern = <<<'REGEX'
~<!--.*?(?:-->|\z)(*SKIP)(*F)
| <(?<ignored>pre|code|script|style|textarea|title)(?=[\s/>])(?:[^<>"']++|"[^"]*"|'[^']*')*+>.*?(?:</\k<ignored>\s*>|\z)(*SKIP)(*F)
| <(?<closer>/?)(?<name>h[1-6]|template)(?=[\s/>])(?:[^<>"']++|"[^"]*"|'[^']*')*+>
| </?[a-z][a-z0-9:_-]*(?:[^<>"']++|"[^"]*"|'[^']*')*+>(*SKIP)(*F)~isx
REGEX;

	if ( ! preg_match_all( $pattern, $content, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $result;
	}

	$headings       = array();
	$opening        = null;
	$template_depth = 0;
	foreach ( $tags as $tag ) {
		$name       = strtolower( $tag['name'][0] );
		$is_closing = '' !== $tag['closer'][0];
		if ( 'template' === $name ) {
			$template_depth = $is_closing ? max( 0, $template_depth - 1 ) : $template_depth + 1;
			continue;
		}
		if ( $template_depth > 0 ) {
			continue;
		}

		$level = (int) $name[1];
		if ( ! $is_closing ) {
			$opening = in_array( $level, array( 2, 3 ), true ) ? $tag : null;
			continue;
		}

		if ( null !== $opening && 0 === strcasecmp( $name, $opening['name'][0] ) ) {
			list( $html, $start ) = $opening[0];
			$inner_start = $start + strlen( $html );
			$inner       = substr( $content, $inner_start, $tag[0][1] - $inner_start );
			$text        = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $text ) {
				$headings[] = array( 'html' => $html, 'start' => $start, 'level' => $level, 'text' => $text );
			}
		}
		$opening = null;
	}

	if ( count( $headings ) < 2 ) {
		return $result;
	}

	// Reserve existing IDs anywhere in the content before assigning any generated anchors.
	$used_ids = array();
	$scanner  = new WP_HTML_Tag_Processor( $content );
	while ( $scanner->next_tag() ) {
		$id = $scanner->get_attribute( 'id' );
		if ( is_string( $id ) && '' !== $id ) {
			$used_ids[ $id ] = true;
		}
	}

	$cursor     = 0;
	$updated    = '';
	$h2_index   = 0;
	$h3_index   = 0;
	$linked_ids = array();
	foreach ( $headings as $index => $heading ) {
		$tag = new WP_HTML_Tag_Processor( $heading['html'] );
		$tag->next_tag();
		$id = $tag->get_attribute( 'id' );

		if ( ! is_string( $id ) || '' === trim( $id ) || isset( $linked_ids[ $id ] ) ) {
			$base   = 'section-' . ( $index + 1 );
			$id     = $base;
			$suffix = 2;
			while ( isset( $used_ids[ $id ] ) ) {
				$id = $base . '-' . $suffix;
				++$suffix;
			}
			$tag->set_attribute( 'id', $id );
			$used_ids[ $id ] = true;
		}
		$linked_ids[ $id ] = true;

		if ( 2 === $heading['level'] ) {
			++$h2_index;
			$h3_index = 0;
			$num      = sprintf( '%02d', $h2_index );
		} else {
			++$h3_index;
			$num = $h2_index > 0 ? sprintf( '%02d.%d', $h2_index, $h3_index ) : sprintf( '%02d', $h3_index );
		}

		$result['items'][] = array(
			'id'    => $id,
			'level' => $heading['level'],
			'text'  => $heading['text'],
			'num'   => $num,
		);

		$updated .= substr( $content, $cursor, $heading['start'] - $cursor ) . $tag->get_updated_html();
		$cursor   = $heading['start'] + strlen( $heading['html'] );
	}

	$result['content'] = $updated . substr( $content, $cursor );
	return $result;
}

/**
 * Output the Table of Contents markup.
 *
 * @param array<int, array{id: string, level: int, text: string, num: string}> $items TOC headings.
 * @param string $variant Either 'rail' (desktop sticky sidebar) or 'inline' (collapsible mobile details).
 */
function neon_render_toc( array $items, string $variant = 'rail' ): void {
	if ( count( $items ) < 2 ) {
		return;
	}

	$list_markup = '<ol class="neon-toc-list">';
	foreach ( $items as $item ) {
		$list_markup .= sprintf(
			'<li class="neon-toc-item is-level-%d"><a class="neon-toc-link" href="#%s"><span class="neon-toc-num">%s</span><span class="neon-toc-text">%s</span></a></li>',
			(int) $item['level'],
			rawurlencode( $item['id'] ),
			esc_html( $item['num'] ),
			htmlspecialchars( $item['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' )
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
