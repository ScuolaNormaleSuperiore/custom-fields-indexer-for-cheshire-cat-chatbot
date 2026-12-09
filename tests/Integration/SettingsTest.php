<?php
/**
 * Integration tests of the registration and validation of the wpca_fields option.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

/**
 * Every update of wpca_fields is validated against Cheshire Cat Chatbot and ACF.
 */
final class SettingsTest extends TestCase {

	/**
	 * The option is registered with its validation and a default value.
	 */
	public function test_option_is_registered(): void {
		$settings = get_registered_settings();

		$this->assertArrayHasKey( 'wpca_fields', $settings );
		$this->assertSame( 'wpca_sanitize_fields', $settings['wpca_fields']['sanitize_callback'] );
		$this->assertSame( array(), get_option( 'wpca_fields' ) );
	}

	/**
	 * Saving the option keeps only existing supported keys, in field order.
	 */
	public function test_update_option_stores_the_validated_value(): void {
		update_option(
			'wpca_fields',
			array(
				self::POST_TYPE => array( 'field_wpca_manual', 'field_wpca_secret', 'field_wpca_deleted', 'field_wpca_summary', 'field_wpca_page_note' ),
				'page'          => array( 'field_wpca_page_note' ),
				'unknown_type'  => array( 'field_wpca_summary' ),
				'post'          => array(),
			)
		);

		$this->assertSame(
			array(
				self::POST_TYPE => array( 'field_wpca_summary', 'field_wpca_manual' ),
				'page'          => array( 'field_wpca_page_note' ),
			),
			get_option( 'wpca_fields' )
		);
	}

	/**
	 * With a selection in Cheshire Cat Chatbot, other post types are removed.
	 */
	public function test_update_option_follows_the_cheshire_cat_selection(): void {
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( self::POST_TYPE ) );

		update_option(
			'wpca_fields',
			array(
				self::POST_TYPE => array( 'field_wpca_body' ),
				'page'          => array( 'field_wpca_page_note' ),
			)
		);

		$this->assertSame( array( self::POST_TYPE => array( 'field_wpca_body' ) ), get_option( 'wpca_fields' ) );
	}

	/**
	 * When Cheshire Cat Chatbot creates or changes its selection, post types no longer indexed are removed.
	 */
	public function test_cheshire_cat_selection_change_removes_post_types(): void {
		$this->select_fields( array( 'field_wpca_body' ) );
		update_option( 'wpca_fields', get_option( 'wpca_fields' ) + array( 'page' => array( 'field_wpca_page_note' ) ) );

		// The option does not exist yet: it is created (add_option).
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( self::POST_TYPE, 'page' ) );
		$this->assertSame( array( self::POST_TYPE, 'page' ), array_keys( (array) get_option( 'wpca_fields' ) ) );

		// Then it changes (update_option).
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( 'page', 'post' ) );
		$this->assertSame( array( 'page' => array( 'field_wpca_page_note' ) ), get_option( 'wpca_fields' ) );
	}

	/**
	 * The filter ignores a post type no longer indexed, even if its selection is still stored.
	 */
	public function test_filter_ignores_a_post_type_no_longer_indexed(): void {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => self::POST_TYPE,
				'post_content' => 'Original',
			)
		);
		update_field( 'field_wpca_summary', 'Summary', $post_id );
		$this->select_fields( array( 'field_wpca_summary' ) );
		remove_action( 'add_option_cheshire_plugin_declarative_memory_post_types', 'wpca_revalidate_fields' );
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( 'page' ) );
		$this->assertArrayHasKey( self::POST_TYPE, (array) get_option( 'wpca_fields' ), 'The selection is still stored.' );

		$data = array( 'content' => 'Original' );

		$this->assertSame( $data, apply_filters( 'cheshirecat_declarative_memory_data', $data, $this->existing_post( $post_id ) ) );
	}

	/**
	 * Keys of a field deleted from ACF are removed at the next save.
	 */
	public function test_keys_of_deleted_fields_are_removed_at_next_save(): void {
		$this->select_fields( array( 'field_wpca_summary', 'field_wpca_body' ) );
		acf_remove_local_field( 'field_wpca_body' );

		update_option( 'wpca_fields', get_option( 'wpca_fields' ) + array( 'page' => array( 'field_wpca_page_note' ) ) );

		$this->assertSame(
			array(
				self::POST_TYPE => array( 'field_wpca_summary' ),
				'page'          => array( 'field_wpca_page_note' ),
			),
			get_option( 'wpca_fields' )
		);
	}
}
