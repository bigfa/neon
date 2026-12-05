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

$neon_id_prefix = isset( $args['id_prefix'] ) && is_string( $args['id_prefix'] ) ? $args['id_prefix'] : 'year';
$neon_show_cat  = ! isset( $args['show_category'] ) || (bool) $args['show_category'];

$neon_grouped = array();
while ( have_posts() ) :
	the_post();
	$neon_year                    = get_the_date( 'Y' );
	$neon_grouped[ $neon_year ][] = get_post();
endwhile;
?>
<div class="index-catalog">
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
