<?php
/**
 * Checks that the unit test environment works.
 *
 * Placeholder until the plugin has code to test: remove it when the first real tests arrive.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Smoke test for PHPUnit and Brain Monkey.
 */
final class SetupTest extends TestCase {

	/**
	 * Brain Monkey replaces a WordPress function for the duration of a test.
	 */
	public function test_brain_monkey_stubs_wordpress_functions(): void {
		Functions\when( 'get_option' )->justReturn( array() );

		$this->assertSame( array(), get_option( 'wpca_fields' ) );
	}
}
