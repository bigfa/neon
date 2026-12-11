<?php
/**
 * Template Name: Links
 * Description: Editorial blogroll and calling-card directory for friends and bookmarks. Supports native WordPress Links and standard editor lists.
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

	$neon_locked      = post_password_required();
	$neon_has_excerpt = ! $neon_locked && has_excerpt();
	$neon_content_raw = trim( (string) get_the_content() );
	$neon_date_format = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_ext_arrow   = neon_get_icon( 'arrow-external' );

	$neon_groups      = array();
	$neon_total_links = 0;
	$neon_rss_count   = 0;

	if ( ! $neon_locked ) {
		$neon_bookmarks = get_bookmarks(
			array(
				'orderby' => 'name',
				'order'   => 'ASC',
			)
		);

		if ( is_array( $neon_bookmarks ) && ! empty( $neon_bookmarks ) ) {
			$neon_valid_bookmarks = array();
			foreach ( $neon_bookmarks as $neon_bm ) {
				$neon_bm_url = esc_url_raw( trim( (string) ( $neon_bm->link_url ?? '' ) ) );
				if ( '' === $neon_bm_url ) {
					continue;
				}
				$neon_valid_bookmarks[] = $neon_bm;
				if ( '' !== esc_url_raw( trim( (string) ( $neon_bm->link_rss ?? '' ) ), array( 'http', 'https' ) ) ) {
					++$neon_rss_count;
				}
			}

			$neon_total_links = count( $neon_valid_bookmarks );

			if ( $neon_total_links > 0 ) {
				$neon_seen_ids  = array();
				$neon_link_cats = get_terms(
					array(
						'taxonomy'   => 'link_category',
						'hide_empty' => true,
					)
				);

				if ( is_array( $neon_link_cats ) && ! empty( $neon_link_cats ) ) {
					foreach ( $neon_link_cats as $neon_lcat ) {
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
						if ( ! is_array( $neon_group_items ) || empty( $neon_group_items ) ) {
							continue;
						}
						$neon_filtered_items = array();
						foreach ( $neon_group_items as $neon_item ) {
							if ( '' === esc_url_raw( trim( (string) ( $neon_item->link_url ?? '' ) ) ) ) {
								continue;
							}
							$neon_filtered_items[] = $neon_item;
							if ( isset( $neon_item->link_id ) ) {
								$neon_seen_ids[ (int) $neon_item->link_id ] = true;
							}
						}
						if ( empty( $neon_filtered_items ) ) {
							continue;
						}
						$neon_groups[] = array(
							'id'          => 'links-group-' . (int) $neon_lcat->term_id,
							'name'        => $neon_lcat->name,
							'description' => trim( (string) $neon_lcat->description ),
							'items'       => $neon_filtered_items,
						);
					}
				}

				if ( empty( $neon_groups ) ) {
					$neon_groups[] = array(
						'id'          => 'links-group-all',
						'name'        => '',
						'description' => '',
						'items'       => $neon_valid_bookmarks,
					);
				} else {
					$neon_ungrouped = array();
					foreach ( $neon_valid_bookmarks as $neon_bm ) {
						$neon_bm_id = isset( $neon_bm->link_id ) ? (int) $neon_bm->link_id : 0;
						if ( $neon_bm_id > 0 && isset( $neon_seen_ids[ $neon_bm_id ] ) ) {
							continue;
						}
						$neon_ungrouped[] = $neon_bm;
					}
					if ( ! empty( $neon_ungrouped ) ) {
						$neon_groups[] = array(
							'id'          => 'links-group-other',
							'name'        => _x( 'Other', 'uncategorized link group heading', 'neon' ),
							'description' => '',
							'items'       => $neon_ungrouped,
						);
					}
				}
			}
		}
	}

	$neon_has_native_links = ! empty( $neon_groups );
	$neon_group_count      = count( $neon_groups );
	$neon_show_jump        = $neon_group_count > 1;

	$neon_colophon_items = array();
	if ( $neon_has_native_links ) {
		$neon_colophon_items[] = array(
			'label' => __( 'Sites', 'neon' ),
			'value' => number_format_i18n( $neon_total_links ),
		);
		if ( $neon_group_count > 1 ) {
			$neon_colophon_items[] = array(
				'label' => __( 'Groups', 'neon' ),
				'value' => number_format_i18n( $neon_group_count ),
			);
		}
		if ( $neon_rss_count > 0 ) {
			$neon_colophon_items[] = array(
				'label' => __( 'Feeds', 'neon' ),
				'value' => number_format_i18n( $neon_rss_count ),
			);
		}
		if ( 1 === count( $neon_colophon_items ) % 2 ) {
			$neon_colophon_items[] = array(
				'label' => __( 'Updated', 'neon' ),
				'value' => (string) get_the_modified_date( $neon_date_format ),
			);
		}
	}
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'links-page' ); ?>>
			<header class="links-head<?php echo ! empty( $neon_colophon_items ) ? ' has-stats' : ''; ?>">
				<div class="links-head-main">
					<p class="neon-eyebrow">
						<span class="neon-eyebrow-mark" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Links', 'neon' ); ?></span>
					</p>
					<h1 class="section-title"><?php the_title(); ?></h1>

					<?php if ( $neon_has_excerpt ) : ?>
						<div class="section-desc"><?php the_excerpt(); ?></div>
					<?php endif; ?>
				</div>

				<?php if ( ! empty( $neon_colophon_items ) ) : ?>
					<dl class="links-colophon">
						<?php foreach ( $neon_colophon_items as $neon_stat ) : ?>
							<div class="links-colophon-item">
								<dt><?php echo esc_html( $neon_stat['label'] ); ?></dt>
								<dd><?php echo esc_html( $neon_stat['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</header>

			<?php if ( $neon_locked ) : ?>
				<div class="neon-prose single-column links-locked">
					<?php the_content(); ?>
				</div>
			<?php else : ?>
				<?php if ( $neon_show_jump ) : ?>
					<nav class="links-jump-bar" aria-label="<?php esc_attr_e( 'Link groups', 'neon' ); ?>">
						<?php
						$neon_jump_idx = 0;
						foreach ( $neon_groups as $neon_group ) :
							++$neon_jump_idx;
							$neon_jump_cnt = count( $neon_group['items'] );
							?>
							<a class="links-jump-link" href="#<?php echo esc_attr( $neon_group['id'] ); ?>">
								<span class="links-jump-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $neon_jump_idx ) ); ?></span>
								<span class="links-jump-name"><?php echo esc_html( $neon_group['name'] ); ?></span>
								<span class="links-jump-count"><?php echo esc_html( sprintf( '%02d', $neon_jump_cnt ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php if ( $neon_has_native_links ) : ?>
					<div class="links-groups<?php echo ( 1 === $neon_group_count && '' === $neon_groups[0]['name'] ) ? ' is-flat' : ''; ?>">
						<?php
						$neon_group_idx = 0;
						foreach ( $neon_groups as $neon_group ) :
							++$neon_group_idx;
							$neon_item_count = count( $neon_group['items'] );
							$neon_has_ghead  = '' !== $neon_group['name'];
							?>
							<section
								id="<?php echo esc_attr( $neon_group['id'] ); ?>"
								class="links-group"
								<?php if ( $neon_has_ghead ) : ?>
									aria-labelledby="<?php echo esc_attr( $neon_group['id'] . '-heading' ); ?>"
								<?php endif; ?>
							>
								<?php if ( $neon_has_ghead ) : ?>
									<header class="links-group-head">
										<div class="links-group-heading">
											<span class="links-group-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $neon_group_idx ) ); ?></span>
											<h2 id="<?php echo esc_attr( $neon_group['id'] . '-heading' ); ?>" class="links-group-title"><?php echo esc_html( $neon_group['name'] ); ?></h2>
										</div>
										<span class="links-group-count">
											<?php
											printf(
												/* translators: %s: formatted count of sites in this link group */
												esc_html( _n( '%s site', '%s sites', $neon_item_count, 'neon' ) ),
												esc_html( number_format_i18n( $neon_item_count ) )
											);
											?>
										</span>
										<?php if ( '' !== $neon_group['description'] ) : ?>
											<p class="links-group-desc"><?php echo esc_html( $neon_group['description'] ); ?></p>
										<?php endif; ?>
									</header>
								<?php endif; ?>

								<ul class="links-directory">
									<?php
									foreach ( $neon_group['items'] as $neon_bm ) :
										$neon_url      = esc_url( trim( (string) $neon_bm->link_url ) );
										$neon_name     = trim( html_entity_decode( (string) ( $neon_bm->link_name ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
										$neon_desc     = trim( html_entity_decode( (string) ( $neon_bm->link_description ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
										$neon_raw_host = (string) wp_parse_url( $neon_url, PHP_URL_HOST );
										$neon_host     = (string) preg_replace( '/^www\./i', '', $neon_raw_host );
										$neon_display  = '' !== $neon_name ? $neon_name : $neon_host;
										$neon_rss_raw  = trim( (string) ( $neon_bm->link_rss ?? '' ) );
										$neon_rss_url  = '' !== $neon_rss_raw ? esc_url_raw( $neon_rss_raw, array( 'http', 'https' ) ) : '';
										$neon_img_raw  = trim( (string) ( $neon_bm->link_image ?? '' ) );
										$neon_img_url  = '';
										if ( '' !== $neon_img_raw && ( 1 === preg_match( '#^https?://#i', $neon_img_raw ) || ( str_starts_with( $neon_img_raw, '/' ) && ! str_starts_with( $neon_img_raw, '//' ) ) ) ) {
											$neon_img_url = esc_url( $neon_img_raw, array( 'http', 'https' ) );
										}

										$neon_initial = '·';
										if ( '' === $neon_img_url && '' !== $neon_display ) {
											$neon_first   = function_exists( 'mb_substr' ) ? mb_substr( $neon_display, 0, 1, 'UTF-8' ) : substr( $neon_display, 0, 1 );
											$neon_initial = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $neon_first, 'UTF-8' ) : strtoupper( $neon_first );
										}

										$neon_raw_target = trim( (string) ( $neon_bm->link_target ?? '' ) );
										if ( '_none' === $neon_raw_target ) {
											$neon_target = '';
										} elseif ( in_array( $neon_raw_target, array( '_blank', '_top', '_self' ), true ) ) {
											$neon_target = $neon_raw_target;
										} else {
											$neon_target = '_blank';
										}

										$neon_rel_tokens = array();
										$neon_raw_rel    = trim( (string) ( $neon_bm->link_rel ?? '' ) );
										if ( '' !== $neon_raw_rel ) {
											$neon_parts = preg_split( '/\s+/', $neon_raw_rel );
											if ( is_array( $neon_parts ) ) {
												foreach ( $neon_parts as $neon_token ) {
													$neon_clean_token = strtolower( (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', $neon_token ) );
													if ( '' !== $neon_clean_token ) {
														$neon_rel_tokens[] = $neon_clean_token;
													}
												}
											}
										}
										if ( '_blank' === $neon_target ) {
											$neon_rel_tokens[] = 'noopener';
											$neon_rel_tokens[] = 'noreferrer';
										}
										$neon_rel_attr    = implode( ' ', array_values( array_unique( $neon_rel_tokens ) ) );
										$neon_target_attr = '' !== $neon_target ? ' target="' . esc_attr( $neon_target ) . '"' : '';
										$neon_rel_html    = '' !== $neon_rel_attr ? ' rel="' . esc_attr( $neon_rel_attr ) . '"' : '';
										$neon_has_desc    = '' !== $neon_desc;
										?>
										<li class="links-card<?php echo $neon_has_desc ? '' : ' has-no-desc'; ?>">
											<span class="links-card-mark" aria-hidden="true">
												<?php if ( '' !== $neon_img_url ) : ?>
													<img class="neon-avatar-img" src="<?php echo $neon_img_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above with esc_url(). ?>" alt="" width="40" height="40" loading="lazy" decoding="async">
												<?php else : ?>
													<span class="links-card-monogram"><?php echo esc_html( $neon_initial ); ?></span>
												<?php endif; ?>
											</span>

											<div class="links-card-body">
												<div class="links-card-head">
													<a
														class="links-card-name"
														href="<?php echo $neon_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above with esc_url(). ?>"
														<?php echo $neon_target_attr . $neon_rel_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above with esc_attr(). ?>
													><?php echo esc_html( $neon_display ); ?></a>

													<span class="links-card-tail">
														<?php if ( '' !== $neon_host ) : ?>
															<span class="links-card-host"><?php echo esc_html( $neon_host ); ?></span>
														<?php endif; ?>
														<?php if ( '' !== $neon_rss_url ) : ?>
															<a
																class="links-card-rss"
																href="<?php echo esc_url( $neon_rss_url ); ?>"
																type="application/rss+xml"
																target="_blank"
																rel="noopener noreferrer"
																aria-label="<?php echo esc_attr( sprintf( /* translators: %s: linked site name */ __( '%s RSS feed', 'neon' ), $neon_display ) ); ?>"
																title="<?php esc_attr_e( 'RSS Feed', 'neon' ); ?>"
															>
																<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="5.6" cy="18.4" r="1.4" fill="currentColor" stroke="none"/><path d="M4.6 11.6a7.8 7.8 0 0 1 7.8 7.8"/><path d="M4.6 5a14.4 14.4 0 0 1 14.4 14.4"/></svg>
															</a>
														<?php endif; ?>
														<span class="links-card-arrow" aria-hidden="true"><?php echo $neon_ext_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></span>
													</span>
												</div>

												<?php if ( $neon_has_desc ) : ?>
													<p class="links-card-desc"><?php echo esc_html( $neon_desc ); ?></p>
												<?php endif; ?>
											</div>
										</li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $neon_content_raw ) : ?>
					<div class="neon-prose neon-links-prose<?php echo $neon_has_native_links ? ' neon-links-prose--after' : ''; ?>">
						<?php the_content(); ?>
					</div>
				<?php elseif ( ! $neon_has_native_links ) : ?>
					<p class="empty-state-desc">
						<?php esc_html_e( 'Add headings and ordinary unordered lists in the page editor (each item written as “Site Link — short note”) to render a clean directory with no extra plugins.', 'neon' ); ?>
					</p>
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
					<div class="single-column links-comments">
						<?php comments_template(); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
