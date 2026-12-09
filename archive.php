<?php
/**
 * Archive template with an optional card layout for categories.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wp_query;
$neon_total        = (int) $wp_query->found_posts;
$neon_archives_url = neon_get_template_page_url( 'page-templates/template-archives.php' );
$neon_desc         = get_the_archive_description();
$neon_layout       = (string) neon_get_option( 'home_layout' );
$neon_is_cards     = is_category() && neon_category_uses_cards( get_queried_object_id() );
$neon_is_stream    = ! $neon_is_cards && 'index' !== $neon_layout;
$neon_arrow        = neon_get_icon( 'arrow-forward' );
?>

<div class="neon-sheet">
	<header class="section-header<?php echo ( $neon_is_stream && have_posts() ) ? ' section-header--flush' : ''; ?>">
		<p class="neon-eyebrow">
			<span class="neon-eyebrow-mark" aria-hidden="true"></span>
			<span><?php echo esc_html( neon_archive_eyebrow() ); ?></span>
		</p>

		<h1 class="section-title"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>

		<?php if ( '' !== trim( $neon_desc ) ) : ?>
			<div class="section-desc"><?php echo wp_kses_post( $neon_desc ); ?></div>
		<?php endif; ?>

		<div class="section-header-foot">
			<span>
				<?php
				printf(
					/* translators: %s: formatted count of matching posts */
					esc_html( _n( '%s entry', '%s entries', $neon_total, 'neon' ) ),
					esc_html( number_format_i18n( $neon_total ) )
				);
				?>
			</span>
			<?php if ( '' !== $neon_archives_url ) : ?>
				<span class="neon-meta-sep" aria-hidden="true">·</span>
				<a href="<?php echo esc_url( $neon_archives_url ); ?>">
					<?php esc_html_e( 'Browse all archives', 'neon' ); ?> <?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
				</a>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( have_posts() ) : ?>
		<?php if ( $neon_is_cards ) : ?>
			<div class="category-post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>
		<?php elseif ( $neon_is_stream ) : ?>
			<div class="entry-stream">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', has_post_format( 'status' ) ? 'status' : 'entry' );
				endwhile;
				?>
			</div>
		<?php else : ?>
			<?php
			get_template_part(
				'template-parts/loop',
				'index',
				array(
					'id_prefix'     => 'archive-year',
					'show_category' => ! is_category(),
				)
			);
			?>
		<?php endif; ?>

		<?php neon_render_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
