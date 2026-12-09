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
	$neon_serial       = $neon_is_status ? '' : neon_get_post_serial( $neon_post_id ?: null );
	$neon_category     = neon_get_primary_category( $neon_post_id ?: null );
	$neon_pub_time     = (int) get_post_time( 'U', true );
	$neon_mod_time     = (int) get_post_modified_time( 'U', true );
	$neon_is_modified  = ( $neon_mod_time - $neon_pub_time ) > DAY_IN_SECONDS;
	$neon_prev_post    = get_previous_post();
	$neon_next_post    = get_next_post();
	$neon_prev_arrow   = neon_get_icon( 'arrow-back' );
	$neon_next_arrow   = neon_get_icon( 'arrow-forward' );
	$neon_date_format  = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_dt_format    = _x( 'Y.m.d H:i', 'comment date and time format', 'neon' );
	$neon_comment_num  = (int) get_comments_number();
	$neon_article_url  = '';
	if (
		neon_microdata_enabled() && is_singular( 'post' ) && 'publish' === get_post_status()
		&& '' === get_post_field( 'post_password', null, 'raw' ) && ! post_password_required()
	) {
		$neon_article_url = neon_get_microdata_page_url();
	}
	$neon_article_microdata  = '' !== $neon_article_url;
	$neon_headline_microdata = $neon_article_microdata && ( $neon_has_title || $neon_is_status );

	// Process the cover first so WordPress sees images in their display order.
	$neon_has_thumbnail = has_post_thumbnail();
	$neon_thumb_caption = $neon_has_thumbnail ? wp_get_attachment_caption( (int) get_post_thumbnail_id() ) : '';
	$neon_thumb_html    = $neon_has_thumbnail ? get_the_post_thumbnail(
		null,
		'neon-lead-plate',
		array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		)
	) : '';
	if ( $neon_article_microdata && '' !== $neon_thumb_html ) {
		$neon_thumb_tag = new WP_HTML_Tag_Processor( $neon_thumb_html );
		if ( $neon_thumb_tag->next_tag( 'IMG' ) && null === $neon_thumb_tag->get_attribute( 'itemprop' ) ) {
			$neon_thumb_tag->set_attribute( 'itemprop', 'image' );
			$neon_thumb_html = $neon_thumb_tag->get_updated_html();
		}
	}

	$neon_toc = null;
	if ( is_singular( 'post' ) && ! $neon_is_status && neon_get_option( 'show_toc' ) && ! post_password_required() ) {
		// Use the same filtered page HTML as the_content(), including shortcode and block output.
		$neon_content = apply_filters( 'the_content', get_the_content() );
		$neon_toc     = neon_process_toc_content( str_replace( ']]>', ']]&gt;', $neon_content ) );
	}

	$neon_toc_items    = $neon_toc['items'] ?? array();
	$neon_post_classes = array( 'single-essay' );
	if ( $neon_is_status ) {
		$neon_post_classes[] = 'single-essay--status';
	}
	if ( $neon_toc_items ) {
		$neon_post_classes[] = 'has-neon-toc';
	}
	?>
	<div class="neon-sheet neon-article-sheet">
		<article
			id="post-<?php the_ID(); ?>"
			<?php post_class( $neon_post_classes ); ?>
			<?php if ( $neon_article_microdata ) : ?>
				itemprop="mainEntity"
				itemscope
				itemtype="https://schema.org/BlogPosting"
				itemid="<?php echo esc_url( $neon_article_url . '#article' ); ?>"
			<?php endif; ?>
		>
			<?php if ( $neon_article_microdata ) : ?>
				<link itemprop="url" href="<?php echo esc_url( $neon_article_url ); ?>">
				<link itemprop="mainEntityOfPage" href="<?php echo esc_url( $neon_article_url ); ?>">
				<meta itemprop="inLanguage" content="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
				<?php if ( $neon_mod_time > $neon_pub_time ) : ?>
					<meta itemprop="dateModified" content="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
				<?php endif; ?>
			<?php endif; ?>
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

					<?php if ( ! $neon_is_status || $neon_has_title ) : ?>
						<h1 class="single-title<?php echo $neon_is_status ? ' single-title--status' : ''; ?>"<?php if ( $neon_headline_microdata ) : ?> itemprop="headline"<?php endif; ?>><?php the_title(); ?></h1>
					<?php else : ?>
						<h1 class="screen-reader-text"<?php if ( $neon_headline_microdata ) : ?> itemprop="headline"<?php endif; ?>><?php echo esc_html( neon_get_post_label( $neon_post_id ?: null ) ); ?></h1>
					<?php endif; ?>

					<?php if ( ! $neon_is_status && has_excerpt() ) : ?>
						<div class="single-deck"<?php if ( $neon_article_microdata ) : ?> itemprop="description"<?php endif; ?>>
							<?php the_excerpt(); ?>
						</div>
					<?php endif; ?>

					<div class="single-meta">
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"<?php if ( $neon_article_microdata ) : ?> itemprop="datePublished"<?php endif; ?>>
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

			<?php if ( $neon_has_thumbnail ) : ?>
				<div class="single-plate-wrap">
					<figure class="single-plate">
						<?php echo $neon_thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by get_the_post_thumbnail(). ?>
						<?php if ( is_string( $neon_thumb_caption ) && '' !== trim( $neon_thumb_caption ) ) : ?>
							<figcaption><?php echo esc_html( $neon_thumb_caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				</div>
			<?php endif; ?>

			<div class="single-stage<?php echo $neon_toc_items ? ' single-stage--with-toc' : ''; ?>">
				<div class="single-column">
					<?php neon_render_toc( $neon_toc_items, 'inline' ); ?>

					<div class="neon-prose<?php echo $neon_is_status ? ' neon-prose--status' : ''; ?>"<?php if ( $neon_article_microdata ) : ?> itemprop="articleBody"<?php endif; ?>>
						<?php
							if ( null === $neon_toc ) {
								the_content();
							} else {
								echo $neon_toc['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered as in the_content().
							}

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

				<?php neon_render_toc( $neon_toc_items ); ?>
			</div>

			<div class="single-after-wrap">
				<div class="single-column">
					<?php
					$neon_tags      = get_the_tags();
					$neon_permalink = get_permalink();
					?>
					<footer class="single-colophon">
						<?php if ( is_array( $neon_tags ) && $neon_tags ) : ?>
							<div class="single-tags">
								<span class="single-tags-label"><?php esc_html_e( 'Tags', 'neon' ); ?></span>
								<?php foreach ( $neon_tags as $neon_tag ) : ?>
									<a href="<?php echo esc_url( get_tag_link( $neon_tag ) ); ?>" rel="tag"><?php echo esc_html( $neon_tag->name ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php if ( $neon_permalink ) : ?>
							<div class="single-share" hidden>
								<button
									type="button"
									class="neon-copy-link"
									data-url="<?php echo esc_url( $neon_permalink ); ?>"
									data-copied="<?php esc_attr_e( 'Link copied', 'neon' ); ?>"
									data-failed="<?php esc_attr_e( 'Could not copy link', 'neon' ); ?>"
								><?php esc_html_e( 'Copy link', 'neon' ); ?></button>
								<span class="neon-copy-status" role="status"></span>
							</div>
						<?php endif; ?>
					</footer>

					<?php
					if ( is_singular( 'post' ) && ! $neon_is_status ) :
						get_template_part( 'template-parts/author-card', null, array( 'microdata' => $neon_article_microdata ) );
					endif;
					?>

					<?php if ( $neon_prev_post instanceof WP_Post || $neon_next_post instanceof WP_Post ) : ?>
						<nav class="post-spread-nav" aria-label="<?php esc_attr_e( 'Adjacent posts navigation', 'neon' ); ?>">
							<div class="post-spread-item post-spread-item--prev">
								<?php if ( $neon_prev_post instanceof WP_Post ) : ?>
									<a class="post-spread-link" href="<?php echo esc_url( get_permalink( $neon_prev_post ) ?: '' ); ?>" rel="prev">
										<span class="post-spread-dir">
											<?php echo $neon_prev_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?> <?php echo esc_html_x( 'Previous', 'previous post', 'neon' ); ?>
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
											<?php echo esc_html_x( 'Next', 'next post', 'neon' ); ?> <?php echo $neon_next_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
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
					if ( is_singular( 'post' ) && ! $neon_is_status ) :
						get_template_part( 'template-parts/related-posts' );
					endif;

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
