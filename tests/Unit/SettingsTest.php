<?php
/**
 * Tests of the validation of the wpca_fields option.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Validation of wpca_fields and candidate post types.
 */
final class SettingsTest extends TestCase {

	/**
	 * Fields by post type of the test site, in ACF order: one group per post type.
	 */
	private const FIELDS = array(
		'service' => array(
			array(
				'key'  => 'field_features',
				'name' => 'features',
				'type' => 'wysiwyg',
			),
			array(
				'key'  => 'field_link',
				'name' => 'link',
				'type' => 'url',
			),
			array(
				'key'  => 'field_office',
				'name' => 'office',
				'type' => 'relationship',
			),
		),
		'faq'     => array(
			array(
				'key'  => 'field_service',
				'name' => 'service',
				'type' => 'post_object',
			),
		),
		'post'    => array(
			array(
				'key'  => 'field_summary',
				'name' => 'summary',
				'type' => 'textarea',
			),
		),
	);

	/**
	 * Configures the site: post types indexed by Cheshire Cat Chatbot, public and registered post types, ACF fields.
	 *
	 * @param array<int, string> $indexed    Post types selected in Cheshire Cat Chatbot (empty: all).
	 * @param array<int, string> $public     Public post types.
	 * @param array<int, string> $registered Registered post types.
	 * @param mixed              $stored     Stored value of wpca_fields.
	 */
	private function given_site( array $indexed, array $public = array( 'post', 'page', 'service' ), array $registered = array( 'post', 'page', 'service', 'faq' ), $stored = array() ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $name, $default_value = false ) use ( $indexed, $stored ) {
				if ( 'cheshire_plugin_declarative_memory_post_types' === $name ) {
					return $indexed;
				}
				return 'wpca_fields' === $name ? $stored : $default_value;
			}
		);
		Functions\when( 'get_post_types' )->justReturn( array_combine( $public, $public ) );
		Functions\when( 'post_type_exists' )->alias(
			static function ( string $post_type ) use ( $registered ): bool {
				return in_array( $post_type, $registered, true );
			}
		);
		Functions\when( 'acf_get_field_groups' )->alias(
			static function ( array $filter ): array {
				$post_type = (string) $filter['post_type'];
				return isset( self::FIELDS[ $post_type ] ) ? array( array( 'key' => 'group_' . $post_type ) ) : array();
			}
		);
		Functions\when( 'acf_get_fields' )->alias(
			static function ( array $group ): array {
				return self::FIELDS[ substr( (string) $group['key'], 6 ) ];
			}
		);
	}

	/**
	 * With a selection in Cheshire Cat Chatbot, only the selected registered post types qualify.
	 */
	public function test_candidates_are_the_selected_registered_post_types(): void {
		$this->given_site( array( 'service', 'faq', 'removed', 'faq' ) );

		$this->assertSame( array( 'service', 'faq' ), wpca_get_candidate_post_types() );
	}

	/**
	 * Without a selection in Cheshire Cat Chatbot, all public post types qualify.
	 */
	public function test_candidates_without_selection_are_the_public_post_types(): void {
		$this->given_site( array() );

		$this->assertSame( array( 'post', 'page', 'service' ), wpca_get_candidate_post_types() );
	}

	/**
	 * Valid keys are kept in ACF order, without duplicates.
	 */
	public function test_keeps_valid_keys_in_field_order(): void {
		$this->given_site( array( 'service', 'faq' ) );

		$this->assertSame(
			array(
				'service' => array( 'field_features', 'field_office' ),
				'faq'     => array( 'field_service' ),
			),
			wpca_validate_fields(
				array(
					'service' => array( 'field_office', 'field_features', 'field_office' ),
					'faq'     => array( 'field_service' ),
				)
			)
		);
	}

	/**
	 * Unknown keys, keys of unsupported fields and keys of another post type are removed.
	 */
	public function test_removes_unknown_unsupported_and_foreign_keys(): void {
		$this->given_site( array( 'service', 'faq' ) );

		$this->assertSame(
			array( 'service' => array( 'field_features' ) ),
			wpca_validate_fields( array( 'service' => array( 'field_features', 'field_deleted', 'field_link', 'field_service' ) ) )
		);
	}

	/**
	 * A post type left without valid keys is removed.
	 */
	public function test_removes_post_type_without_keys(): void {
		$this->given_site( array( 'service', 'faq' ) );

		$this->assertSame(
			array(),
			wpca_validate_fields(
				array(
					'service' => array(),
					'faq'     => array( 'field_deleted' ),
				)
			)
		);
	}

	/**
	 * Post types not indexed by Cheshire Cat Chatbot are removed.
	 */
	public function test_removes_post_types_not_indexed(): void {
		$this->given_site( array( 'service' ) );

		$this->assertSame(
			array( 'service' => array( 'field_office' ) ),
			wpca_validate_fields(
				array(
					'service' => array( 'field_office' ),
					'post'    => array( 'field_summary' ),
				)
			)
		);
	}

	/**
	 * Without a selection in Cheshire Cat Chatbot, a non-public post type is removed.
	 */
	public function test_without_selection_removes_non_public_post_types(): void {
		$this->given_site( array() );

		$this->assertSame(
			array( 'post' => array( 'field_summary' ) ),
			wpca_validate_fields(
				array(
					'post' => array( 'field_summary' ),
					'faq'  => array( 'field_service' ),
				)
			)
		);
	}

	/**
	 * Values of the wrong shape are discarded.
	 *
	 * @dataProvider provide_malformed_values
	 *
	 * @param mixed                             $value    Submitted value.
	 * @param array<string, array<int, string>> $expected Validated value.
	 */
	public function test_discards_malformed_values( $value, array $expected ): void {
		$this->given_site( array( 'service' ) );

		$this->assertSame( $expected, wpca_validate_fields( $value ) );
	}

	/**
	 * Malformed values.
	 *
	 * @return array<string, array{0: mixed, 1: array<string, array<int, string>>}> Cases.
	 */
	public function provide_malformed_values(): array {
		return array(
			'string'             => array( 'field_features', array() ),
			'null'               => array( null, array() ),
			'list without types' => array( array( 'field_features' ), array() ),
			'keys as string'     => array( array( 'service' => 'field_features' ), array() ),
			'non-string keys'    => array( array( 'service' => array( 1, null, array( 'field_features' ), 'field_office' ) ), array( 'service' => array( 'field_office' ) ) ),
		);
	}

	/**
	 * The form value is converted into the stored shape; fields of a post type not enabled are ignored.
	 */
	public function test_form_value_is_converted_into_the_stored_shape(): void {
		$this->assertSame(
			array(
				'service' => array( 'field_features', 'field_office' ),
				'post'    => array(),
				'faq'     => array( 'field_service' ),
			),
			wpca_fields_from_form(
				array(
					'service' => array(
						'enabled' => '1',
						'fields'  => array( 'field_features', 'field_office' ),
					),
					'page'    => array( 'fields' => array( 'field_page' ) ),
					'news'    => array(
						'enabled' => '',
						'fields'  => array( 'field_summary' ),
					),
					'post'    => array( 'enabled' => '1' ),
					'faq'     => array( 'field_service' ),
				)
			)
		);
	}

	/**
	 * A value that is not an array is left to the validation.
	 */
	public function test_form_conversion_leaves_non_arrays_unchanged(): void {
		$this->assertNull( wpca_fields_from_form( null ) );
		$this->assertSame( 'text', wpca_fields_from_form( 'text' ) );
	}

	/**
	 * The sanitize callback accepts the form value.
	 */
	public function test_sanitize_accepts_the_form_value(): void {
		$this->given_site( array( 'service', 'faq' ) );

		$this->assertSame(
			array( 'service' => array( 'field_features' ) ),
			wpca_sanitize_fields(
				array(
					'service' => array(
						'enabled' => '1',
						'fields'  => array( 'field_features', 'field_link' ),
					),
					'faq'     => array( 'fields' => array( 'field_service' ) ),
				)
			)
		);
	}

	/**
	 * With ACF active, the sanitize callback validates the value.
	 */
	public function test_sanitize_validates_with_acf(): void {
		$this->given_site( array( 'service' ), array( 'post', 'page', 'service' ), array( 'post', 'page', 'service', 'faq' ), array( 'service' => array( 'field_office' ) ) );

		$this->assertSame(
			array( 'service' => array( 'field_features' ) ),
			wpca_sanitize_fields( array( 'service' => array( 'field_features', 'field_deleted' ) ) )
		);
	}

	/**
	 * Without ACF, the sanitize callback keeps the stored value.
	 *
	 * Runs in a separate process: the other tests define the ACF functions.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_sanitize_keeps_stored_value_without_acf(): void {
		$stored = array( 'service' => array( 'field_office' ) );
		Functions\when( 'get_option' )->alias(
			static function ( string $name, $default_value = false ) use ( $stored ) {
				return 'wpca_fields' === $name ? $stored : $default_value;
			}
		);

		$this->assertFalse( function_exists( 'acf_get_field_groups' ) );
		$this->assertSame( $stored, wpca_sanitize_fields( array( 'service' => array( 'field_features' ) ) ) );
	}
}
