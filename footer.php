<?php
/**
 * Global book-colophon footer.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_footer_note = trim( (string) neon_get_option( 'footer_note' ) );
$neon_sns_html    = neon_get_footer_sns_html();
?>
</main>

<footer class="site-footer" role="contentinfo">
	<div class="neon-sheet">
		<div class="site-footer-inner">
			<div class="footer-grid">
				<div class="footer-colophon">
					<p class="footer-brand">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
					</p>
					<p>
						&copy; <?php echo esc_html( neon_copyright_years() ); ?> <?php bloginfo( 'name' ); ?>
						<span class="neon-meta-sep" aria-hidden="true">·</span>
						<span><?php esc_html_e( 'Typeset with Neon', 'neon' ); ?></span>
					</p>
					<?php if ( '' !== $neon_footer_note ) : ?>
						<div class="footer-note"><?php echo wp_kses_post( wpautop( $neon_footer_note ) ); ?></div>
					<?php endif; ?>
				</div>

				<div class="footer-aside">
					<div class="footer-links-wrap">
						<?php
						if ( has_nav_menu( 'footer' ) ) {
							wp_nav_menu(
								array(
									'theme_location' => 'footer',
									'container'      => false,
									'menu_class'     => 'footer-nav-list',
									'depth'          => 1,
								)
							);
						}
						?>

						<a class="footer-back-top" href="#top"><?php echo neon_get_icon( 'arrow-up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from neon_get_icon(). ?> <span><?php echo esc_html_x( 'Top', 'back to top link', 'neon' ); ?></span></a>
					</div>

					<?php if ( '' !== $neon_sns_html ) : ?>
						<?php echo $neon_sns_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in neon_get_footer_sns_html(). ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
