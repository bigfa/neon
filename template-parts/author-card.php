<?php
/**
 * Quiet editorial author bio colophon displayed on single posts.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! (bool) neon_get_option( 'show_author_box' ) || post_password_required() ) {
	return;
}

$neon_author_id = (int) get_the_author_meta( 'ID' );
if ( $neon_author_id <= 0 ) {
	return;
}

$neon_author_name = trim( (string) get_the_author_meta( 'display_name', $neon_author_id ) );
if ( '' === $neon_author_name ) {
	return;
}

$neon_author_bio   = trim( (string) get_the_author_meta( 'description', $neon_author_id ) );
$neon_has_bio      = '' !== $neon_author_bio;
$neon_archive_url  = get_author_posts_url( $neon_author_id );
$neon_raw_site_url = trim( (string) get_the_author_meta( 'user_url', $neon_author_id ) );
$neon_site_url     = '';
if ( '' !== $neon_raw_site_url ) {
	$neon_candidate = esc_url_raw( $neon_raw_site_url, array( 'http', 'https' ) );
	if ( '' !== $neon_candidate && 0 !== strcasecmp( untrailingslashit( $neon_candidate ), untrailingslashit( home_url() ) ) ) {
		$neon_site_url = $neon_candidate;
	}
}

$neon_post_count = (int) count_user_posts( $neon_author_id, 'post', true );
$neon_avatar     = (bool) get_option( 'show_avatars' )
	? get_avatar(
		$neon_author_id,
		112,
		'',
		'',
		array(
			'class'    => 'neon-avatar-img',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	)
	: '';
$neon_has_avatar = is_string( $neon_avatar ) && '' !== trim( $neon_avatar );
$neon_arrow      = neon_get_icon( 'arrow-forward' );
$neon_ext_arrow  = neon_get_icon( 'arrow-external' );

$neon_author_microdata = ! empty( $args['microdata'] );

$neon_card_classes = array( 'author-card' );
if ( $neon_has_avatar ) {
	$neon_card_classes[] = 'has-avatar';
}
if ( ! $neon_has_bio ) {
	$neon_card_classes[] = 'has-no-bio';
}
?>
<aside class="<?php echo esc_attr( implode( ' ', $neon_card_classes ) ); ?>" aria-label="<?php esc_attr_e( 'About the author', 'neon' ); ?>"<?php if ( $neon_author_microdata ) : ?> itemprop="author" itemscope itemtype="https://schema.org/Person"<?php endif; ?>>
	<?php if ( $neon_has_avatar ) : ?>
		<div class="author-card-avatar">
			<a href="<?php echo esc_url( $neon_archive_url ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo $neon_avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by get_avatar(). ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="author-card-body">
		<div class="author-card-head">
			<div class="author-card-identity">
				<span class="author-card-name"<?php if ( $neon_author_microdata ) : ?> itemprop="name"<?php endif; ?>>
					<a href="<?php echo esc_url( $neon_archive_url ); ?>" rel="author"<?php if ( $neon_author_microdata ) : ?> itemprop="url"<?php endif; ?>>
						<?php echo esc_html( $neon_author_name ); ?>
					</a>
				</span>
				<span class="author-card-role"><?php esc_html_e( 'Author', 'neon' ); ?></span>
			</div>

			<?php if ( $neon_post_count > 0 ) : ?>
				<span class="author-card-count">
					<?php
					printf(
						/* translators: %s: formatted published post count by this author */
						esc_html( _n( '%s essay', '%s essays', $neon_post_count, 'neon' ) ),
						esc_html( number_format_i18n( $neon_post_count ) )
					);
					?>
				</span>
			<?php endif; ?>
		</div>

		<?php if ( $neon_has_bio ) : ?>
			<div class="author-card-bio">
				<?php echo wp_kses_post( wpautop( $neon_author_bio ) ); ?>
			</div>
		<?php endif; ?>

		<div class="author-card-links">
			<a class="author-card-link" href="<?php echo esc_url( $neon_archive_url ); ?>">
				<span><?php esc_html_e( 'More essays', 'neon' ); ?></span>
				<span class="arrow" aria-hidden="true"><?php echo $neon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?></span>
			</a>
			<?php if ( '' !== $neon_site_url ) : ?>
				<span class="neon-meta-sep" aria-hidden="true">·</span>
				<a class="author-card-link" href="<?php echo esc_url( $neon_site_url ); ?>" target="_blank" rel="noopener noreferrer">
					<span><?php esc_html_e( 'Website', 'neon' ); ?></span>
					<?php echo $neon_ext_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</aside>
