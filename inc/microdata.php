<?php
/**
 * Query helpers for Schema.org HTML Microdata.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether to emit Microdata on this request. */
function neon_microdata_enabled(): bool {
	return (bool) neon_get_option( 'microdata' ) && ! is_404() && ! is_preview();
}

/** Return the public URL of the current page, including its pagination. */
function neon_get_microdata_page_url(): string {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url( get_queried_object_id() );
	}

	global $wp;
	$url   = get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false );
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	if ( is_string( $query ) && '' !== $query ) {
		// Keep routing arguments for plain permalinks and omit query parameters such as tracking tags.
		wp_parse_str( $query, $args );
		$url = remove_query_arg( array_keys( array_diff_key( $args, $wp->query_vars ) ), $url );
	}

	return $url;
}
