<?php
/**
 * Accessible native comments and threaded replies template.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}

$neon_comment_count = (int) get_comments_number();
$neon_prev_arrow    = neon_get_icon( 'arrow-back' );
$neon_next_arrow    = neon_get_icon( 'arrow-forward' );
?>

<section id="comments" class="comments-area" aria-label="<?php esc_attr_e( 'Comments', 'neon' ); ?>">
	<?php if ( have_comments() ) : ?>
		<header class="comments-header">
			<h2 class="comments-title">
				<span class="neon-eyebrow-mark" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Responses', 'neon' ); ?></span>
			</h2>
			<div class="comments-header-meta">
				<span class="comments-count-meta">
					<?php
					printf(
						/* translators: %s: formatted comment count */
						esc_html( _n( '%s response', '%s responses', $neon_comment_count, 'neon' ) ),
						esc_html( number_format_i18n( $neon_comment_count ) )
					);
					?>
				</span>
				<?php if ( comments_open() && $neon_comment_count > 2 ) : ?>
					<span class="neon-meta-sep" aria-hidden="true">·</span>
					<a class="comments-jump-reply" href="#respond"><?php esc_html_e( 'Write a response', 'neon' ); ?> <?php echo neon_get_icon( 'arrow-down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></a>
				<?php endif; ?>
			</div>
		</header>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
					'callback'    => 'neon_comment_callback',
				)
			);
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<nav class="comment-navigation" aria-label="<?php esc_attr_e( 'Comments pagination', 'neon' ); ?>">
				<div class="nav-previous"><?php previous_comments_link( sprintf( '%s %s', $neon_prev_arrow, esc_html__( 'Older responses', 'neon' ) ) ); ?></div>
				<div class="nav-next"><?php next_comments_link( sprintf( '%s %s', esc_html__( 'Newer responses', 'neon' ), $neon_next_arrow ) ); ?></div>
			</nav>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && $neon_comment_count > 0 && post_type_supports( get_post_type() ?: 'post', 'comments' ) ) : ?>
		<p class="comments-closed"><?php esc_html_e( 'Comments are closed for this essay.', 'neon' ); ?></p>
	<?php endif; ?>

	<?php
	if ( comments_open() ) :
		$neon_commenter = wp_get_current_commenter();
		$neon_req       = (bool) get_option( 'require_name_email' );
		$neon_req_attr  = $neon_req ? ' required aria-required="true"' : '';
		$neon_req_mark  = $neon_req ? ' <span class="required" aria-hidden="true">*</span>' : '';

		$neon_open_row  = static function (): void {
			echo '<div class="comment-form-fields-row">';
		};
		$neon_close_row = static function (): void {
			echo '</div>';
		};

		add_action( 'comment_form_before_fields', $neon_open_row );
		add_action( 'comment_form_after_fields', $neon_close_row );

		$neon_reply_tag = have_comments() ? 'h3' : 'h2';

		comment_form(
			array(
				'title_reply'          => __( 'Leave a response', 'neon' ),
				/* translators: %s: author name being replied to */
				'title_reply_to'       => __( 'Reply to %s', 'neon' ),
				'title_reply_before'   => '<' . $neon_reply_tag . ' id="reply-title" class="comment-reply-title">',
				'title_reply_after'    => '</' . $neon_reply_tag . '>',
				'cancel_reply_link'    => __( 'Cancel reply', 'neon' ),
				'label_submit'         => __( 'Post response', 'neon' ),
				'comment_notes_before' => '<p class="comment-notes">' . esc_html__( 'Your email address will not be published. Required fields are marked *.', 'neon' ) . '</p>',
				'comment_field'        => sprintf(
					'<p class="comment-form-comment"><label for="comment">%s <span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" rows="5" required aria-required="true" placeholder="%s"></textarea></p>',
					esc_html__( 'Comment', 'neon' ),
					esc_attr__( 'Write your thoughts…', 'neon' )
				),
				'fields'               => array(
					'author' => sprintf(
						'<p class="comment-form-author"><label for="author">%s%s</label><input id="author" name="author" type="text" value="%s" autocomplete="name"%s></p>',
						esc_html__( 'Name', 'neon' ),
						$neon_req_mark,
						esc_attr( $neon_commenter['comment_author'] ?? '' ),
						$neon_req_attr
					),
					'email'  => sprintf(
						'<p class="comment-form-email"><label for="email">%s%s</label><input id="email" name="email" type="email" value="%s" autocomplete="email"%s></p>',
						esc_html__( 'Email', 'neon' ),
						$neon_req_mark,
						esc_attr( $neon_commenter['comment_author_email'] ?? '' ),
						$neon_req_attr
					),
					'url'    => sprintf(
						'<p class="comment-form-url"><label for="url">%s</label><input id="url" name="url" type="url" value="%s" autocomplete="url" placeholder="https://"></p>',
						esc_html__( 'Website (optional)', 'neon' ),
						esc_attr( $neon_commenter['comment_author_url'] ?? '' )
					),
				),
			)
		);

		remove_action( 'comment_form_before_fields', $neon_open_row );
		remove_action( 'comment_form_after_fields', $neon_close_row );
	endif;
	?>
</section>
