<?php
/**
 * Tests of the document composition and of the filter.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use WP_Post;

/**
 * Document composition and filter behaviour.
 */
final class DocumentTest extends TestCase {

	/**
	 * Configures one post type with ACF fields, their values and the selected keys.
	 *
	 * @param array<int, array<string, mixed>> $fields   ACF field definitions.
	 * @param array<string, mixed>             $values   Unformatted values by field key.
	 * @param array<int, string>               $selected Selected field keys.
	 * @param array<int, string>               $indexed  Post types indexed by Cheshire Cat Chatbot.
	 */
	private function given_fields( array $fields, array $values, array $selected, array $indexed = array( 'service' ) ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $name, $default_value = false ) use ( $selected, $indexed ) {
				if ( 'cheshire_plugin_declarative_memory_post_types' === $name ) {
					return $indexed;
				}
				return 'wpca_fields' === $name ? array( 'service' => $selected ) : $default_value;
			}
		);
		Functions\when( 'post_type_exists' )->justReturn( true );
		Functions\when( 'acf_get_field_groups' )->justReturn( array( array( 'key' => 'group_1' ) ) );
		Functions\when( 'acf_get_fields' )->justReturn( $fields );
		Functions\when( 'get_field' )->alias(
			static function ( string $key ) use ( $values ) {
				return $values[ $key ] ?? null;
			}
		);
	}

	/**
	 * Returns a service post.
	 *
	 * @return WP_Post Post.
	 */
	private function service_post(): WP_Post {
		return new WP_Post(
			array(
				'ID'        => 7,
				'post_type' => 'service',
			)
		);
	}

	/**
	 * A text value stays on the label line.
	 */
	public function test_block_keeps_text_on_label_line(): void {
		$this->assertSame( 'Office: IT Service', wpca_format_block( 'Office', 'IT Service' ) );
	}

	/**
	 * A value that starts with a list or a table goes on the next line.
	 */
	public function test_block_starts_list_and_table_on_next_line(): void {
		$this->assertSame( "Features:\n- One\n- Two", wpca_format_block( 'Features', "- One\n- Two" ) );
		$this->assertSame( "Rates:\nA | B\n1 | 2", wpca_format_block( 'Rates', "A | B\n1 | 2" ) );
	}

	/**
	 * Blocks follow the original content after a blank line.
	 */
	public function test_compose_appends_blocks_after_content(): void {
		$this->assertSame(
			"Intro.\n\nA: 1\n\nB: 2",
			wpca_compose_content( 'Intro.', array( 'A: 1', 'B: 2' ) )
		);
	}

	/**
	 * With empty content the document starts with the first block.
	 */
	public function test_compose_without_content_starts_with_first_block(): void {
		$this->assertSame( 'A: 1', wpca_compose_content( " \n", array( 'A: 1' ) ) );
	}

	/**
	 * Without blocks the content is unchanged.
	 */
	public function test_compose_without_blocks_keeps_content(): void {
		$this->assertSame( "Intro.\n", wpca_compose_content( "Intro.\n", array() ) );
	}

	/**
	 * Data without a string content are returned unchanged.
	 */
	public function test_filter_ignores_invalid_data(): void {
		$post = $this->service_post();
		$this->assertSame( 'not an array', wpca_filter_declarative_memory_data( 'not an array', $post ) );
		$this->assertSame( array( 'metadata' => array() ), wpca_filter_declarative_memory_data( array( 'metadata' => array() ), $post ) );
		$this->assertSame( array( 'content' => 5 ), wpca_filter_declarative_memory_data( array( 'content' => 5 ), $post ) );
	}

	/**
	 * Without selected fields the data are unchanged.
	 */
	public function test_filter_without_selection_keeps_data(): void {
		Functions\when( 'get_option' )->justReturn( array() );
		$data = array(
			'content'  => 'Intro.',
			'metadata' => array( 'wp_id' => '7' ),
		);
		$this->assertSame( $data, wpca_filter_declarative_memory_data( $data, $this->service_post() ) );
	}

	/**
	 * A post type not indexed by Cheshire Cat Chatbot keeps its document, even with selected fields.
	 */
	public function test_filter_ignores_post_types_not_indexed(): void {
		$this->given_fields(
			array(
				array(
					'key'   => 'field_a',
					'name'  => 'features',
					'label' => 'Features',
					'type'  => 'text',
				),
			),
			array( 'field_a' => 'Remote access' ),
			array( 'field_a' ),
			array( 'faq' )
		);
		$data = array( 'content' => 'Intro.' );

		$this->assertSame( $data, wpca_filter_declarative_memory_data( $data, $this->service_post() ) );
	}

	/**
	 * Only the selected, non-empty fields are appended, in field order; metadata are unchanged.
	 */
	public function test_filter_appends_selected_fields(): void {
		$this->given_fields(
			array(
				array(
					'key'   => 'field_a',
					'name'  => 'features',
					'label' => 'Features',
					'type'  => 'wysiwyg',
				),
				array(
					'key'   => 'field_b',
					'name'  => 'notes',
					'label' => 'Notes',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_c',
					'name'  => 'empty',
					'label' => 'Empty',
					'type'  => 'textarea',
				),
				array(
					'key'   => 'field_d',
					'name'  => 'link',
					'label' => 'Link',
					'type'  => 'url',
				),
			),
			array(
				'field_a' => '<p>Remote access &amp; more</p>',
				'field_b' => 'Not selected',
				'field_c' => '<p></p>',
				'field_d' => 'https://example.org',
			),
			array( 'field_c', 'field_a', 'field_d' )
		);

		$data   = array(
			'content'  => 'Intro.',
			'metadata' => array( 'wp_id' => '7' ),
		);
		$result = wpca_filter_declarative_memory_data( $data, $this->service_post() );

		$this->assertSame(
			array(
				'content'  => "Intro.\n\nFeatures: Remote access & more",
				'metadata' => array( 'wp_id' => '7' ),
			),
			$result
		);
	}

	/**
	 * An Error thrown by a handler leaves the data unchanged and records the error.
	 */
	public function test_filter_error_keeps_data_and_records_it(): void {
		$this->given_fields(
			array(
				array(
					'key'   => 'field_a',
					'name'  => 'features',
					'label' => 'Features',
					'type'  => 'text',
				),
			),
			array( 'field_a' => 'Text' ),
			array( 'field_a' )
		);
		Filters\expectApplied( 'wpca_field_handlers' )->andReturn(
			array(
				'text' => static function (): string {
					throw new \Error( 'Handler failure' );
				},
			)
		);
		Functions\expect( 'update_option' )
			->once()
			->with( 'wpca_last_error', \Mockery::on( static function ( $value ): bool {
				return is_array( $value ) && 7 === $value['post_id'] && 'Handler failure' === $value['message'];
			} ), false );

		$log      = (string) tempnam( sys_get_temp_dir(), 'wpca' );
		$previous = ini_set( 'error_log', $log );
		$data     = array( 'content' => 'Intro.' );
		try {
			$result = wpca_filter_declarative_memory_data( $data, $this->service_post() );
		} finally {
			ini_set( 'error_log', (string) $previous );
		}

		$this->assertSame( $data, $result );
		$this->assertStringContainsString( 'Post 7: Handler failure', (string) file_get_contents( $log ) );
		unlink( $log );
	}

	/**
	 * Line breaks in the message do not create separate log entries; the stored message is unchanged.
	 */
	public function test_record_error_keeps_the_log_entry_on_one_line(): void {
		$message = "Bad value\n[01-Jan-2026 00:00:00 UTC] Forged entry\r\nEnd";
		Functions\expect( 'update_option' )
			->once()
			->with(
				'wpca_last_error',
				\Mockery::on(
					static function ( $value ) use ( $message ): bool {
						return is_array( $value ) && $message === $value['message'];
					}
				),
				false
			);

		$log      = (string) tempnam( sys_get_temp_dir(), 'wpca' );
		$previous = ini_set( 'error_log', $log );
		try {
			wpca_record_error( 7, $message );
		} finally {
			ini_set( 'error_log', (string) $previous );
		}

		$written = (string) file_get_contents( $log );
		unlink( $log );
		$this->assertSame( 0, substr_count( rtrim( $written ), "\n" ), 'One log line.' );
		$this->assertStringContainsString( 'Post 7: Bad value [01-Jan-2026 00:00:00 UTC] Forged entry End', $written );
	}
}
