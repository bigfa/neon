<?php
/**
 * Template Name: Archives
 * Description: Editorial chronological catalogue with typographic year jump strip, collapsible taxonomy index, 12-month activity dots and two-column washi almanac folio.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$neon_month_names = array(
	'01' => 'January',
	'02' => 'February',
	'03' => 'March',
	'04' => 'April',
	'05' => 'May',
	'06' => 'June',
	'07' => 'July',
	'08' => 'August',
	'09' => 'September',
	'10' => 'October',
	'11' => 'November',
	'12' => 'December',
);

while ( have_posts() ) :
	the_post();

	$neon_locked      = post_password_required();
	$neon_has_excerpt = ! $neon_locked && has_excerpt();
	$neon_intro_body  = trim( (string) get_the_content() );
	$neon_arrow       = neon_get_icon( 'arrow-forward' );
	$neon_cats_url    = $neon_locked ? '' : neon_get_template_page_url( 'page-templates/template-categories.php' );
	$neon_date_format = _x( 'Y.m.d', 'post date format', 'neon' );
	$neon_time_format = _x( 'H:i', 'short time format for status notes', 'neon' );
	$neon_status_lbl  = _x( 'Status', 'post format label', 'neon' );

	$neon_categories   = array();
	$neon_tags         = array();
	$neon_grouped      = array();
	$neon_year_totals  = array();
	$neon_year_words   = array();
	$neon_post_words   = array();
	$neon_post_mins    = array();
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
				$neon_year_words[ $neon_year ]               = ( $neon_year_words[ $neon_year ] ?? 0 ) + $neon_words;
				$neon_total_words                           += $neon_words;
				$neon_post_words[ $neon_item->ID ]           = $neon_words;
				$neon_post_mins[ $neon_item->ID ]            = max( 1, (int) ceil( ( $neon_wc['cjk'] / 350 ) + ( $neon_wc['latin'] / 220 ) ) );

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
				<?php if ( count( $neon_year_totals ) > 1 ) : ?>
					<nav class="archives-cadence" aria-label="<?php esc_attr_e( 'Jump to year', 'neon' ); ?>">
						<?php foreach ( $neon_year_totals as $neon_year_key => $neon_year_cnt ) : ?>
							<a class="archives-cadence-link" href="#catalog-<?php echo esc_attr( (string) $neon_year_key ); ?>">
								<span class="archives-cadence-year"><?php echo esc_html( (string) $neon_year_key ); ?></span>
								<span class="archives-cadence-count"><?php echo esc_html( sprintf( '%02d', $neon_year_cnt ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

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
					<div class="archives-ledger">
						<?php
						global $post;
						$neon_original_post = $post;

						foreach ( $neon_grouped as $neon_year => $neon_months ) :
							$neon_year_total = (int) ( $neon_year_totals[ $neon_year ] ?? 0 );
							$neon_yr_words   = (int) ( $neon_year_words[ $neon_year ] ?? 0 );
							?>
							<section id="catalog-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year" aria-labelledby="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>">
								<header class="archives-year-head">
									<h2 id="catalog-heading-<?php echo esc_attr( (string) $neon_year ); ?>" class="archives-year-num">
										<?php echo esc_html( (string) $neon_year ); ?>
									</h2>

									<div class="archives-year-meta">
										<span class="archives-year-dots" aria-hidden="true">
											<?php
											foreach ( $neon_month_names as $neon_m_key => $neon_m_label ) :
												$neon_m_active = isset( $neon_months[ $neon_m_key ] );
												?>
												<span class="archives-year-dot<?php echo $neon_m_active ? ' is-active' : ''; ?>"></span>
											<?php endforeach; ?>
										</span>
										<span class="archives-year-count">
											<?php
											printf(
												/* translators: %d: post count in this year */
												esc_html( _n( '%d essay', '%d essays', $neon_year_total, 'neon' ) ),
												$neon_year_total
											);
											if ( $neon_yr_words > 0 ) :
												echo '<span class="neon-meta-sep" aria-hidden="true">·</span>';
												printf(
													/* translators: %s: formatted word/character count */
													esc_html( _n( '%s word', '%s words', $neon_yr_words, 'neon' ) ),
													esc_html( neon_format_word_total( $neon_yr_words ) )
												);
											endif;
											?>
										</span>
									</div>
								</header>

								<div class="archives-months">
									<?php
									foreach ( $neon_months as $neon_month => $neon_month_posts ) :
										$neon_m_str    = str_pad( (string) $neon_month, 2, '0', STR_PAD_LEFT );
										$neon_m_name   = $neon_month_names[ $neon_m_str ] ?? '';
										$neon_m_cnt    = count( $neon_month_posts );
										$neon_is_one   = 1 === $neon_m_cnt;
										?>
										<div class="archives-month<?php echo $neon_is_one ? ' is-single' : ''; ?>">
											<div class="archives-month-stamp" aria-hidden="true">
												<div class="archives-month-sticky">
													<span class="archives-month-num"><?php echo esc_html( $neon_m_str ); ?></span>
													<?php if ( '' !== $neon_m_name ) : ?>
														<span class="archives-month-name"><?php echo esc_html( $neon_m_name ); ?></span>
													<?php endif; ?>
													<span class="archives-month-cnt">
														<?php
														printf(
															/* translators: %d: post count in this year */
															esc_html( _n( '%d essay', '%d essays', $neon_m_cnt, 'neon' ) ),
															$neon_m_cnt
														);
														?>
													</span>
												</div>
											</div>

											<ul class="archives-folio">
												<?php
												foreach ( $neon_month_posts as $post ) :
													setup_postdata( $post );
													$neon_pid       = (int) get_the_ID();
													$neon_day       = (string) get_the_date( 'd' );
													$neon_is_status = has_post_format( 'status' );
													$neon_primary   = $neon_is_status ? null : neon_get_primary_category();
													$neon_serial    = $neon_is_status ? '' : neon_get_post_serial( $neon_pid );
													$neon_p_words   = (int) ( $neon_post_words[ $neon_pid ] ?? 0 );
													$neon_mins      = (int) ( $neon_post_mins[ $neon_pid ] ?? 1 );
													$neon_cat_label = $neon_is_status
														? $neon_status_lbl
														: ( $neon_primary instanceof WP_Term ? $neon_primary->name : __( 'Essay', 'neon' ) );
													$neon_tag_right = $neon_is_status ? (string) get_the_date( $neon_time_format ) : $neon_serial;
													?>
													<li class="archives-entry<?php echo $neon_is_status ? ' is-status' : ''; ?>">
														<a class="archives-entry-link" href="<?php the_permalink(); ?>">
															<time class="archives-entry-day" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
																<span class="screen-reader-text"><?php echo esc_html( get_the_date( $neon_date_format ) ); ?></span>
																<span aria-hidden="true"><?php echo esc_html( $neon_day ); ?></span>
															</time>

															<span class="archives-entry-head">
																<span class="archives-entry-title"><?php if ( $neon_is_status ) : ?><span class="entry-status-dot" aria-hidden="true"></span><?php endif; ?><?php echo esc_html( neon_get_post_label() ); ?></span>
																<?php if ( '' !== $neon_tag_right ) : ?>
																	<span class="archives-entry-serial"><?php echo esc_html( $neon_tag_right ); ?></span>
																<?php endif; ?>
															</span>

															<span class="archives-entry-sub">
																<span class="archives-entry-cat"><?php echo esc_html( $neon_cat_label ); ?></span>
																<?php if ( ! $neon_is_status ) : ?>
																	<?php if ( $neon_p_words > 0 ) : ?>
																		<span class="neon-meta-sep" aria-hidden="true">·</span>
																		<span>
																			<?php
																			printf(
																				/* translators: %s: formatted word/character count */
																				esc_html( _n( '%s word', '%s words', $neon_p_words, 'neon' ) ),
																				esc_html( neon_format_word_total( $neon_p_words ) )
																			);
																			?>
																		</span>
																	<?php endif; ?>
																	<span class="neon-meta-sep" aria-hidden="true">·</span>
																	<span>
																		<?php
																		printf(
																			/* translators: %d: compact reading duration in minutes */
																			esc_html_x( '%d min', 'compact reading time in archives card', 'neon' ),
																			$neon_mins
																		);
																		?>
																	</span>
																<?php endif; ?>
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
