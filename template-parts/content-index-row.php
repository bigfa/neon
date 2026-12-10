<?php
/**
 * Single-line archival book ledger row (MM.DD + Title + Category/Year + Serial).
 *
 * Expects optional $args['show_category'] (bool, default true) and $args['show_year'] (bool, default false).
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_show_cat    = ! isset( $args['show_category'] ) || (bool) $args['show_category'];
$neon_show_year   = ! empty( $args['show_year'] );
$neon_show_serial = (bool) neon_get_option( 'show_serial_num' );
$neon_is_status   = has_post_format( 'status' );
$neon_category    = $neon_show_cat ? neon_get_primary_category() : null;
$neon_serial      = $neon_is_status ? '' : neon_get_post_serial();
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

if ( $neon_show_year ) {
	$neon_meta = '' !== $neon_meta ? $neon_meta . ' · ' . get_the_date( 'Y' ) : get_the_date( 'Y' );
}
?>
<li class="index-row<?php echo $neon_is_status ? ' is-status' : ''; ?>">
	<a class="index-row-link" href="<?php the_permalink(); ?>">
		<time class="index-row-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
			<?php echo esc_html( get_the_date( _x( 'm.d', 'short month.day format in yearly index', 'neon' ) ) ); ?>
		</time>
		<span class="index-row-title">
			<?php if ( $neon_is_status ) : ?>
				<span class="index-status-dot" aria-hidden="true"></span>
			<?php endif; ?>
			<span class="index-row-title-text"><?php echo esc_html( neon_get_post_label() ); ?></span>
		</span>
		<span class="index-row-meta">
			<?php if ( '' !== $neon_meta ) : ?>
				<span class="index-row-cat"><?php echo esc_html( $neon_meta ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $neon_serial ) : ?>
				<span class="index-row-serial"><?php echo esc_html( $neon_serial ); ?></span>
			<?php elseif ( $neon_show_serial ) : ?>
				<span class="index-row-serial is-empty" aria-hidden="true">—</span>
			<?php endif; ?>
		</span>
	</a>
</li>
