<?php
/**
 * Template Name: Full Width
 * Description: Full --neon-sheet width page template tailored for maps, Douban shelves, galleries and wide embeds.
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
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-page wide-page' ); ?>>
			<header class="section-header">
				<p class="neon-eyebrow">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Page', 'neon' ); ?></span>
				</p>

				<h1 class="section-title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<div class="section-desc">
						<?php the_excerpt(); ?>
					</div>
				<?php endif; ?>

				<?php
				edit_post_link(
					__( 'Edit page', 'neon' ),
					'<div class="section-meta"><span>',
					'</span></div>'
				);
				?>
			</header>

			<?php if ( post_password_required() ) : ?>
				<div class="single-column wide-page-comments">
					<div class="neon-prose">
						<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core password form helper. ?>
					</div>
				</div>
			<?php else : ?>
				<?php if ( has_post_thumbnail() ) : ?>
					<?php $neon_caption = wp_get_attachment_caption( (int) get_post_thumbnail_id() ); ?>
					<figure class="wide-page-plate">
						<?php
						the_post_thumbnail(
							'full',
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

				<div class="wide-page-content neon-prose">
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

				<?php if ( comments_open() || get_comments_number() ) : ?>
					<div class="single-column wide-page-comments">
						<?php comments_template(); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
