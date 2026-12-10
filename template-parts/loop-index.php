<?php
/**
 * Shared year-grouped single-line post catalog loop for homepage index mode & archives.
 *
 * Accepts $args['id_prefix'] (string) and $args['show_category'] (bool).
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_id_prefix    = isset( $args['id_prefix'] ) && is_string( $args['id_prefix'] ) ? $args['id_prefix'] : 'year';
$neon_show_cat     = ! isset( $args['show_category'] ) || (bool) $args['show_category'];
$neon_group_pinned = is_home() && ! is_paged();

$neon_pinned  = array();
$neon_grouped = array();
while ( have_posts() ) :
	the_post();
	$neon_item = get_post();
	if ( ! $neon_item instanceof WP_Post ) {
		continue;
	}
	if ( $neon_group_pinned && is_sticky( $neon_item->ID ) ) {
		$neon_pinned[] = $neon_item;
	} else {
		$neon_year                    = get_the_date( 'Y', $neon_item );
		$neon_grouped[ $neon_year ][] = $neon_item;
	}
endwhile;
?>
<div class="index-catalog">
	<?php if ( ! empty( $neon_pinned ) ) : ?>
		<section class="index-year-group index-year-group--pinned" aria-labelledby="<?php echo esc_attr( $neon_id_prefix . '-pinned' ); ?>">
			<h2 id="<?php echo esc_attr( $neon_id_prefix . '-pinned' ); ?>" class="index-year-heading index-year-heading--pinned">
				<span class="index-pinned-label">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Pinned', 'neon' ); ?></span>
				</span>
				<span class="index-year-count">
					<?php
					printf(
						/* translators: %d: pinned post count */
						esc_html( _n( '%d essay', '%d essays', count( $neon_pinned ), 'neon' ) ),
						count( $neon_pinned )
					);
					?>
				</span>
			</h2>
			<ul class="index-list">
				<?php
				global $post;
				foreach ( $neon_pinned as $post ) :
					setup_postdata( $post );
					get_template_part(
						'template-parts/content',
						'index-row',
						array(
							'show_category' => $neon_show_cat,
							'show_year'     => true,
						)
					);
				endforeach;
				wp_reset_postdata();
				?>
			</ul>
		</section>
	<?php endif; ?>

	<?php foreach ( $neon_grouped as $neon_year => $neon_year_posts ) : ?>
		<section class="index-year-group" aria-labelledby="<?php echo esc_attr( $neon_id_prefix . '-' . $neon_year ); ?>">
			<h2 id="<?php echo esc_attr( $neon_id_prefix . '-' . $neon_year ); ?>" class="index-year-heading">
				<span class="index-year-num"><?php echo esc_html( (string) $neon_year ); ?></span>
				<span class="index-year-count">
					<?php
					printf(
						/* translators: %d: post count in this year */
						esc_html( _n( '%d essay', '%d essays', count( $neon_year_posts ), 'neon' ) ),
						count( $neon_year_posts )
					);
					?>
				</span>
			</h2>
			<ul class="index-list">
				<?php
				global $post;
				foreach ( $neon_year_posts as $post ) :
					setup_postdata( $post );
					get_template_part(
						'template-parts/content',
						'index-row',
						array(
							'show_category' => $neon_show_cat,
						)
					);
				endforeach;
				wp_reset_postdata();
				?>
			</ul>
		</section>
	<?php endforeach; ?>
</div>
