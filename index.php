<?php
/**
 * Main index and homepage essay stream / catalog template.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$neon_home_layout = (string) neon_get_option( 'home_layout' );
$neon_home_intro  = trim( (string) neon_get_option( 'home_intro' ) );
$neon_show_lead   = (bool) neon_get_option( 'show_lead_post' );
$neon_is_first    = is_home() && ! is_paged();
?>

<div class="neon-sheet">
	<?php if ( $neon_is_first && ( '' !== $neon_home_intro || 'index' === $neon_home_layout ) ) : ?>
		<?php $neon_stats = neon_get_publication_overview(); ?>
		<header class="home-colophon-bar">
			<?php if ( '' !== $neon_home_intro ) : ?>
				<div class="home-intro-text"><?php echo wp_kses_post( wpautop( $neon_home_intro ) ); ?></div>
			<?php else : ?>
				<p class="neon-eyebrow" style="margin:0;">
					<span class="neon-eyebrow-mark" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Index', 'neon' ); ?></span>
				</p>
			<?php endif; ?>

			<?php if ( $neon_stats['posts'] > 0 ) : ?>
				<p class="home-edition-meta" style="margin:0;">
					<?php
					printf(
						/* translators: 1: formatted post count, 2: earliest publication year */
						esc_html( _n( '%1$s essay · since %2$d', '%1$s essays · since %2$d', (int) $neon_stats['posts'], 'neon' ) ),
						esc_html( number_format_i18n( $neon_stats['posts'] ) ),
						(int) $neon_stats['first_year']
					);
					?>
				</p>
			<?php endif; ?>
		</header>
	<?php elseif ( is_home() && is_paged() ) : ?>
		<?php $neon_paged = max( 1, (int) get_query_var( 'paged' ) ); ?>
		<header class="home-colophon-bar">
			<p class="neon-eyebrow" style="margin:0;">
				<span class="neon-eyebrow-mark" aria-hidden="true"></span>
				<span>
					<?php
					printf(
						/* translators: %02d: zero-padded current page number */
						esc_html__( 'Essays · Page %02d', 'neon' ),
						$neon_paged
					);
					?>
				</span>
			</p>
		</header>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<?php if ( 'index' === $neon_home_layout && is_home() ) : ?>
			<?php get_template_part( 'template-parts/loop', 'index', array( 'id_prefix' => 'year' ) ); ?>
		<?php else : ?>
			<?php
			$neon_index = 0;
			$neon_stream_opened = false;
			while ( have_posts() ) :
				the_post();
				++$neon_index;

				$neon_is_status = has_post_format( 'status' );

				if ( 1 === $neon_index && $neon_is_first && $neon_show_lead && ! $neon_is_status ) :
					get_template_part( 'template-parts/content', 'lead' );
					continue;
				endif;

				if ( ! $neon_stream_opened ) :
					echo '<div class="entry-stream">';
					$neon_stream_opened = true;
				endif;

				get_template_part( 'template-parts/content', $neon_is_status ? 'status' : 'entry' );
			endwhile;

			if ( $neon_stream_opened ) :
				echo '</div>';
			endif;
			?>
		<?php endif; ?>

		<?php neon_render_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
