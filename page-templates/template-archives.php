<?php
/**
 * Template Name: Archives
 * Description: Complete chronological post catalogue grouped by year, with summary statistics and category/tag indexes.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $multipage;

while ( have_posts() ) :
	the_post();

	$neon_locked      = post_password_required();
	$neon_has_excerpt = ! $neon_locked && has_excerpt();
	$neon_intro_body  = trim( (string) get_the_content() );

	$neon_categories   = array();
	$neon_tags         = array();
	$neon_grouped      = array();
	$neon_year_totals  = array();
	$neon_max_in_year  = 1;
	$neon_status_count = 0;
	$neon_status_url   = '';
	$neon_stats        = array(
		'posts'      => 0,
		'words'      => 0,
		'categories' => 0,
		'first_year' => 0,
		'last_year'  => 0,
	);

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
				'number'     => 36,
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
		$neon_stats     = neon_get_archive_stats( $neon_all_posts->posts );

		if ( ! empty( $neon_all_posts->posts ) ) {
			foreach ( $neon_all_posts->posts as $neon_item ) {
				if ( ! $neon_item instanceof WP_Post ) {
					continue;
				}
				$neon_year  = (string) mysql2date( 'Y', $neon_item->post_date );
				$neon_month = (string) mysql2date( 'm', $neon_item->post_date );

				$neon_grouped[ $neon_year ][ $neon_month ][] = $neon_item;
				$neon_year_totals[ $neon_year ]              = ( $neon_year_totals[ $neon_year ] ?? 0 ) + 1;

				if ( has_post_format( 'status', $neon_item ) ) {
					++$neon_status_count;
				}
			}
			if ( ! empty( $neon_year_totals ) ) {
				$neon_max_in_year = max( 1, max( $neon_year_totals ) );
			}
		}

		if ( $neon_status_count > 0 ) {
			$neon_raw_status_url = get_post_format_link( 'status' );
			if ( is_string( $neon_raw_status_url ) ) {
				$neon_status_url = $neon_raw_status_url;
			}
		}
	}

	$neon_span = $neon_stats['posts'] > 0
		? ( $neon_stats['first_year'] === $neon_stats['last_year']
			? (string) $neon_stats['last_year']
			: sprintf( '%d–%d', $neon_stats['first_year'], $neon_stats['last_year'] ) )
		: '—';

	$neon_words_display = neon_format_word_total( (int) $neon_stats['words'] );
	$neon_has_tags      = is_array( $neon_tags ) && ! empty( $neon_tags );
	$neon_has_tax       = ! empty( $neon_categories ) || $neon_has_tags || '' !== $neon_status_url;
	$neon_has_rail      = ! empty( $neon_grouped ) || $neon_has_tax;
	$neon_tags_open     = $neon_has_tags && count( $neon_tags ) <= 14;
	?>
	<div class="neon-sheet">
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
				<?php if ( $neon_locked || ( '' !== $neon_intro_body && ( ! $neon_has_excerpt || $multipage ) ) ) : ?>
					<div class="section-desc"><?php the_content(); ?></div>
				<?php endif; ?>

				<?php
				wp_link_pages(
					array(
						'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page pagination', 'neon' ) . '"><span>' . esc_html__( 'Pages:', 'neon' ) . '</span>',
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php if ( ! $neon_locked ) : ?>
				<dl class="archives-colophon" aria-label="<?php esc_attr_e( 'Site statistics', 'neon' ); ?>">
					<div class="archives-colophon-item">
						<dt><?php esc_html_e( 'Essays', 'neon' ); ?></dt>
						<dd class="archives-stat-val"><?php echo esc_html( number_format_i18n( $neon_stats['posts'] ) ); ?></dd>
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

		<?php if ( ! $neon_locked ) : ?>
			<?php if ( ! empty( $neon_grouped ) && count( $neon_grouped ) > 1 ) : ?>
				<nav class="archives-mobile-years" aria-label="<?php esc_attr_e( 'Jump to year', 'neon' ); ?>">
					<?php foreach ( $neon_year_totals as $neon_year_key => $neon_year_cnt ) : ?>
						<a class="archives-mobile-year-link" href="#catalog-<?php echo esc_attr( (string) $neon_year_key ); ?>">
							<span><?php echo esc_html( (string) $neon_year_key ); ?></span>
							<span class="archives-mobile-year-cnt"><?php echo esc_html( (string) $neon_year_cnt ); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<?php if ( $neon_has_tax ) : ?>
				<details class="archives-mobile-index">
					<summary class="archives-mobile-summary">
						<span><?php esc_html_e( 'Category and tag index', 'neon' ); ?></span>
					</summary>
					<div class="archives-mobile-index-body">
						<?php if ( ! empty( $neon_categories ) || '' !== $neon_status_url ) : ?>
							<div class="archives-mobile-tax-group">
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
												<span class="archives-cat-name"><span class="entry-status-dot" aria-hidden="true"></span><?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?></span>
												<span class="archives-cat-leader" aria-hidden="true"></span>
												<span class="archives-cat-count"><?php echo esc_html( number_format_i18n( $neon_status_count ) ); ?></span>
											</a>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ( $neon_has_tags ) : ?>
							<div class="archives-mobile-tax-group">
								<h2 class="archives-rail-title"><?php esc_html_e( 'Tags', 'neon' ); ?></h2>
								<ul class="archives-tag-list">
									<?php foreach ( $neon_tags as $neon_tag ) : ?>
										<li>
											<a href="<?php echo esc_url( get_tag_link( $neon_tag ) ); ?>">#<?php echo esc_html( $neon_tag->name ); ?><span class="archives-tag-count"><?php echo esc_html( (string) $neon_tag->count ); ?></span></a>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>
				</details>
			<?php endif; ?>

			<?php if ( ! empty( $neon_grouped ) ) : ?>
				<div class="archives-stage<?php echo $neon_has_rail ? ' has-rail' : ''; ?>">
					<div class="archives-ledger">
						<?php
						global $post;
						$neon_original_post = $post;

						foreach ( $neon_grouped as $neon_year => $neon_months ) :
							$neon_year_total = $neon_year_totals[ $neon_year ] ?? 0;
							?>
							<section id="catalog-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year" aria-labelledby="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>">
								<header class="archives-year-head">
									<h2 id="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year-num">
										<?php echo esc_html( (string) $neon_year ); ?>
									</h2>
									<span class="archives-year-count">
										<?php
										printf(
											/* translators: %d: post count in this year */
											esc_html( _n( '%d essay', '%d essays', $neon_year_total, 'neon' ) ),
											(int) $neon_year_total
										);
										?>
									</span>
								</header>

								<div class="archives-months">
									<?php foreach ( $neon_months as $neon_month => $neon_month_posts ) : ?>
										<div class="archives-month">
											<div class="archives-month-stamp" aria-hidden="true">
												<span class="archives-month-num"><?php echo esc_html( (string) $neon_month ); ?></span>
											</div>
											<ul class="archives-entry-list">
												<?php
												foreach ( $neon_month_posts as $post ) :
													setup_postdata( $post );
													$neon_is_status = has_post_format( 'status' );
													$neon_primary   = $neon_is_status ? null : neon_get_primary_category();
													$neon_row_meta  = $neon_is_status
														? _x( 'Status', 'post format label', 'neon' )
														: ( $neon_primary instanceof WP_Term ? $neon_primary->name : '' );
													?>
													<li class="archives-entry<?php echo $neon_is_status ? ' is-status' : ''; ?>">
														<a class="archives-entry-link" href="<?php the_permalink(); ?>">
															<time class="archives-entry-day" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
																<span class="screen-reader-text"><?php echo esc_html( get_the_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) ); ?></span>
																<span aria-hidden="true"><?php echo esc_html( get_the_date( 'd' ) ); ?></span>
															</time>
															<span class="archives-entry-title">
																<?php if ( $neon_is_status ) : ?>
																	<span class="entry-status-dot" aria-hidden="true"></span>
																<?php endif; ?>
																<span><?php echo esc_html( neon_get_post_label() ); ?></span>
															</span>
															<?php if ( '' !== $neon_row_meta ) : ?>
																<span class="archives-entry-meta"><?php echo esc_html( $neon_row_meta ); ?></span>
															<?php endif; ?>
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

					<?php if ( $neon_has_rail ) : ?>
						<aside class="archives-rail" aria-label="<?php esc_attr_e( 'Category and tag index', 'neon' ); ?>">
							<div class="archives-rail-sticky">
								<section class="archives-rail-block">
									<h2 class="archives-rail-title"><?php esc_html_e( 'Year', 'neon' ); ?></h2>
									<nav aria-label="<?php esc_attr_e( 'Jump to year', 'neon' ); ?>">
										<ul class="archives-year-nav">
											<?php foreach ( $neon_year_totals as $neon_year_key => $neon_year_cnt ) : ?>
												<?php $neon_pct = (int) max( 10, round( ( $neon_year_cnt / $neon_max_in_year ) * 100 ) ); ?>
												<li>
													<a class="archives-year-link" href="#catalog-<?php echo esc_attr( (string) $neon_year_key ); ?>">
														<span class="archives-year-label"><?php echo esc_html( (string) $neon_year_key ); ?></span>
														<span class="archives-year-track" aria-hidden="true">
															<span class="archives-year-fill" style="width: <?php echo esc_attr( (string) $neon_pct ); ?>%;"></span>
														</span>
														<span class="archives-year-total"><?php echo esc_html( sprintf( '%02d', $neon_year_cnt ) ); ?></span>
													</a>
												</li>
											<?php endforeach; ?>
										</ul>
									</nav>
								</section>

								<?php if ( ! empty( $neon_categories ) || '' !== $neon_status_url ) : ?>
									<section class="archives-rail-block">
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
														<span class="archives-cat-name"><span class="entry-status-dot" aria-hidden="true"></span><?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?></span>
														<span class="archives-cat-leader" aria-hidden="true"></span>
														<span class="archives-cat-count"><?php echo esc_html( number_format_i18n( $neon_status_count ) ); ?></span>
													</a>
												</li>
											<?php endif; ?>
										</ul>
									</section>
								<?php endif; ?>

								<?php if ( $neon_has_tags ) : ?>
									<section class="archives-rail-block">
										<details class="archives-rail-tags"<?php echo $neon_tags_open ? ' open' : ''; ?>>
											<summary class="archives-rail-title archives-rail-tags-summary">
												<span><?php esc_html_e( 'Tags', 'neon' ); ?></span>
												<span class="archives-rail-tags-count"><?php echo esc_html( (string) count( $neon_tags ) ); ?></span>
											</summary>
											<ul class="archives-tag-list">
												<?php foreach ( $neon_tags as $neon_tag ) : ?>
													<li>
														<a href="<?php echo esc_url( get_tag_link( $neon_tag ) ); ?>">#<?php echo esc_html( $neon_tag->name ); ?><span class="archives-tag-count"><?php echo esc_html( (string) $neon_tag->count ); ?></span></a>
													</li>
												<?php endforeach; ?>
											</ul>
										</details>
									</section>
								<?php endif; ?>
							</div>
						</aside>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
