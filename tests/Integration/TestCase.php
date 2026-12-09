<?php
/**
 * Base class of the integration tests: a post type with ACF field groups registered in code.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

use WP_Post;
use WP_UnitTestCase;

/**
 * Registers the test post type and field groups before each test.
 *
 * Field groups (location: post type), in registration order:
 * - "Details" (menu_order 1, wpca_book): wysiwyg, password, url, email, group, date_picker, relationship, file;
 * - "Intro" (menu_order 0, wpca_book): textarea;
 * - "Page notes" (page): text.
 */
abstract class TestCase extends WP_UnitTestCase {

	protected const POST_TYPE = 'wpca_book';

	/**
	 * Keys of the supported fields of the test post type, in the expected order.
	 */
	protected const SUPPORTED_KEYS = array(
		'field_wpca_summary',
		'field_wpca_body',
		'field_wpca_contact',
		'field_wpca_published',
		'field_wpca_related',
		'field_wpca_manual',
	);

	/**
	 * Keys of the field groups registered by the test, removed after it.
	 *
	 * @var array<int, string>
	 */
	private $group_keys = array();

	/**
	 * Registers the post type and the field groups.
	 */
	public function set_up(): void {
		parent::set_up();

		register_post_type(
			self::POST_TYPE,
			array(
				'public' => true,
				'label'  => 'Books',
			)
		);

		$location = static function ( string $post_type ): array {
			return array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => $post_type,
					),
				),
			);
		};

		$this->add_group(
			array(
				'key'        => 'group_wpca_details',
				'title'      => 'Details',
				'menu_order' => 1,
				'location'   => $location( self::POST_TYPE ),
				'fields'     => array(
					$this->field( 'body', 'wysiwyg', 'Body' ),
					$this->field( 'secret', 'password', 'Secret' ),
					$this->field( 'link', 'url', 'Link' ),
					$this->field( 'contact', 'email', 'Contact' ),
					$this->field(
						'box',
						'group',
						'Box',
						array( 'sub_fields' => array( $this->field( 'box_text', 'text', 'Box text' ) ) )
					),
					$this->field( 'published', 'date_picker', 'Published' ),
					$this->field( 'related', 'relationship', 'Related' ),
					$this->field( 'manual', 'file', 'Manual' ),
				),
			)
		);
		$this->add_group(
			array(
				'key'        => 'group_wpca_intro',
				'title'      => 'Intro',
				'menu_order' => 0,
				'location'   => $location( self::POST_TYPE ),
				'fields'     => array( $this->field( 'summary', 'textarea', 'Summary' ) ),
			)
		);
		$this->add_group(
			array(
				'key'      => 'group_wpca_page_notes',
				'title'    => 'Page notes',
				'location' => $location( 'page' ),
				'fields'   => array( $this->field( 'page_note', 'text', 'Page note' ) ),
			)
		);
	}

	/**
	 * Removes the field groups registered by the test.
	 */
	public function tear_down(): void {
		foreach ( $this->group_keys as $key ) {
			acf_remove_local_field_group( $key );
		}
		$this->group_keys = array();
		parent::tear_down();
	}

	/**
	 * Registers a local field group and remembers it for the tear down.
	 *
	 * @param array<string, mixed> $group Field group.
	 */
	protected function add_group( array $group ): void {
		acf_add_local_field_group( $group );
		$this->group_keys[] = (string) $group['key'];
	}

	/**
	 * Returns a field definition with the key "field_wpca_<name>".
	 *
	 * @param string               $name  Field name.
	 * @param string               $type  ACF field type.
	 * @param string               $label Field label.
	 * @param array<string, mixed> $extra Further settings.
	 * @return array<string, mixed> Field definition.
	 */
	protected function field( string $name, string $type, string $label, array $extra = array() ): array {
		return array_merge(
			array(
				'key'   => 'field_wpca_' . $name,
				'name'  => $name,
				'label' => $label,
				'type'  => $type,
			),
			$extra
		);
	}

	/**
	 * Returns an existing post, failing the test if it does not exist.
	 *
	 * @param int $post_id Post ID.
	 * @return WP_Post Post.
	 */
	protected function existing_post( int $post_id ): WP_Post {
		$post = get_post( $post_id );
		$this->assertInstanceOf( WP_Post::class, $post );
		return $post;
	}

	/**
	 * Selects fields of the test post type in the plugin option.
	 *
	 * @param array<int, string> $keys Field keys.
	 */
	protected function select_fields( array $keys ): void {
		update_option( 'wpca_fields', array( self::POST_TYPE => $keys ) );
	}
}
