<?php
/**
 * Quiet margin-note style row for "status" post format entries.
 * Short 1-2 paragraph notes render inline; longer or rich/media notes fold cleanly with a link.
 *
 * Accepts optional $args['content_html'] (pre-sanitized highlighted snippet for search).
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_category     = neon_get_primary_category();
$neon_hide_self    = $neon_category instanceof WP_Term && is_category( $neon_category->term_id );
$neon_format_url   = get_post_format_link( 'status' );
$neon_on_format    = is_tax( 'post_format', 'post-format-status' );
$neon_thumb_html   = neon_get_list_thumbnail_html( 'neon-entry-thumb', 'lazy' );
$neon_has_thumb    = '' !== $neon_thumb_html;
$neon_content_html = isset( $args['content_html'] ) && is_string( $args['content_html'] ) ? $args['content_html'] : null;
$neon_is_search    = null !== $neon_content_html && '' !== trim( $neon_content_html );
$neon_preview      = $neon_is_search ? array( 'inline' => false, 'summary' => '' ) : neon_get_status_list_preview();
$neon_is_collapsed = ! $neon_is_search && ! $neon_preview['inline'];
$neon_post_label   = neon_get_post_label();
$neon_comment_num  = (int) get_comments_number();
$neon_arrow        = neon_get_icon( 'arrow-forward' );
$neon_row_class    = $neon_has_thumb ? 'entry-row entry-row--status has-thumb' : 'entry-row entry-row--status';
$neon_mark_allowed = array( 'mark' => array( 'class' => true ) );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $neon_row_class ); ?>>
	<div class="entry-row-aside">
		<a class="entry-date" href="<?php the_permalink(); ?>">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date( _x( 'Y.m.d', 'post date format', 'neon' ) ) ); ?>
			</time>
		</a>

		<?php if ( ! $neon_on_format && is_string( $neon_format_url ) && '' !== $neon_format_url ) : ?>
			<a class="entry-status-mark" href="<?php echo esc_url( $neon_format_url ); ?>">
				<span class="entry-status-dot" aria-hidden="true"></span>
				<span><?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?></span>
			</a>
		<?php else : ?>
			<span class="entry-status-mark">
				<span class="entry-status-dot" aria-hidden="true"></span>
				<span><?php echo esc_html_x( 'Status', 'post format label', 'neon' ); ?></span>
			</span>
		<?php endif; ?>

		<?php if ( $neon_category instanceof WP_Term && ! $neon_hide_self ) : ?>
			<a class="entry-cat" href="<?php echo esc_url( get_category_link( $neon_category ) ); ?>">
				<?php echo esc_html( $neon_category->name ); ?>
			</a>
		<?php endif; ?>

		<?php if ( is_sticky() && is_home() ) : ?>
			<span class="entry-sticky-tag"><?php esc_html_e( 'Pinned', 'neon' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="entry-row-main">
		<div class="entry-status-body">
			<div class="entry-status-content neon-prose">
				<?php
				if ( $neon_is_search ) {
					echo '<p>' . wp_kses( $neon_content_html, $neon_mark_allowed ) . '</p>';
				} elseif ( $neon_preview['inline'] ) {
					the_content();
				} else {
					echo '<p>' . esc_html( $neon_preview['summary'] ) . '</p>';
				}
				?>
			</div>

			<div class="entry-meta-line">
				<a href="<?php the_permalink(); ?>">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
						<?php echo esc_html( get_the_date( _x( 'H:i', 'short time format for status notes', 'neon' ) ) ); ?>
					</time>
					<span class="screen-reader-text"> — <?php echo esc_html( $neon_post_label ); ?></span>
				</a>
				<?php if ( $neon_is_collapsed ) : ?>
					<?php
					$neon_short_label = neon_trim_by_width( $neon_post_label, 76 );
					$neon_read_label  = $neon_short_label['text'];
					if ( $neon_short_label['trimmed'] ) {
						$neon_read_label .= _x( '…', 'excerpt truncation ellipsis', 'neon' );
					}
					?>
					<span class="neon-meta-sep" aria-hidden="true">·</span>
					<a class="entry-status-more" href="<?php the_permalink(); ?>" title="<?php echo esc_attr( $neon_post_label ); ?>">
						<?php
						printf(
							/* translators: %s: the status post's title or a short preview of its text. */
							esc_html__( 'Read more: %s', 'neon' ),
							esc_html( $neon_read_label )
						);
						?> <?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
					</a>
				<?php endif; ?>
				<?php if ( $neon_comment_num > 0 ) : ?>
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
	</div>

	<?php if ( $neon_has_thumb ) : ?>
		<a class="entry-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $neon_thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_list_thumbnail_html(). ?>
		</a>
	<?php endif; ?>
</article>
