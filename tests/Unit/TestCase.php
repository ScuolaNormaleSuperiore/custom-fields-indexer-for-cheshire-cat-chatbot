<?php
/**
 * Base class for the unit tests.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Sets up and tears down Brain Monkey around every test.
 */
abstract class TestCase extends PHPUnitTestCase {

	use MockeryPHPUnitIntegration;

	/**
	 * Starts Brain Monkey before each test and stubs the WordPress cleaning functions.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'strip_shortcodes' )->returnArg();
		// Same steps as wp_strip_all_tags() in WordPress core.
		Functions\when( 'wp_strip_all_tags' )->alias(
			static function ( string $text ): string {
				$text = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', $text );
				return trim( strip_tags( $text ) );
			}
		);
	}

	/**
	 * Resets Brain Monkey after each test.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
