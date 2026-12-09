<?php
/**
 * Registration and validation of the wpca_fields option.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the wpca_fields option with its validation.
 *
 * Registered on init, not only in the administration, so that every update of the
 * option is validated, including those from WP-CLI or from code.
 */
function wpca_register_settings(): void {
	register_setting(
		'wpca_settings',
		'wpca_fields',
		array(
			'type'              => 'array',
			'description'       => 'ACF field keys added to the declarative memory, by post type.',
			'sanitize_callback' => 'wpca_sanitize_fields',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);
}

/**
 * Returns the post types whose fields can be selected.
 *
 * They are the post types indexed by Cheshire Cat Chatbot. With no selection,
 * Cheshire Cat Chatbot indexes every post type, so all public post types qualify.
 * Whether a post type has supported ACF fields is checked separately.
 *
 * @return array<int, string> Post type names.
 */
function wpca_get_candidate_post_types(): array {
	$selected = get_option( 'cheshire_plugin_declarative_memory_post_types', array() );
	if ( is_array( $selected ) && array() !== $selected ) {
		$types = array_filter(
			$selected,
			static function ( $post_type ): bool {
				return is_string( $post_type ) && post_type_exists( $post_type );
			}
		);
		return array_values( array_unique( $types ) );
	}

	$public = get_post_types( array( 'public' => true ) );
	return array_values( array_filter( $public, 'is_string' ) );
}

/**
 * Validates the stored wpca_fields again when Cheshire Cat Chatbot changes its post types.
 *
 * Hooked to the creation and update of cheshire_plugin_declarative_memory_post_types:
 * saving the option again runs the validation, which removes the post types no
 * longer indexed. Without ACF the validation keeps the stored value; the filter
 * ignores those post types anyway.
 */
function wpca_revalidate_fields(): void {
	$stored = get_option( 'wpca_fields', array() );
	if ( is_array( $stored ) && array() !== $stored ) {
		update_option( 'wpca_fields', $stored );
	}
}

/**
 * Validates the wpca_fields option: the sanitize_callback of the setting.
 *
 * Without ACF the fields cannot be checked, so the stored value is kept instead of
 * losing the whole configuration.
 *
 * @param mixed $value Submitted value.
 * @return array<string, array<int, string>> Validated value.
 */
function wpca_sanitize_fields( $value ): array {
	if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
		$stored = get_option( 'wpca_fields', array() );
		return is_array( $stored ) ? $stored : array();
	}
	return wpca_validate_fields( wpca_fields_from_form( $value ) );
}

/**
 * Converts the value submitted by the settings form into the stored shape.
 *
 * The form sends, for each post type, [ 'enabled' => '1', 'fields' => [ keys ] ].
 * The fields of a post type that is not enabled are ignored: they are shown checked
 * only as a default for when the post type is enabled. Entries already in the stored
 * shape, a list of keys, are kept as they are.
 *
 * @param mixed $value Submitted value.
 * @return mixed Value in the stored shape, or the value unchanged if it is not an array.
 */
function wpca_fields_from_form( $value ) {
	if ( ! is_array( $value ) ) {
		return $value;
	}

	$converted = array();
	foreach ( $value as $post_type => $entry ) {
		if ( ! is_array( $entry ) || ( ! array_key_exists( 'enabled', $entry ) && ! array_key_exists( 'fields', $entry ) ) ) {
			$converted[ $post_type ] = $entry;
			continue;
		}
		if ( ! empty( $entry['enabled'] ) ) {
			$converted[ $post_type ] = isset( $entry['fields'] ) && is_array( $entry['fields'] ) ? $entry['fields'] : array();
		}
	}
	return $converted;
}

/**
 * Keeps only candidate post types and, for each, the existing supported field keys.
 *
 * Keys follow the order of the ACF fields; unknown keys are removed silently and a
 * post type left without keys is removed (AGENTS/PROJECT.md, section 5).
 *
 * @param mixed $value Value in the shape [ post_type => [ field_key, … ] ].
 * @return array<string, array<int, string>> Validated value.
 */
function wpca_validate_fields( $value ): array {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$candidates = wpca_get_candidate_post_types();
	$validated  = array();
	foreach ( $value as $post_type => $keys ) {
		if ( ! is_string( $post_type ) || ! in_array( $post_type, $candidates, true ) || ! is_array( $keys ) ) {
			continue;
		}

		$selected = array();
		foreach ( wpca_get_supported_fields( $post_type ) as $field ) {
			$key = (string) $field['key'];
			if ( in_array( $key, $keys, true ) ) {
				$selected[] = $key;
			}
		}

		if ( array() !== $selected ) {
			$validated[ $post_type ] = array_values( array_unique( $selected ) );
		}
	}
	return $validated;
}
