<?php
/**
 * Checks of the integration test environment.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

use WP_UnitTestCase;

/**
 * The environment runs this plugin on free ACF.
 */
final class EnvironmentTest extends WP_UnitTestCase {

	/**
	 * This plugin and ACF are loaded.
	 */
	public function test_plugin_and_acf_are_loaded(): void {
		$this->assertTrue( function_exists( 'wpca_filter_declarative_memory_data' ) );
		$this->assertTrue( function_exists( 'acf_get_field_groups' ) );
		$this->assertSame( 10, has_filter( 'cheshirecat_declarative_memory_data', 'wpca_filter_declarative_memory_data' ) );
	}

	/**
	 * ACF is the free version, the only one the plugin supports (PROJECT.md, section 1).
	 */
	public function test_acf_is_the_free_version(): void {
		$this->assertFalse( defined( 'ACF_PRO' ) && ACF_PRO );
		$this->assertFalse( function_exists( 'acf_add_options_page' ), 'ACF PRO functions must not be available.' );
	}
}
