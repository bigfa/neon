<?php
/**
 * Minimal hairline search form partial.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_search_id = wp_unique_id( 'neon-search-' );
$neon_arrow     = neon_get_icon( 'arrow-forward' );
?>
<form role="search" method="get" class="neon-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $neon_search_id ); ?>" class="neon-search-label-prefix">
		<?php echo esc_html_x( 'Find', 'compact search input prefix label', 'neon' ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Search articles', 'neon' ); ?></span>
	</label>
	<input
		type="search"
		id="<?php echo esc_attr( $neon_search_id ); ?>"
		class="neon-search-input"
		placeholder="<?php esc_attr_e( 'Type keywords…', 'neon' ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		name="s"
		autocomplete="off"
	>
	<button type="submit" class="neon-search-submit">
		<?php echo esc_html_x( 'Go', 'compact search submit button', 'neon' ); ?>
		<?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
	</button>
</form>
