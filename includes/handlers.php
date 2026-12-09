<?php
/**
 * Handlers of the supported ACF field types.
 *
 * A handler receives the field definition, the unformatted value and the post,
 * and returns the clean text without label, or an empty string to skip the field.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the handlers of the plugin, before the wpca_field_handlers filter.
 *
 * @return array<string, callable-string> Handler function names keyed by ACF field type.
 */
function wpca_get_default_field_handlers(): array {
	return array(
		'text'             => 'wpca_handle_text_field',
		'textarea'         => 'wpca_handle_text_field',
		'wysiwyg'          => 'wpca_handle_text_field',
		'email'            => 'wpca_handle_email_field',
		'file'             => 'wpca_handle_file_field',
		'relationship'     => 'wpca_handle_post_titles_field',
		'post_object'      => 'wpca_handle_post_titles_field',
		'date_picker'      => 'wpca_handle_date_field',
		'date_time_picker' => 'wpca_handle_date_field',
		'time_picker'      => 'wpca_handle_date_field',
	);
}

/**
 * Returns the handlers of the supported ACF field types.
 *
 * @return array<string, callable> Handlers keyed by ACF field type.
 */
function wpca_get_field_handlers(): array {
	$handlers = wpca_get_default_field_handlers();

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
 * Handles the text, textarea and wysiwyg field types: the text, converted from HTML.
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value.
 * @param WP_Post              $post      Indexed post.
 * @return string Clean text, or an empty string to skip the field.
 */
function wpca_handle_text_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	if ( ! is_string( $raw_value ) && ! is_int( $raw_value ) ) {
		return '';
	}
	return wpca_html_to_text( (string) $raw_value );
}

/**
 * Handles the email field type: the address, if valid.
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value.
 * @param WP_Post              $post      Indexed post.
 * @return string Email address, or an empty string to skip the field.
 */
function wpca_handle_email_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	if ( ! is_string( $raw_value ) ) {
		return '';
	}
	$email = trim( $raw_value );
	return false !== is_email( $email ) ? $email : '';
}

/**
 * Handles the file field type: title, description (or caption) and absolute URL
 * of the attachment, one per line. Not the content of the file.
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value: the attachment ID.
 * @param WP_Post              $post      Indexed post.
 * @return string Attachment text, or an empty string if the attachment no longer exists.
 */
function wpca_handle_file_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	$attachment_id = wpca_to_post_id( $raw_value );
	if ( 0 === $attachment_id ) {
		return '';
	}
	$attachment = get_post( $attachment_id );
	if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
		return '';
	}

	$description = wpca_html_to_text( $attachment->post_content );
	if ( '' === $description ) {
		$description = wpca_html_to_text( $attachment->post_excerpt );
	}
	$url = wp_get_attachment_url( $attachment_id );

	$parts = array( wpca_clean_title( $attachment->post_title ), $description, is_string( $url ) ? $url : '' );
	return implode(
		"\n",
		array_filter(
			$parts,
			static function ( string $part ): bool {
				return '' !== $part;
			}
		)
	);
}

/**
 * Handles the relationship and post_object field types: the titles of the
 * published related posts, in the saved order, separated by ", ".
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value: one post ID or a list of IDs.
 * @param WP_Post              $post      Indexed post.
 * @return string Titles, or an empty string if no related post is published.
 */
function wpca_handle_post_titles_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	$titles = array();
	foreach ( is_array( $raw_value ) ? $raw_value : array( $raw_value ) as $raw_id ) {
		$related_id = wpca_to_post_id( $raw_id );
		if ( 0 === $related_id ) {
			continue;
		}
		$related = get_post( $related_id );
		if ( ! $related instanceof WP_Post || 'publish' !== $related->post_status ) {
			continue;
		}
		$title = wpca_clean_title( $related->post_title );
		if ( '' !== $title ) {
			$titles[] = $title;
		}
	}
	return implode( ', ', $titles );
}

/**
 * Handles the date_picker, date_time_picker and time_picker field types: the
 * value in ISO 8601, without time zone conversion.
 *
 * @param array<string, mixed> $field     ACF field definition.
 * @param mixed                $raw_value Unformatted value, as ACF stores it.
 * @param WP_Post              $post      Indexed post.
 * @return string Date and/or time, or an empty string if the value is not valid.
 */
function wpca_handle_date_field( array $field, $raw_value, WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared handler signature.
	$formats = array(
		'date_picker'      => array( array( 'Ymd', 'Y-m-d' ), 'Y-m-d' ),
		'date_time_picker' => array( array( 'Y-m-d H:i:s', 'Y-m-d H:i' ), 'Y-m-d H:i' ),
		'time_picker'      => array( array( 'H:i:s', 'H:i' ), 'H:i' ),
	);
	$type    = isset( $field['type'] ) && is_string( $field['type'] ) ? $field['type'] : '';
	if ( ! isset( $formats[ $type ] ) || ( ! is_string( $raw_value ) && ! is_int( $raw_value ) ) ) {
		return '';
	}

	$value = trim( (string) $raw_value );
	foreach ( $formats[ $type ][0] as $format ) {
		$date = DateTimeImmutable::createFromFormat( '!' . $format, $value, new DateTimeZone( 'UTC' ) );
		// The round trip rejects overflowing values such as 20261332.
		if ( false !== $date && $date->format( $format ) === $value ) {
			return $date->format( $formats[ $type ][1] );
		}
	}
	return '';
}

/**
 * Reads a post ID from an unformatted ACF value.
 *
 * @param mixed $value Integer or numeric string.
 * @return int Post ID, or 0 if the value is not a valid ID.
 */
function wpca_to_post_id( $value ): int {
	if ( is_int( $value ) ) {
		return max( 0, $value );
	}
	if ( is_string( $value ) && ctype_digit( $value ) ) {
		return (int) $value;
	}
	return 0;
}
