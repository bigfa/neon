<?php
/**
 * Per-category archive layout and cover image settings.
 *
 * @package Neon
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read the same flag Farallon uses so existing category layouts carry over.
 */
function neon_category_uses_cards( int $term_id ): bool {
	return (bool) get_term_meta( $term_id, '_card', true );
}

/**
 * Sanitize a category cover URL (supports https://, http://, //, and root-relative / paths).
 */
function neon_sanitize_category_cover_url( string $raw ): string {
	$url = trim( $raw, " \t\r\n" );
	if ( '' === $url || preg_match( '/[\x00-\x1f\x7f\\\\<>"]/', $url ) ) {
		return '';
	}

	if ( preg_match( '#^(https?:)?//#i', $url ) ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		$valid_host = preg_match( '/^[\p{L}\p{M}\p{N}._-]+$/uD', rawurldecode( $host ) )
			|| filter_var( 'https://' . $host, FILTER_VALIDATE_URL );
		if ( ! $valid_host ) {
			return '';
		}
	} elseif ( ! str_starts_with( $url, '/' ) ) {
		return '';
	}

	return esc_url_raw( $url, array( 'http', 'https' ) );
}

/**
 * Read the saved category cover URL from `_thumb` term meta.
 */
function neon_get_category_cover_value( int $term_id ): string {
	$raw = get_term_meta( $term_id, '_thumb', true );
	return is_string( $raw ) ? $raw : '';
}

/**
 * Render the cover image picker and URL input shared by the add and edit forms.
 */
function neon_render_category_cover_controls( string $cover_url ): void {
	$preview_url = neon_sanitize_category_cover_url( $cover_url );
	$has_preview = '' !== $preview_url;
	?>
	<div class="neon-cat-cover-field">
		<div class="neon-cat-cover-preview"<?php echo $has_preview ? '' : ' hidden'; ?>>
			<img<?php echo $has_preview ? ' src="' . esc_url( $preview_url ) . '"' : ''; ?> alt="">
		</div>
		<input
			type="text"
			inputmode="url"
			name="neon_category_cover"
			id="neon_category_cover"
			value="<?php echo esc_attr( $cover_url ); ?>"
			aria-describedby="neon-category-cover-description"
			class="regular-text code"
			placeholder="https://"
		>
		<div class="neon-cat-cover-actions">
			<button type="button" class="button neon-cat-cover-select"><?php esc_html_e( 'Select image', 'neon' ); ?></button>
			<button type="button" class="button-link-delete neon-cat-cover-remove"<?php echo '' === $cover_url ? ' hidden' : ''; ?>><?php esc_html_e( 'Remove', 'neon' ); ?></button>
		</div>
		<p id="neon-category-cover-description" class="description"><?php esc_html_e( 'Used on the Categories page. Leave blank to fall back to the latest post image.', 'neon' ); ?></p>
	</div>
	<?php
}

/**
 * Render the card mode checkbox shared by the add and edit forms.
 */
function neon_render_category_card_checkbox( bool $enabled ): void {
	?>
	<label for="neon_category_card">
		<input type="checkbox" name="neon_category_card" id="neon_category_card" value="1" <?php checked( $enabled ); ?>>
		<?php esc_html_e( 'Show posts as cards', 'neon' ); ?>
	</label>
	<?php
}

/** Add cover image and card layout options to the new category form. */
function neon_add_category_layout_field(): void {
	wp_nonce_field( 'neon_category_layout', 'neon_category_layout_nonce', false );
	?>
	<div class="form-field neon-cat-cover-wrap">
		<label for="neon_category_cover"><?php esc_html_e( 'Cover image', 'neon' ); ?></label>
		<?php neon_render_category_cover_controls( '' ); ?>
	</div>
	<div class="form-field">
		<?php neon_render_category_card_checkbox( false ); ?>
	</div>
	<?php
}
add_action( 'category_add_form_fields', 'neon_add_category_layout_field' );

/** Add cover image and card layout options to the category edit form. */
function neon_edit_category_layout_field( WP_Term $term ): void {
	?>
	<tr class="form-field neon-cat-cover-wrap">
		<th scope="row"><label for="neon_category_cover"><?php esc_html_e( 'Cover image', 'neon' ); ?></label></th>
		<td>
			<?php wp_nonce_field( 'neon_category_layout', 'neon_category_layout_nonce', false ); ?>
			<?php neon_render_category_cover_controls( neon_get_category_cover_value( $term->term_id ) ); ?>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Card list', 'neon' ); ?></th>
		<td><?php neon_render_category_card_checkbox( neon_category_uses_cards( $term->term_id ) ); ?></td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'neon_edit_category_layout_field' );

/** Enqueue Media Library picker only on the Category add/edit screens. */
function neon_enqueue_category_admin_assets( string $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen instanceof WP_Screen || 'category' !== $screen->taxonomy ) {
		return;
	}

	wp_enqueue_media();

	$js_path = NEON_DIR . '/assets/js/admin-category.js';
	$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : NEON_VERSION;

	wp_enqueue_script(
		'neon-admin-category',
		NEON_URI . '/assets/js/admin-category.js',
		array( 'jquery' ),
		$js_ver,
		true
	);

	wp_localize_script(
		'neon-admin-category',
		'neonCategoryCover',
		array(
			'title'      => __( 'Select category cover', 'neon' ),
			'button'     => __( 'Use as cover', 'neon' ),
			'invalidUrl' => __( 'Invalid URL.' ),
		)
	);

	wp_add_inline_style(
		'common',
		'.neon-cat-cover-preview{width:168px;aspect-ratio:4/3;margin-bottom:8px;border:1px solid #dcdcde;background:#f6f7f7;overflow:hidden}' .
		'.neon-cat-cover-preview img{display:block;width:100%;height:100%;object-fit:cover}' .
		'.neon-cat-cover-actions{display:flex;align-items:center;gap:10px;margin-top:8px}' .
		'.neon-cat-cover-field input.regular-text{max-width:100%}'
	);
}
add_action( 'admin_enqueue_scripts', 'neon_enqueue_category_admin_assets' );

/** Save category cover image and card mode only when submitted from a category form. */
function neon_save_category_layout( int $term_id ): void {
	$nonce = $_POST['neon_category_layout_nonce'] ?? '';
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'neon_category_layout' ) || ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}

	if ( isset( $_POST['neon_category_cover'] ) && is_string( $_POST['neon_category_cover'] ) ) {
		$raw_cover = trim( wp_unslash( $_POST['neon_category_cover'] ), " \t\r\n" );
		$cover_url = neon_sanitize_category_cover_url( $raw_cover );
		if ( '' === $raw_cover ) {
			delete_term_meta( $term_id, '_thumb' );
		} elseif ( '' !== $cover_url ) {
			update_term_meta( $term_id, '_thumb', $cover_url );
		}
	}

	if ( '1' === ( $_POST['neon_category_card'] ?? '' ) ) {
		update_term_meta( $term_id, '_card', 1 );
	} else {
		delete_term_meta( $term_id, '_card' );
	}
}
add_action( 'created_category', 'neon_save_category_layout' );
add_action( 'edited_category', 'neon_save_category_layout' );
