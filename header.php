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
$neon_paper_tone    = neon_sanitize_paper_tone( (string) neon_get_option( 'paper_tone' ) );
$neon_color_scheme  = neon_sanitize_color_scheme( (string) neon_get_option( 'color_scheme' ) );
$neon_show_toggle   = (bool) neon_get_option( 'show_theme_toggle' );
$neon_is_preview    = is_customize_preview();
$neon_microdata_url = neon_microdata_enabled() ? neon_get_microdata_page_url() : '';
if ( '' !== $neon_microdata_url ) {
	$neon_page_type = match ( true ) {
		is_search() => 'SearchResultsPage',
		is_home(), is_archive(), is_page_template( array( 'page-templates/template-archives.php', 'page-templates/template-categories.php', 'page-templates/template-links.php' ) ) => 'CollectionPage',
		default => 'WebPage',
	};
	$neon_page_name = wp_specialchars_decode( wp_strip_all_tags( wp_get_document_title() ), ENT_QUOTES );
	$neon_site_name = wp_specialchars_decode( wp_strip_all_tags( get_bloginfo( 'name', 'display' ) ), ENT_QUOTES );
	$neon_language  = get_bloginfo( 'language' );
	$neon_site_url  = home_url( '/' );
}
?>
<!DOCTYPE html>
<html
	<?php language_attributes(); ?>
	data-neon-paper="<?php echo esc_attr( $neon_paper_tone ); ?>"
	data-neon-scheme="<?php echo esc_attr( $neon_color_scheme ); ?>"
	<?php if ( 'auto' !== $neon_color_scheme ) : ?>
		data-neon-theme="<?php echo esc_attr( $neon_color_scheme ); ?>"
	<?php endif; ?>
	<?php if ( $neon_is_preview ) : ?>
		data-neon-customize-preview="true"
	<?php endif; ?>
>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<link rel="preload" as="font" type="font/woff2" href="<?php echo esc_url( NEON_URI . '/assets/fonts/OpenSans-Regular.woff2' ); ?>" crossorigin>
	<?php if ( ! $neon_is_preview ) : ?>
		<script>(function(){try{var d=document.documentElement,s=d.getAttribute('data-neon-scheme')||'auto',t=localStorage.getItem('neon-theme');if(t==='light'||t==='dark'){d.setAttribute('data-neon-theme',t);}else if(s==='light'||s==='dark'){d.setAttribute('data-neon-theme',s);}}catch(e){}})();</script>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?><?php if ( '' !== $neon_microdata_url ) : ?> itemscope itemtype="https://schema.org/<?php echo esc_attr( $neon_page_type ); ?>" itemid="<?php echo esc_url( $neon_microdata_url ); ?>"<?php endif; ?> data-neon-copy="<?php esc_attr_e( 'Copy', 'neon' ); ?>" data-neon-copied="<?php esc_attr_e( 'Copied', 'neon' ); ?>" data-neon-copy-failed="<?php esc_attr_e( 'Copy failed', 'neon' ); ?>" data-neon-close="<?php esc_attr_e( 'Close', 'neon' ); ?>" data-neon-prev="<?php esc_attr_e( 'Previous image', 'neon' ); ?>" data-neon-next="<?php esc_attr_e( 'Next image', 'neon' ); ?>" data-neon-zoom="<?php esc_attr_e( 'View larger image', 'neon' ); ?>"
	data-neon-image-failed="<?php esc_attr_e( 'Image could not be loaded.', 'neon' ); ?>"
	data-neon-open-original="<?php esc_attr_e( 'Open original image', 'neon' ); ?>">
<?php wp_body_open(); ?>

<?php if ( is_singular( 'post' ) ) : ?>
	<div class="neon-reading-progress" aria-hidden="true">
		<span class="neon-reading-progress-bar"></span>
	</div>
<?php endif; ?>

<?php if ( '' !== $neon_microdata_url ) : ?>
	<link itemprop="url" href="<?php echo esc_url( $neon_microdata_url ); ?>">
	<meta itemprop="name" content="<?php echo esc_attr( $neon_page_name ); ?>">
	<meta itemprop="inLanguage" content="<?php echo esc_attr( $neon_language ); ?>">
	<div hidden itemprop="isPartOf" itemscope itemtype="https://schema.org/WebSite" itemid="<?php echo esc_url( $neon_site_url . '#website' ); ?>">
		<link itemprop="url" href="<?php echo esc_url( $neon_site_url ); ?>">
		<meta itemprop="name" content="<?php echo esc_attr( $neon_site_name ); ?>">
		<meta itemprop="inLanguage" content="<?php echo esc_attr( $neon_language ); ?>">
	</div>
<?php endif; ?>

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

				<?php if ( '' !== $neon_tagline || $neon_is_preview ) : ?>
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

			<div class="site-header-tools">
				<?php if ( $neon_show_toggle ) : ?>
					<button
						type="button"
						class="site-theme-toggle"
						hidden
						aria-label="<?php esc_attr_e( 'Switch color theme', 'neon' ); ?>"
						data-label-dark="<?php esc_attr_e( 'Switch to dark mode', 'neon' ); ?>"
						data-label-light="<?php esc_attr_e( 'Switch to light mode', 'neon' ); ?>"
					>
						<svg class="icon-moon" viewBox="0 0 16 16" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M13.2 9.9A5.6 5.6 0 0 1 6.1 2.8a5.8 5.8 0 1 0 7.1 7.1Z"/></svg>
						<svg class="icon-sun" viewBox="0 0 16 16" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="2.8"/><path d="M8 1.8v1.4M8 12.8v1.4M1.8 8h1.4M12.8 8h1.4M3.6 3.6l1 1M11.4 11.4l1 1M12.4 3.6l-1 1M4.6 11.4l-1 1"/></svg>
					</button>
				<?php endif; ?>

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
	</div>
</header>

<main id="main-content" class="site-main" tabindex="-1">
