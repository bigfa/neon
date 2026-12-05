<?php
/**
 * Single-line book catalog index row (MM.DD + Title + dotted leader + meta).
 *
 * Expects optional $args['show_category'] (bool, default true).
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_show_cat  = ! isset( $args['show_category'] ) || (bool) $args['show_category'];
$neon_is_status = has_post_format( 'status' );
$neon_category  = $neon_show_cat ? neon_get_primary_category() : null;
$neon_meta      = '';

if ( $neon_is_status ) {
	$neon_meta = _x( 'Status', 'post format label', 'neon' );
} elseif ( $neon_category instanceof WP_Term ) {
	$neon_meta = $neon_category->name;
} else {
	$neon_words = neon_word_count();
	$neon_meta  = sprintf(
		/* translators: %s: formatted word/character count */
		_n( '%s word', '%s words', $neon_words, 'neon' ),
		number_format_i18n( $neon_words )
	);
}
?>
<li class="index-row<?php echo $neon_is_status ? ' is-status' : ''; ?>">
	<a class="index-row-link" href="<?php the_permalink(); ?>">
		<time class="index-row-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
			<?php echo esc_html( get_the_date( _x( 'm.d', 'short month.day format in yearly index', 'neon' ) ) ); ?>
		</time>
		<span class="index-row-title"><?php echo esc_html( neon_get_post_label() ); ?></span>
		<span class="index-row-leader" aria-hidden="true"></span>
		<span class="index-row-meta"><?php echo esc_html( $neon_meta ); ?></span>
	</a>
</li>
