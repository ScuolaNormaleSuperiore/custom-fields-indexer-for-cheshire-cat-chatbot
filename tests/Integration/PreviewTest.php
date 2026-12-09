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
	 * Without an enabled post type there is nothing to preview.
	 */
	public function test_without_enabled_types_there_is_nothing_to_choose(): void {
		$this->book();

		$html = $this->render();

		$this->assertStringContainsString( 'Enable a post type with published posts', $html );
		$this->assertStringNotContainsString( '<select', $html );
	}
}
