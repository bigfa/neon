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
		$last_space = strrpos( $cut, ' ' );
		if ( false !== $last_space ) {
			$before_word = substr( $cut, 0, $last_space );
			if ( mb_strlen( $before_word, 'UTF-8' ) >= (int) floor( mb_strlen( $cut, 'UTF-8' ) * 0.6 ) ) {
				$cut = $before_word;
			}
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

	$processor = new WP_HTML_Tag_Processor( $clean );
	while ( $processor->next_tag( 'IMG' ) ) {
		$class = $processor->get_attribute( 'class' );
		$class = is_string( $class ) ? $class : '';
		if ( 1 === preg_match( '/\b(wp-smiley|emoji)\b/i', $class ) ) {
			continue;
		}

		$src = '';
		foreach ( array( 'src', 'data-src', 'data-original' ) as $attr_name ) {
			$value     = $processor->get_attribute( $attr_name );
			$candidate = is_string( $value ) ? trim( $value ) : '';
			if ( '' !== $candidate && ! str_starts_with( strtolower( $candidate ), 'data:' ) ) {
				$src = $candidate;
				break;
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
		if ( preg_match( '/\bwp-image-(\d+)\b/i', $class, $idm ) ) {
			$attachment_id = (int) $idm[1];
		}

		return array(
			'attachment_id' => $attachment_id,
			'url'           => $src,
		);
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
 * Return target 1x display dimensions for Neon list thumbnail slots.
 *
 * @return array{width: int, height: int, crop: bool, wp_size: string}
 */
function neon_get_cdn_thumb_spec( string $size ): array {
	if ( 'neon-lead-plate' === $size ) {
		return array(
			'width'   => 480,
			'height'  => 330,
			'crop'    => true,
			'wp_size' => 'neon-lead-plate',
		);
	}

	if ( 'neon-cat-plate' === $size ) {
		return array(
			'width'   => 640,
			'height'  => 400,
			'crop'    => true,
			'wp_size' => 'medium_large',
		);
	}

	if ( 'neon-related-thumb' === $size ) {
		return array(
			'width'   => 180,
			'height'  => 135,
			'crop'    => true,
			'wp_size' => 'neon-entry-thumb',
		);
	}

	return array(
		'width'   => 360,
		'height'  => 270,
		'crop'    => true,
		'wp_size' => 'neon-entry-thumb',
	);
}

/**
 * Rewrite an image URL with the configured CDN image-processing rule (Upyun, Qiniu,
 * Aliyun OSS, Tencent COS or custom template) when its host matches the allowlist.
 * Preserves protocol-relative URLs, query parameters, fragments, animated GIFs, SVGs
 * and already-processed or signed private-bucket URLs.
 */
function neon_build_cdn_image_url( string $url, int $width, int $height = 0, bool $crop = true ): string {
	$url      = trim( $url );
	$provider = (string) neon_get_option( 'thumb_cdn_provider' );
	if ( '' === $url || $width <= 0 || 'none' === $provider ) {
		return $url;
	}

	if ( 1 !== preg_match( '#^(https?://|//)#i', $url ) ) {
		return $url;
	}

	$raw_hosts = trim( (string) neon_get_option( 'thumb_cdn_hosts' ) );
	if ( '' === $raw_hosts ) {
		return $url;
	}

	$frag_pos  = strpos( $url, '#' );
	$frag_part = false !== $frag_pos ? substr( $url, $frag_pos ) : '';
	$no_frag   = false !== $frag_pos ? substr( $url, 0, $frag_pos ) : $url;

	$query_pos  = strpos( $no_frag, '?' );
	$query_part = false !== $query_pos ? substr( $no_frag, $query_pos ) : '';
	$base_part  = false !== $query_pos ? substr( $no_frag, 0, $query_pos ) : $no_frag;

	$probe  = str_starts_with( $base_part, '//' ) ? 'https:' . $base_part : $base_part;
	$host   = strtolower( (string) wp_parse_url( $probe, PHP_URL_HOST ) );
	$path   = (string) wp_parse_url( $probe, PHP_URL_PATH );
	if ( '' === $host || '' === $path || '/' === $path ) {
		return $url;
	}

	$allowed_hosts = preg_split( '/[\s,;]+/', strtolower( $raw_hosts ) );
	$matched       = false;
	if ( is_array( $allowed_hosts ) ) {
		foreach ( $allowed_hosts as $pattern ) {
			$pattern = trim( $pattern );
			if ( '' === $pattern ) {
				continue;
			}
			if ( str_starts_with( $pattern, '*.' ) ) {
				$suffix = substr( $pattern, 1 ); // Includes leading dot.
				if ( strlen( $host ) > strlen( $suffix ) && str_ends_with( $host, $suffix ) ) {
					$matched = true;
					break;
				}
			} elseif ( $host === $pattern ) {
				$matched = true;
				break;
			}
		}
	}

	if ( ! $matched ) {
		return $url;
	}

	// Avoid mangling vector icons or animated GIFs.
	$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( in_array( $ext, array( 'svg', 'ico', 'gif' ), true ) ) {
		return $url;
	}

	// Never mutate signed private-bucket URLs (would break HMAC signatures with 403).
	if ( '' !== $query_part ) {
		$is_signed = 1 === preg_match( '/[?&](?:q-sign-algorithm|OSSAccessKeyId|Signature|X-Oss-Signature|X-Amz-Signature)=/i', $query_part )
			|| ( 1 === preg_match( '/[?&]e=\d+/i', $query_part ) && 1 === preg_match( '/[?&]token=/i', $query_part ) );
		if ( $is_signed ) {
			return $url;
		}
	}

	$quality = max( 40, min( 100, (int) neon_get_option( 'thumb_cdn_quality' ) ) );
	$webp    = (bool) neon_get_option( 'thumb_cdn_webp' );
	$built   = $url;

	switch ( $provider ) {
		case 'upyun':
			$sep = (string) neon_get_option( 'thumb_cdn_upyun_sep' );
			if ( ! in_array( $sep, array( '!', '-', '_' ), true ) ) {
				$sep = '!';
			}
			$already_upyun = '!' === $sep ? str_contains( $path, '!' ) : str_contains( $path, $sep . '/' );
			if ( ! $already_upyun ) {
				$ops   = ( $crop && $height > 0 ) ? "/both/{$width}x{$height}" : "/fw/{$width}";
				$ops  .= "/quality/{$quality}/strip/true";
				if ( $webp ) {
					$ops .= '/format/webp';
				}
				$built = $base_part . $sep . $ops . $query_part . $frag_part;
			}
			break;

		case 'qiniu':
			if ( 1 !== preg_match( '/[?&|](?:imageView2|imageMogr2)\b/i', $query_part ) ) {
				$ops   = ( $crop && $height > 0 ) ? "imageView2/1/w/{$width}/h/{$height}" : "imageView2/2/w/{$width}";
				if ( $webp ) {
					$ops .= '/format/webp';
				}
				$ops  .= "/q/{$quality}/ignore-error/1";
				$join  = '' === $query_part ? '?' : '&';
				$built = $base_part . $query_part . $join . $ops . $frag_part;
			}
			break;

		case 'oss':
			if ( 1 !== preg_match( '/[?&]x-oss-process=/i', $query_part ) ) {
				$resize = ( $crop && $height > 0 )
					? "m_fill,w_{$width},h_{$height},limit_1"
					: "m_lfit,w_{$width},limit_1";
				$ops    = "x-oss-process=image/auto-orient,1/resize,{$resize}/quality,q_{$quality}";
				if ( $webp ) {
					$ops .= '/format,webp';
				}
				$join   = '' === $query_part ? '?' : '&';
				$built  = $base_part . $query_part . $join . $ops . $frag_part;
			}
			break;

		case 'cos':
			if ( 1 !== preg_match( '/[?&|](?:imageView2|imageMogr2)\b/i', $query_part ) ) {
				$ops   = ( $crop && $height > 0 ) ? "imageView2/1/w/{$width}/h/{$height}" : "imageView2/2/w/{$width}";
				if ( $webp ) {
					$ops .= '/format/webp';
				}
				$ops  .= "/q/{$quality}";
				$join  = '' === $query_part ? '?' : '&';
				$built = $base_part . $query_part . $join . $ops . $frag_part;
			}
			break;

		case 'custom':
			$template = trim( (string) neon_get_option( 'thumb_cdn_custom_rule' ) );
			if ( '' !== $template && str_contains( $template, '{url}' ) ) {
				$candidate = strtr(
					$template,
					array(
						'{url}' => $no_frag,
						'{w}'   => (string) $width,
						'{h}'   => (string) max( 0, $height ),
						'{q}'   => (string) $quality,
					)
				) . $frag_part;
				if ( 1 === preg_match( '#^(https?://|//)#i', $candidate ) ) {
					$built = $candidate;
				}
			}
			break;
	}

	/**
	 * Filter the CDN-transformed thumbnail image URL.
	 *
	 * @param string $built    Rewritten URL (or original when skipped).
	 * @param string $url      Original image URL.
	 * @param int    $width    Target width in pixels.
	 * @param int    $height   Target height in pixels (0 for width-only).
	 * @param bool   $crop     Whether exact box fill/crop was requested.
	 * @param string $provider Active CDN provider slug.
	 */
	return (string) apply_filters( 'neon_cdn_image_url', $built, $url, $width, $height, $crop, $provider );
}

/**
 * Return escaped decorative <img> HTML for list views (featured image, with optional
 * fallback to the first image in post content controlled by Customizer, plus CDN resizing).
 */
function neon_get_list_thumbnail_html( string $size = 'neon-entry-thumb', string $loading = 'lazy', ?int $post_id = null ): string {
	if ( ! (bool) neon_get_option( 'show_thumbs' ) ) {
		return '';
	}

	$post_obj = get_post( $post_id );
	if ( ! $post_obj instanceof WP_Post || post_password_required( $post_obj ) ) {
		return '';
	}

	$spec      = neon_get_cdn_thumb_spec( $size );
	$img_attrs = array(
		'loading'  => $loading,
		'decoding' => 'async',
		'alt'      => '',
	);
	if ( 'eager' === $loading ) {
		$img_attrs['fetchpriority'] = 'high';
	}

	$render_cdn_img = static function ( string $raw_url ) use ( $spec, $loading ): string {
		$src_1x = neon_build_cdn_image_url( $raw_url, $spec['width'], $spec['height'], $spec['crop'] );
		if ( $src_1x === $raw_url ) {
			return '';
		}
		$safe_1x = esc_url( $src_1x );
		if ( '' === $safe_1x ) {
			return '';
		}
		$src_2x      = neon_build_cdn_image_url( $raw_url, $spec['width'] * 2, $spec['height'] * 2, $spec['crop'] );
		$safe_2x     = $src_2x !== $src_1x ? esc_url( $src_2x ) : '';
		$srcset_attr = '' !== $safe_2x ? sprintf( ' srcset="%s 1x, %s 2x"', $safe_1x, $safe_2x ) : '';
		$prio_attr   = 'eager' === $loading ? ' fetchpriority="high"' : '';

		return sprintf(
			'<img src="%s"%s width="%d" height="%d" alt="" loading="%s"%s decoding="async">',
			$safe_1x,
			$srcset_attr,
			$spec['width'],
			$spec['height'],
			esc_attr( $loading ),
			$prio_attr
		);
	};

	if ( has_post_thumbnail( $post_obj ) ) {
		$thumb_url = (string) get_the_post_thumbnail_url( $post_obj, 'full' );
		if ( '' !== $thumb_url ) {
			$cdn_html = $render_cdn_img( $thumb_url );
			if ( '' !== $cdn_html ) {
				return $cdn_html;
			}
		}
		return get_the_post_thumbnail( $post_obj, $spec['wp_size'], $img_attrs );
	}

	if ( ! (bool) neon_get_option( 'fallback_first_image' ) ) {
		return '';
	}

	$first = neon_get_first_content_image( $post_obj->post_content );
	if ( $first['attachment_id'] > 0 && wp_attachment_is_image( $first['attachment_id'] ) ) {
		$att_url = (string) wp_get_attachment_image_url( $first['attachment_id'], 'full' );
		if ( '' !== $att_url ) {
			$cdn_html = $render_cdn_img( $att_url );
			if ( '' !== $cdn_html ) {
				return $cdn_html;
			}
		}
		$html = wp_get_attachment_image( $first['attachment_id'], $spec['wp_size'], false, $img_attrs );
		if ( '' !== $html ) {
			return $html;
		}
	}

	if ( '' !== $first['url'] ) {
		$cdn_html = $render_cdn_img( $first['url'] );
		if ( '' !== $cdn_html ) {
			return $cdn_html;
		}
		$safe_url = esc_url( $first['url'] );
		if ( '' !== $safe_url ) {
			$priority_attr = 'eager' === $loading ? ' fetchpriority="high"' : '';
			return sprintf(
				'<img src="%s" alt="" loading="%s"%s decoding="async">',
				$safe_url,
				esc_attr( $loading ),
				$priority_attr
			);
		}
	}

	return '';
}

/**
 * Fetch related standard essays for a single post:
 * 1) Posts sharing tags, ranked by shared-tag count (+ shared category tiebreaker), then newest.
 * 2) Backfilled from shared categories if fewer than $limit matched by tag.
 * Excludes the current post and brief status-format notes. Returns [] when no match exists.
 *
 * @return WP_Post[]
 */
function neon_get_related_posts( int $post_id, int $limit = 4 ): array {
	if ( $post_id <= 0 || $limit <= 0 ) {
		return array();
	}

	$tags       = get_the_terms( $post_id, 'post_tag' );
	$categories = get_the_terms( $post_id, 'category' );
	$tags       = is_array( $tags ) ? $tags : array();
	$categories = is_array( $categories ) ? $categories : array();

	$tag_ids = wp_list_pluck( $tags, 'term_id' );
	$cat_ids = wp_list_pluck( $categories, 'term_id' );

	if ( empty( $tag_ids ) && empty( $cat_ids ) ) {
		return array();
	}

	$exclude_status = array(
		array(
			'taxonomy' => 'post_format',
			'field'    => 'slug',
			'terms'    => array( 'post-format-status' ),
			'operator' => 'NOT IN',
		),
	);
	$prime_meta     = (bool) neon_get_option( 'show_thumbs' );
	$results        = array();
	$picked_ids     = array( $post_id );

	if ( ! empty( $tag_ids ) ) {
		global $wpdb;

		// Score all matches before applying the query limit. The relationship table is indexed by post and taxonomy term.
		$tag_taxonomy_ids = implode( ', ', array_map( 'intval', wp_list_pluck( $tags, 'term_taxonomy_id' ) ) );
		$ranking          = array(
			"(SELECT COUNT(*) FROM {$wpdb->term_relationships} AS neon_shared_tags
			WHERE neon_shared_tags.object_id = {$wpdb->posts}.ID
			AND neon_shared_tags.term_taxonomy_id IN ({$tag_taxonomy_ids})) DESC",
		);
		if ( ! empty( $cat_ids ) ) {
			$cat_taxonomy_ids = implode( ', ', array_map( 'intval', wp_list_pluck( $categories, 'term_taxonomy_id' ) ) );
			$ranking[]       = "(EXISTS (SELECT 1 FROM {$wpdb->term_relationships} AS neon_shared_categories
				WHERE neon_shared_categories.object_id = {$wpdb->posts}.ID
				AND neon_shared_categories.term_taxonomy_id IN ({$cat_taxonomy_ids}))) DESC";
		}
		$ranking[] = "{$wpdb->posts}.post_date_gmt DESC";
		$ranking[] = "{$wpdb->posts}.ID DESC";

		$tag_query = new WP_Query();
		$order_by  = static function ( string $orderby, WP_Query $query ) use ( $tag_query, $ranking ): string {
			return $query === $tag_query ? implode( ', ', $ranking ) : $orderby;
		};

		add_filter( 'posts_orderby', $order_by, 10, 2 );
		try {
			$tag_query->query(
				array(
					'post_type'              => 'post',
					'post_status'            => 'publish',
					'posts_per_page'         => $limit,
					'post__not_in'           => $picked_ids,
					'tag__in'                => $tag_ids,
					'tax_query'              => $exclude_status,
					'ignore_sticky_posts'    => true,
					'no_found_rows'          => true,
					'update_post_meta_cache' => $prime_meta,
					'update_post_term_cache' => true,
				)
			);
		} finally {
			remove_filter( 'posts_orderby', $order_by, 10 );
		}

		foreach ( $tag_query->posts as $candidate ) {
			if ( $candidate instanceof WP_Post ) {
				$results[]    = $candidate;
				$picked_ids[] = $candidate->ID;
			}
		}
	}

	$remaining = $limit - count( $results );
	if ( $remaining > 0 && ! empty( $cat_ids ) ) {
		$cat_query = new WP_Query(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => $remaining,
				'post__not_in'           => $picked_ids,
				'category__in'           => $cat_ids,
				'tax_query'              => $exclude_status,
				'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => $prime_meta,
				'update_post_term_cache' => true,
			)
		);

		foreach ( $cat_query->posts as $cand ) {
			if ( $cand instanceof WP_Post ) {
				$results[] = $cand;
			}
		}
	}

	return $results;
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
 * Get the published post count and earliest publication year for masthead metadata.
 *
 * @return array{posts: int, first_year: int}
 */
function neon_get_publication_overview(): array {
	$query = new WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'orderby'                => 'date',
			'order'                  => 'ASC',
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$first_post = $query->posts[0] ?? null;
	return array(
		'posts'      => (int) $query->found_posts,
		'first_year' => $first_post instanceof WP_Post ? (int) mysql2date( 'Y', $first_post->post_date ) : (int) current_time( 'Y' ),
	);
}

/**
 * Summarize the posts already loaded by the archives template, newest first.
 *
 * @param WP_Post[] $posts Published archive posts.
 * @return array{posts: int, words: int, first_year: int, last_year: int}
 */
function neon_get_archive_stats( array $posts ): array {
	$cached = get_transient( 'neon_archive_stats' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$total_words = 0;
	foreach ( $posts as $post_item ) {
		$total_words += neon_word_count( $post_item->ID );
	}

	$current_year = (int) current_time( 'Y' );
	$first_post   = $posts[ count( $posts ) - 1 ] ?? null;
	$last_post    = $posts[0] ?? null;

	$stats = array(
		'posts'      => count( $posts ),
		'words'      => $total_words,
		'first_year' => $first_post instanceof WP_Post ? (int) mysql2date( 'Y', $first_post->post_date ) : $current_year,
		'last_year'  => $last_post instanceof WP_Post ? (int) mysql2date( 'Y', $last_post->post_date ) : $current_year,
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
 * Return a crisp, platform-independent inline SVG icon.
 *
 * Semantic directional names mirror automatically when is_rtl() is active so
 * arrows never fall back to inconsistent OS / emoji glyphs.
 *
 * @param string $name  Icon key: arrow-forward, arrow-back, arrow-up, arrow-down, arrow-external, reply.
 * @param string $class Optional extra CSS class(es).
 */
function neon_get_icon( string $name, string $class = '' ): string {
	$rtl = is_rtl();

	$map = array(
		'arrow-forward'  => $rtl ? 'arrow-left' : 'arrow-right',
		'arrow-back'     => $rtl ? 'arrow-right' : 'arrow-left',
		'arrow-external' => $rtl ? 'arrow-up-left' : 'arrow-up-right',
		'reply'          => $rtl ? 'corner-down-left' : 'corner-down-right',
	);

	$resolved = $map[ $name ] ?? $name;

	$paths = array(
		'arrow-right'       => '<path d="M2.5 8h11M9 3.5L13.5 8 9 12.5"/>',
		'arrow-left'        => '<path d="M13.5 8h-11M7 3.5L2.5 8 7 12.5"/>',
		'arrow-up'          => '<path d="M8 13.5v-11M3.5 7L8 2.5 12.5 7"/>',
		'arrow-down'        => '<path d="M8 2.5v11M3.5 9L8 13.5 12.5 9"/>',
		'arrow-up-right'    => '<path d="M4.25 11.75L11.75 4.25M5.75 4.25h6v6"/>',
		'arrow-up-left'     => '<path d="M11.75 11.75L4.25 4.25M10.25 4.25h-6v6"/>',
		'corner-down-right' => '<path d="M3.5 3.5v5.25a1.25 1.25 0 0 0 1.25 1.25H12.5M9.25 6.75L12.5 10l-3.25 3.25"/>',
		'corner-down-left'  => '<path d="M12.5 3.5v5.25a1.25 1.25 0 0 1-1.25 1.25H3.5M6.75 6.75L3.5 10l3.25 3.25"/>',
	);

	if ( ! isset( $paths[ $resolved ] ) ) {
		return '';
	}

	$classes = trim( 'neon-icon neon-icon--' . sanitize_html_class( $name ) . ' ' . $class );

	return sprintf(
		'<svg class="%s" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
		esc_attr( $classes ),
		$paths[ $resolved ]
	);
}

/**
 * Allowed HTML map for pagination links containing inline SVG icons.
 *
 * @return array<string, array<string, bool>>
 */
function neon_pagination_allowed_html(): array {
	$allowed        = wp_kses_allowed_html( 'post' );
	$allowed['svg'] = array(
		'class'           => true,
		'viewbox'         => true,
		'width'           => true,
		'height'          => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'aria-hidden'     => true,
		'focusable'       => true,
	);
	$allowed['path'] = array(
		'd' => true,
	);
	return $allowed;
}

/**
 * Render clean book-folio pagination for listing templates.
 */
function neon_render_pagination(): void {
	$prev_icon = neon_get_icon( 'arrow-back' );
	$next_icon = neon_get_icon( 'arrow-forward' );

	$links = paginate_links(
		array(
			'type'      => 'array',
			'mid_size'  => 1,
			'end_size'  => 1,
			'prev_text' => sprintf( '<span class="page-arrow" aria-hidden="true">%s</span> %s', $prev_icon, esc_html_x( 'Previous', 'previous page', 'neon' ) ),
			'next_text' => sprintf( '%s <span class="page-arrow" aria-hidden="true">%s</span>', esc_html_x( 'Next', 'next page', 'neon' ), $next_icon ),
		)
	);

	if ( empty( $links ) || ! is_array( $links ) ) {
		return;
	}

	$allowed_html = neon_pagination_allowed_html();

	echo '<nav class="folio-pagination" aria-label="' . esc_attr__( 'Posts pagination', 'neon' ) . '">';
	echo '<ul class="folio-pagination-list">';
	foreach ( $links as $link ) {
		$is_current = str_contains( $link, 'current' );
		printf(
			'<li class="folio-pagination-item%s">%s</li>',
			$is_current ? ' is-current' : '',
			wp_kses( $link, $allowed_html )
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
 * Return supported footer SNS networks with labels, placeholders and minimal 24x24 inline SVG markup.
 *
 * @return array<string, array{label: string, placeholder: string, svg: string}>
 */
function neon_social_networks(): array {
	return array(
		'github'    => array(
			'label'       => __( 'GitHub', 'neon' ),
			'placeholder' => 'https://github.com/username',
			'svg'         => '<path d="M15 21v-3.5a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5a11.4 11.4 0 0 0-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.4 5.4 0 0 0 4 9c0 3.5 3 5.5 6 5.5a4.4 4.4 0 0 0-1 3.5V21"/><path d="M9 18c-4 1.8-4.5-1.8-6.5-2"/>',
		),
		'x'         => array(
			'label'       => __( 'X (Twitter)', 'neon' ),
			'placeholder' => 'https://x.com/username',
			'svg'         => '<path d="M4.2 4.2 15.6 19.8h4.2L8.4 4.2H4.2Z"/><path d="m4.2 19.8 6.5-6.5m2.6-2.6 6.5-6.5"/>',
		),
		'instagram' => array(
			'label'       => __( 'Instagram', 'neon' ),
			'placeholder' => 'https://instagram.com/username',
			'svg'         => '<rect x="3.2" y="3.2" width="17.6" height="17.6" rx="4.2"/><circle cx="12" cy="12" r="3.9"/><circle cx="17.2" cy="6.8" r="0.9" fill="currentColor" stroke="none"/>',
		),
		'threads'   => array(
			'label'       => __( 'Threads', 'neon' ),
			'placeholder' => 'https://www.threads.com/@username',
			'svg'         => '<path d="M19 7.5c-1.333-3-3.667-4.5-7-4.5-5 0-8 2.5-8 9s3.5 9 8 9 7-3 7-5-1-5-7-5c-2.5 0-3 1.25-3 2.5 0 1.5 1 2.5 2.5 2.5 2.5 0 3.5-1.5 3.5-5s-2-4-3-4c-1 0-1.833.333-2.5 1"/>',
		),
		'telegram'  => array(
			'label'       => __( 'Telegram', 'neon' ),
			'placeholder' => 'https://t.me/username',
			'svg'         => '<path d="M20.8 4.2 3.1 11c-.7.3-.7 1.3 0 1.6l4.4 1.5 1.7 5.2c.2.6 1 .8 1.5.3l2.5-2.6 4.4 3.2c.6.4 1.5.1 1.7-.7l2.4-14.2c.1-.7-.5-1.3-.9-1.1Z"/><path d="m7.5 14.1 9.5-6.3"/>',
		),
		'mastodon'  => array(
			'label'       => __( 'Mastodon', 'neon' ),
			'placeholder' => 'https://mastodon.social/@username',
			'svg'         => '<path d="M4.2 8.8c0-3.3 2.5-5 7.8-5s7.8 1.7 7.8 5v4.6c0 2.9-2.4 4.1-6.2 4.1h-2.5c-2.1 0-3.1.8-3.1 1.7 0 1 1 1.4 3.2 1.4 1.7 0 3.1-.3 4.2-.7"/><path d="M8.1 13.6V9.9c0-1 .7-1.6 1.5-1.6.9 0 1.4.6 1.4 1.6v2.6m2 0V9.9c0-1 .5-1.6 1.4-1.6.8 0 1.5.6 1.5 1.6v3.7"/>',
		),
		'bluesky'   => array(
			'label'       => __( 'Bluesky', 'neon' ),
			'placeholder' => 'https://bsky.app/profile/handle',
			'svg'         => '<path d="M12 11.4c-1.8-3.6-5.4-6.7-7.4-6.4-1.6.2-1.3 3.5-.6 5.8.6 2 2.3 2.7 4.1 2.6-2.5.4-3.6 1.9-2.1 3.9 1.3 1.9 4.2 1.4 6-2.1 1.8 3.5 4.7 4 6 2.1 1.5-2 .4-3.5-2.1-3.9 1.8.1 3.5-.6 4.1-2.6.7-2.3 1-5.6-.6-5.8-2-.3-5.6 2.8-7.4 6.4Z"/>',
		),
		'weibo'     => array(
			'label'       => __( 'Weibo', 'neon' ),
			'placeholder' => 'https://weibo.com/u/id',
			'svg'         => '<path d="M10.1 19.6c-4.2 0-7.4-2-7.4-4.7 0-1.7 1.2-3.6 3.2-5 2.1-1.6 4.2-2 4.8-1 .3.5.1 1.1-.2 1.6 1.4-.6 3.3-.7 4.2.1.6.5.5 1.2.2 1.9 1.5.6 2.7 1.6 2.7 2.9 0 2.3-3.3 4.2-7.5 4.2Z"/><ellipse cx="9.6" cy="15.5" rx="2.6" ry="1.8"/><circle cx="9.2" cy="15.4" r="0.7" fill="currentColor" stroke="none"/><path d="M15.4 7.5a3.9 3.9 0 0 1 3.1 3.1"/><path d="M15.6 4.3a7.1 7.1 0 0 1 5.8 5.8"/>',
		),
		'douban'    => array(
			'label'       => __( 'Douban', 'neon' ),
			'placeholder' => 'https://www.douban.com/people/id/',
			'svg'         => '<line x1="4.2" y1="5.2" x2="19.8" y2="5.2"/><rect x="6" y="8.8" width="12" height="5.5"/><line x1="8.6" y1="14.3" x2="7.4" y2="19.2"/><line x1="15.4" y1="14.3" x2="16.6" y2="19.2"/><line x1="3.6" y1="19.2" x2="20.4" y2="19.2"/>',
		),
		'bilibili'  => array(
			'label'       => __( 'Bilibili', 'neon' ),
			'placeholder' => 'https://space.bilibili.com/id',
			'svg'         => '<line x1="7.6" y1="3.9" x2="10.2" y2="6.8"/><line x1="16.4" y1="3.9" x2="13.8" y2="6.8"/><rect x="3.2" y="6.8" width="17.6" height="12.6" rx="2.6"/><line x1="8.6" y1="12" x2="8.6" y2="14.2"/><line x1="15.4" y1="12" x2="15.4" y2="14.2"/>',
		),
		'email'     => array(
			'label'       => __( 'Email', 'neon' ),
			'placeholder' => 'you@example.com',
			'svg'         => '<rect x="3.2" y="5.6" width="17.6" height="12.8"/><path d="M3.6 6.4 12 12.9l8.4-6.5"/>',
		),
	);
}

/**
 * Build escaped footer SNS icon bar HTML (configured networks plus optional RSS icon).
 */
function neon_get_footer_sns_html(): string {
	$items = array();

	foreach ( neon_social_networks() as $slug => $network ) {
		$value = trim( (string) neon_get_option( 'sns_' . $slug ) );
		if ( '' === $value ) {
			continue;
		}

		if ( 'email' === $slug ) {
			$email = sanitize_email( (string) preg_replace( '/^mailto:/i', '', $value ) );
			if ( '' === $email ) {
				continue;
			}
			$href  = esc_url( 'mailto:' . antispambot( $email ), array( 'mailto' ) );
			$attrs = '';
		} else {
			$href = esc_url( $value );
			if ( '' === $href ) {
				continue;
			}
			$attrs = ' target="_blank" rel="me noopener noreferrer"';
		}

		$items[] = sprintf(
			'<li><a class="footer-sns-link" href="%s"%s aria-label="%s" title="%s"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg></a></li>',
			$href,
			$attrs,
			esc_attr( $network['label'] ),
			esc_attr( $network['label'] ),
			$network['svg']
		);
	}

	if ( (bool) neon_get_option( 'show_rss_link' ) ) {
		$rss_label = __( 'RSS Feed', 'neon' );
		$rss_svg   = '<circle cx="5.6" cy="18.4" r="1.3" fill="currentColor" stroke="none"/><path d="M4.6 11.6a7.8 7.8 0 0 1 7.8 7.8"/><path d="M4.6 5a14.4 14.4 0 0 1 14.4 14.4"/>';
		$items[]   = sprintf(
			'<li><a class="footer-sns-link" href="%s" type="application/rss+xml" aria-label="%s" title="%s"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg></a></li>',
			esc_url( get_bloginfo( 'rss2_url' ) ),
			esc_attr( $rss_label ),
			esc_attr( $rss_label ),
			$rss_svg
		);
	}

	if ( empty( $items ) ) {
		return '';
	}

	return sprintf(
		'<nav class="footer-sns" aria-label="%s"><ul class="footer-sns-list">%s</ul></nav>',
		esc_attr__( 'Social links', 'neon' ),
		implode( '', $items )
	);
}

/**
 * Output editorial comment item with sharp matted avatar and reply context.
 *
 * @param WP_Comment           $comment Comment object.
 * @param array<string, mixed> $args    List arguments.
 * @param int                  $depth   Nesting depth.
 */
function neon_comment_callback( WP_Comment $comment, array $args, int $depth ): void {
	$comment_classes = get_comment_class( $args['has_children'] ? 'parent' : '', $comment );
	$comment_type    = get_comment_type( $comment );

	if ( in_array( $comment_type, array( 'pingback', 'trackback' ), true ) ) {
		?>
		<li id="comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="neon-comment-item neon-comment-item--ping <?php echo esc_attr( implode( ' ', $comment_classes ) ); ?>">
			<div class="neon-pingback">
				<span class="neon-pingback-label"><?php esc_html_e( 'Pingback', 'neon' ); ?></span>
				<span class="neon-pingback-link"><?php comment_author_link( $comment ); ?></span>
				<?php edit_comment_link( __( 'Edit', 'neon' ), '<span class="neon-pingback-edit">', '</span>', $comment ); ?>
			</div>
		<?php
		return;
	}

	$post           = get_post( (int) $comment->comment_post_ID );
	$is_post_author = ( $post instanceof WP_Post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author );
	$author_url     = get_comment_author_url( $comment );
	$author_name    = get_comment_author( $comment );
	$avatar_size    = (int) ( $args['avatar_size'] ?? 40 );
	$avatar_html    = ( $avatar_size > 0 && (bool) get_option( 'show_avatars' ) )
		? get_avatar(
			$comment,
			$avatar_size * 2,
			'',
			'',
			array(
				'class'    => 'neon-avatar-img',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		)
		: '';
	$has_avatar     = is_string( $avatar_html ) && '' !== trim( $avatar_html );

	$parent_id     = (int) $comment->comment_parent;
	$parent_author = '';
	if ( $depth > 1 && $parent_id > 0 ) {
		$parent_comment = get_comment( $parent_id );
		if ( $parent_comment instanceof WP_Comment ) {
			$parent_author = get_comment_author( $parent_comment );
		}
	}

	$body_classes = array( 'neon-comment-body' );
	if ( $has_avatar ) {
		$body_classes[] = 'has-avatar';
	}
	if ( $is_post_author ) {
		$body_classes[] = 'is-post-author';
	}

	$reply_html = get_comment_reply_link(
		array_merge(
			$args,
			array(
				'add_below'  => 'div-comment',
				'depth'      => $depth,
				'max_depth'  => $args['max_depth'],
				'reply_text' => __( 'Reply', 'neon' ),
			)
		),
		$comment,
		$post
	);
	?>
	<li id="comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="neon-comment-item <?php echo esc_attr( implode( ' ', $comment_classes ) ); ?>">
		<article id="div-comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="<?php echo esc_attr( implode( ' ', $body_classes ) ); ?>">
			<?php if ( $has_avatar ) : ?>
				<div class="neon-comment-avatar">
					<?php if ( '' !== $author_url ) : ?>
						<a href="<?php echo esc_url( $author_url ); ?>" rel="external nofollow ugc" tabindex="-1" aria-hidden="true">
							<?php echo $avatar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core get_avatar() HTML. ?>
						</a>
					<?php else : ?>
						<?php echo $avatar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core get_avatar() HTML. ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="neon-comment-main">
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
						<?php if ( '' !== $parent_author ) : ?>
							<a
								class="neon-comment-parent"
								href="#comment-<?php echo esc_attr( (string) $parent_id ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: parent comment author name */ __( 'In reply to %s', 'neon' ), $parent_author ) ); ?>"
							>
								<?php echo neon_get_icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?><?php echo esc_html( $parent_author ); ?>
							</a>
						<?php endif; ?>
					</div>

					<a class="neon-comment-date" href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>">
						<time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
							<?php echo esc_html( get_comment_date( _x( 'Y.m.d H:i', 'comment date and time format', 'neon' ), $comment ) ); ?>
						</time>
					</a>
				</header>

				<?php if ( '0' === $comment->comment_approved ) : ?>
					<p class="neon-comment-awaiting"><?php esc_html_e( 'Your comment is awaiting moderation and will appear once approved.', 'neon' ); ?></p>
				<?php endif; ?>

				<div class="neon-comment-content">
					<?php comment_text(); ?>
				</div>

				<?php if ( ( is_string( $reply_html ) && '' !== $reply_html ) || current_user_can( 'edit_comment', (int) $comment->comment_ID ) ) : ?>
					<footer class="neon-comment-actions">
						<?php if ( is_string( $reply_html ) && '' !== $reply_html ) : ?>
							<span class="neon-comment-reply"><?php echo $reply_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core get_comment_reply_link() output. ?></span>
						<?php endif; ?>
						<?php
						edit_comment_link(
							__( 'Edit', 'neon' ),
							'<span class="neon-comment-edit">',
							'</span>',
							$comment
						);
						?>
					</footer>
				<?php endif; ?>
			</div>
		</article>
	<?php
}
