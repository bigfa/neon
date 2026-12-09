<?php
/**
 * Per-category archive layout settings.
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
 * Render the card mode checkbox shared by the add and edit forms.
 */
function neon_render_category_card_checkbox( bool $enabled ): void {
	wp_nonce_field( 'neon_category_layout', 'neon_category_layout_nonce', false );
	?>
	<label for="neon_category_card">
		<input type="checkbox" name="neon_category_card" id="neon_category_card" value="1" <?php checked( $enabled ); ?>>
		<?php esc_html_e( 'Show posts as cards', 'neon' ); ?>
	</label>
	<?php
}

/** Add the card layout option to the new category form. */
function neon_add_category_layout_field(): void {
	?>
	<div class="form-field">
		<?php neon_render_category_card_checkbox( false ); ?>
	</div>
	<?php
}
add_action( 'category_add_form_fields', 'neon_add_category_layout_field' );

/** Add the card layout option to the category edit form. */
function neon_edit_category_layout_field( WP_Term $term ): void {
	?>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Card list', 'neon' ); ?></th>
		<td><?php neon_render_category_card_checkbox( neon_category_uses_cards( $term->term_id ) ); ?></td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'neon_edit_category_layout_field' );

/** Save the card mode only when submitted from a category form. */
function neon_save_category_layout( int $term_id ): void {
	$nonce = $_POST['neon_category_layout_nonce'] ?? '';
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'neon_category_layout' ) || ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}

	if ( '1' === ( $_POST['neon_category_card'] ?? '' ) ) {
		update_term_meta( $term_id, '_card', 1 );
	} else {
		delete_term_meta( $term_id, '_card' );
	}
}
add_action( 'created_category', 'neon_save_category_layout' );
add_action( 'edited_category', 'neon_save_category_layout' );
