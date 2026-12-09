<?php
/**
 * 404 Not Found template ("欠页").
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$neon_recent = new WP_Query(
	array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => 5,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
	)
);
$neon_arrow  = neon_get_icon( 'arrow-forward' );
?>

<div class="neon-sheet">
	<section class="empty-state">
		<p class="empty-state-code" aria-hidden="true">404</p>
		<p class="neon-eyebrow">
			<span class="neon-eyebrow-mark" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Not Found', 'neon' ); ?></span>
		</p>
		<h1 class="empty-state-title" style="margin-top:0.75rem;">
			<?php esc_html_e( 'This page has not been printed, or has been removed', 'neon' ); ?>
		</h1>
		<p class="empty-state-desc">
			<?php esc_html_e( 'The address may have changed. Try searching below, or pick up from a recent essay.', 'neon' ); ?>
		</p>

		<div style="margin-bottom:2rem;">
			<?php get_search_form(); ?>
		</div>

		<a class="neon-inline-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span><?php esc_html_e( 'Return home', 'neon' ); ?></span>
			<span class="arrow" aria-hidden="true"><?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></span>
		</a>
	</section>

	<?php if ( $neon_recent->have_posts() ) : ?>
		<section class="empty-recent" aria-label="<?php esc_attr_e( 'Recent essays', 'neon' ); ?>">
			<h2 class="empty-recent-title"><?php esc_html_e( 'Recent', 'neon' ); ?></h2>
			<ul class="index-list">
				<?php
				while ( $neon_recent->have_posts() ) :
					$neon_recent->the_post();
					get_template_part( 'template-parts/content', 'index-row' );
				endwhile;
				wp_reset_postdata();
				?>
			</ul>
		</section>
	<?php endif; ?>
</div>

<?php
get_footer();
