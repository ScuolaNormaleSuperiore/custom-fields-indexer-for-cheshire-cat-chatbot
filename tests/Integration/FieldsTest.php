<?php
/**
 * Integration tests of the discovery of the ACF fields and of the reading of their values.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

/**
 * Field discovery and value reading on real ACF.
 */
final class FieldsTest extends TestCase {

	/**
	 * Returns the keys of the supported fields of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return array<int, string> Field keys.
	 */
	private function supported_keys( string $post_type ): array {
		return array_map(
			static function ( array $field ): string {
				return (string) $field['key'];
			},
			wpca_get_supported_fields( $post_type )
		);
	}

	/**
	 * Groups follow menu_order, fields follow the group; unsupported types and containers are left out.
	 */
	public function test_discovery_keeps_supported_fields_in_group_and_field_order(): void {
		$this->assertSame( self::SUPPORTED_KEYS, $this->supported_keys( self::POST_TYPE ) );
	}

	/**
	 * Groups of another post type are not discovered.
	 */
	public function test_discovery_is_limited_to_the_post_type(): void {
		$this->assertSame( array( 'field_wpca_page_note' ), $this->supported_keys( 'page' ) );
		$this->assertSame( array(), $this->supported_keys( 'post' ) );
	}

	/**
	 * Records what ACF returns for groups with mixed location rules (README, "Limiti noti").
	 *
	 * With the post type alone, ACF leaves out groups that combine it in AND with
	 * another rule, and keeps groups with an OR branch on the post type alone.
	 */
	public function test_discovery_of_groups_with_mixed_location_rules(): void {
		$rule  = static function ( string $param, string $value ): array {
			return array(
				'param'    => $param,
				'operator' => '==',
				'value'    => $value,
			);
		};
		$cases = array(
			'and_template'  => array( array( $rule( 'post_type', self::POST_TYPE ), $rule( 'page_template', 'templates/special.php' ) ) ),
			'and_category'  => array( array( $rule( 'post_type', self::POST_TYPE ), $rule( 'post_category', 'category:news' ) ) ),
			'and_post'      => array( array( $rule( 'post_type', self::POST_TYPE ), $rule( 'post', '123' ) ) ),
			'only_template' => array( array( $rule( 'page_template', 'templates/special.php' ) ) ),
			'or_template'   => array( array( $rule( 'page_template', 'templates/special.php' ) ), array( $rule( 'post_type', self::POST_TYPE ) ) ),
		);
		foreach ( $cases as $name => $location ) {
			$this->add_group(
				array(
					'key'        => 'group_wpca_' . $name,
					'title'      => $name,
					'menu_order' => 2,
					'location'   => $location,
					'fields'     => array( $this->field( $name, 'text', $name ) ),
				)
			);
		}

		$this->assertSame(
			array_merge( self::SUPPORTED_KEYS, array( 'field_wpca_or_template' ) ),
			$this->supported_keys( self::POST_TYPE )
		);
	}

	/**
	 * Saved values are read unformatted, by key, and converted by the handlers.
	 */
	public function test_report_reads_saved_values_through_the_handlers(): void {
		$related_published = self::factory()->post->create( array( 'post_title' => 'Rock &amp; <em>Roll</em>' ) );
		$related_draft     = self::factory()->post->create(
			array(
				'post_title'  => 'Draft book',
				'post_status' => 'draft',
			)
		);
		$manual            = self::factory()->attachment->create_object(
			array(
				'file'           => 'manual.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'User manual',
				'post_content'   => 'How to use it.',
			)
		);
		$post_id           = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		$body              = '<p>Intro.</p><ul><li>First</li><li>Second<ul><li>Nested</li></ul></li></ul>';

		update_field( 'field_wpca_summary', 'Short <b>summary</b> &amp; more', $post_id );
		update_field( 'field_wpca_body', $body, $post_id );
		update_field( 'field_wpca_contact', 'info@example.org', $post_id );
		update_field( 'field_wpca_published', '20261202', $post_id );
		update_field( 'field_wpca_related', array( $related_draft, $related_published ), $post_id );
		update_field( 'field_wpca_manual', $manual, $post_id );
		$this->select_fields( self::SUPPORTED_KEYS );

		$texts = array();
		foreach ( wpca_get_field_report( $this->existing_post( $post_id ) ) as $entry ) {
			$this->assertSame( 'included', $entry['status'], $entry['key'] );
			$texts[ $entry['key'] ] = $entry['text'];
		}

		$this->assertSame(
			array(
				'field_wpca_summary'   => 'Short summary & more',
				'field_wpca_body'      => "Intro.\n\n- First\n- Second\n  - Nested",
				'field_wpca_contact'   => 'info@example.org',
				'field_wpca_published' => '2026-12-02',
				'field_wpca_related'   => 'Rock & Roll',
				'field_wpca_manual'    => "User manual\nHow to use it.\n" . wp_get_attachment_url( $manual ),
			),
			$texts
		);
	}

	/**
	 * Unselected fields are reported but not read; selected empty fields are skipped.
	 */
	public function test_report_marks_unselected_and_empty_fields(): void {
		$post_id = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		update_field( 'field_wpca_summary', 'Summary text', $post_id );
		update_field( 'field_wpca_body', '<p></p>', $post_id );
		$this->select_fields( array( 'field_wpca_body', 'field_wpca_contact' ) );

		$statuses = array();
		foreach ( wpca_get_field_report( $this->existing_post( $post_id ) ) as $entry ) {
			$statuses[ $entry['key'] ] = $entry['status'];
		}

		$this->assertSame(
			array(
				'field_wpca_summary'   => 'not_selected',
				'field_wpca_body'      => 'empty',
				'field_wpca_contact'   => 'empty',
				'field_wpca_published' => 'not_selected',
				'field_wpca_related'   => 'not_selected',
				'field_wpca_manual'    => 'not_selected',
			),
			$statuses
		);
	}

	/**
	 * A selected field with a value that cannot be used is reported with its reason, not as empty.
	 */
	public function test_report_tells_invalid_and_unavailable_values_from_empty_ones(): void {
		$draft   = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$post_id = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		update_field( 'field_wpca_contact', 'invalid address', $post_id );
		update_field( 'field_wpca_published', '2026-13-45', $post_id );
		update_field( 'field_wpca_related', array( $draft ), $post_id );
		$this->select_fields( array( 'field_wpca_body', 'field_wpca_contact', 'field_wpca_published', 'field_wpca_related' ) );

		$statuses = array_column( wpca_get_field_report( $this->existing_post( $post_id ) ), 'status', 'key' );

		$this->assertSame( 'empty', $statuses['field_wpca_body'] );
		$this->assertSame( 'invalid', $statuses['field_wpca_contact'] );
		$this->assertSame( 'invalid', $statuses['field_wpca_published'] );
		$this->assertSame( 'unavailable', $statuses['field_wpca_related'] );
	}

	/**
	 * A value rejected by a custom handler is reported with a neutral status.
	 */
	public function test_report_uses_a_neutral_status_for_custom_handlers(): void {
		add_filter(
			'wpca_field_handlers',
			static function ( array $handlers ): array {
				$handlers['email'] = '__return_empty_string';
				return $handlers;
			}
		);
		$post_id = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		update_field( 'field_wpca_contact', 'info@example.org', $post_id );
		$this->select_fields( array( 'field_wpca_contact' ) );

		$statuses = array_column( wpca_get_field_report( $this->existing_post( $post_id ) ), 'status', 'key' );

		$this->assertSame( 'skipped', $statuses['field_wpca_contact'] );
	}

	/**
	 * A deleted attachment is reported as unavailable, without errors.
	 */
	public function test_report_skips_a_deleted_attachment(): void {
		$manual  = self::factory()->attachment->create_object( array( 'file' => 'manual.pdf' ) );
		$post_id = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		update_field( 'field_wpca_manual', $manual, $post_id );
		wp_delete_attachment( $manual, true );
		$this->select_fields( array( 'field_wpca_manual' ) );

		$report = wpca_get_field_report( $this->existing_post( $post_id ) );

		$this->assertSame( 'unavailable', $report[5]['status'] );
	}
}
