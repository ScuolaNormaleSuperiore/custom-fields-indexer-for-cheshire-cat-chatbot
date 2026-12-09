<?php
/**
 * Check of the patch of Cheshire Cat Chatbot and collection of the notices.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Relative path, in Cheshire Cat Chatbot, of the file that must contain the filter.
 */
const WPCA_PATCHED_FILE = 'inc/declarative-memory.php';

/**
 * Tells whether a PHP source applies the cheshirecat_declarative_memory_data filter.
 *
 * Accepts any spacing and quote style, so that the version of the author may format
 * the line differently from the patch.
 *
 * @param string $source PHP source.
 * @return bool Whether the filter is applied.
 */
function wpca_source_applies_filter( string $source ): bool {
	return 1 === preg_match( '/apply_filters\s*\(\s*([\'"])cheshirecat_declarative_memory_data\1/', $source );
}

/**
 * Evaluates the patch from its two signals, read only (AGENTS/PROJECT.md, section 5).
 *
 * @param bool   $constant_defined Whether CHESHIRE_CAT_DECLARATIVE_DATA_FILTER is defined.
 * @param string $file             Absolute path of the file that must contain the filter.
 * @return array{status: string, missing: string, path: string} Status: 'ok', 'missing',
 *         'partial' (missing: 'constant' or 'filter') or 'unverifiable'.
 */
function wpca_evaluate_patch( bool $constant_defined, string $file ): array {
	$result = array(
		'status'  => 'unverifiable',
		'missing' => '',
		'path'    => $file,
	);
	if ( ! is_file( $file ) || ! is_readable( $file ) ) {
		return $result;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local plugin file, read only.
	$source = file_get_contents( $file );
	if ( false === $source ) {
		return $result;
	}

	$filter_applied = wpca_source_applies_filter( $source );
	if ( $constant_defined && $filter_applied ) {
		$result['status'] = 'ok';
	} elseif ( ! $constant_defined && ! $filter_applied ) {
		$result['status'] = 'missing';
	} else {
		$result['status']  = 'partial';
		$result['missing'] = $constant_defined ? 'filter' : 'constant';
	}
	return $result;
}

/**
 * Returns the status of Cheshire Cat Chatbot and of its patch.
 *
 * @return array{status: string, missing: string, path: string} Status as in
 *         wpca_evaluate_patch(), or 'inactive' if Cheshire Cat Chatbot is not active.
 */
function wpca_get_patch_status(): array {
	if ( ! defined( 'CHESHIRE_CAT_PLUGIN_DIR' ) || ! is_string( CHESHIRE_CAT_PLUGIN_DIR ) ) {
		return array(
			'status'  => 'inactive',
			'missing' => '',
			'path'    => '',
		);
	}
	return wpca_evaluate_patch(
		defined( 'CHESHIRE_CAT_DECLARATIVE_DATA_FILTER' ),
		trailingslashit( CHESHIRE_CAT_PLUGIN_DIR ) . WPCA_PATCHED_FILE
	);
}

/**
 * Collects the notices of the plugin page (README, "Avvisi nella pagina del plugin").
 *
 * Codes, in this order: 'cheshire_cat_inactive', 'patch_missing', 'patch_partial'
 * (missing), 'patch_unverifiable' (path), 'acf_inactive', 'last_error' (time,
 * post_id, message), 'type_not_indexed' and 'type_without_fields' (post_type).
 *
 * @return array<int, array{code: string, severity: string, data: array<string, int|string>}> Notices.
 */
function wpca_get_notices(): array {
	$notices = array();
	$add     = static function ( string $code, string $severity, array $data = array() ) use ( &$notices ): void {
		$notices[] = array(
			'code'     => $code,
			'severity' => $severity,
			'data'     => $data,
		);
	};

	$patch = wpca_get_patch_status();
	if ( 'inactive' === $patch['status'] ) {
		$add( 'cheshire_cat_inactive', 'error' );
	} elseif ( 'missing' === $patch['status'] ) {
		$add( 'patch_missing', 'error' );
	} elseif ( 'partial' === $patch['status'] ) {
		$add( 'patch_partial', 'error', array( 'missing' => $patch['missing'] ) );
	} elseif ( 'unverifiable' === $patch['status'] ) {
		$add( 'patch_unverifiable', 'warning', array( 'path' => $patch['path'] ) );
	}

	$acf_active = function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' );
	if ( ! $acf_active ) {
		$add( 'acf_inactive', 'error' );
	}

	$last_error = get_option( 'wpca_last_error' );
	if ( is_array( $last_error ) && isset( $last_error['message'] ) ) {
		$add(
			'last_error',
			'warning',
			array(
				'time'    => (int) ( $last_error['time'] ?? 0 ),
				'post_id' => (int) ( $last_error['post_id'] ?? 0 ),
				'message' => (string) $last_error['message'],
			)
		);
	}

	// Without ACF every post type would look as if it had no fields: that is already reported.
	$enabled = get_option( 'wpca_fields', array() );
	if ( $acf_active && is_array( $enabled ) && array() !== $enabled ) {
		$candidates = wpca_get_candidate_post_types();
		foreach ( array_keys( $enabled ) as $post_type ) {
			$post_type = (string) $post_type;
			if ( ! in_array( $post_type, $candidates, true ) ) {
				$add( 'type_not_indexed', 'warning', array( 'post_type' => $post_type ) );
			} elseif ( array() === wpca_get_supported_fields( $post_type ) ) {
				$add( 'type_without_fields', 'warning', array( 'post_type' => $post_type ) );
			}
		}
	}

	return $notices;
}
