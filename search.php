<?php
/**
 * Minimal editorial search results template.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wp_query;
$neon_query_raw = trim( get_search_query( false ) );
$neon_total     = (int) $wp_query->found_posts;

/**
 * Safely highlight search terms inside already-plain text.
 */
$neon_highlight = static function ( string $plain, string $term ): string {
	$escaped = esc_html( $plain );
	if ( '' === $term ) {
		return $escaped;
	}

	$tokens = preg_split( '/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $tokens ) || empty( $tokens ) ) {
		return $escaped;
	}

	$patterns = array_map(
		static fn( string $token ): string => preg_quote( esc_html( $token ), '/' ),
		array_slice( $tokens, 0, 6 )
	);

	return (string) preg_replace(
		'/(' . implode( '|', $patterns ) . ')/iu',
		'<mark class="search-highlight">$1</mark>',
		$escaped
	);
};
?>

<div class="neon-sheet">
	<header class="section-header<?php echo have_posts() ? ' section-header--flush' : ''; ?>">
		<p class="neon-eyebrow">
			<span class="neon-eyebrow-mark" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Search', 'neon' ); ?></span>
		</p>

		<h1 class="section-title">
			<?php
			if ( '' !== $neon_query_raw ) :
				printf(
					/* translators: %s: search query */
					esc_html__( 'Results for “%s”', 'neon' ),
					esc_html( $neon_query_raw )
				);
			else :
				esc_html_e( 'Site Search', 'neon' );
			endif;
			?>
		</h1>

		<div class="section-header-foot">
			<span>
				<?php
				printf(
					/* translators: %s: formatted count of search matches */
					esc_html( _n( '%s result found', '%s results found', $neon_total, 'neon' ) ),
					esc_html( number_format_i18n( $neon_total ) )
				);
				?>
			</span>
		</div>

		<div class="search-page-form-wrap">
			<?php get_search_form(); ?>
		</div>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="entry-stream">
			<?php
			while ( have_posts() ) :
				the_post();
				$neon_raw_excerpt = html_entity_decode( wp_strip_all_tags( get_the_excerpt() ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

				if ( has_post_format( 'status' ) ) :
					get_template_part(
						'template-parts/content',
						'status',
						array(
							'content_html' => '' !== trim( $neon_raw_excerpt ) ? $neon_highlight( $neon_raw_excerpt, $neon_query_raw ) : '',
						)
					);
				else :
					$neon_raw_title = html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					get_template_part(
						'template-parts/content',
						'entry',
						array(
							'title_html'   => $neon_highlight( $neon_raw_title, $neon_query_raw ),
							'excerpt_html' => '' !== trim( $neon_raw_excerpt ) ? $neon_highlight( $neon_raw_excerpt, $neon_query_raw ) : '',
						)
					);
				endif;
			endwhile;
			?>
		</div>

		<?php neon_render_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
