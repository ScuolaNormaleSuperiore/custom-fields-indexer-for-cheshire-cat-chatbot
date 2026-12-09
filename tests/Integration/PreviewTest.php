<?php
/**
 * Integration tests of the preview in the settings page.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

/**
 * Choice of the post, checks on the requested post and printed document.
 */
final class PreviewTest extends TestCase {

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
		unset( $_GET['wpca_preview'], $_GET['wpca_preview_id'] );
		parent::tear_down();
	}

	/**
	 * Creates a published test post with a summary.
	 *
	 * @param array<string, mixed> $args    Post arguments.
	 * @param string               $summary Value of the summary field.
	 * @return int Post ID.
	 */
	private function book( array $args = array(), string $summary = 'Short summary' ): int {
		$post_id = self::factory()->post->create( array_merge( array( 'post_type' => self::POST_TYPE ), $args ) );
		update_field( 'field_wpca_summary', $summary, $post_id );
		return $post_id;
	}

	/**
	 * Prints the preview section and returns its HTML.
	 *
	 * @return string HTML.
	 */
	private function render(): string {
		ob_start();
		wpca_render_preview_section();
		return (string) ob_get_clean();
	}

	/**
	 * The menu offers the latest published posts of the enabled post types only, newest first.
	 */
	public function test_choices_are_the_latest_published_posts_of_enabled_types(): void {
		$old   = $this->book( array( 'post_date' => '2026-01-01 10:00:00' ) );
		$new   = $this->book( array( 'post_date' => '2026-06-01 10:00:00' ) );
		$draft = $this->book( array( 'post_status' => 'draft' ) );
		self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->select_fields( array( 'field_wpca_summary' ) );

		$choices = wpca_get_preview_choices();

		$this->assertSame( array( self::POST_TYPE ), array_keys( $choices ) );
		$this->assertSame( array( $new, $old ), array_keys( $choices[ self::POST_TYPE ]['posts'] ) );
		$this->assertArrayNotHasKey( $draft, $choices[ self::POST_TYPE ]['posts'] );
	}

	/**
	 * The menu offers at most 20 posts per post type.
	 */
	public function test_choices_are_limited(): void {
		self::factory()->post->create_many( 22, array( 'post_type' => self::POST_TYPE ) );
		$this->select_fields( array( 'field_wpca_summary' ) );

		$this->assertCount( 20, wpca_get_preview_choices()[ self::POST_TYPE ]['posts'] );
	}

	/**
	 * Only published posts of enabled post types can be previewed.
	 */
	public function test_only_indexed_posts_can_be_previewed(): void {
		$published = $this->book();
		$draft     = $this->book( array( 'post_status' => 'draft' ) );
		$page      = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->select_fields( array( 'field_wpca_summary' ) );

		$this->assertInstanceOf( \WP_Post::class, wpca_get_preview_post( $published ) );
		$this->assertSame( 'not_found', wpca_get_preview_post( 999999 ) );
		$this->assertSame( 'not_found', wpca_get_preview_post( 0 ) );
		$this->assertSame( 'not_published', wpca_get_preview_post( $draft ) );
		$this->assertSame( 'type_not_enabled', wpca_get_preview_post( $page ) );
	}

	/**
	 * The typed ID wins over the menu.
	 */
	public function test_typed_id_wins_over_the_menu(): void {
		$_GET['wpca_preview'] = '12';
		$this->assertSame( 12, wpca_get_requested_preview_id() );

		$_GET['wpca_preview_id'] = '34';
		$this->assertSame( 34, wpca_get_requested_preview_id() );

		$_GET['wpca_preview_id'] = '';
		$this->assertSame( 12, wpca_get_requested_preview_id(), 'An empty typed ID leaves the menu choice.' );
	}

	/**
	 * Only digits are accepted as post ID: other values are invalid, not converted.
	 */
	public function test_requested_id_accepts_only_digits(): void {
		$this->assertSame( 0, wpca_get_requested_preview_id(), 'Nothing requested.' );

		foreach ( array( '12abc', '-5', 'dog', '0', '1.5', '1e3', '1<b>2', ' 12 ', ' ' ) as $value ) {
			$_GET['wpca_preview_id'] = $value;
			$this->assertSame( -1, wpca_get_requested_preview_id(), "Typed value $value." );
		}

		unset( $_GET['wpca_preview_id'] );
		$_GET['wpca_preview'] = '12abc';
		$this->assertSame( -1, wpca_get_requested_preview_id(), 'Menu value 12abc.' );

		$_GET['wpca_preview'] = array( '12' );
		$this->assertSame( 0, wpca_get_requested_preview_id(), 'An array is ignored.' );
	}

	/**
	 * An invalid ID is explained, without converting it into another post.
	 */
	public function test_preview_explains_an_invalid_id(): void {
		$post_id = $this->book();
		$this->select_fields( array( 'field_wpca_summary' ) );
		$_GET['wpca_preview_id'] = $post_id . 'abc';

		$html = $this->render();

		$this->assertStringContainsString( 'The post ID is not valid', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
	}

	/**
	 * The preview prints the same document as the indexing, with the table of the fields.
	 */
	public function test_preview_prints_the_document_and_the_fields(): void {
		$post_id = $this->book( array( 'post_content' => '<p>Main text.</p>' ) );
		update_field( 'field_wpca_body', '<ul><li>First</li></ul>', $post_id );
		$this->select_fields( array( 'field_wpca_summary', 'field_wpca_body', 'field_wpca_contact' ) );
		$_GET['wpca_preview'] = (string) $post_id;

		$html     = $this->render();
		$expected = wpca_build_preview( $this->existing_post( $post_id ) )['content'];

		$this->assertSame( "Main text.\n\nSummary: Short summary\n\nBody:\n- First", $expected );
		$this->assertStringContainsString( '>' . esc_textarea( $expected ) . '</textarea>', $html );
		$this->assertStringContainsString( '(' . mb_strlen( $expected ) . ' characters)', $html );
		$this->assertSame( 1, substr_count( $html, '<td>Empty: skipped</td>' ), 'The contact field is selected but empty.' );
		$this->assertSame( 2, substr_count( $html, '<td>Included</td>' ) );
		$this->assertSame( 3, substr_count( $html, '<td>Not selected</td>' ) );
		$this->assertStringNotContainsString( 'token limit', $html );
	}

	/**
	 * The page shows why a selected field is skipped.
	 */
	public function test_preview_shows_why_a_field_is_skipped(): void {
		$post_id = $this->book();
		update_field( 'field_wpca_contact', 'invalid address', $post_id );
		$this->select_fields( array( 'field_wpca_summary', 'field_wpca_contact' ) );
		$_GET['wpca_preview'] = (string) $post_id;

		$html = $this->render();

		$this->assertStringContainsString( '<td>Not valid: skipped</td>', $html );
		$this->assertStringNotContainsString( '<td>Empty: skipped</td>', $html );
	}

	/**
	 * A post that cannot be previewed is explained, without a document.
	 */
	public function test_preview_explains_a_refused_post(): void {
		$draft = $this->book( array( 'post_status' => 'draft' ) );
		$this->book();
		$this->select_fields( array( 'field_wpca_summary' ) );
		$_GET['wpca_preview_id'] = (string) $draft;

		$html = $this->render();

		$this->assertStringContainsString( 'The post is not published', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
	}

	/**
	 * A document longer than the threshold is flagged and never truncated.
	 */
	public function test_long_document_is_flagged_and_not_truncated(): void {
		$long    = str_repeat( 'Lorem ipsum dolor sit amet. ', 800 );
		$post_id = $this->book( array(), $long );
		$this->select_fields( array( 'field_wpca_summary' ) );
		$_GET['wpca_preview'] = (string) $post_id;

		$html = $this->render();

		$this->assertStringContainsString( 'token limit of the embedding model', $html );
		$this->assertStringContainsString( trim( $long ) . '</textarea>', $html );
	}

	/**
	 * Text that looks like markup is printed as text.
	 */
	public function test_preview_escapes_the_document(): void {
		$post_id = $this->book( array( 'post_title' => 'Book <em>one</em>' ), '&lt;script&gt;alert(1)&lt;/script&gt;' );
		$this->select_fields( array( 'field_wpca_summary' ) );
		$_GET['wpca_preview'] = (string) $post_id;

		$html = $this->render();

		$this->assertStringContainsString( 'Summary: &lt;script&gt;alert(1)&lt;/script&gt;', $html );
		$this->assertStringNotContainsString( '<script>alert(1)', $html );
		$this->assertStringNotContainsString( '<em>one</em>', $html );
	}

	/**
	 * A selection left for a post type no longer indexed: the preview shows the document
	 * the filter would send, without the fields, and the command-line warnings say why.
	 */
	public function test_preview_ignores_a_selection_for_a_post_type_no_longer_indexed(): void {
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( self::POST_TYPE ) );
		$post_id = $this->book( array( 'post_content' => '<p>Original.</p>' ), 'Additional text' );
		$this->select_fields( array( 'field_wpca_summary' ) );
		$post = $this->existing_post( $post_id );
		$this->assertTrue( wpca_build_preview( $post )['applied'], 'Indexed post type: fields added.' );

		// Cheshire Cat Chatbot stops indexing the post type while the selection stays stored.
		remove_action( 'add_option_cheshire_plugin_declarative_memory_post_types', 'wpca_revalidate_fields' );
		remove_action( 'update_option_cheshire_plugin_declarative_memory_post_types', 'wpca_revalidate_fields' );
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( 'page' ) );
		$this->assertSame( array( 'field_wpca_summary' ), wpca_get_selected_keys( self::POST_TYPE ) );

		$preview  = wpca_build_preview( $post );
		$data     = array( 'content' => wpca_get_original_content( $post ) );
		$filtered = wpca_filter_declarative_memory_data( $data, $post );
		$statuses = array_column( $preview['fields'], 'status', 'key' );

		$this->assertFalse( $preview['applied'] );
		$this->assertSame( 'Original.', $preview['content'] );
		$this->assertSame( $filtered['content'], $preview['content'], 'Preview and filter agree.' );
		$this->assertSame( 'not_applied', $statuses['field_wpca_summary'] );
		$this->assertSame( '', array_column( $preview['fields'], 'text', 'key' )['field_wpca_summary'] );
		$this->assertSame( 'not_selected', $statuses['field_wpca_body'] );

		$warnings = implode( "\n", wpca_get_preview_warnings( $post ) );
		$this->assertStringContainsString( 'Cheshire Cat Chatbot does not index the post type wpca_book.', $warnings );
		$this->assertStringContainsString( 'Fields are selected for the post type wpca_book, but it is not among the post types indexed', $warnings );
	}

	/**
	 * The command-line warnings for a post that would be indexed with its fields: none.
	 */
	public function test_no_preview_warnings_for_an_indexed_post(): void {
		$post_id = $this->book();
		$this->select_fields( array( 'field_wpca_summary' ) );

		$this->assertSame( array(), wpca_get_preview_warnings( $this->existing_post( $post_id ) ) );
	}

	/**
	 * Without an enabled post type there is nothing to preview.
	 */
	public function test_without_enabled_types_there_is_nothing_to_choose(): void {
		$this->book();

		$html = $this->render();

		$this->assertStringContainsString( 'Enable a post type with published posts', $html );
		$this->assertStringNotContainsString( '<select', $html );
	}

	/**
	 * @return array<string, array{0: class-string<\Error|\RuntimeException>, 1: string}> Error class and message.
	 */
	public function provide_extraction_errors(): array {
		return array(
			'PHP error'     => array( \Error::class, 'Handler failure <script>alert(1)</script>' ),
			'exception'     => array( \RuntimeException::class, 'Handler failure' ),
			'empty message' => array( \Error::class, '' ),
		);
	}

	/**
	 * Failed previews show an escaped diagnosis and original content, without changing the last indexing error.
	 *
	 * @dataProvider provide_extraction_errors
	 * @param class-string<\Error|\RuntimeException> $error_class Error class.
	 * @param string                               $message     Error message.
	 */
	public function test_preview_explains_extraction_errors( string $error_class, string $message ): void {
		$post_id = $this->book( array( 'post_content' => '<p>Original.</p>' ), 'Partial summary' );
		update_field( 'field_wpca_body', 'Broken body', $post_id );
		$this->select_fields( array( 'field_wpca_summary', 'field_wpca_body' ) );
		$previous_error = array( 'time' => 1765000000, 'post_id' => 7, 'message' => 'Previous indexing error' );
		update_option( 'wpca_last_error', $previous_error, false );
		add_filter(
			'wpca_field_handlers',
			static function ( array $handlers ) use ( $error_class, $message ): array {
				$handlers['wysiwyg'] = static function () use ( $error_class, $message ): string {
					throw new $error_class( $message );
				};
				return $handlers;
			}
		);
		$_GET['wpca_preview'] = (string) $post_id;

		$preview = wpca_build_preview( $this->existing_post( $post_id ) );
		$html    = $this->render();

		$this->assertSame( 'Original.', $preview['content'] );
		$this->assertFalse( $preview['applied'] );
		$this->assertSame( array(), $preview['fields'] );
		$this->assertSame( '' !== $message ? $message : $error_class, $preview['error'] );
		$this->assertStringContainsString( 'Only the original content is shown', $html );
		$this->assertStringContainsString( 'Nothing was sent', $html );
		$this->assertStringContainsString( esc_html( '' !== $message ? $message : $error_class ), $html );
		$this->assertStringContainsString( '>Original.</textarea>', $html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringNotContainsString( 'Partial summary', $html );
		$this->assertStringNotContainsString( '<table', $html, 'No partial field report is shown.' );
		$this->assertSame( $previous_error, get_option( 'wpca_last_error' ) );
	}
}
