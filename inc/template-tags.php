<?php
/**
 * Editorial template helpers, CJK/Latin word counter, serial numbering and comments renderer.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Split word counts into CJK ideographs/syllables and Latin/numeric words.
 *
 * @return array{cjk: int, latin: int}
 */
function neon_word_counts( ?int $post_id = null ): array {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return array(
			'cjk'   => 0,
			'latin' => 0,
		);
	}

	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	// Match CJK characters (Chinese, Japanese Kana/Kanji, Korean Hangul).
	preg_match_all( '/[\x{3040}-\x{30ff}\x{3400}-\x{4dbf}\x{4e00}-\x{9fff}\x{ac00}-\x{d7af}]/u', $text, $cjk_matches );

	// Remove CJK characters and count remaining Latin/number words.
	$latin_only = (string) preg_replace( '/[\x{3040}-\x{30ff}\x{3400}-\x{4dbf}\x{4e00}-\x{9fff}\x{ac00}-\x{d7af}]/u', ' ', $text );
	preg_match_all( '/[A-Za-z0-9]+(?:[\'’-][A-Za-z0-9]+)*/u', $latin_only, $latin_matches );

	return array(
		'cjk'   => count( $cjk_matches[0] ),
		'latin' => count( $latin_matches[0] ),
	);
}

/**
 * Count total words accurately across CJK ideographs and Latin/numeric tokens.
 */
function neon_word_count( ?int $post_id = null ): int {
	$counts = neon_word_counts( $post_id );
	return $counts['cjk'] + $counts['latin'];
}

/**
 * Estimate calm reading time in minutes (weighted: 350 CJK chars/min, 220 Latin words/min).
 */
function neon_reading_time( ?int $post_id = null ): int {
	$counts  = neon_word_counts( $post_id );
	$minutes = ( $counts['cjk'] / 350 ) + ( $counts['latin'] / 220 );
	return max( 1, (int) ceil( $minutes ) );
}

/**
 * Return formatted publication reading summary, e.g. "1,840 words · 6 min read".
 */
function neon_reading_summary( ?int $post_id = null ): string {
	$counts  = neon_word_counts( $post_id );
	$total   = $counts['cjk'] + $counts['latin'];
	$minutes = max( 1, (int) ceil( ( $counts['cjk'] / 350 ) + ( $counts['latin'] / 220 ) ) );

	$words_label = sprintf(
		/* translators: %s: formatted word/character count */
		_n( '%s word', '%s words', $total, 'neon' ),
		number_format_i18n( $total )
	);

	$time_label = sprintf(
		/* translators: %d: estimated reading minutes */
		_n( '%d min read', '%d min read', $minutes, 'neon' ),
		$minutes
	);

	return sprintf(
		/* translators: 1: word count label, 2: reading time label */
		__( '%1$s · %2$s', 'neon' ),
		$words_label,
		$time_label
	);
}

/**
 * Format compact aggregate word count respecting locale grouping (10,000 for CJK, 1,000 otherwise).
 */
function neon_format_word_total( int $words ): string {
	if ( $words < 10000 ) {
		return number_format_i18n( $words );
	}

	$unit_mode = _x(
		'thousand',
		'Compact number grouping: translate as "myriad" for 10,000-based CJK locales or keep "thousand".',
		'neon'
	);

	if ( 'myriad' === $unit_mode ) {
		return sprintf(
			/* translators: %s: total words divided by 10,000 with one decimal place */
			_x( '%s×10k', 'compact word total in ten-thousands', 'neon' ),
			number_format_i18n( $words / 10000, 1 )
		);
	}

	return sprintf(
		/* translators: %s: total words divided by 1,000 with one decimal place */
		_x( '%sk', 'compact word total in thousands', 'neon' ),
		number_format_i18n( $words / 1000, 1 )
	);
}

/**
 * Trim plain UTF-8 text to a visual half-width budget (~2 units per CJK char, 1 per ASCII char),
 * avoiding mid-word splits in Latin text and dangling trailing punctuation.
 *
 * @return array{text: string, trimmed: bool}
 */
function neon_trim_by_width( string $plain, int $max_width ): array {
	$dangling = '/[\s，、；：,;:—–\-·（「《【(\[“‘]+$/u';

	if ( function_exists( 'mb_strwidth' ) && function_exists( 'mb_strimwidth' ) ) {
		if ( mb_strwidth( $plain, 'UTF-8' ) <= $max_width ) {
			return array(
				'text'    => $plain,
				'trimmed' => false,
			);
		}
		$cut = mb_strimwidth( $plain, 0, $max_width, '', 'UTF-8' );
	} else {
		$max_chars = max( 1, (int) floor( $max_width / 2 ) );
		if ( mb_strlen( $plain, 'UTF-8' ) <= $max_chars ) {
			return array(
				'text'    => $plain,
				'trimmed' => false,
			);
		}
		$cut = mb_substr( $plain, 0, $max_chars, 'UTF-8' );
	}

	// Avoid splitting an ASCII/Latin word or number right across the boundary.
	$next_char = mb_substr( $plain, mb_strlen( $cut, 'UTF-8' ), 1, 'UTF-8' );
	if ( preg_match( '/[A-Za-z0-9]$/', $cut ) && preg_match( '/^[A-Za-z0-9]/', $next_char ) ) {
		$last_space = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
		if ( false !== $last_space && $last_space >= (int) floor( mb_strlen( $cut, 'UTF-8' ) * 0.6 ) ) {
			$cut = mb_substr( $cut, 0, $last_space, 'UTF-8' );
		}
	}

	return array(
		'text'    => (string) preg_replace( $dangling, '', $cut ),
		'trimmed' => true,
	);
}

/**
 * Determine whether a status-format post should be rendered collapsed in list views.
 * Short 1-2 paragraph text-only statuses (<= ~110 CJK / 220 Latin chars) render inline
 * so clickable links stay intact; longer or media/block-heavy ones fold to a concise preview.
 *
 * @return array{inline: bool, summary: string}
 */
function neon_get_status_list_preview( ?WP_Post $post = null ): array {
	$post_obj = get_post( $post );
	if ( ! $post_obj instanceof WP_Post ) {
		return array(
			'inline'  => false,
			'summary' => '',
		);
	}

	$ellipsis = _x( '…', 'excerpt truncation ellipsis', 'neon' );

	if ( post_password_required( $post_obj ) ) {
		return array(
			'inline'  => false,
			'summary' => wp_strip_all_tags( get_the_excerpt( $post_obj ) ),
		);
	}

	if ( '' !== trim( $post_obj->post_excerpt ) ) {
		return array(
			'inline'  => false,
			'summary' => html_entity_decode( wp_strip_all_tags( $post_obj->post_excerpt ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		);
	}

	$raw           = $post_obj->post_content;
	$has_more      = str_contains( $raw, '<!--more' );
	$stripped_sc   = strip_shortcodes( $raw );
	$has_rich      = $stripped_sc !== $raw || 1 === preg_match(
		'/<(img|figure|video|audio|iframe|embed|object|pre|table|ul|ol|blockquote|hr|h[1-6])\b|<!--\s*wp:(image|gallery|video|audio|embed|code|preformatted|table|list|quote|pullquote|heading|columns|media-text|cover|file|separator)\b/i',
		$raw
	);

	// Count non-empty visual lines/paragraphs (handles both block markup and classic newlines).
	$normalized = (string) preg_replace( '/<!--.*?-->/s', '', $stripped_sc );
	$normalized = (string) preg_replace( '/<\/(p|div|li|blockquote|h[1-6])>|<br\s*\/?>/i', "\n", $normalized );
	$lines      = preg_split( '/\R+/u', wp_strip_all_tags( $normalized ), -1, PREG_SPLIT_NO_EMPTY );
	$line_count = is_array( $lines ) ? count( array_filter( $lines, static fn( string $l ): bool => '' !== trim( $l ) ) ) : 0;

	$source = $has_more ? get_extended( $raw )['main'] : $raw;
	$source = (string) preg_replace( '/<!--.*?-->/s', '', strip_shortcodes( $source ) );
	$source = (string) preg_replace( '/<\/(p|div|li|blockquote|h[1-6])>|<br\s*\/?>/i', ' ', $source );
	$plain  = html_entity_decode( wp_strip_all_tags( $source ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$plain  = trim( (string) preg_replace( '/\s+/u', ' ', $plain ) );

	$inline_budget  = 220; // ~110 CJK chars or ~220 Latin chars (~3 calm lines).
	$summary_budget = 200; // ~100 CJK chars or ~200 Latin chars once collapsed.
	$plain_width    = function_exists( 'mb_strwidth' ) ? mb_strwidth( $plain, 'UTF-8' ) : mb_strlen( $plain, 'UTF-8' ) * 2;

	if ( ! $has_more && ! $has_rich && $line_count <= 2 && '' !== $plain && $plain_width <= $inline_budget ) {
		return array(
			'inline'  => true,
			'summary' => '',
		);
	}

	if ( '' === $plain ) {
		return array(
			'inline'  => false,
			'summary' => neon_get_post_label( $post_obj ),
		);
	}

	$res     = neon_trim_by_width( $plain, $summary_budget );
	$summary = $res['text'];
	if ( $res['trimmed'] || $has_more ) {
		$summary = (string) preg_replace( '/[\s，、；：,;:—–\-·（「《【(\[“‘]+$/u', '', $summary ) . $ellipsis;
	}

	return array(
		'inline'  => false,
		'summary' => $summary,
	);
}

/**
 * Return a readable single-line label for a post, falling back to a body snippet
 * for titleless status posts so indexes, prev/next nav and <title> never appear blank.
 *
 * @param int|WP_Post|null $post      Post object, ID, or null for current post.
 * @param int              $max_width Visual half-width budget (~38 CJK / ~76 Latin chars by default).
 */
function neon_get_post_label( $post = null, int $max_width = 76 ): string {
	$post_obj = get_post( $post );
	if ( ! $post_obj instanceof WP_Post ) {
		return '';
	}

	$raw_title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_obj ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( '' !== $raw_title ) {
		return $raw_title;
	}

	if ( ! post_password_required( $post_obj ) ) {
		$body  = (string) preg_replace( '/<\/(p|div|li|blockquote|h[1-6])>|<br\s*\/?>/i', ' ', strip_shortcodes( $post_obj->post_content ) );
		$plain = html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$plain = trim( (string) preg_replace( '/\s+/u', ' ', $plain ) );
		if ( '' !== $plain ) {
			$res = neon_trim_by_width( $plain, $max_width );
			return $res['trimmed'] ? $res['text'] . _x( '…', 'excerpt truncation ellipsis', 'neon' ) : $res['text'];
		}
	}

	return sprintf(
		'%s · %s',
		_x( 'Status', 'post format label', 'neon' ),
		get_the_date( _x( 'Y.m.d H:i', 'comment date and time format', 'neon' ), $post_obj )
	);
}

/**
 * Compute and cache chronological serial numbers for standard essays (1 = earliest).
 * Brief status-format notes are excluded so long-form essay numbers remain consecutive.
 *
 * @return array<int, int> Map of post_id => serial number.
 */
function neon_get_post_serial_map(): array {
	$cached = get_transient( 'neon_post_serial_map' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	global $wpdb;
	$status_term = get_term_by( 'slug', 'post-format-status', 'post_format' );

	if ( $status_term instanceof WP_Term ) {
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				 WHERE p.post_type = 'post' AND p.post_status = 'publish'
				 AND NOT EXISTS (
					SELECT 1 FROM {$wpdb->term_relationships} tr
					WHERE tr.object_id = p.ID AND tr.term_taxonomy_id = %d
				 )
				 ORDER BY p.post_date ASC, p.ID ASC",
				(int) $status_term->term_taxonomy_id
			)
		);
	} else {
		$ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_type = 'post' AND post_status = 'publish'
			 ORDER BY post_date ASC, ID ASC"
		);
	}

	$map = array();
	$num = 1;
	foreach ( $ids as $id ) {
		$map[ (int) $id ] = $num;
		++$num;
	}

	set_transient( 'neon_post_serial_map', $map, DAY_IN_SECONDS );
	return $map;
}

/**
 * Format a post's magazine serial number, e.g. "No. 012".
 */
function neon_get_post_serial( ?int $post_id = null ): string {
	if ( ! neon_get_option( 'show_serial_num' ) ) {
		return '';
	}

	$id = $post_id ?? get_the_ID();
	if ( ! $id || 'post' !== get_post_type( $id ) ) {
		return '';
	}

	$map = neon_get_post_serial_map();
	if ( ! isset( $map[ $id ] ) ) {
		return '';
	}

	return sprintf(
		/* translators: %03d: zero-padded chronological issue number */
		_x( 'No. %03d', 'post serial number', 'neon' ),
		$map[ $id ]
	);
}

/**
 * Extract the first usable image (attachment ID and/or URL) from post HTML content.
 * Skips code blocks, smilies/emoji and inline data-URI placeholders.
 *
 * @return array{attachment_id: int, url: string}
 */
function neon_get_first_content_image( string $content ): array {
	$empty = array(
		'attachment_id' => 0,
		'url'           => '',
	);

	if ( '' === trim( $content ) ) {
		return $empty;
	}

	// Ignore literal <img> examples inside <pre> or <code> tags.
	$clean = (string) preg_replace( '/<(pre|code)\b[^>]*>.*?<\/\1>/is', '', $content );

	if ( preg_match_all( '/<img\b([^>]*)>/is', $clean, $img_matches ) ) {
		foreach ( $img_matches[1] as $attrs ) {
			$class = '';
			if ( preg_match( '/\bclass\s*=\s*(["\'])(.*?)\1/is', $attrs, $cm ) ) {
				$class = $cm[2];
			}
			if ( '' !== $class && 1 === preg_match( '/\b(wp-smiley|emoji)\b/i', $class ) ) {
				continue;
			}

			$src = '';
			foreach ( array( 'src', 'data-src', 'data-original' ) as $attr_name ) {
				if ( preg_match( '/\b' . preg_quote( $attr_name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $attrs, $sm ) ) {
					$candidate = trim( html_entity_decode( $sm[1] !== '' ? $sm[1] : ( $sm[2] !== '' ? $sm[2] : ( $sm[3] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' !== $candidate && ! str_starts_with( strtolower( $candidate ), 'data:' ) ) {
						$src = $candidate;
						break;
					}
				}
			}

			if ( '' === $src || str_contains( $src, 's.w.org/images/core/emoji' ) ) {
				continue;
			}

			// Allow only http(s), protocol-relative (//) or root-relative (/) URLs.
			if ( 1 !== preg_match( '#^(https?://|//|/)#i', $src ) ) {
				continue;
			}

			$attachment_id = 0;
			if ( '' !== $class && preg_match( '/\bwp-image-(\d+)\b/i', $class, $idm ) ) {
				$attachment_id = (int) $idm[1];
			}

			return array(
				'attachment_id' => $attachment_id,
				'url'           => $src,
			);
		}
	}

	// Legacy gallery shortcodes or block comments without inline <img> tags.
	$block_patterns = array(
		'/<!--\s*wp:image\s+\{[^}]*"id"\s*:\s*(\d+)/i',
		'/<!--\s*wp:gallery\s+\{[^}]*"ids"\s*:\s*\[\s*(\d+)/i',
		'/\[gallery\b[^\]]*\bids\s*=\s*["\']?\s*(\d+)/i',
	);
	foreach ( $block_patterns as $pattern ) {
		if ( preg_match( $pattern, $clean, $bm ) && (int) $bm[1] > 0 ) {
			return array(
				'attachment_id' => (int) $bm[1],
				'url'           => '',
			);
		}
	}

	return $empty;
}

/**
 * Return escaped decorative <img> HTML for list views (featured image, with optional
 * fallback to the first image in post content controlled by Customizer).
 */
function neon_get_list_thumbnail_html( string $size = 'neon-entry-thumb', string $loading = 'lazy', ?int $post_id = null ): string {
	if ( ! (bool) neon_get_option( 'show_thumbs' ) ) {
		return '';
	}

	$post_obj = get_post( $post_id );
	if ( ! $post_obj instanceof WP_Post || post_password_required( $post_obj ) ) {
		return '';
	}

	$img_attrs = array(
		'loading' => $loading,
		'alt'     => '',
	);

	if ( has_post_thumbnail( $post_obj ) ) {
		return get_the_post_thumbnail( $post_obj, $size, $img_attrs );
	}

	if ( ! (bool) neon_get_option( 'fallback_first_image' ) ) {
		return '';
	}

	$first = neon_get_first_content_image( $post_obj->post_content );
	if ( $first['attachment_id'] > 0 && wp_attachment_is_image( $first['attachment_id'] ) ) {
		$html = wp_get_attachment_image( $first['attachment_id'], $size, false, $img_attrs );
		if ( '' !== $html ) {
			return $html;
		}
	}

	if ( '' !== $first['url'] ) {
		$safe_url = esc_url( $first['url'] );
		if ( '' !== $safe_url ) {
			return sprintf(
				'<img src="%s" alt="" loading="%s" decoding="async">',
				$safe_url,
				esc_attr( $loading )
			);
		}
	}

	return '';
}

/**
 * Fetch primary category term for a post, if any.
 */
function neon_get_primary_category( ?int $post_id = null ): ?WP_Term {
	$categories = get_the_category( $post_id ?? get_the_ID() );
	if ( empty( $categories ) || ! $categories[0] instanceof WP_Term ) {
		return null;
	}

	return $categories[0];
}

/**
 * Return aggregate stats for archives & subtle masthead metadata.
 *
 * @return array{posts: int, words: int, categories: int, first_year: int, last_year: int}
 */
function neon_get_archive_stats(): array {
	$cached = get_transient( 'neon_archive_stats' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$total_words = 0;
	$first_year  = (int) gmdate( 'Y' );
	$last_year   = $first_year;

	if ( ! empty( $query->posts ) ) {
		$last_post  = $query->posts[0];
		$first_post = $query->posts[ count( $query->posts ) - 1 ];

		if ( $last_post instanceof WP_Post ) {
			$last_year = (int) mysql2date( 'Y', $last_post->post_date );
		}
		if ( $first_post instanceof WP_Post ) {
			$first_year = (int) mysql2date( 'Y', $first_post->post_date );
		}

		foreach ( $query->posts as $post_item ) {
			if ( $post_item instanceof WP_Post ) {
				$total_words += neon_word_count( $post_item->ID );
			}
		}
	}

	$categories = get_categories(
		array(
			'hide_empty' => true,
			'fields'     => 'ids',
		)
	);

	$stats = array(
		'posts'      => count( $query->posts ),
		'words'      => $total_words,
		'categories' => is_array( $categories ) ? count( $categories ) : 0,
		'first_year' => $first_year,
		'last_year'  => $last_year,
	);

	set_transient( 'neon_archive_stats', $stats, 6 * HOUR_IN_SECONDS );
	return $stats;
}

/**
 * Format copyright year span for the colophon footer.
 */
function neon_copyright_years(): string {
	$current = (int) current_time( 'Y' );
	$first   = get_transient( 'neon_first_post_year' );

	if ( false === $first ) {
		global $wpdb;
		$raw   = $wpdb->get_var(
			"SELECT YEAR(MIN(post_date)) FROM {$wpdb->posts}
			 WHERE post_type = 'post' AND post_status = 'publish'"
		);
		$first = $raw ? (int) $raw : $current;
		set_transient( 'neon_first_post_year', $first, DAY_IN_SECONDS );
	}

	$first = (int) $first;
	if ( $first > 0 && $first < $current ) {
		return sprintf( '%d — %d', $first, $current );
	}

	return (string) $current;
}

/**
 * Resolve URL of the first published page using a given page template.
 */
function neon_get_template_page_url( string $template_file ): string {
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => $template_file,
			'number'     => 1,
		)
	);

	if ( ! empty( $pages ) && $pages[0] instanceof WP_Post ) {
		$url = get_permalink( $pages[0]->ID );
		return is_string( $url ) ? $url : '';
	}

	return '';
}

/**
 * Render clean book-folio pagination for listing templates.
 */
function neon_render_pagination(): void {
	$prev_arrow = is_rtl() ? '→' : '←';
	$next_arrow = is_rtl() ? '←' : '→';

	$links = paginate_links(
		array(
			'type'      => 'array',
			'mid_size'  => 1,
			'end_size'  => 1,
			'prev_text' => sprintf( '<span class="page-arrow" aria-hidden="true">%s</span> %s', $prev_arrow, esc_html_x( 'Previous', 'previous page', 'neon' ) ),
			'next_text' => sprintf( '%s <span class="page-arrow" aria-hidden="true">%s</span>', esc_html_x( 'Next', 'next page', 'neon' ), $next_arrow ),
		)
	);

	if ( empty( $links ) || ! is_array( $links ) ) {
		return;
	}

	echo '<nav class="folio-pagination" aria-label="' . esc_attr__( 'Posts pagination', 'neon' ) . '">';
	echo '<ul class="folio-pagination-list">';
	foreach ( $links as $link ) {
		$is_current = str_contains( $link, 'current' );
		printf(
			'<li class="folio-pagination-item%s">%s</li>',
			$is_current ? ' is-current' : '',
			wp_kses_post( $link )
		);
	}
	echo '</ul>';
	echo '</nav>';
}

/**
 * Determine human-readable editorial label for current archive view.
 */
function neon_archive_eyebrow(): string {
	if ( is_tax( 'post_format', 'post-format-status' ) ) {
		return _x( 'Status', 'post format archive eyebrow', 'neon' );
	}
	if ( is_category() ) {
		return __( 'Category', 'neon' );
	}
	if ( is_tag() ) {
		return __( 'Tag', 'neon' );
	}
	if ( is_author() ) {
		return __( 'Author', 'neon' );
	}
	if ( is_year() ) {
		return __( 'Year', 'neon' );
	}
	if ( is_month() ) {
		return __( 'Month', 'neon' );
	}
	if ( is_day() ) {
		return __( 'Day', 'neon' );
	}

	return __( 'Archive', 'neon' );
}

/**
 * Output editorial comment item for wp_list_comments().
 *
 * @param WP_Comment           $comment Comment object.
 * @param array<string, mixed> $args    List arguments.
 * @param int                  $depth   Nesting depth.
 */
function neon_comment_callback( WP_Comment $comment, array $args, int $depth ): void {
	$post            = get_post( (int) $comment->comment_post_ID );
	$is_post_author  = ( $post instanceof WP_Post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author );
	$comment_classes = get_comment_class( $args['has_children'] ? 'parent' : '', $comment );
	$author_url      = get_comment_author_url( $comment );
	$author_name     = get_comment_author( $comment );
	?>
	<li id="comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="neon-comment-item <?php echo esc_attr( implode( ' ', $comment_classes ) ); ?>">
		<article id="div-comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="neon-comment-body">
			<header class="neon-comment-header">
				<div class="neon-comment-author-wrap">
					<span class="neon-comment-author">
						<?php if ( '' !== $author_url ) : ?>
							<a href="<?php echo esc_url( $author_url ); ?>" rel="external nofollow ugc"><?php echo esc_html( $author_name ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $author_name ); ?>
						<?php endif; ?>
					</span>
					<?php if ( $is_post_author ) : ?>
						<span class="neon-author-seal"><?php esc_html_e( 'Author', 'neon' ); ?></span>
					<?php endif; ?>
				</div>
				<div class="neon-comment-meta">
					<a class="neon-comment-date" href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>">
						<time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
							<?php echo esc_html( get_comment_date( _x( 'Y.m.d H:i', 'comment date and time format', 'neon' ), $comment ) ); ?>
						</time>
					</a>
					<?php
					comment_reply_link(
						array_merge(
							$args,
							array(
								'add_below'  => 'div-comment',
								'depth'      => $depth,
								'max_depth'  => $args['max_depth'],
								'reply_text' => __( 'Reply', 'neon' ),
								'before'     => '<span class="neon-meta-sep" aria-hidden="true">·</span><span class="neon-comment-reply">',
								'after'      => '</span>',
							)
						)
					);
					edit_comment_link(
						__( 'Edit', 'neon' ),
						'<span class="neon-meta-sep" aria-hidden="true">·</span><span class="neon-comment-edit">',
						'</span>',
						$comment
					);
					?>
				</div>
			</header>

			<?php if ( '0' === $comment->comment_approved ) : ?>
				<p class="neon-comment-awaiting"><?php esc_html_e( 'Your comment is awaiting moderation and will appear once approved.', 'neon' ); ?></p>
			<?php endif; ?>

			<div class="neon-comment-content">
				<?php comment_text(); ?>
			</div>
		</article>
	<?php
}
