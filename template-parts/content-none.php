<?php
/**
 * Quiet empty-state template part.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_arrow = is_rtl() ? '←' : '→';
?>
<section class="empty-state">
	<p class="neon-eyebrow">
		<span class="neon-eyebrow-mark" aria-hidden="true"></span>
		<span><?php esc_html_e( 'Empty', 'neon' ); ?></span>
	</p>

	<?php if ( is_search() ) : ?>
		<h2 class="empty-state-title"><?php esc_html_e( 'No matching entries found', 'neon' ); ?></h2>
		<p class="empty-state-desc">
			<?php esc_html_e( 'Try a shorter keyword, or browse slowly from the homepage and archives.', 'neon' ); ?>
		</p>
	<?php else : ?>
		<h2 class="empty-state-title"><?php esc_html_e( 'Nothing written here yet', 'neon' ); ?></h2>
		<p class="empty-state-desc">
			<?php esc_html_e( 'There are currently no published essays available to read.', 'neon' ); ?>
		</p>
	<?php endif; ?>

	<a class="neon-inline-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<span><?php esc_html_e( 'Return home', 'neon' ); ?></span>
		<span class="arrow" aria-hidden="true"><?php echo esc_html( $neon_arrow ); ?></span>
	</a>
</section>
