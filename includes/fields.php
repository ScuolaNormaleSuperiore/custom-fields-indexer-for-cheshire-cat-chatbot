<?php
/**
 * Discovery of the ACF fields, selected keys and field report.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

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
 * Tells whether an unformatted ACF value is empty: null, false, a blank string, or an
 * array whose items are all empty.
 *
 * @param mixed $value Unformatted value.
 * @return bool Whether the value is empty.
 */
function wpca_is_empty_value( $value ): bool {
	if ( null === $value || false === $value ) {
		return true;
	}
	if ( is_string( $value ) ) {
		return '' === trim( $value );
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $item ) {
			if ( ! wpca_is_empty_value( $item ) ) {
				return false;
			}
		}
		return true;
	}
	return false;
}

/**
 * Returns why a selected field adds nothing, from its type, its value and its handler.
 *
 * - 'empty': no value, or a text field with no text once the HTML is removed;
 * - 'invalid': a value the handler of the plugin rejects, such as a malformed email,
 *   a date in another format or a text field that does not hold text;
 * - 'unavailable': a reference to an attachment or a post that no longer exists or
 *   is not published;
 * - 'skipped': a value rejected by a handler added with wpca_field_handlers, whose
 *   reason the plugin cannot know.
 *
 * @param string $type      ACF field type.
 * @param mixed  $raw_value Unformatted value.
 * @param mixed  $handler   Handler used for the field.
 * @return string Status.
 */
function wpca_get_skip_status( string $type, $raw_value, $handler ): string {
	if ( wpca_is_empty_value( $raw_value ) ) {
		return 'empty';
	}
	$defaults = wpca_get_default_field_handlers();
	if ( ! isset( $defaults[ $type ] ) || $defaults[ $type ] !== $handler ) {
		return 'skipped';
	}
	switch ( $defaults[ $type ] ) {
		case 'wpca_handle_text_field':
			return is_string( $raw_value ) || is_int( $raw_value ) ? 'empty' : 'invalid';
		case 'wpca_handle_file_field':
		case 'wpca_handle_post_titles_field':
			return 'unavailable';
		default:
			return 'invalid';
	}
}

/**
 * Reads the supported fields of a post and reports what each one contributes.
 *
 * Status: 'included', 'not_selected', or, for a selected field that adds nothing, the
 * reason from wpca_get_skip_status(): 'empty', 'invalid', 'unavailable' or 'skipped'.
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
			$raw_value       = get_field( $key, $post->ID, false );
			$text            = (string) call_user_func( $handlers[ $type ], $field, $raw_value, $post );
			$entry['text']   = $text;
			$entry['status'] = '' === $text ? wpca_get_skip_status( $type, $raw_value, $handlers[ $type ] ) : 'included';
		}

		$report[] = $entry;
	}
	return $report;
}
