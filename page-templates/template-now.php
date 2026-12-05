<?php
/**
 * Template Name: Now
 * Description: A living /now page capturing current reading, projects and focus, with automatic last-updated freshness indicator.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$neon_mod_ts   = (int) get_post_modified_time( 'U', true );
	$neon_now_ts   = time();
	$neon_diff_day = max( 0, (int) floor( ( $neon_now_ts - $neon_mod_ts ) / DAY_IN_SECONDS ) );

	if ( 0 === $neon_diff_day ) {
		$neon_freshness = __( 'Updated today', 'neon' );
	} elseif ( $neon_diff_day < 30 ) {
		/* translators: %d: number of days since last update */
		$neon_freshness = sprintf( _n( 'Updated %d day ago', 'Updated %d days ago', $neon_diff_day, 'neon' ), $neon_diff_day );
	} elseif ( $neon_diff_day < 365 ) {
		$neon_months = (int) floor( $neon_diff_day / 30 );
		/* translators: %d: approximate number of months since last update */
		$neon_freshness = sprintf( _n( 'Updated about %d month ago', 'Updated about %d months ago', $neon_months, 'neon' ), $neon_months );
	} else {
		$neon_years = (int) floor( $neon_diff_day / 365 );
		/* translators: %d: number of years since last update */
		$neon_freshness = sprintf( _n( 'Updated over %d year ago', 'Updated over %d years ago', $neon_years, 'neon' ), $neon_years );
	}
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'now-page' ); ?>>
			<header class="single-header">
				<p class="neon-eyebrow">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Now', 'neon' ); ?></span>
				</p>

				<h1 class="single-title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<div class="single-deck">
						<?php the_excerpt(); ?>
					</div>
				<?php endif; ?>

				<div class="now-status-bar">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span>
						<?php
						printf(
							/* translators: %s: formatted last modified date */
							esc_html__( 'Last updated %s', 'neon' ),
							esc_html( get_the_modified_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) )
						);
						?>
					</span>
					<span class="neon-meta-sep" aria-hidden="true">·</span>
					<span><?php echo esc_html( $neon_freshness ); ?></span>
				</div>
			</header>

			<div class="single-stage">
				<div class="single-column">
					<div class="neon-prose">
						<?php
						the_content();

						wp_link_pages(
							array(
								'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page pagination', 'neon' ) . '"><span>' . esc_html__( 'Pages:', 'neon' ) . '</span>',
								'after'  => '</nav>',
							)
						);
						?>
					</div>

					<aside class="now-footnote">
						<p style="margin:0;">
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %s: URL to nownownow.com explanation page */
									__( 'This is a <a href="%s" target="_blank" rel="noopener noreferrer">/now</a> page: unlike a static “About” page, it captures only what currently holds my focus, revised casually as seasons change.', 'neon' ),
									'https://nownownow.com/about'
								)
							);
							?>
						</p>
					</aside>

					<?php
					if ( comments_open() || get_comments_number() ) :
						comments_template();
					endif;
					?>
				</div>
			</div>
		</article>
	</div>
	<?php
endwhile;

get_footer();
