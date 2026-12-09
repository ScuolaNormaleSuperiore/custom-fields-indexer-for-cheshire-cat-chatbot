<?php
/**
 * Integration tests of the notices shown in the administration.
 *
 * Cheshire Cat Chatbot is not installed in the test environment.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

use WPDieException;

/**
 * Texts of the notices, display in the settings page, clearing of the last error, administration-wide notice.
 */
final class AdminNoticesTest extends TestCase {

	/**
	 * Loads the administration functions and logs in an administrator.
	 */
	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Removes the request variables set by the tests.
	 */
	public function tear_down(): void {
		unset( $_GET['wpca-error-cleared'], $_REQUEST['_wpnonce'] );
		parent::tear_down();
	}

	/**
	 * Returns the output of a callback.
	 *
	 * @param callable $callback Callback that prints.
	 * @return string Output.
	 */
	private function output( callable $callback ): string {
		ob_start();
		$callback();
		return (string) ob_get_clean();
	}

	/**
	 * Returns the text of a notice.
	 *
	 * @param string                    $code Code.
	 * @param array<string, int|string> $data Data.
	 * @return string HTML.
	 */
	private function message( string $code, array $data = array() ): string {
		return wpca_get_notice_message(
			array(
				'code'     => $code,
				'severity' => 'warning',
				'data'     => $data,
			)
		);
	}

	/**
	 * Every notice has its own text, with its details.
	 */
	public function test_every_notice_has_a_text_with_its_details(): void {
		$this->assertStringContainsString( 'Cheshire Cat Chatbot is not active', $this->message( 'cheshire_cat_inactive' ) );
		$this->assertStringContainsString( 'cheshire-cat-chatbot-hook.patch', $this->message( 'patch_missing' ) );
		$this->assertStringContainsString( 'CHESHIRE_CAT_DECLARATIVE_DATA_FILTER', $this->message( 'patch_partial', array( 'missing' => 'constant' ) ) );
		$this->assertStringContainsString( 'inc/declarative-memory.php', $this->message( 'patch_partial', array( 'missing' => 'filter' ) ) );
		$this->assertStringContainsString( '/srv/plugins/cheshire/inc/declarative-memory.php', $this->message( 'patch_unverifiable', array( 'path' => '/srv/plugins/cheshire/inc/declarative-memory.php' ) ) );
		$this->assertStringContainsString( 'Advanced Custom Fields is not active', $this->message( 'acf_inactive' ) );
		$this->assertStringContainsString( 'Books <code>wpca_book</code>', $this->message( 'type_not_indexed', array( 'post_type' => self::POST_TYPE ) ) );
		$this->assertStringContainsString( 'no longer has supported ACF fields', $this->message( 'type_without_fields', array( 'post_type' => self::POST_TYPE ) ) );
	}

	/**
	 * The last error links the post and escapes the message.
	 */
	public function test_last_error_text_links_the_post_and_escapes_the_message(): void {
		$post_id = self::factory()->post->create( array( 'post_title' => 'Broken book' ) );

		$text = $this->message(
			'last_error',
			array(
				'time'    => 1765000000,
				'post_id' => $post_id,
				'message' => '<script>alert(1)</script>',
			)
		);

		$this->assertStringContainsString( '>Broken book</a>', $text );
		$this->assertStringContainsString( 'post=' . $post_id, $text );
		$this->assertStringContainsString( '&lt;script&gt;', $text );
		$this->assertStringNotContainsString( '<script>', $text );
	}

	/**
	 * The settings page shows the notices at the top: here Cheshire Cat Chatbot is missing.
	 */
	public function test_settings_page_shows_the_notices(): void {
		$html = $this->output( 'wpca_render_settings_page' );

		$this->assertMatchesRegularExpression( '/<div class="notice notice-error inline"><p>Cheshire Cat Chatbot is not active/', $html );
		$this->assertLessThan( strpos( $html, '<form method="post" action="options.php">' ), strpos( $html, 'notice-error' ) );
	}

	/**
	 * The last error is shown with the button that clears it.
	 */
	public function test_last_error_is_shown_with_the_clear_button(): void {
		wpca_record_error( 7, 'Boom' );

		$html = $this->output( 'wpca_render_page_notices' );

		$this->assertStringContainsString( 'notice-warning inline', $html );
		$this->assertStringContainsString( '<code>Boom</code>', $html );
		$this->assertStringContainsString( 'admin-post.php', $html );
		$this->assertStringContainsString( 'name="action" value="wpca_clear_last_error"', $html );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
	}

	/**
	 * With a valid nonce, an administrator clears the last error.
	 */
	public function test_clear_with_valid_nonce_removes_the_error(): void {
		wpca_record_error( 7, 'Boom' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'wpca_clear_last_error' );

		wpca_clear_last_error();

		$this->assertFalse( get_option( 'wpca_last_error' ) );
	}

	/**
	 * Without a valid nonce the error stays.
	 */
	public function test_clear_without_nonce_is_refused(): void {
		wpca_record_error( 7, 'Boom' );
		$_REQUEST['_wpnonce'] = 'invalid';

		try {
			wpca_clear_last_error();
			$this->fail( 'The request must be refused.' );
		} catch ( WPDieException $e ) {
			$this->assertIsArray( get_option( 'wpca_last_error' ) );
		}
	}

	/**
	 * A user without manage_options cannot clear the error, even with a valid nonce.
	 */
	public function test_clear_requires_manage_options(): void {
		wpca_record_error( 7, 'Boom' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'wpca_clear_last_error' );

		try {
			wpca_clear_last_error();
			$this->fail( 'The request must be refused.' );
		} catch ( WPDieException $e ) {
			$this->assertIsArray( get_option( 'wpca_last_error' ) );
		}
	}

	/**
	 * After clearing, the page confirms it.
	 */
	public function test_page_confirms_the_clearing(): void {
		$_GET['wpca-error-cleared'] = 'yes';
		$this->assertStringNotContainsString( 'The last error was cleared.', $this->output( 'wpca_render_page_notices' ), 'Only the value set by the redirect counts.' );

		$_GET['wpca-error-cleared'] = '1';
		$this->assertStringContainsString( 'The last error was cleared.', $this->output( 'wpca_render_page_notices' ) );
	}

	/**
	 * The administration-wide notice is not shown when Cheshire Cat Chatbot is inactive or to other users.
	 */
	public function test_global_notice_is_not_shown_without_a_missing_filter(): void {
		$this->select_fields( array( 'field_wpca_body' ) );

		$this->assertSame( '', $this->output( 'wpca_render_global_notice' ), 'Cheshire Cat Chatbot inactive: the page notice is enough.' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', $this->output( 'wpca_render_global_notice' ) );
	}

	/**
	 * The clearing and the administration-wide notice are hooked.
	 */
	public function test_hooks_are_registered(): void {
		$this->assertSame( 10, has_action( 'admin_notices', 'wpca_render_global_notice' ) );
		$this->assertSame( 10, has_action( 'admin_post_wpca_clear_last_error', 'wpca_handle_clear_last_error' ) );
	}
}
