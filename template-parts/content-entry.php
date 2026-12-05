<?php
/**
 * Standard editorial timeline essay row (shared across homepage, archives and search).
 *
 * Accepts optional $args['title_html'] and $args['excerpt_html'] (pre-sanitized with <mark> highlights).
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_post_type    = get_post_type() ?: 'post';
$neon_serial       = neon_get_post_serial();
$neon_category     = 'post' === $neon_post_type ? neon_get_primary_category() : null;
$neon_hide_self    = $neon_category instanceof WP_Term && is_category( $neon_category->term_id );
$neon_type_obj     = 'post' !== $neon_post_type ? get_post_type_object( $neon_post_type ) : null;
$neon_thumb_html   = neon_get_list_thumbnail_html( 'neon-entry-thumb', 'lazy' );
$neon_has_thumb    = '' !== $neon_thumb_html;
$neon_title_html   = isset( $args['title_html'] ) && is_string( $args['title_html'] ) ? $args['title_html'] : null;
$neon_excerpt_html = isset( $args['excerpt_html'] ) && is_string( $args['excerpt_html'] ) ? $args['excerpt_html'] : null;
$neon_show_excerpt = null !== $neon_excerpt_html ? '' !== trim( $neon_excerpt_html ) : (bool) neon_get_option( 'show_excerpts' );
$neon_row_class    = $neon_has_thumb ? 'entry-row has-thumb' : 'entry-row';
$neon_mark_allowed = array( 'mark' => array( 'class' => true ) );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $neon_row_class ); ?>>
	<div class="entry-row-aside">
		<time class="entry-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
			<?php echo esc_html( get_the_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) ); ?>
		</time>

		<?php if ( '' !== $neon_serial ) : ?>
			<span class="entry-serial"><?php echo esc_html( $neon_serial ); ?></span>
		<?php endif; ?>

		<?php if ( $neon_category instanceof WP_Term && ! $neon_hide_self ) : ?>
			<a class="entry-cat" href="<?php echo esc_url( get_category_link( $neon_category ) ); ?>">
				<?php echo esc_html( $neon_category->name ); ?>
			</a>
		<?php elseif ( $neon_type_obj instanceof WP_Post_Type ) : ?>
			<span class="entry-cat"><?php echo esc_html( $neon_type_obj->labels->singular_name ); ?></span>
		<?php endif; ?>

		<?php if ( is_sticky() && is_home() ) : ?>
			<span class="entry-sticky-tag"><?php esc_html_e( 'Pinned', 'neon' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="entry-row-main">
		<h2 class="entry-title">
			<a href="<?php the_permalink(); ?>">
				<?php
				if ( null !== $neon_title_html ) {
					echo wp_kses( $neon_title_html, $neon_mark_allowed );
				} else {
					the_title();
				}
				?>
			</a>
		</h2>

		<?php if ( $neon_show_excerpt ) : ?>
			<div class="entry-excerpt">
				<?php
				if ( null !== $neon_excerpt_html ) {
					echo '<p>' . wp_kses( $neon_excerpt_html, $neon_mark_allowed ) . '</p>';
				} else {
					the_excerpt();
				}
				?>
			</div>
		<?php endif; ?>

		<div class="entry-meta-line">
			<span><?php echo esc_html( neon_reading_summary() ); ?></span>
			<?php
			$neon_comment_num = (int) get_comments_number();
			if ( $neon_comment_num > 0 ) :
				?>
				<span class="neon-meta-sep" aria-hidden="true">·</span>
				<a href="<?php comments_link(); ?>">
					<?php
					printf(
						/* translators: %s: formatted comment count */
						esc_html( _n( '%s comment', '%s comments', $neon_comment_num, 'neon' ) ),
						esc_html( number_format_i18n( $neon_comment_num ) )
					);
					?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $neon_has_thumb ) : ?>
		<a class="entry-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $neon_thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_list_thumbnail_html(). ?>
		</a>
	<?php endif; ?>
</article>
