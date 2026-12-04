<?php
/**
 * Discovery of the ACF fields and handlers of the supported field types.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the handlers of the supported ACF field types.
 *
 * A handler receives the field definition, the unformatted value and the post,
 * and returns the clean text without label, or an empty string to skip the field.
 *
 * @return array<string, callable> Handlers keyed by ACF field type.
 */
function wpca_get_field_handlers(): array {
	$handlers = array(
		'text'     => 'wpca_handle_text_field',
		'textarea' => 'wpca_handle_text_field',
		'wysiwyg'  => 'wpca_handle_text_field',
	);

	/**
	 * Filters the handlers of the supported ACF field types.
	 *
	 * @param array<string, callable> $handlers Handlers keyed by ACF field type.
	 */
	$filtered = apply_filters( 'wpca_field_handlers', $handlers );
	if ( ! is_array( $filtered ) ) {
		return $handlers;
	}

	$valid = array();
	foreach ( $filtered as $type => $handler ) {
		if ( is_string( $type ) && is_callable( $handler ) ) {
			$valid[ $type ] = $handler;
		}
	}
	return $valid;
}

/**
 * Handles the text, textarea and wysiwyg field types.
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value.
 * @param WP_Post              $post      Indexed post.
 * @return string Clean text, or an empty string to skip the field.
 */
function wpca_handle_text_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	if ( ! is_string( $raw_value ) ) {
		return '';
	}
	return wpca_html_to_text( $raw_value );
}

/**
 * Converts HTML into plain text.
 *
 * Follows the cleaning that Cheshire Cat Chatbot applies to post_content, then
 * decodes the entities and normalizes the whitespace.
 *
 * @param string $html HTML or plain text.
 * @return string Plain text without markup.
 */
function wpca_html_to_text( string $html ): string {
	$text = str_replace( array( "\r\n", "\r" ), "\n", $html );
	$text = strip_shortcodes( $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( "\xC2\xA0", ' ', $text );
	$text = (string) preg_replace( '/[ \t]+/u', ' ', $text );
	$text = (string) preg_replace( '/ ?\n ?/', "\n", $text );
	$text = (string) preg_replace( '/\n{3,}/', "\n\n", $text );
	return trim( $text );
}

/**
 * Returns the supported ACF fields of a post type, in the order of groups and fields.
 *
 * @param string $post_type Post type.
 * @return array<int, array<string, mixed>> ACF field definitions.
 */
function wpca_get_supported_fields( string $post_type ): array {
	if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
		return array();
	}

	$groups = acf_get_field_groups( array( 'post_type' => $post_type ) );
	if ( ! is_array( $groups ) ) {
		return array();
	}

	// Sort by menu_order, keeping the original order on ties (usort is not stable before PHP 8).
	$positions = array_keys( $groups );
	usort(
		$positions,
		static function ( $a, $b ) use ( $groups ): int {
			$order_a = (int) ( $groups[ $a ]['menu_order'] ?? 0 );
			$order_b = (int) ( $groups[ $b ]['menu_order'] ?? 0 );
			return array( $order_a, $a ) <=> array( $order_b, $b );
		}
	);

	$handlers = wpca_get_field_handlers();
	$fields   = array();
	foreach ( $positions as $position ) {
		$group_fields = acf_get_fields( $groups[ $position ] );
		if ( ! is_array( $group_fields ) ) {
			continue;
		}
		foreach ( $group_fields as $field ) {
			if ( is_array( $field ) && isset( $field['key'], $field['type'] ) && isset( $handlers[ $field['type'] ] ) ) {
				$fields[] = $field;
			}
		}
	}
	return $fields;
}

/**
 * Returns the ACF field keys selected for a post type.
 *
 * @param string $post_type Post type.
 * @return array<int, string> Selected field keys.
 */
function wpca_get_selected_keys( string $post_type ): array {
	$option = get_option( 'wpca_fields', array() );
	if ( ! is_array( $option ) || ! isset( $option[ $post_type ] ) || ! is_array( $option[ $post_type ] ) ) {
		return array();
	}
	return array_values( array_filter( $option[ $post_type ], 'is_string' ) );
}

/**
 * Reads the supported fields of a post and reports what each one contributes.
 *
 * Status: 'included', 'empty' (selected but nothing to add) or 'not_selected'.
 *
 * @param WP_Post $post Post.
 * @return array<int, array{key: string, name: string, label: string, type: string, status: string, text: string}> One entry per supported field.
 */
function wpca_get_field_report( WP_Post $post ): array {
	$selected = wpca_get_selected_keys( $post->post_type );
	$handlers = wpca_get_field_handlers();
	$report   = array();

	foreach ( wpca_get_supported_fields( $post->post_type ) as $field ) {
		$key   = (string) $field['key'];
		$type  = (string) $field['type'];
		$name  = isset( $field['name'] ) ? (string) $field['name'] : '';
		$label = isset( $field['label'] ) ? wpca_html_to_text( (string) $field['label'] ) : '';
		$entry = array(
			'key'    => $key,
			'name'   => $name,
			'label'  => '' !== $label ? $label : $name,
			'type'   => $type,
			'status' => 'not_selected',
			'text'   => '',
		);

		if ( in_array( $key, $selected, true ) ) {
			$text            = (string) call_user_func( $handlers[ $type ], $field, get_field( $key, $post->ID, false ), $post );
			$entry['text']   = $text;
			$entry['status'] = '' === $text ? 'empty' : 'included';
		}

		$report[] = $entry;
	}
	return $report;
}
