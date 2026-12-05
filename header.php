<?php
/**
 * Global document header & Japanese editorial masthead.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$neon_tagline       = get_bloginfo( 'description', 'display' );
$neon_vertical_mark = trim( (string) neon_get_option( 'vertical_mark' ) );
$neon_is_home       = is_front_page() && is_home();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<script>document.documentElement.classList.add('neon-js');</script>
	<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main-content"><?php esc_html_e( 'Skip to content', 'neon' ); ?></a>

<?php if ( '' !== $neon_vertical_mark ) : ?>
	<div class="neon-vertical-mark" aria-hidden="true">
		<span><?php echo esc_html( $neon_vertical_mark ); ?></span>
	</div>
<?php endif; ?>

<header class="site-header" role="banner">
	<div class="neon-sheet">
		<div class="site-header-inner">
			<div class="site-branding">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php elseif ( $neon_is_home ) : ?>
					<h1 class="site-title">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
							<span class="site-seal" aria-hidden="true"></span>
							<span><?php bloginfo( 'name' ); ?></span>
						</a>
					</h1>
				<?php else : ?>
					<p class="site-title">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
							<span class="site-seal" aria-hidden="true"></span>
							<span><?php bloginfo( 'name' ); ?></span>
						</a>
					</p>
				<?php endif; ?>

				<?php if ( '' !== $neon_tagline || is_customize_preview() ) : ?>
					<p class="site-tagline"><?php echo esc_html( $neon_tagline ); ?></p>
				<?php endif; ?>
			</div>

			<div class="site-header-controls">
				<nav
					class="site-nav"
					aria-label="<?php esc_attr_e( 'Primary navigation', 'neon' ); ?>"
					data-more-label="<?php echo esc_attr_x( 'More', 'desktop overflow navigation toggle', 'neon' ); ?>"
					data-more-aria="<?php esc_attr_e( 'More navigation items', 'neon' ); ?>"
				>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'site-nav-list',
							'depth'          => 2,
							'fallback_cb'    => 'neon_primary_menu_fallback',
						)
					);
					?>
				</nav>

				<details class="site-search-details">
					<summary aria-label="<?php esc_attr_e( 'Open site search', 'neon' ); ?>"><?php esc_html_e( 'Search', 'neon' ); ?></summary>
					<div class="site-search-panel">
						<?php get_search_form(); ?>
					</div>
				</details>
			</div>

			<details class="site-mobile-nav">
				<summary>
					<span class="label-open"><?php esc_html_e( 'Menu', 'neon' ); ?></span>
					<span class="label-close"><?php esc_html_e( 'Close', 'neon' ); ?></span>
				</summary>
				<div class="site-mobile-drawer">
					<nav aria-label="<?php esc_attr_e( 'Mobile navigation', 'neon' ); ?>">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'primary',
								'container'      => false,
								'menu_class'     => 'site-nav-list',
								'depth'          => 2,
								'fallback_cb'    => 'neon_primary_menu_fallback',
							)
						);
						?>
					</nav>
					<div class="site-mobile-search">
						<?php get_search_form(); ?>
					</div>
				</div>
			</details>
		</div>
	</div>
</header>

<main id="main-content" class="site-main" tabindex="-1">
