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

	/**
	 * Errors of both PHP and application code, including an error without a message.
	 *
	 * @return array<string, array{0: class-string<\Error|\RuntimeException>, 1: string}> Error class and message.
	 */
	public function provide_preview_errors(): array {
		return array(
			'PHP error'      => array( \Error::class, 'Handler failure <script>alert(1)</script>' ),
			'exception'      => array( \RuntimeException::class, 'Handler failure' ),
			'empty message'  => array( \Error::class, '' ),
		);
	}

	/**
	 * Selects two fields: the first succeeds, the second fails, so partial reports must be discarded.
	 *
	 * @param class-string<\Error|\RuntimeException> $error_class Error class.
	 * @param string                               $message     Error message.
	 * @return WP_Post Post with original content.
	 */
	private function given_preview_failure( string $error_class, string $message ): WP_Post {
		$this->given_fields(
			array(
				array( 'key' => 'field_a', 'name' => 'first', 'label' => 'First', 'type' => 'text' ),
				array( 'key' => 'field_b', 'name' => 'broken', 'label' => 'Broken', 'type' => 'text' ),
			),
			array( 'field_a' => 'Partial text', 'field_b' => 'Broken text' ),
			array( 'field_a', 'field_b' )
		);
		Filters\expectApplied( 'wpca_field_handlers' )->andReturn(
			array(
				'text' => static function ( array $field ) use ( $error_class, $message ): string {
					if ( 'field_a' === $field['key'] ) {
						return 'Partial text';
					}
					throw new $error_class( $message );
				},
			)
		);
		$post               = $this->service_post();
		$post->post_content = '<p>Original.</p>';
		return $post;
	}

	/**
	 * A failed preview returns the original content and an explicit error, without indexing side effects.
	 *
	 * @dataProvider provide_preview_errors
	 * @param class-string<\Error|\RuntimeException> $error_class Error class.
	 * @param string                               $message     Error message.
	 */
	public function test_preview_error_returns_original_without_recording( string $error_class, string $message ): void {
		$post = $this->given_preview_failure( $error_class, $message );
		Functions\expect( 'update_option' )->never();
		$log      = (string) tempnam( sys_get_temp_dir(), 'wpca-preview-' );
		$previous = ini_set( 'error_log', $log );
		try {
			$preview = wpca_build_preview( $post );
			$written = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', (string) $previous );
			unlink( $log );
		}

		$this->assertSame( 'Original.', $preview['content'] );
		$this->assertFalse( $preview['applied'] );
		$this->assertSame( array(), $preview['fields'], 'No partial field report is presented as complete.' );
		$this->assertSame( '' !== $message ? $message : $error_class, $preview['error'] );
		$this->assertSame( '', $written, 'A preview does not log an indexing failure.' );
	}

	/**
	 * The CLI displays the preview failure as a warning and prints the original document.
	 *
	 * @dataProvider provide_preview_errors
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @param class-string<\Error|\RuntimeException> $error_class Error class.
	 * @param string                               $message     Error message.
	 */
	public function test_cli_preview_handles_extraction_errors( string $error_class, string $message ): void {
		$post = $this->given_preview_failure( $error_class, $message );
		Functions\when( 'absint' )->alias( static function ( $value ): int { return abs( (int) $value ); } );
		Functions\when( 'get_post' )->justReturn( $post );
		Functions\when( 'plugin_dir_path' )->alias( static function ( string $file ): string { return dirname( $file ) . '/'; } );
		Functions\when( 'plugin_basename' )->returnArg();
		Functions\expect( 'update_option' )->never();

		$cli = \Mockery::mock( 'alias:WP_CLI' );
		$cli->shouldReceive( 'add_command' )->once()->with( 'custom-fields-indexer preview', 'wpca_cli_preview' );
		$cli->shouldReceive( 'error' )->never();
		$cli->shouldReceive( 'warning' )->once()->with(
			\Mockery::on(
				static function ( $warning ) use ( $error_class, $message ): bool {
					return is_string( $warning )
						&& false !== strpos( $warning, '' !== $message ? $message : $error_class )
						&& false !== strpos( $warning, 'Only the original content is shown' )
						&& false !== strpos( $warning, 'Nothing was sent' );
				}
			)
		);
		$cli->shouldReceive( 'line' )->once()->with( '----- Document -----' )->ordered();
		$cli->shouldReceive( 'line' )->once()->with( 'Original.' )->ordered();
		$cli->shouldReceive( 'line' )->once()->with( '----- End of document -----' )->ordered();
		$cli->shouldReceive( 'line' )->once()->with( 'Total length: 9 characters.' )->ordered();
		define( 'WP_CLI', true );
		require dirname( __DIR__, 2 ) . '/custom-fields-indexer-for-cheshire-cat-chatbot.php';

		wpca_cli_preview( array( '7' ) );
	}
}
