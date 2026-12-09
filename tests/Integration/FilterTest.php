<?php
/**
 * Integration tests of the filter and of the preview.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

use WP_Post;

/**
 * The filter registered on cheshirecat_declarative_memory_data and the preview.
 */
final class FilterTest extends TestCase {

	/**
	 * Creates a test post with two field values.
	 *
	 * @param string $content Post content.
	 * @return WP_Post Post.
	 */
	private function book( string $content = '<p>Main [gallery] text.</p>' ): WP_Post {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => self::POST_TYPE,
				'post_title'   => 'A book',
				'post_content' => $content,
			)
		);
		update_field( 'field_wpca_summary', 'Short summary', $post_id );
		update_field( 'field_wpca_body', '<ul><li>First</li><li>Second</li></ul>', $post_id );
		return $this->existing_post( $post_id );
	}

	/**
	 * Returns the document data as Cheshire Cat Chatbot 2.0.3 builds it.
	 *
	 * @param WP_Post $post Post.
	 * @return array{content: string, metadata: array<string, mixed>} Document data.
	 */
	private function document( WP_Post $post ): array {
		return array(
			'content'  => wp_strip_all_tags( strip_shortcodes( $post->post_content ) ),
			'metadata' => array(
				'origin' => 'wordpress',
				'url'    => get_permalink( $post ),
				'wp_id'  => $post->ID,
				'title'  => $post->post_title,
			),
		);
	}

	/**
	 * The filter appends the selected fields after the content and keeps the metadata.
	 */
	public function test_filter_appends_selected_fields(): void {
		$post = $this->book();
		$data = $this->document( $post );
		$this->select_fields( self::SUPPORTED_KEYS );

		$filtered = apply_filters( 'cheshirecat_declarative_memory_data', $data, $post );

		$this->assertSame( "Main  text.\n\nSummary: Short summary\n\nBody:\n- First\n- Second", $filtered['content'] );
		$this->assertSame( $data['metadata'], $filtered['metadata'] );
	}

	/**
	 * Without configuration, the data stay unchanged.
	 */
	public function test_filter_leaves_data_unchanged_without_configuration(): void {
		$post = $this->book();
		$data = $this->document( $post );

		$this->assertSame( $data, apply_filters( 'cheshirecat_declarative_memory_data', $data, $post ) );
	}

	/**
	 * With fields selected only for another post type, the data stay unchanged.
	 */
	public function test_filter_leaves_data_unchanged_for_another_post_type(): void {
		$post = $this->book();
		$data = $this->document( $post );
		update_option( 'wpca_fields', array( 'page' => array( 'field_wpca_page_note' ) ) );

		$this->assertSame( $data, apply_filters( 'cheshirecat_declarative_memory_data', $data, $post ) );
	}

	/**
	 * With an empty content, the document starts with the first field.
	 */
	public function test_filter_with_empty_content_starts_with_first_field(): void {
		$post = $this->book( '' );
		$this->select_fields( array( 'field_wpca_summary' ) );

		$filtered = apply_filters( 'cheshirecat_declarative_memory_data', $this->document( $post ), $post );

		$this->assertSame( 'Summary: Short summary', $filtered['content'] );
	}

	/**
	 * The preview shows the same content that the filter sends.
	 */
	public function test_preview_matches_the_filtered_document(): void {
		$post = $this->book();
		$this->select_fields( array( 'field_wpca_body', 'field_wpca_summary' ) );

		$filtered = apply_filters( 'cheshirecat_declarative_memory_data', $this->document( $post ), $post );
		$preview  = wpca_build_preview( $post );

		$this->assertSame( $filtered['content'], $preview['content'] );
		$this->assertCount( count( self::SUPPORTED_KEYS ), $preview['fields'] );
		$this->assertNull( $preview['error'] );
	}

	/**
	 * Greater-than signs in quoted attributes stay out of both indexing and preview.
	 */
	public function test_quoted_attributes_do_not_contaminate_the_document(): void {
		$post = $this->book( 'Main text.' );
		$html = '<p title="x > y">Visible</p><ul title=\'x > y\'><li title="x > y">One</li></ul>'
			. '<table><tr><td title="x > y">A</td><td title=\'x > y\'>B</td></tr></table>';
		update_field( 'field_wpca_body', $html, $post->ID );
		$this->select_fields( array( 'field_wpca_body' ) );
		$data = $this->document( $post );

		$filtered = apply_filters( 'cheshirecat_declarative_memory_data', $data, $post );
		$preview  = wpca_build_preview( $post );

		$this->assertSame( "Main text.\n\nBody: Visible\n\n- One\n\nA | B", $filtered['content'] );
		$this->assertSame( $filtered['content'], $preview['content'] );
		$this->assertSame( $data['metadata'], $filtered['metadata'] );
	}

	/**
	 * Text after a sublist returns to its parent in both indexing and preview.
	 */
	public function test_nested_list_continuations_keep_the_parent_level(): void {
		$post = $this->book( 'Main text.' );
		$html = '<ul><li>Root<ol><li>Branch<ul><li>Leaf</li></ul>Branch tail</li></ol>Root tail</li><li>Next</li></ul>';
		update_field( 'field_wpca_body', $html, $post->ID );
		$this->select_fields( array( 'field_wpca_body' ) );
		$data = $this->document( $post );

		$filtered = apply_filters( 'cheshirecat_declarative_memory_data', $data, $post );
		$preview  = wpca_build_preview( $post );

		$this->assertSame( "Main text.\n\nBody:\n- Root\n  - Branch\n    - Leaf\n  Branch tail\nRoot tail\n- Next", $filtered['content'] );
		$this->assertSame( $filtered['content'], $preview['content'] );
		$this->assertSame( $data['metadata'], $filtered['metadata'] );
	}
}
