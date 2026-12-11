<?php
/**
 * Template Name: Archives
 * Description: Chronological post ledger with year navigation and a collapsible taxonomy index.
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
	$neon_intro_body  = trim( (string) get_the_content() );
	$neon_arrow       = neon_get_icon( 'arrow-forward' );
	$neon_cats_url    = $neon_locked ? '' : neon_get_template_page_url( 'page-templates/template-categories.php' );
	$neon_date_format = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_status_lbl  = _x( 'Status', 'post format label', 'neon' );

	$neon_categories   = array();
	$neon_tags         = array();
	$neon_grouped      = array();
	$neon_year_totals  = array();
	$neon_status_count = 0;
	$neon_status_url   = '';
	$neon_total_posts  = 0;
	$neon_total_words  = 0;
	$neon_first_year   = (int) current_time( 'Y' );
	$neon_last_year    = $neon_first_year;

	if ( ! $neon_locked ) {
		$neon_categories = get_categories(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
			)
		);
		$neon_tags       = get_tags(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
				'number'     => 48,
			)
		);

		$neon_all_posts = new WP_Query(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
			)
		);

		if ( ! empty( $neon_all_posts->posts ) ) {
			$neon_total_posts = count( $neon_all_posts->posts );
			$neon_first_post  = $neon_all_posts->posts[ $neon_total_posts - 1 ] ?? null;
			$neon_last_post   = $neon_all_posts->posts[0] ?? null;
			if ( $neon_first_post instanceof WP_Post ) {
				$neon_first_year = (int) mysql2date( 'Y', $neon_first_post->post_date );
			}
			if ( $neon_last_post instanceof WP_Post ) {
				$neon_last_year = (int) mysql2date( 'Y', $neon_last_post->post_date );
			}

			foreach ( $neon_all_posts->posts as $neon_item ) {
				if ( ! $neon_item instanceof WP_Post ) {
					continue;
				}
				$neon_year  = (string) mysql2date( 'Y', $neon_item->post_date );
				$neon_month = (string) mysql2date( 'm', $neon_item->post_date );
				$neon_wc    = neon_word_counts( $neon_item->ID );
				$neon_words = $neon_wc['cjk'] + $neon_wc['latin'];

				$neon_grouped[ $neon_year ][ $neon_month ][] = $neon_item;
				$neon_year_totals[ $neon_year ]              = ( $neon_year_totals[ $neon_year ] ?? 0 ) + 1;
				$neon_total_words                            += $neon_words;

				if ( has_post_format( 'status', $neon_item ) ) {
					++$neon_status_count;
				}
			}
		}

		if ( $neon_status_count > 0 ) {
			$neon_raw_status_url = get_post_format_link( 'status' );
			if ( is_string( $neon_raw_status_url ) ) {
				$neon_status_url = $neon_raw_status_url;
			}
		}
	}

	$neon_span = $neon_total_posts > 0
		? ( $neon_first_year === $neon_last_year
			? (string) $neon_last_year
			: sprintf( '%d–%d', $neon_first_year, $neon_last_year ) )
		: '—';

	$neon_words_display = neon_format_word_total( $neon_total_words );
	$neon_has_cats      = ! empty( $neon_categories ) || '' !== $neon_status_url;
	$neon_has_tags      = is_array( $neon_tags ) && ! empty( $neon_tags );
	$neon_has_tax       = $neon_has_cats || $neon_has_tags;
	$neon_has_year_nav  = count( $neon_year_totals ) > 1;
	?>
	<div class="neon-sheet">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'archives-page' ); ?>>
			<header class="archives-head<?php echo ! $neon_locked ? ' has-stats' : ''; ?>">
				<div class="archives-head-main">
					<p class="neon-eyebrow">
						<span class="neon-eyebrow-mark" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Archives', 'neon' ); ?></span>
					</p>
					<h1 class="section-title"><?php the_title(); ?></h1>

					<?php if ( $neon_has_excerpt ) : ?>
						<div class="section-desc"><?php the_excerpt(); ?></div>
					<?php endif; ?>

					<?php if ( '' !== $neon_cats_url ) : ?>
						<div class="section-header-foot">
							<a href="<?php echo esc_url( $neon_cats_url ); ?>">
								<?php esc_html_e( 'Browse all categories', 'neon' ); ?> <?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
							</a>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( ! $neon_locked ) : ?>
					<dl class="archives-colophon" aria-label="<?php esc_attr_e( 'Site statistics', 'neon' ); ?>">
						<div class="archives-colophon-item">
							<dt><?php esc_html_e( 'Essays', 'neon' ); ?></dt>
							<dd class="archives-stat-val"><?php echo esc_html( number_format_i18n( $neon_total_posts ) ); ?></dd>
						</div>
						<div class="archives-colophon-item">
							<dt><?php esc_html_e( 'Total words', 'neon' ); ?></dt>
							<dd class="archives-stat-val"><?php echo esc_html( $neon_words_display ); ?></dd>
						</div>
						<div class="archives-colophon-item">
							<dt><?php esc_html_e( 'Categories', 'neon' ); ?></dt>
							<dd class="archives-stat-val"><?php echo esc_html( number_format_i18n( count( $neon_categories ) ) ); ?></dd>
						</div>
						<div class="archives-colophon-item">
							<dt><?php esc_html_e( 'Span', 'neon' ); ?></dt>
							<dd class="archives-stat-val"><?php echo esc_html( $neon_span ); ?></dd>
						</div>
					</dl>
				<?php endif; ?>
			</header>

			<?php if ( $neon_locked ) : ?>
				<div class="neon-prose single-column archives-locked">
					<?php the_content(); ?>
				</div>
			<?php else : ?>
				<?php if ( $neon_has_tax ) : ?>
					<details class="archives-index-drawer">
						<summary class="archives-index-summary">
							<span class="archives-index-label"><?php esc_html_e( 'Category and tag index', 'neon' ); ?></span>
							<span class="archives-index-meta">
								<?php if ( ! empty( $neon_categories ) ) : ?>
									<span>
										<?php
										printf(
											/* translators: %s: formatted category count */
											esc_html( _n( '%s category', '%s categories', count( $neon_categories ), 'neon' ) ),
											esc_html( number_format_i18n( count( $neon_categories ) ) )
										);
										?>
									</span>
								<?php endif; ?>
								<?php if ( ! empty( $neon_categories ) && $neon_has_tags ) : ?>
									<span class="neon-meta-sep" aria-hidden="true">·</span>
								<?php endif; ?>
								<?php if ( $neon_has_tags ) : ?>
									<span>
										<?php
										printf(
											/* translators: %s: formatted tag count */
											esc_html( _n( '%s tag', '%s tags', count( $neon_tags ), 'neon' ) ),
											esc_html( number_format_i18n( count( $neon_tags ) ) )
										);
										?>
									</span>
								<?php endif; ?>
							</span>
						</summary>
						<div class="archives-index-panel<?php echo ( $neon_has_cats && $neon_has_tags ) ? ' has-two-cols' : ''; ?>">
							<?php if ( $neon_has_cats ) : ?>
								<section class="archives-index-group">
									<h2 class="archives-rail-title"><?php esc_html_e( 'Categories', 'neon' ); ?></h2>
									<ul class="archives-cat-list">
										<?php foreach ( $neon_categories as $neon_cat ) : ?>
											<li>
												<a href="<?php echo esc_url( get_category_link( $neon_cat ) ); ?>">
													<span class="archives-cat-name"><?php echo esc_html( $neon_cat->name ); ?></span>
													<span class="archives-cat-leader" aria-hidden="true"></span>
													<span class="archives-cat-count"><?php echo esc_html( number_format_i18n( (int) $neon_cat->count ) ); ?></span>
												</a>
											</li>
										<?php endforeach; ?>
										<?php if ( '' !== $neon_status_url ) : ?>
											<li class="is-status-link">
												<a href="<?php echo esc_url( $neon_status_url ); ?>">
													<span class="archives-cat-name"><span class="entry-status-dot" aria-hidden="true"></span><?php echo esc_html( $neon_status_lbl ); ?></span>
													<span class="archives-cat-leader" aria-hidden="true"></span>
													<span class="archives-cat-count"><?php echo esc_html( number_format_i18n( $neon_status_count ) ); ?></span>
												</a>
											</li>
										<?php endif; ?>
									</ul>
								</section>
							<?php endif; ?>

							<?php if ( $neon_has_tags ) : ?>
								<section class="archives-index-group">
									<h2 class="archives-rail-title"><?php esc_html_e( 'Tags', 'neon' ); ?></h2>
									<ul class="archives-tag-list">
										<?php foreach ( $neon_tags as $neon_tag ) : ?>
											<li>
												<a href="<?php echo esc_url( get_tag_link( $neon_tag ) ); ?>">#<?php echo esc_html( $neon_tag->name ); ?><span class="archives-tag-count"><?php echo esc_html( (string) $neon_tag->count ); ?></span></a>
											</li>
										<?php endforeach; ?>
									</ul>
								</section>
							<?php endif; ?>
						</div>
					</details>
				<?php endif; ?>

				<?php if ( ! empty( $neon_grouped ) ) : ?>
					<?php if ( $neon_has_year_nav ) : ?>
					<div class="archives-layout">
						<nav class="archives-cadence" aria-label="<?php esc_attr_e( 'Jump to year', 'neon' ); ?>">
							<?php foreach ( $neon_year_totals as $neon_year_key => $neon_year_cnt ) : ?>
								<a class="archives-cadence-link" href="#catalog-<?php echo esc_attr( (string) $neon_year_key ); ?>">
									<span class="archives-cadence-year"><?php echo esc_html( (string) $neon_year_key ); ?></span>
									<span class="archives-cadence-count"><?php echo esc_html( sprintf( '%02d', $neon_year_cnt ) ); ?></span>
								</a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
					<div class="archives-ledger">
						<?php
						global $post;
						$neon_original_post = $post;

						foreach ( $neon_grouped as $neon_year => $neon_months ) :
						?>
							<section id="catalog-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year" aria-labelledby="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>">
								<header class="archives-year-head">
									<h2 id="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year-num">
										<?php echo esc_html( (string) $neon_year ); ?>
									</h2>
								</header>

								<div class="archives-months">
									<?php foreach ( $neon_months as $neon_month => $neon_month_posts ) : ?>
										<div class="archives-month">
											<h3 class="archives-month-heading">
												<time datetime="<?php echo esc_attr( sprintf( '%s-%02d', $neon_year, $neon_month ) ); ?>">
													<?php echo esc_html( get_the_date( 'M', $neon_month_posts[0] ) ); ?>
												</time>
											</h3>

											<ul class="archives-folio">
												<?php
												foreach ( $neon_month_posts as $post ) :
													setup_postdata( $post );
													$neon_is_status = has_post_format( 'status' );
													?>
													<li class="archives-entry<?php echo $neon_is_status ? ' is-status' : ''; ?>">
														<a class="archives-entry-link" href="<?php the_permalink(); ?>">
														<time class="archives-entry-day" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
																<span class="screen-reader-text"><?php echo esc_html( get_the_date( $neon_date_format ) ); ?></span>
																<span aria-hidden="true"><?php echo esc_html( get_the_date( 'd' ) ); ?></span>
															</time>

															<span class="archives-entry-title">
																<?php if ( $neon_is_status ) : ?>
																	<span class="index-status-dot" aria-hidden="true"></span>
																	<span class="screen-reader-text"><?php echo esc_html( $neon_status_lbl ); ?></span>
																<?php endif; ?>
																<span class="archives-entry-title-text"><?php echo esc_html( neon_get_post_label() ); ?></span>
															</span>
														</a>
													</li>
												<?php endforeach; ?>
											</ul>
										</div>
									<?php endforeach; ?>
								</div>
							</section>
						<?php
						endforeach;

						$post = $neon_original_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring page loop post.
						if ( $post instanceof WP_Post ) {
							setup_postdata( $post );
						}
						?>
					</div>
					<?php if ( $neon_has_year_nav ) : ?>
					</div>
					<?php endif; ?>
				<?php else : ?>
					<?php get_template_part( 'template-parts/content', 'none' ); ?>
				<?php endif; ?>

				<?php if ( '' !== $neon_intro_body ) : ?>
					<div class="single-column archives-prose">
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
					<div class="single-column archives-comments">
						<?php comments_template(); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
