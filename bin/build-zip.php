<?php
/**
 * Builds the zip to install the plugin, from the committed code: `composer build:zip`.
 *
 * Command-line script, never loaded by WordPress and excluded from the zip.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec, WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped -- Command-line build script, outside WordPress.

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

const WPCA_BUILD_SLUG = 'custom-fields-indexer-for-cheshire-cat-chatbot';

/**
 * Prints an error and stops.
 *
 * @param string $message Message.
 * @return never
 */
function wpca_build_fail( string $message ) {
	fwrite( STDERR, 'build:zip: ' . $message . PHP_EOL );
	exit( 1 );
}

/**
 * Runs a Git command in the repository and returns its output lines.
 *
 * @param string $args Arguments, already escaped.
 * @return array<int, string> Output lines.
 */
function wpca_build_git( string $args ): array {
	$output = array();
	$status = 0;
	exec( 'git ' . $args . ' 2>&1', $output, $status );
	if ( 0 !== $status ) {
		wpca_build_fail( 'git ' . $args . ' failed: ' . implode( ' ', $output ) );
	}
	return $output;
}

/**
 * Checks the repository and the version, builds the zip and checks its contents.
 */
function wpca_build_zip(): void {
	$root = dirname( __DIR__ );
	if ( ! chdir( $root ) ) {
		wpca_build_fail( 'cannot enter ' . $root );
	}

	// The zip is built from HEAD: changes to tracked files would be silently left out.
	$changed = wpca_build_git( 'status --porcelain --untracked-files=no' );
	if ( array() !== $changed ) {
		wpca_build_fail( 'commit or discard the changes first, the zip contains only the committed code:' . PHP_EOL . '  ' . implode( PHP_EOL . '  ', $changed ) );
	}

	$main = (string) file_get_contents( $root . '/' . WPCA_BUILD_SLUG . '.php' );
	if ( ! preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $main, $header ) || ! preg_match( "/define\(\s*'WPCA_VERSION',\s*'([^']+)'\s*\)/", $main, $constant ) ) {
		wpca_build_fail( 'version not found in the plugin header or in WPCA_VERSION' );
	}
	if ( $header[1] !== $constant[1] ) {
		wpca_build_fail( sprintf( 'the header says %s, WPCA_VERSION says %s', $header[1], $constant[1] ) );
	}
	$version = $header[1];

	$version_file = is_readable( $root . '/VERSION.txt' ) ? trim( (string) file_get_contents( $root . '/VERSION.txt' ) ) : '';
	if ( $version_file !== $version ) {
		wpca_build_fail( sprintf( 'the header says %s, VERSION.txt says %s', $version, '' !== $version_file ? $version_file : '(missing)' ) );
	}
	$changelog = is_readable( $root . '/CHANGELOG.md' ) ? (string) file_get_contents( $root . '/CHANGELOG.md' ) : '';
	if ( false === strpos( $changelog, '## [' . $version . ']' ) ) {
		wpca_build_fail( 'CHANGELOG.md has no section "## [' . $version . ']"' );
	}

	if ( ! is_dir( $root . '/dist' ) && ! mkdir( $root . '/dist' ) ) {
		wpca_build_fail( 'cannot create dist/' );
	}
	$zip = 'dist/' . WPCA_BUILD_SLUG . '-' . $version . '.zip';
	if ( file_exists( $zip ) && ! unlink( $zip ) ) {
		wpca_build_fail( 'cannot replace ' . $zip );
	}

	wpca_build_git( 'archive --format=zip --prefix=' . escapeshellarg( WPCA_BUILD_SLUG . '/' ) . ' -o ' . escapeshellarg( $zip ) . ' HEAD' );

	$files = array_values(
		array_filter(
			wpca_build_git( 'archive --format=tar HEAD | tar -t' ),
			static function ( string $path ): bool {
				return '/' !== substr( $path, -1 );
			}
		)
	);
	foreach ( $files as $path ) {
		if ( preg_match( '#^(tests|AGENTS|bin|\.githooks)/|^(composer\.json|package\.json|CLAUDE\.md|AGENTS\.md)$#', $path ) ) {
			wpca_build_fail( 'development file in the zip: ' . $path . '. Check export-ignore in .gitattributes' );
		}
	}

	$commit = wpca_build_git( 'rev-parse --short HEAD' );
	echo sprintf( 'Created %s: version %s, commit %s, %d files.', $zip, $version, $commit[0], count( $files ) ) . PHP_EOL;
}

wpca_build_zip();
