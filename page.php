<?php
/**
 * Default minimal page template.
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
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-page' ); ?>>
			<header class="single-header">
				<div class="neon-eyebrow">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Page', 'neon' ); ?></span>
				</div>

				<h1 class="single-title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<div class="single-deck">
						<?php the_excerpt(); ?>
					</div>
				<?php endif; ?>

				<?php
				edit_post_link(
					__( 'Edit page', 'neon' ),
					'<div class="single-meta"><span>',
					'</span></div>'
				);
				?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<?php $neon_caption = wp_get_attachment_caption( (int) get_post_thumbnail_id() ); ?>
				<figure class="single-plate">
					<?php
					the_post_thumbnail(
						'neon-lead-plate',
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
