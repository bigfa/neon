<?php
/**
 * Template Name: About
 * Description: Asymmetric editorial profile and colophon page. Set a featured image for a 4:5 portrait plate.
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

	$neon_has_portrait = has_post_thumbnail();
	$neon_caption      = $neon_has_portrait ? wp_get_attachment_caption( (int) get_post_thumbnail_id() ) : '';
	$neon_stats        = neon_get_publication_overview();
	$neon_author_name  = get_the_author();
	$neon_now_url      = neon_get_template_page_url( 'page-templates/template-now.php' );
	$neon_arrow        = neon_get_icon( 'arrow-forward' );
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'about-page' ); ?>>
			<header class="about-hero<?php echo $neon_has_portrait ? ' has-portrait' : ''; ?>">
				<?php if ( $neon_has_portrait ) : ?>
					<figure class="about-portrait">
						<?php
						the_post_thumbnail(
							'medium_large',
							array(
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'decoding'      => 'async',
							)
						);
						?>
						<?php if ( is_string( $neon_caption ) && '' !== trim( $neon_caption ) ) : ?>
							<figcaption><?php echo esc_html( $neon_caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<div>
					<p class="neon-eyebrow">
						<span class="neon-eyebrow-mark" aria-hidden="true"></span>
						<span><?php esc_html_e( 'About', 'neon' ); ?></span>
					</p>

					<h1 class="section-title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<div class="single-deck">
							<?php the_excerpt(); ?>
						</div>
					<?php endif; ?>

					<dl class="about-facts">
						<dt><?php echo esc_html_x( 'Title', 'publication name label', 'neon' ); ?></dt>
						<dd><?php bloginfo( 'name' ); ?></dd>

						<?php if ( '' !== trim( $neon_author_name ) ) : ?>
							<dt><?php esc_html_e( 'Author', 'neon' ); ?></dt>
							<dd><?php echo esc_html( $neon_author_name ); ?></dd>
						<?php endif; ?>

						<?php if ( $neon_stats['posts'] > 0 ) : ?>
							<dt><?php esc_html_e( 'Since', 'neon' ); ?></dt>
							<dd>
								<?php
								printf(
									/* translators: 1: first publication year, 2: formatted total post count */
									esc_html( _n( '%1$d · %2$s essay', '%1$d · %2$s essays', (int) $neon_stats['posts'], 'neon' ) ),
									(int) $neon_stats['first_year'],
									esc_html( number_format_i18n( $neon_stats['posts'] ) )
								);
								?>
							</dd>
						<?php endif; ?>

						<dt><?php esc_html_e( 'Feed', 'neon' ); ?></dt>
						<dd>
							<a href="<?php echo esc_url( get_bloginfo( 'rss2_url' ) ); ?>" type="application/rss+xml">RSS 2.0</a>
							<?php if ( '' !== $neon_now_url ) : ?>
								<span class="neon-meta-sep" aria-hidden="true">·</span>
								<a href="<?php echo esc_url( $neon_now_url ); ?>">
									<?php esc_html_e( 'What I’m doing now', 'neon' ); ?> <?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
								</a>
							<?php endif; ?>
						</dd>
					</dl>
				</div>
			</header>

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

				<?php
				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;
				?>
			</div>
		</article>
	</div>
	<?php
endwhile;

get_footer();
