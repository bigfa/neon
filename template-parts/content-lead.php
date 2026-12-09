<?php
/**
 * Opening lead essay spread shown for the first post on Homepage Page 1.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_serial      = neon_get_post_serial();
$neon_category    = neon_get_primary_category();
$neon_plate_html   = neon_get_list_thumbnail_html( 'neon-lead-plate', 'eager' );
$neon_has_plate    = '' !== $neon_plate_html;
$neon_show_excerpt = (bool) neon_get_option( 'show_excerpts' );
$neon_lead_label  = is_sticky() ? __( 'Featured · Pinned', 'neon' ) : __( 'Latest', 'neon' );
$neon_arrow       = neon_get_icon( 'arrow-forward' );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'lead-entry' ); ?>>
	<div class="lead-entry-grid<?php echo $neon_has_plate ? ' has-plate' : ''; ?>">
		<div class="lead-entry-body">
			<div class="neon-eyebrow">
				<span class="neon-eyebrow-mark" aria-hidden="true"></span>
				<span><?php echo esc_html( $neon_lead_label ); ?></span>
				<?php if ( '' !== $neon_serial ) : ?>
					<span class="neon-meta-sep" aria-hidden="true">/</span>
					<span><?php echo esc_html( $neon_serial ); ?></span>
				<?php endif; ?>
				<span class="neon-meta-sep" aria-hidden="true">/</span>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) ); ?></time>
				<?php if ( $neon_category instanceof WP_Term ) : ?>
					<span class="neon-meta-sep" aria-hidden="true">/</span>
					<a href="<?php echo esc_url( get_category_link( $neon_category ) ); ?>"><?php echo esc_html( $neon_category->name ); ?></a>
				<?php endif; ?>
			</div>

			<h2 class="lead-entry-title">
				<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
			</h2>

			<?php if ( $neon_show_excerpt ) : ?>
				<div class="lead-entry-excerpt">
					<?php the_excerpt(); ?>
				</div>
			<?php endif; ?>

			<div class="lead-entry-foot">
				<a class="neon-inline-link" href="<?php the_permalink(); ?>">
					<span><?php esc_html_e( 'Read essay', 'neon' ); ?></span>
					<span class="arrow" aria-hidden="true"><?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></span>
				</a>
				<span class="lead-entry-reading"><?php echo esc_html( neon_reading_summary() ); ?></span>
			</div>
		</div>

		<?php if ( $neon_has_plate ) : ?>
			<a class="lead-entry-plate" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php echo $neon_plate_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_list_thumbnail_html(). ?>
			</a>
		<?php endif; ?>
	</div>
</article>
