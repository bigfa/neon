<?php
/**
 * Post card for a category archive.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_label      = neon_get_post_label();
$neon_thumb_html = neon_get_list_thumbnail_html( 'neon-cat-plate' );
$neon_excerpt    = '';
$neon_is_status  = has_post_format( 'status' );

if ( (bool) neon_get_option( 'show_excerpts' ) && ( ! $neon_is_status || '' !== trim( get_the_title() ) ) ) {
	$neon_excerpt = wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 28 );
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'category-post-card' ); ?>>
	<?php if ( '' !== $neon_thumb_html ) : ?>
		<a class="category-post-card-cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $neon_thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_list_thumbnail_html(). ?>
		</a>
	<?php endif; ?>

	<div class="category-post-card-body">
		<h2 class="category-post-card-title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( $neon_label ); ?></a></h2>
		<?php if ( '' !== $neon_excerpt ) : ?>
			<p class="category-post-card-excerpt"><?php echo esc_html( $neon_excerpt ); ?></p>
		<?php endif; ?>
		<div class="category-post-card-meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) ); ?></time>
			<span class="neon-meta-sep" aria-hidden="true">·</span>
			<?php the_author_posts_link(); ?>
			<?php if ( $neon_is_status || ! post_password_required() ) : ?>
				<span class="neon-meta-sep" aria-hidden="true">·</span>
				<span><?php echo $neon_is_status ? esc_html_x( 'Status', 'post format label', 'neon' ) : esc_html( neon_reading_summary() ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</article>
