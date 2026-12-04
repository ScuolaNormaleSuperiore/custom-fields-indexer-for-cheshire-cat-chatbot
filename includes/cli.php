<?php
/**
 * WP-CLI commands.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the document that would be sent to the Cat for a post, without sending anything.
 *
 * Prints the document text, then one row per supported ACF field of the post type
 * with its status, and the total length.
 *
 * ## OPTIONS
 *
 * <post_id>
 * : ID of the post. Any post is accepted; the command warns if it would not be indexed.
 *
 * ## EXAMPLES
 *
 *     wp custom-fields-indexer preview 123
 *
 * @param array<int, string> $args Positional arguments.
 */
function wpca_cli_preview( array $args ): void {
	$post = get_post( absint( $args[0] ?? 0 ) );
	if ( ! $post instanceof WP_Post ) {
		WP_CLI::error( 'Post not found.' );
		return;
	}

	if ( 'publish' !== $post->post_status ) {
		WP_CLI::warning( sprintf( 'The post is not published (status: %s): Cheshire Cat Chatbot does not index it.', $post->post_status ) );
	}
	if ( ! wpca_is_indexed_post_type( $post->post_type ) ) {
		WP_CLI::warning( sprintf( 'Cheshire Cat Chatbot does not index the post type %s.', $post->post_type ) );
	}
	if ( ! function_exists( 'acf_get_field_groups' ) ) {
		WP_CLI::warning( 'ACF is not active: no field is added.' );
	} elseif ( array() === wpca_get_selected_keys( $post->post_type ) ) {
		WP_CLI::warning( sprintf( 'No field is selected for the post type %s: the document is unchanged.', $post->post_type ) );
	}

	$preview = wpca_build_preview( $post );

	WP_CLI::line( '----- Document -----' );
	WP_CLI::line( $preview['content'] );
	WP_CLI::line( '----- End of document -----' );

	if ( array() !== $preview['fields'] ) {
		$rows = array();
		foreach ( $preview['fields'] as $entry ) {
			$rows[] = array(
				'key'    => $entry['key'],
				'name'   => $entry['name'],
				'label'  => $entry['label'],
				'type'   => $entry['type'],
				'status' => $entry['status'],
				'length' => mb_strlen( $entry['text'] ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'key', 'name', 'label', 'type', 'status', 'length' ) );
	}

	$length = mb_strlen( $preview['content'] );
	WP_CLI::line( sprintf( 'Total length: %d characters.', $length ) );
	if ( $length > WPCA_LENGTH_WARNING ) {
		WP_CLI::warning( sprintf( 'The document exceeds %d characters and may exceed the token limit of the embedding model.', WPCA_LENGTH_WARNING ) );
	}
}

WP_CLI::add_command( 'custom-fields-indexer preview', 'wpca_cli_preview' );
