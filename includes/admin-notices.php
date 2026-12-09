<?php
/**
 * Notices: texts, display in the settings page and in the administration, clearing of the last error.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Action of the request that clears the last error.
 */
const WPCA_CLEAR_ERROR_ACTION = 'wpca_clear_last_error';

/**
 * HTML allowed in the notice texts.
 */
const WPCA_NOTICE_HTML = array(
	'a'      => array( 'href' => array() ),
	'code'   => array(),
	'strong' => array(),
);

/**
 * Returns a post type as "Label (name)", escaped for HTML.
 *
 * @param string $post_type Post type name.
 * @return string HTML.
 */
function wpca_post_type_html( string $post_type ): string {
	$object = get_post_type_object( $post_type );
	$label  = $object instanceof WP_Post_Type ? wpca_clean_title( (string) ( $object->labels->singular_name ?? $object->label ) ) : '';
	return ( '' !== $label ? esc_html( $label ) . ' ' : '' ) . '<code>' . esc_html( $post_type ) . '</code>';
}

/**
 * Returns the text of a notice, as HTML with the dynamic parts escaped.
 *
 * @param array{code: string, severity: string, data: array<string, int|string>} $notice Notice from wpca_get_notices().
 * @return string HTML allowed by WPCA_NOTICE_HTML.
 */
function wpca_get_notice_message( array $notice ): string {
	$data = $notice['data'];
	switch ( $notice['code'] ) {
		case 'cheshire_cat_inactive':
			return esc_html__( 'Cheshire Cat Chatbot is not active: no document is sent to the Cat, so no field is added.', 'custom-fields-indexer-for-cheshire-cat-chatbot' );

		case 'patch_missing':
			return sprintf(
				/* translators: 1: filter name, 2: patch file name. */
				esc_html__( 'The %1$s filter is missing in Cheshire Cat Chatbot: the selected fields are not added to the documents. Apply the patch described in the README of this plugin (file %2$s). Every update of Cheshire Cat Chatbot removes it.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				'<code>cheshirecat_declarative_memory_data</code>',
				'<code>cheshire-cat-chatbot-hook.patch</code>'
			);

		case 'patch_partial':
			$missing = 'constant' === ( $data['missing'] ?? '' )
				/* translators: 1: constant name, 2: file name. */
				? sprintf( esc_html__( 'the %1$s constant in %2$s', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), '<code>CHESHIRE_CAT_DECLARATIVE_DATA_FILTER</code>', '<code>cheshire-cat-chatbot.php</code>' )
				/* translators: 1: filter name, 2: file name. */
				: sprintf( esc_html__( 'the line that applies the %1$s filter in %2$s', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), '<code>cheshirecat_declarative_memory_data</code>', '<code>' . esc_html( WPCA_PATCHED_FILE ) . '</code>' );
			return sprintf(
				/* translators: %s: the missing part of the patch. */
				esc_html__( 'The patch of Cheshire Cat Chatbot is applied only partly: %s is missing. The selected fields are not added until the patch is complete.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				$missing
			);

		case 'patch_unverifiable':
			return sprintf(
				/* translators: %s: file path. */
				esc_html__( 'The patch of Cheshire Cat Chatbot cannot be verified: the file %s cannot be read.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				'<code>' . esc_html( (string) ( $data['path'] ?? '' ) ) . '</code>'
			);

		case 'acf_inactive':
			return esc_html__( 'Advanced Custom Fields is not active: no field can be read or selected.', 'custom-fields-indexer-for-cheshire-cat-chatbot' );

		case 'last_error':
			$post_id = (int) ( $data['post_id'] ?? 0 );
			$link    = get_edit_post_link( $post_id, 'raw' );
			$title   = wpca_clean_title( get_the_title( $post_id ) );
			$post    = '' !== $title ? $title : '#' . $post_id;
			$post    = is_string( $link ) ? '<a href="' . esc_url( $link ) . '">' . esc_html( $post ) . '</a>' : esc_html( $post );
			$date    = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) ( $data['time'] ?? 0 ) );
			return sprintf(
				/* translators: 1: post title, 2: date and time, 3: error message. */
				esc_html__( 'The last indexing could not add the fields to %1$s (%2$s): %3$s. The document was sent without the fields.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				$post,
				esc_html( false === $date ? '' : $date ),
				'<code>' . esc_html( (string) ( $data['message'] ?? '' ) ) . '</code>'
			);

		case 'type_not_indexed':
			return sprintf(
				/* translators: %s: post type. */
				esc_html__( 'The post type %s is enabled here, but Cheshire Cat Chatbot no longer indexes it: its fields are not added. Save the settings to remove it.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				wpca_post_type_html( (string) ( $data['post_type'] ?? '' ) )
			);

		case 'type_without_fields':
			return sprintf(
				/* translators: %s: post type. */
				esc_html__( 'The post type %s is enabled, but it no longer has supported ACF fields: nothing is added. Save the settings to remove it.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				wpca_post_type_html( (string) ( $data['post_type'] ?? '' ) )
			);
	}
	return esc_html( $notice['code'] );
}

/**
 * Prints the notices of the settings page.
 */
function wpca_render_page_notices(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, set to '1' by the redirect after clearing.
	$cleared = isset( $_GET['wpca-error-cleared'] ) && is_string( $_GET['wpca-error-cleared'] ) ? sanitize_key( wp_unslash( $_GET['wpca-error-cleared'] ) ) : '';
	if ( '1' === $cleared ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'The last error was cleared.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '</p></div>';
	}

	foreach ( wpca_get_notices() as $notice ) {
		$class = 'error' === $notice['severity'] ? 'notice-error' : 'notice-warning';
		echo '<div class="notice ' . esc_attr( $class ) . ' inline"><p>' . wp_kses( wpca_get_notice_message( $notice ), WPCA_NOTICE_HTML ) . '</p>';
		if ( 'last_error' === $notice['code'] ) {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( WPCA_CLEAR_ERROR_ACTION ); ?>" />
				<?php wp_nonce_field( WPCA_CLEAR_ERROR_ACTION ); ?>
				<p><?php submit_button( __( 'Clear', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), 'secondary small', 'submit', false ); ?></p>
			</form>
			<?php
		}
		echo '</div>';
	}
}

/**
 * Tells whether the administration-wide notice about the filter must be shown.
 *
 * Only when the filter is missing or the patch is partial and at least one post type
 * is enabled: it is the silent failure after an update of Cheshire Cat Chatbot.
 *
 * @param array{status: string, missing: string, path: string} $patch   Status from wpca_get_patch_status().
 * @param mixed                                                $enabled Value of wpca_fields.
 * @return bool Whether to show the notice.
 */
function wpca_needs_global_notice( array $patch, $enabled ): bool {
	return in_array( $patch['status'], array( 'missing', 'partial' ), true ) && is_array( $enabled ) && array() !== $enabled;
}

/**
 * Prints the administration-wide notice about the filter, to administrators, outside the settings page.
 */
function wpca_render_global_notice(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen instanceof WP_Screen && 'settings_page_' . WPCA_SETTINGS_PAGE === $screen->id ) {
		return;
	}
	// The option is read first: the file of Cheshire Cat Chatbot is read only if a post type is enabled.
	$enabled = get_option( 'wpca_fields', array() );
	if ( ! is_array( $enabled ) || array() === $enabled || ! wpca_needs_global_notice( wpca_get_patch_status(), $enabled ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
		esc_html__( 'Custom Fields Indexer for Cheshire Cat Chatbot:', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		esc_html__( 'the filter of Cheshire Cat Chatbot is missing or incomplete, so the ACF fields are not added to the documents sent to the Cat. This usually happens after an update of Cheshire Cat Chatbot.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		esc_url( admin_url( 'options-general.php?page=' . WPCA_SETTINGS_PAGE ) ),
		esc_html__( 'Open the settings', 'custom-fields-indexer-for-cheshire-cat-chatbot' )
	);
}

/**
 * Clears the last error, after checking capability and nonce.
 *
 * Dies through wp_die() if the user cannot manage options or the nonce is invalid.
 */
function wpca_clear_last_error(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( WPCA_CLEAR_ERROR_ACTION );
	delete_option( 'wpca_last_error' );
}

/**
 * Handles the request that clears the last error and goes back to the settings page.
 */
function wpca_handle_clear_last_error(): void {
	wpca_clear_last_error();
	wp_safe_redirect( admin_url( 'options-general.php?page=' . WPCA_SETTINGS_PAGE . '&wpca-error-cleared=1' ) );
	exit;
}
