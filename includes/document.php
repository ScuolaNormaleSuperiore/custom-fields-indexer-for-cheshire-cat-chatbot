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
	if ( ! wpca_fields_apply_to( $post ) ) {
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
 * Tells whether the selected fields are added to the document of a post.
 *
 * Shared by the filter and the preview: fields are added only if some are selected for
 * the post type and Cheshire Cat Chatbot indexes it according to its configuration. A
 * selection left for a post type no longer indexed is ignored.
 *
 * @param WP_Post $post Post.
 * @return bool Whether the fields are added.
 */
function wpca_fields_apply_to( WP_Post $post ): bool {
	return array() !== wpca_get_selected_keys( $post->post_type )
		&& in_array( $post->post_type, wpca_get_candidate_post_types(), true );
}

/**
 * Records an error of the filter in the PHP log and in the wpca_last_error option.
 *
 * @param int    $post_id Post being indexed.
 * @param string $message Error message.
 */
function wpca_record_error( int $post_id, string $message ): void {
	// Line breaks become spaces in the log only, so that a message cannot forge separate log entries.
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Errors of the filter must reach the PHP log (README, "Come funziona").
	error_log( sprintf( '[Custom Fields Indexer for Cheshire Cat Chatbot] Post %d: %s', $post_id, str_replace( array( "\r\n", "\r", "\n" ), ' ', $message ) ) );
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
 * Applies the same conditions as the filter (wpca_fields_apply_to()). When the fields
 * are not added, the selected ones are reported as 'not_applied', without text, and
 * the content is the original one. On an extraction failure, returns the original
 * content, no partial field report and an explicit error. Preview failures do not
 * write the indexing error option or the PHP log.
 *
 * @param WP_Post $post Post.
 * @return array{content: string, applied: bool, fields: array<int, array{key: string, name: string, label: string, type: string, status: string, text: string}>, error: string|null} Document content, whether the fields are added, field report and preview error (null on success).
 */
function wpca_build_preview( WP_Post $post ): array {
	$original = wpca_get_original_content( $post );
	try {
		$applied = wpca_fields_apply_to( $post );
		$report  = wpca_get_field_report( $post );
		if ( ! $applied ) {
			foreach ( $report as $index => $entry ) {
				if ( 'not_selected' !== $entry['status'] ) {
					$report[ $index ]['status'] = 'not_applied';
					$report[ $index ]['text']   = '';
				}
			}
		}
		return array(
			'content' => wpca_compose_content( $original, $applied ? wpca_get_blocks( $report ) : array() ),
			'applied' => $applied,
			'fields'  => $report,
			'error'   => null,
		);
	} catch ( \Throwable $e ) {
		return array(
			'content' => $original,
			'applied' => false,
			'fields'  => array(),
			'error'   => '' !== $e->getMessage() ? $e->getMessage() : get_class( $e ),
		);
	}
}

/**
 * Returns the warnings of the command-line preview: why the document of a post would
 * not be sent, or would be sent without the fields.
 *
 * @param WP_Post $post Post.
 * @return array<int, string> Warnings, in English like the other WP-CLI messages.
 */
function wpca_get_preview_warnings( WP_Post $post ): array {
	$warnings = array();
	if ( 'publish' !== $post->post_status ) {
		$warnings[] = sprintf( 'The post is not published (status: %s): Cheshire Cat Chatbot does not index it.', $post->post_status );
	}
	if ( ! wpca_is_indexed_post_type( $post->post_type ) ) {
		$warnings[] = sprintf( 'Cheshire Cat Chatbot does not index the post type %s.', $post->post_type );
	}
	if ( ! function_exists( 'acf_get_field_groups' ) ) {
		$warnings[] = 'ACF is not active: no field is added.';
	} elseif ( array() === wpca_get_selected_keys( $post->post_type ) ) {
		$warnings[] = sprintf( 'No field is selected for the post type %s: the document is unchanged.', $post->post_type );
	} elseif ( ! wpca_fields_apply_to( $post ) ) {
		$warnings[] = sprintf( 'Fields are selected for the post type %s, but it is not among the post types indexed by Cheshire Cat Chatbot: they are not added. Save the settings to remove them.', $post->post_type );
	}
	return $warnings;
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
