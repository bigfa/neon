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

while ( have_posts() ) :
	the_post();

	$neon_stats      = neon_get_archive_stats();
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

	$neon_grouped = array();
	if ( ! empty( $neon_all_posts->posts ) ) {
		foreach ( $neon_all_posts->posts as $neon_item ) {
			if ( $neon_item instanceof WP_Post ) {
				$neon_year                    = mysql2date( 'Y', $neon_item->post_date );
				$neon_grouped[ $neon_year ][] = $neon_item;
			}
		}
	}

	$neon_span = $neon_stats['posts'] > 0
		? ( $neon_stats['first_year'] === $neon_stats['last_year']
			? (string) $neon_stats['last_year']
			: sprintf( '%d–%d', $neon_stats['first_year'], $neon_stats['last_year'] ) )
		: '—';

	$neon_words_display = neon_format_word_total( (int) $neon_stats['words'] );

	$neon_intro_body = trim( (string) get_the_content() );
	?>
	<div class="neon-sheet">
		<header class="section-header">
			<p class="neon-eyebrow">
				<span class="neon-eyebrow-mark" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Archives', 'neon' ); ?></span>
			</p>
			<h1 class="section-title"><?php the_title(); ?></h1>

			<?php if ( has_excerpt() ) : ?>
				<div class="section-desc"><?php the_excerpt(); ?></div>
			<?php elseif ( '' !== $neon_intro_body ) : ?>
				<div class="section-desc"><?php the_content(); ?></div>
			<?php endif; ?>
		</header>

		<section class="archive-stats-strip" aria-label="<?php esc_attr_e( 'Site statistics', 'neon' ); ?>">
			<div class="archive-stat-cell">
				<span class="archive-stat-num"><?php echo esc_html( number_format_i18n( $neon_stats['posts'] ) ); ?></span>
				<span class="archive-stat-label"><?php esc_html_e( 'Essays', 'neon' ); ?></span>
			</div>
			<div class="archive-stat-cell">
				<span class="archive-stat-num"><?php echo esc_html( $neon_words_display ); ?></span>
				<span class="archive-stat-label"><?php esc_html_e( 'Total words', 'neon' ); ?></span>
			</div>
			<div class="archive-stat-cell">
				<span class="archive-stat-num"><?php echo esc_html( number_format_i18n( $neon_stats['categories'] ) ); ?></span>
				<span class="archive-stat-label"><?php esc_html_e( 'Categories', 'neon' ); ?></span>
			</div>
			<div class="archive-stat-cell">
				<span class="archive-stat-num"><?php echo esc_html( $neon_span ); ?></span>
				<span class="archive-stat-label"><?php esc_html_e( 'Span', 'neon' ); ?></span>
			</div>
		</section>

		<?php if ( ! empty( $neon_categories ) || ! empty( $neon_tags ) ) : ?>
			<section class="archive-taxonomy-grid" aria-label="<?php esc_attr_e( 'Category and tag index', 'neon' ); ?>">
				<?php if ( ! empty( $neon_categories ) ) : ?>
					<div>
						<h2 class="archive-tax-title"><?php esc_html_e( 'Categories', 'neon' ); ?></h2>
						<ul class="archive-tax-list">
							<?php foreach ( $neon_categories as $neon_cat ) : ?>
								<li>
									<a href="<?php echo esc_url( get_category_link( $neon_cat ) ); ?>">
										<?php echo esc_html( $neon_cat->name ); ?><span class="archive-tax-count">(<?php echo esc_html( (string) $neon_cat->count ); ?>)</span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<?php if ( is_array( $neon_tags ) && ! empty( $neon_tags ) ) : ?>
					<div>
						<h2 class="archive-tax-title"><?php esc_html_e( 'Tags', 'neon' ); ?></h2>
						<ul class="archive-tax-list">
							<?php foreach ( $neon_tags as $neon_tag ) : ?>
								<li>
									<a href="<?php echo esc_url( get_tag_link( $neon_tag ) ); ?>">
										#<?php echo esc_html( $neon_tag->name ); ?><span class="archive-tax-count">(<?php echo esc_html( (string) $neon_tag->count ); ?>)</span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $neon_grouped ) ) : ?>
			<?php if ( count( $neon_grouped ) > 1 ) : ?>
				<nav class="archive-year-jump" aria-label="<?php esc_attr_e( 'Jump to year', 'neon' ); ?>">
					<span class="archive-year-jump-label"><?php esc_html_e( 'Year', 'neon' ); ?></span>
					<?php foreach ( array_keys( $neon_grouped ) as $neon_year_key ) : ?>
						<a href="#catalog-<?php echo esc_attr( (string) $neon_year_key ); ?>">
							<?php echo esc_html( (string) $neon_year_key ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<div class="index-catalog">
				<?php
				global $post;
				$neon_original_post = $post;
				foreach ( $neon_grouped as $neon_year => $neon_year_posts ) :
					?>
					<section class="index-year-group" aria-labelledby="catalog-<?php echo esc_attr( (string) $neon_year ); ?>">
						<h2 id="catalog-<?php echo esc_attr( (string) $neon_year ); ?>" class="index-year-heading">
							<span class="index-year-num"><?php echo esc_html( (string) $neon_year ); ?></span>
							<span class="index-year-count">
								<?php
								printf(
									/* translators: %d: post count in this year */
									esc_html( _n( '%d essay', '%d essays', count( $neon_year_posts ), 'neon' ) ),
									count( $neon_year_posts )
								);
								?>
							</span>
						</h2>
						<ul class="index-list">
							<?php
							foreach ( $neon_year_posts as $post ) :
								setup_postdata( $post );
								get_template_part( 'template-parts/content', 'index-row' );
							endforeach;
							?>
						</ul>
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
	</div>
	<?php
endwhile;

get_footer();
