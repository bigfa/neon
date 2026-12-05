<?php
/**
 * Quiet numbered reading list of related essays shown below single posts.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_source_id = (int) get_the_ID();
if ( $neon_source_id <= 0 || ! (bool) neon_get_option( 'show_related_posts' ) || post_password_required() ) {
	return;
}

$neon_related = neon_get_related_posts( $neon_source_id, 4 );
if ( empty( $neon_related ) ) {
	return;
}

$neon_primary_label   = __( 'Further Reading', 'neon' );
$neon_secondary_label = _x( 'FURTHER READING', 'subtle uppercase decorative label on related posts header', 'neon' );
$neon_date_format     = _x( 'Y.m.d', 'post date format', 'neon' );

global $post;
$neon_original_post = $post;
?>
<section class="related-essays" aria-label="<?php echo esc_attr( $neon_primary_label ); ?>">
	<header class="related-header">
		<h2 class="related-title">
			<span class="neon-eyebrow-mark" aria-hidden="true"></span>
			<span><?php echo esc_html( $neon_primary_label ); ?></span>
		</h2>
		<?php if ( 0 !== strcasecmp( $neon_primary_label, $neon_secondary_label ) ) : ?>
			<span class="related-label-en" aria-hidden="true"><?php echo esc_html( $neon_secondary_label ); ?></span>
		<?php endif; ?>
	</header>

	<ol class="related-list">
		<?php
		$neon_seq = 0;
		foreach ( $neon_related as $post ) :
			setup_postdata( $post );
			++$neon_seq;
			$neon_rel_cat   = neon_get_primary_category();
			$neon_rel_min   = neon_reading_time();
			$neon_rel_thumb = neon_get_list_thumbnail_html( 'neon-related-thumb', 'lazy' );
			$neon_has_thumb = '' !== $neon_rel_thumb;
			?>
			<li class="related-item">
				<a class="related-link<?php echo $neon_has_thumb ? ' has-thumb' : ''; ?>" href="<?php the_permalink(); ?>">
					<span class="related-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $neon_seq ) ); ?></span>
					<span class="related-body">
						<span class="related-item-title"><?php echo esc_html( neon_get_post_label() ); ?></span>
						<span class="related-meta">
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
								<?php echo esc_html( get_the_date( $neon_date_format ) ); ?>
							</time>
							<?php if ( $neon_rel_cat instanceof WP_Term ) : ?>
								<span class="neon-meta-sep" aria-hidden="true">·</span>
								<span><?php echo esc_html( $neon_rel_cat->name ); ?></span>
							<?php endif; ?>
							<span class="neon-meta-sep" aria-hidden="true">·</span>
							<span>
								<?php
								printf(
									/* translators: %d: estimated reading minutes */
									esc_html( _n( '%d min read', '%d min read', $neon_rel_min, 'neon' ) ),
									$neon_rel_min
								);
								?>
							</span>
						</span>
					</span>
					<?php if ( $neon_has_thumb ) : ?>
						<span class="related-thumb" aria-hidden="true">
							<?php echo $neon_rel_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_list_thumbnail_html(). ?>
						</span>
					<?php endif; ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
<?php
$post = $neon_original_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring outer single post loop.
if ( $post instanceof WP_Post ) {
	setup_postdata( $post );
}
