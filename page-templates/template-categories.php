<?php
/**
 * Template Name: Categories
 * Description: Visual three-column editorial categories showcase with matted cover plates, subtle watermark counts, share rules and latest essays.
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

	$neon_locked       = post_password_required();
	$neon_has_excerpt  = ! $neon_locked && has_excerpt();
	$neon_content_raw  = trim( (string) get_the_content() );
	$neon_date_format  = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_arrow        = neon_get_icon( 'arrow-forward' );
	$neon_archives_url = $neon_locked ? '' : neon_get_template_page_url( 'page-templates/template-archives.php' );

	$neon_items        = array();
	$neon_max_count    = 1;
	$neon_latest_ts    = 0;
	$neon_latest_date  = '';
	$neon_colophon     = array();
	$neon_plate_spec   = neon_get_cdn_thumb_spec( 'neon-cat-plate' );

	if ( ! $neon_locked ) {
		$neon_categories = get_categories(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
			)
		);

		if ( is_array( $neon_categories ) && ! empty( $neon_categories ) ) {
			foreach ( $neon_categories as $neon_cat ) {
				if ( ! $neon_cat instanceof WP_Term || (int) $neon_cat->count <= 0 ) {
					continue;
				}

				$neon_term_link = get_category_link( $neon_cat );
				if ( ! is_string( $neon_term_link ) || '' === $neon_term_link ) {
					continue;
				}

				$neon_cnt = (int) $neon_cat->count;
				if ( $neon_cnt > $neon_max_count ) {
					$neon_max_count = $neon_cnt;
				}

				$neon_latest_query = new WP_Query(
					array(
						'post_type'              => 'post',
						'post_status'            => 'publish',
						'cat'                    => (int) $neon_cat->term_id,
						'posts_per_page'         => 1,
						'orderby'                => 'date',
						'order'                  => 'DESC',
						'ignore_sticky_posts'    => true,
						'no_found_rows'          => true,
						'update_post_term_cache' => false,
					)
				);
				$neon_latest_post  = $neon_latest_query->posts[0] ?? null;
				if ( $neon_latest_post instanceof WP_Post ) {
					$neon_post_ts = (int) get_post_time( 'U', true, $neon_latest_post );
					if ( $neon_post_ts > $neon_latest_ts ) {
						$neon_latest_ts   = $neon_post_ts;
						$neon_latest_date = (string) get_the_date( $neon_date_format, $neon_latest_post );
					}
				} else {
					$neon_latest_post = null;
				}

				// Cover priority: `_thumb` term meta -> `thumbnail_id` meta -> filter -> latest post image.
				$neon_cover_url = '';
				$neon_cover_att = 0;

				$neon_meta_thumb = get_term_meta( (int) $neon_cat->term_id, '_thumb', true );
				if ( is_string( $neon_meta_thumb ) && '' !== trim( $neon_meta_thumb ) ) {
					$neon_cover_url = trim( $neon_meta_thumb );
				} else {
					$neon_meta_att = (int) get_term_meta( (int) $neon_cat->term_id, 'thumbnail_id', true );
					if ( $neon_meta_att > 0 && wp_attachment_is_image( $neon_meta_att ) ) {
						$neon_cover_att = $neon_meta_att;
					}
				}

				/**
				 * Filter the cover image URL used on the Categories page template.
				 *
				 * @param string  $cover_url Resolved cover image URL (may be empty).
				 * @param WP_Term $category  Category term object.
				 */
				$neon_cover_url = trim( (string) apply_filters( 'neon_category_cover_url', $neon_cover_url, $neon_cat ) );

				if ( '' === $neon_cover_url && 0 === $neon_cover_att && $neon_latest_post instanceof WP_Post ) {
					if ( has_post_thumbnail( $neon_latest_post ) ) {
						$neon_cover_att = (int) get_post_thumbnail_id( $neon_latest_post );
					} else {
						$neon_first_img = neon_get_first_content_image( $neon_latest_post->post_content );
						if ( $neon_first_img['attachment_id'] > 0 && wp_attachment_is_image( $neon_first_img['attachment_id'] ) ) {
							$neon_cover_att = (int) $neon_first_img['attachment_id'];
						} elseif ( '' !== $neon_first_img['url'] ) {
							$neon_cover_url = $neon_first_img['url'];
						}
					}
				}

				if ( '' !== $neon_cover_url && 1 !== preg_match( '#^(https?://|//|/)#i', $neon_cover_url ) ) {
					$neon_cover_url = '';
				}

				$neon_raw_slug = rawurldecode( (string) $neon_cat->slug );
				$neon_slug     = '';
				if (
					'' !== $neon_raw_slug
					&& 0 !== strcasecmp( $neon_raw_slug, (string) $neon_cat->name )
					&& 0 !== strcasecmp( str_replace( '-', ' ', $neon_raw_slug ), (string) $neon_cat->name )
					&& 1 === preg_match( '/^[a-z0-9][a-z0-9-]*$/i', $neon_raw_slug )
				) {
					$neon_slug = strtolower( $neon_raw_slug );
				}

				$neon_items[] = array(
					'term'        => $neon_cat,
					'link'        => $neon_term_link,
					'count'       => $neon_cnt,
					'slug'        => $neon_slug,
					'description' => trim( wp_strip_all_tags( (string) $neon_cat->description ) ),
					'latest'      => $neon_latest_post,
					'cover_url'   => $neon_cover_url,
					'cover_att'   => $neon_cover_att,
				);
			}
		}

		$neon_total_cats = count( $neon_items );
		if ( $neon_total_cats > 0 ) {
			$neon_overview   = neon_get_publication_overview();
			$neon_tags_total = wp_count_terms(
				array(
					'taxonomy'   => 'post_tag',
					'hide_empty' => true,
				)
			);
			$neon_tags_count = is_wp_error( $neon_tags_total ) ? 0 : (int) $neon_tags_total;

			$neon_colophon[] = array(
				'label' => __( 'Categories', 'neon' ),
				'value' => number_format_i18n( $neon_total_cats ),
			);
			$neon_colophon[] = array(
				'label' => __( 'Essays', 'neon' ),
				'value' => number_format_i18n( (int) $neon_overview['posts'] ),
			);
			if ( $neon_tags_count > 0 ) {
				$neon_colophon[] = array(
					'label' => __( 'Tags', 'neon' ),
					'value' => number_format_i18n( $neon_tags_count ),
				);
			}
			if ( 1 === count( $neon_colophon ) % 2 ) {
				$neon_colophon[] = array(
					'label' => __( 'Updated', 'neon' ),
					'value' => '' !== $neon_latest_date ? $neon_latest_date : (string) get_the_modified_date( $neon_date_format ),
				);
			}
		}
	}
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'cats-page' ); ?>>
			<header class="cats-head<?php echo ! empty( $neon_colophon ) ? ' has-stats' : ''; ?>">
				<div class="cats-head-main">
					<p class="neon-eyebrow">
						<span class="neon-eyebrow-mark" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Categories', 'neon' ); ?></span>
					</p>
					<h1 class="section-title"><?php the_title(); ?></h1>

					<?php if ( $neon_has_excerpt ) : ?>
						<div class="section-desc"><?php the_excerpt(); ?></div>
					<?php endif; ?>

					<?php if ( '' !== $neon_archives_url ) : ?>
						<div class="section-header-foot">
							<a href="<?php echo esc_url( $neon_archives_url ); ?>">
								<?php esc_html_e( 'Browse all archives', 'neon' ); ?> <?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
							</a>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( ! empty( $neon_colophon ) ) : ?>
					<dl class="cats-colophon" aria-label="<?php esc_attr_e( 'Category overview', 'neon' ); ?>">
						<?php foreach ( $neon_colophon as $neon_stat ) : ?>
							<div class="cats-colophon-item">
								<dt><?php echo esc_html( $neon_stat['label'] ); ?></dt>
								<dd><?php echo esc_html( $neon_stat['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</header>

			<?php if ( $neon_locked ) : ?>
				<div class="neon-prose single-column cats-locked">
					<?php the_content(); ?>
				</div>
			<?php else : ?>
				<?php if ( ! empty( $neon_items ) ) : ?>
					<ol class="cats-grid">
						<?php
						$neon_render_cdn_plate = static function ( string $raw_url, string $load, string $prio ) use ( $neon_plate_spec ): string {
							$s1 = neon_build_cdn_image_url( $raw_url, $neon_plate_spec['width'], $neon_plate_spec['height'], true );
							if ( $s1 === $raw_url ) {
								return '';
							}
							$safe_1x = esc_url( $s1 );
							if ( '' === $safe_1x ) {
								return '';
							}
							$s2      = neon_build_cdn_image_url( $raw_url, $neon_plate_spec['width'] * 2, $neon_plate_spec['height'] * 2, true );
							$safe_2x = $s2 !== $s1 ? esc_url( $s2 ) : '';
							$srcset  = '' !== $safe_2x ? sprintf( ' srcset="%s 1x, %s 2x"', $safe_1x, $safe_2x ) : '';

							return sprintf(
								'<img src="%s"%s width="%d" height="%d" alt="" loading="%s"%s decoding="async">',
								$safe_1x,
								$srcset,
								$neon_plate_spec['width'],
								$neon_plate_spec['height'],
								esc_attr( $load ),
								$prio
							);
						};

						foreach ( $neon_items as $neon_idx => $neon_item ) :
							$neon_term   = $neon_item['term'];
							$neon_cnt    = (int) $neon_item['count'];
							$neon_latest = $neon_item['latest'];
							$neon_pct    = (int) max( 8, round( ( $neon_cnt / $neon_max_count ) * 100 ) );
							$neon_load   = $neon_idx < 3 ? 'eager' : 'lazy';
							$neon_prio   = 0 === $neon_idx ? ' fetchpriority="high"' : '';

							$neon_plate_html = '';
							if ( '' !== $neon_item['cover_url'] ) {
								$neon_plate_html = $neon_render_cdn_plate( $neon_item['cover_url'], $neon_load, $neon_prio );
								if ( '' === $neon_plate_html ) {
									$neon_safe_raw = esc_url( $neon_item['cover_url'] );
									if ( '' !== $neon_safe_raw ) {
										$neon_plate_html = sprintf(
											'<img src="%s" alt="" loading="%s"%s decoding="async">',
											$neon_safe_raw,
											esc_attr( $neon_load ),
											$neon_prio
										);
									}
								}
							} elseif ( $neon_item['cover_att'] > 0 ) {
								$neon_att_full = (string) wp_get_attachment_image_url( $neon_item['cover_att'], 'full' );
								if ( '' !== $neon_att_full ) {
									$neon_plate_html = $neon_render_cdn_plate( $neon_att_full, $neon_load, $neon_prio );
								}
								if ( '' === $neon_plate_html ) {
									$neon_att_attrs = array(
										'alt'      => '',
										'loading'  => $neon_load,
										'decoding' => 'async',
									);
									if ( 0 === $neon_idx ) {
										$neon_att_attrs['fetchpriority'] = 'high';
									}
									$neon_plate_html = (string) wp_get_attachment_image( $neon_item['cover_att'], $neon_plate_spec['wp_size'], false, $neon_att_attrs );
								}
							}

							$neon_has_cover = '' !== $neon_plate_html;
							$neon_initial   = '·';
							if ( ! $neon_has_cover && '' !== trim( (string) $neon_term->name ) ) {
								$neon_first   = function_exists( 'mb_substr' ) ? mb_substr( (string) $neon_term->name, 0, 1, 'UTF-8' ) : substr( (string) $neon_term->name, 0, 1 );
								$neon_initial = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $neon_first, 'UTF-8' ) : strtoupper( $neon_first );
							}
							?>
							<li class="cats-card<?php echo $neon_has_cover ? '' : ' is-monogram'; ?>" data-count="<?php echo esc_attr( (string) $neon_cnt ); ?>">
								<a class="cats-card-plate" href="<?php echo esc_url( $neon_item['link'] ); ?>" tabindex="-1" aria-hidden="true">
									<?php if ( $neon_has_cover ) : ?>
										<?php echo $neon_plate_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
									<?php else : ?>
										<span class="cats-card-fallback">
											<span class="cats-card-monogram"><?php echo esc_html( $neon_initial ); ?></span>
											<?php if ( '' !== $neon_item['slug'] ) : ?>
												<span class="cats-card-fallback-slug"><?php echo esc_html( $neon_item['slug'] ); ?></span>
											<?php endif; ?>
										</span>
									<?php endif; ?>
								</a>

								<div class="cats-card-body">
									<div class="cats-card-kicker">
										<span class="cats-card-index">
											<span class="cats-card-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $neon_idx + 1 ) ); ?></span>
											<?php if ( '' !== $neon_item['slug'] ) : ?>
												<span class="neon-meta-sep" aria-hidden="true">/</span>
												<span class="cats-card-slug"><?php echo esc_html( $neon_item['slug'] ); ?></span>
											<?php endif; ?>
										</span>
										<span class="cats-card-count">
											<?php
											printf(
												/* translators: %s: formatted count of posts in this category */
												esc_html( _n( '%s entry', '%s entries', $neon_cnt, 'neon' ) ),
												esc_html( number_format_i18n( $neon_cnt ) )
											);
											?>
										</span>
									</div>

									<h2 class="cats-card-title">
										<a href="<?php echo esc_url( $neon_item['link'] ); ?>">
											<span><?php echo esc_html( $neon_term->name ); ?></span>
											<span class="cats-card-arrow" aria-hidden="true"><?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></span>
										</a>
									</h2>

									<?php if ( '' !== $neon_item['description'] ) : ?>
										<p class="cats-card-desc"><?php echo esc_html( $neon_item['description'] ); ?></p>
									<?php endif; ?>

									<div class="cats-card-foot">
										<span class="cats-card-bar" aria-hidden="true">
											<span class="cats-card-bar-fill" style="width: <?php echo esc_attr( (string) $neon_pct ); ?>%;"></span>
										</span>
										<?php if ( $neon_latest instanceof WP_Post ) : ?>
											<a class="cats-card-latest" href="<?php echo esc_url( get_permalink( $neon_latest ) ?: '' ); ?>">
												<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $neon_latest ) ); ?>">
													<?php echo esc_html( (string) get_the_date( $neon_date_format, $neon_latest ) ); ?>
												</time>
												<span class="neon-meta-sep" aria-hidden="true">·</span>
												<span class="cats-card-latest-title"><?php echo esc_html( neon_get_post_label( $neon_latest ) ); ?></span>
											</a>
										<?php endif; ?>
									</div>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<?php get_template_part( 'template-parts/content', 'none' ); ?>
				<?php endif; ?>

				<?php if ( '' !== $neon_content_raw ) : ?>
					<div class="single-column cats-prose">
						<div class="neon-prose">
							<?php the_content(); ?>
						</div>
					</div>
				<?php endif; ?>

				<?php
				wp_link_pages(
					array(
						'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page pagination', 'neon' ) . '"><span>' . esc_html__( 'Pages:', 'neon' ) . '</span>',
						'after'  => '</nav>',
					)
				);
				?>

				<?php if ( comments_open() || get_comments_number() ) : ?>
					<div class="single-column cats-comments">
						<?php comments_template(); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
