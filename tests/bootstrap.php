<?php
/**
 * PHPUnit bootstrap for the unit tests.
 *
 * Unit tests run without WordPress: Brain Monkey stubs the WordPress functions.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs/class-wp-post.php';
require_once __DIR__ . '/Unit/TestCase.php';

require_once dirname( __DIR__ ) . '/includes/text.php';
require_once dirname( __DIR__ ) . '/includes/handlers.php';
require_once dirname( __DIR__ ) . '/includes/fields.php';
require_once dirname( __DIR__ ) . '/includes/document.php';
require_once dirname( __DIR__ ) . '/includes/settings.php';
require_once dirname( __DIR__ ) . '/includes/status.php';
require_once dirname( __DIR__ ) . '/includes/admin-notices.php';
