<?php
/**
 * Composition of the document sent to the Cat, shared by the filter and the preview.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Formats a field as a "Label: value" block.
 *
 * A value that starts with a list or a table goes on the line after the label.
 *
 * @param string $label Field label.
 * @param string $text  Clean field text.
 * @return string Block.
 */
function wpca_format_block( string $label, string $text ): string {
	$first_line = explode( "\n", $text, 2 )[0];
	$structured = 0 === strpos( $text, '- ' ) || false !== strpos( $first_line, ' | ' );
	return $label . ':' . ( $structured ? "\n" : ' ' ) . $text;
}

/**
 * Returns the blocks of the fields that add text to a post.
 *
 * @param array<int, array{key: string, name: string, label: string, type: string, status: string, text: string}> $report Field report.
 * @return array<int, string> Blocks, in field order.
 */
function wpca_get_blocks( array $report ): array {
	$blocks = array();
	foreach ( $report as $entry ) {
		if ( 'included' === $entry['status'] ) {
			$blocks[] = wpca_format_block( $entry['label'], $entry['text'] );
		}
	}
	return $blocks;
}

/**
 * Appends the field blocks to the content, separated by blank lines.
 *
 * The original content is kept unchanged. If it is empty, the document starts
 * with the first block.
 *
 * @param string             $content Content prepared by Cheshire Cat Chatbot.
 * @param array<int, string> $blocks  Field blocks.
 * @return string Document content.
 */
function wpca_compose_content( string $content, array $blocks ): string {
	if ( empty( $blocks ) ) {
		return $content;
	}
	$appended = implode( "\n\n", $blocks );
	return '' === trim( $content ) ? $appended : $content . "\n\n" . $appended;
}

/**
 * Adds the selected ACF fields to the document sent to the declarative memory.
 *
 * Hooked to the cheshirecat_declarative_memory_data filter. Without configuration,
 * without ACF or on error, returns the data unchanged. Also unchanged for a post type
 * that Cheshire Cat Chatbot does not index according to its configuration: its bulk
 * synchronisation can send post types that are not enabled there.
 *
 * @param mixed $data Document: content and metadata.
 * @param mixed $post Indexed post.
 * @return mixed Document, with the fields appended to the content.
 */
function wpca_filter_declarative_memory_data( $data, $post ) {
	if ( ! is_array( $data ) || ! isset( $data['content'] ) || ! is_string( $data['content'] ) || ! $post instanceof WP_Post ) {
		return $data;
	}
	if ( array() === wpca_get_selected_keys( $post->post_type ) ) {
		return $data;
	}
	if ( ! in_array( $post->post_type, wpca_get_candidate_post_types(), true ) ) {
		return $data;
	}

	try {
		$blocks          = wpca_get_blocks( wpca_get_field_report( $post ) );
		$data['content'] = wpca_compose_content( $data['content'], $blocks );
		return $data;
	} catch ( \Throwable $e ) {
		wpca_record_error( $post->ID, $e->getMessage() );
		return $data;
	}
}

/**
 * Records an error of the filter in the PHP log and in the wpca_last_error option.
 *
 * @param int    $post_id Post being indexed.
 * @param string $message Error message.
 */
function wpca_record_error( int $post_id, string $message ): void {
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Errors of the filter must reach the PHP log (README, "Come funziona").
	error_log( sprintf( '[Custom Fields Indexer for Cheshire Cat Chatbot] Post %d: %s', $post_id, $message ) );
	update_option(
		'wpca_last_error',
		array(
			'time'    => time(),
			'post_id' => $post_id,
			'message' => $message,
		),
		false
	);
}

/**
 * Reproduces the cleaning of post_content done by Cheshire Cat Chatbot 2.0.3.
 *
 * @param WP_Post $post Post.
 * @return string Content as Cheshire Cat Chatbot prepares it.
 */
function wpca_get_original_content( WP_Post $post ): string {
	return wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
}

/**
 * Builds the document that would be sent to the Cat for a post, without sending it.
 *
 * @param WP_Post $post Post.
 * @return array{content: string, fields: array<int, array{key: string, name: string, label: string, type: string, status: string, text: string}>} Document content and field report.
 */
function wpca_build_preview( WP_Post $post ): array {
	$report = wpca_get_field_report( $post );
	return array(
		'content' => wpca_compose_content( wpca_get_original_content( $post ), wpca_get_blocks( $report ) ),
		'fields'  => $report,
	);
}

/**
 * Tells whether Cheshire Cat Chatbot indexes a post type.
 *
 * Cheshire Cat Chatbot indexes every post type when none is selected.
 *
 * @param string $post_type Post type.
 * @return bool Whether the post type is indexed.
 */
function wpca_is_indexed_post_type( string $post_type ): bool {
	$indexed = get_option( 'cheshire_plugin_declarative_memory_post_types', array() );
	if ( ! is_array( $indexed ) || array() === $indexed ) {
		return true;
	}
	return in_array( $post_type, $indexed, true );
}
