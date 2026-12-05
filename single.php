<?php
/**
 * Single long-form essay template with TOC marginalia and book-spread navigation.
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

	$neon_post_id      = get_the_ID();
	$neon_is_status    = has_post_format( 'status', $neon_post_id ?: null );
	$neon_format_url   = $neon_is_status ? get_post_format_link( 'status' ) : '';
	$neon_has_title    = '' !== trim( get_the_title() );
	$neon_has_toc      = ! $neon_is_status && neon_has_toc( $neon_post_id ?: null );
	$neon_serial       = $neon_is_status ? '' : neon_get_post_serial( $neon_post_id ?: null );
	$neon_category     = neon_get_primary_category( $neon_post_id ?: null );
	$neon_pub_time     = (int) get_post_time( 'U', true );
	$neon_mod_time     = (int) get_post_modified_time( 'U', true );
	$neon_is_modified  = ( $neon_mod_time - $neon_pub_time ) > DAY_IN_SECONDS;
	$neon_prev_post    = get_previous_post();
	$neon_next_post    = get_next_post();
	$neon_prev_arrow   = is_rtl() ? '→' : '←';
	$neon_next_arrow   = is_rtl() ? '←' : '→';
	$neon_date_format  = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_dt_format    = _x( 'Y.m.d H:i', 'comment date and time format', 'neon' );
	$neon_comment_num  = (int) get_comments_number();
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( $neon_is_status ? 'single-essay single-essay--status' : 'single-essay' ); ?>>
			<div class="single-header-wrap">
				<header class="single-header">
					<div class="neon-eyebrow">
						<span class="neon-eyebrow-mark" aria-hidden="true"></span>
						<?php if ( $neon_is_status ) : ?>
							<?php if ( is_string( $neon_format_url ) && '' !== $neon_format_url ) : ?>
								<a href="<?php echo esc_url( $neon_format_url ); ?>">
									<?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?>
								</a>
							<?php else : ?>
								<span><?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?></span>
							<?php endif; ?>
							<?php if ( $neon_category instanceof WP_Term ) : ?>
								<span class="neon-meta-sep" aria-hidden="true">/</span>
								<a href="<?php echo esc_url( get_category_link( $neon_category ) ); ?>">
									<?php echo esc_html( $neon_category->name ); ?>
								</a>
							<?php endif; ?>
						<?php elseif ( $neon_category instanceof WP_Term ) : ?>
							<a href="<?php echo esc_url( get_category_link( $neon_category ) ); ?>">
								<?php echo esc_html( $neon_category->name ); ?>
							</a>
						<?php else : ?>
							<span><?php esc_html_e( 'Essay', 'neon' ); ?></span>
						<?php endif; ?>

						<?php if ( '' !== $neon_serial ) : ?>
							<span class="neon-meta-sep" aria-hidden="true">/</span>
							<span><?php echo esc_html( $neon_serial ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( ! $neon_is_status ) : ?>
						<h1 class="single-title"><?php the_title(); ?></h1>
					<?php elseif ( $neon_has_title ) : ?>
						<h1 class="single-title single-title--status"><?php the_title(); ?></h1>
					<?php else : ?>
						<h1 class="screen-reader-text"><?php echo esc_html( neon_get_post_label( $neon_post_id ?: null ) ); ?></h1>
					<?php endif; ?>

					<?php if ( ! $neon_is_status && has_excerpt() ) : ?>
						<div class="single-deck">
							<?php the_excerpt(); ?>
						</div>
					<?php endif; ?>

					<div class="single-meta">
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
							<?php echo esc_html( get_the_date( $neon_is_status ? $neon_dt_format : $neon_date_format ) ); ?>
						</time>
						<?php if ( $neon_is_modified ) : ?>
							<span class="neon-meta-sep" aria-hidden="true">·</span>
							<span class="single-meta-updated">
								<?php
								printf(
									/* translators: %s: formatted modified date */
									esc_html__( 'Updated %s', 'neon' ),
									esc_html( get_the_modified_date( $neon_date_format ) )
								);
								?>
							</span>
						<?php endif; ?>
						<?php if ( ! $neon_is_status ) : ?>
							<span class="neon-meta-sep" aria-hidden="true">·</span>
							<span><?php echo esc_html( neon_reading_summary() ); ?></span>
						<?php endif; ?>
						<?php if ( $neon_comment_num > 0 ) : ?>
							<span class="neon-meta-sep" aria-hidden="true">·</span>
							<a href="#comments">
								<?php
								printf(
									/* translators: %s: formatted comment count */
									esc_html( _n( '%s comment', '%s comments', $neon_comment_num, 'neon' ) ),
									esc_html( number_format_i18n( $neon_comment_num ) )
								);
								?>
							</a>
						<?php endif; ?>
						<?php
						edit_post_link(
							__( 'Edit', 'neon' ),
							'<span class="neon-meta-sep" aria-hidden="true">·</span><span>',
							'</span>'
						);
						?>
					</div>
				</header>
			</div>

			<?php if ( has_post_thumbnail() ) : ?>
				<?php $neon_thumb_caption = wp_get_attachment_caption( (int) get_post_thumbnail_id() ); ?>
				<div class="single-plate-wrap">
					<figure class="single-plate">
						<?php
						the_post_thumbnail(
							'neon-lead-plate',
							array(
								'loading' => 'eager',
							)
						);
						?>
						<?php if ( is_string( $neon_thumb_caption ) && '' !== trim( $neon_thumb_caption ) ) : ?>
							<figcaption><?php echo esc_html( $neon_thumb_caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				</div>
			<?php endif; ?>

			<div class="single-stage<?php echo $neon_has_toc ? ' single-stage--with-toc' : ''; ?>">
				<div class="single-column">
					<?php if ( $neon_has_toc ) : ?>
						<?php neon_render_toc( 'inline', $neon_post_id ?: null ); ?>
					<?php endif; ?>

					<div class="neon-prose<?php echo $neon_is_status ? ' neon-prose--status' : ''; ?>">
						<?php
						the_content();

						wp_link_pages(
							array(
								'before'      => '<nav class="page-links" aria-label="' . esc_attr__( 'Post pages', 'neon' ) . '"><span>' . esc_html__( 'Pages:', 'neon' ) . '</span>',
								'after'       => '</nav>',
								'link_before' => '<span>',
								'link_after'  => '</span>',
							)
						);
						?>
					</div>

					<?php if ( ! $neon_is_status ) : ?>
						<p class="single-end-mark" aria-hidden="true">
							<?php echo esc_html_x( 'Fin', 'single-word end of article colophon mark', 'neon' ); ?><span></span>
						</p>
					<?php endif; ?>
				</div>

				<?php if ( $neon_has_toc ) : ?>
					<?php neon_render_toc( 'rail', $neon_post_id ?: null ); ?>
				<?php endif; ?>
			</div>

			<div class="single-after-wrap">
				<div class="single-column">
					<footer class="single-colophon">
						<div class="single-colophon-row">
							<div class="single-tags">
								<?php
								$neon_tags = get_the_tags();
								if ( is_array( $neon_tags ) && ! empty( $neon_tags ) ) :
									echo '<span class="single-tags-label">' . esc_html__( 'Tags', 'neon' ) . '</span>';
									foreach ( $neon_tags as $neon_tag ) :
										printf(
											'<a href="%s" rel="tag">%s</a>',
											esc_url( get_tag_link( $neon_tag ) ),
											esc_html( $neon_tag->name )
										);
									endforeach;
								else :
									printf(
										'<span class="single-tags-label">%s · %s</span>',
										esc_html__( 'By', 'neon' ),
										esc_html( get_the_author() )
									);
								endif;
								?>
							</div>

							<button
								type="button"
								class="neon-copy-link"
								data-url="<?php echo esc_url( get_permalink() ?: '' ); ?>"
								data-label="<?php esc_attr_e( 'Copy link', 'neon' ); ?>"
								data-copied="<?php esc_attr_e( 'Link copied', 'neon' ); ?>"
							>
								<?php esc_html_e( 'Copy link', 'neon' ); ?>
							</button>
						</div>
					</footer>

					<?php if ( $neon_prev_post instanceof WP_Post || $neon_next_post instanceof WP_Post ) : ?>
						<nav class="post-spread-nav" aria-label="<?php esc_attr_e( 'Adjacent posts navigation', 'neon' ); ?>">
							<div class="post-spread-item post-spread-item--prev">
								<?php if ( $neon_prev_post instanceof WP_Post ) : ?>
									<a class="post-spread-link" href="<?php echo esc_url( get_permalink( $neon_prev_post ) ?: '' ); ?>" rel="prev">
										<span class="post-spread-dir">
											<span aria-hidden="true"><?php echo esc_html( $neon_prev_arrow ); ?></span> <?php echo esc_html_x( 'Previous', 'previous post', 'neon' ); ?>
											<span class="neon-meta-sep" aria-hidden="true">·</span>
											<?php echo esc_html( get_the_date( $neon_date_format, $neon_prev_post ) ); ?>
										</span>
										<span class="post-spread-title"><?php echo esc_html( neon_get_post_label( $neon_prev_post ) ); ?></span>
									</a>
								<?php else : ?>
									<span class="post-spread-empty"><?php esc_html_e( 'First essay in archive', 'neon' ); ?></span>
								<?php endif; ?>
							</div>

							<div class="post-spread-item post-spread-item--next">
								<?php if ( $neon_next_post instanceof WP_Post ) : ?>
									<a class="post-spread-link" href="<?php echo esc_url( get_permalink( $neon_next_post ) ?: '' ); ?>" rel="next">
										<span class="post-spread-dir">
											<?php echo esc_html( get_the_date( $neon_date_format, $neon_next_post ) ); ?>
											<span class="neon-meta-sep" aria-hidden="true">·</span>
											<?php echo esc_html_x( 'Next', 'next post', 'neon' ); ?> <span aria-hidden="true"><?php echo esc_html( $neon_next_arrow ); ?></span>
										</span>
										<span class="post-spread-title"><?php echo esc_html( neon_get_post_label( $neon_next_post ) ); ?></span>
									</a>
								<?php else : ?>
									<span class="post-spread-empty"><?php esc_html_e( 'Latest essay', 'neon' ); ?></span>
								<?php endif; ?>
							</div>
						</nav>
					<?php endif; ?>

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
