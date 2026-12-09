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

	foreach ( wpca_get_preview_warnings( $post ) as $warning ) {
		WP_CLI::warning( $warning );
	}

	$preview = wpca_build_preview( $post );
	if ( null !== $preview['error'] ) {
		WP_CLI::warning( sprintf( 'The preview could not add the ACF fields: %s. Only the original content is shown; the field report is unavailable. Nothing was sent.', $preview['error'] ) );
	}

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
