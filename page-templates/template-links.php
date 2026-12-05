<?php
/**
 * Template Name: Links
 * Description: Two-column hairline directory for friends and bookmarks. Supports native WordPress Links and standard editor lists.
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

	$neon_link_cats = get_terms(
		array(
			'taxonomy'   => 'link_category',
			'hide_empty' => true,
		)
	);
	$neon_bookmarks = get_bookmarks(
		array(
			'orderby' => 'name',
			'order'   => 'ASC',
		)
	);
	$neon_has_native_links = is_array( $neon_bookmarks ) && ! empty( $neon_bookmarks );
	$neon_content_raw      = trim( (string) get_the_content() );
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'links-page' ); ?>>
			<header class="section-header">
				<p class="neon-eyebrow">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Links', 'neon' ); ?></span>
				</p>
				<h1 class="section-title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<div class="section-desc"><?php the_excerpt(); ?></div>
				<?php endif; ?>
			</header>

			<?php
			if ( $neon_has_native_links ) :
				if ( is_array( $neon_link_cats ) && ! empty( $neon_link_cats ) ) :
					foreach ( $neon_link_cats as $neon_lcat ) :
						if ( ! $neon_lcat instanceof WP_Term ) {
							continue;
						}
						$neon_group_items = get_bookmarks(
							array(
								'category' => $neon_lcat->term_id,
								'orderby'  => 'name',
								'order'    => 'ASC',
							)
						);
						if ( empty( $neon_group_items ) ) {
							continue;
						}
						?>
						<section class="links-group">
							<h2 class="links-group-title"><?php echo esc_html( $neon_lcat->name ); ?></h2>
							<ul class="links-directory">
								<?php foreach ( $neon_group_items as $neon_bm ) : ?>
									<?php $neon_host = (string) wp_parse_url( $neon_bm->link_url, PHP_URL_HOST ); ?>
									<li class="links-directory-item">
										<div class="links-directory-head">
											<a
												class="links-directory-name"
												href="<?php echo esc_url( $neon_bm->link_url ); ?>"
												target="<?php echo esc_attr( '' !== $neon_bm->link_target ? $neon_bm->link_target : '_blank' ); ?>"
												rel="noopener noreferrer"
											>
												<?php echo esc_html( $neon_bm->link_name ); ?>
											</a>
											<?php if ( '' !== $neon_host ) : ?>
												<span class="links-directory-host"><?php echo esc_html( $neon_host ); ?></span>
											<?php endif; ?>
										</div>
										<?php if ( '' !== trim( (string) $neon_bm->link_description ) ) : ?>
											<p class="links-directory-desc"><?php echo esc_html( $neon_bm->link_description ); ?></p>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
						<?php
					endforeach;
				else :
					?>
					<section class="links-group">
						<ul class="links-directory">
							<?php foreach ( $neon_bookmarks as $neon_bm ) : ?>
								<?php $neon_host = (string) wp_parse_url( $neon_bm->link_url, PHP_URL_HOST ); ?>
								<li class="links-directory-item">
									<div class="links-directory-head">
										<a class="links-directory-name" href="<?php echo esc_url( $neon_bm->link_url ); ?>" target="_blank" rel="noopener noreferrer">
											<?php echo esc_html( $neon_bm->link_name ); ?>
										</a>
										<?php if ( '' !== $neon_host ) : ?>
											<span class="links-directory-host"><?php echo esc_html( $neon_host ); ?></span>
										<?php endif; ?>
									</div>
									<?php if ( '' !== trim( (string) $neon_bm->link_description ) ) : ?>
										<p class="links-directory-desc"><?php echo esc_html( $neon_bm->link_description ); ?></p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
					<?php
				endif;
			endif;
			?>

			<?php if ( '' !== $neon_content_raw ) : ?>
				<div class="neon-prose neon-links-prose">
					<?php the_content(); ?>
				</div>
			<?php elseif ( ! $neon_has_native_links ) : ?>
				<p class="empty-state-desc">
					<?php esc_html_e( 'Add headings and ordinary unordered lists in the page editor (each item written as “Site Link — short note”) to render a clean two-column directory with no extra plugins.', 'neon' ); ?>
				</p>
			<?php endif; ?>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<div class="single-column" style="margin-inline:0;">
					<?php comments_template(); ?>
				</div>
			<?php endif; ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
