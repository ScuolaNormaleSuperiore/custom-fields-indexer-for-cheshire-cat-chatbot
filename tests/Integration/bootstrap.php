<?php
/**
 * PHPUnit bootstrap for the integration tests.
 *
 * Runs inside the wp-env tests container: loads the WordPress test library,
 * free ACF and this plugin.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

$wpca_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( false === $wpca_tests_dir || '' === $wpca_tests_dir ) {
	$wpca_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $wpca_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WordPress test library not found in {$wpca_tests_dir}. Run the integration tests in wp-env: see README, \"Test di integrazione\".\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Bootstrap output before WordPress is loaded.
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );

require_once $wpca_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require WP_PLUGIN_DIR . '/advanced-custom-fields/acf.php';
		require dirname( __DIR__, 2 ) . '/custom-fields-indexer-for-cheshire-cat-chatbot.php';
	}
);

require $wpca_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/TestCase.php';
