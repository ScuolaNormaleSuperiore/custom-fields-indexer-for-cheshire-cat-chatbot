<?php
/**
 * Tests of the field type handlers.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use WP_Post;

/**
 * One group of tests per handler, with empty, invalid and unpublished values.
 */
final class HandlersTest extends TestCase {

	/**
	 * Posts returned by get_post(), keyed by ID.
	 *
	 * @var array<int, WP_Post>
	 */
	private $posts = array();

	/**
	 * Stubs get_post(), wp_get_attachment_url() and is_email().
	 */
	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'get_post' )->alias(
			function ( $id ) {
				return $this->posts[ (int) $id ] ?? null;
			}
		);
		Functions\when( 'wp_get_attachment_url' )->alias(
			function ( $id ) {
				return isset( $this->posts[ (int) $id ] ) ? 'https://example.org/wp-content/uploads/file-' . (int) $id . '.pdf' : false;
			}
		);
		Functions\when( 'is_email' )->alias(
			static function ( string $email ) {
				return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
			}
		);
	}

	/**
	 * Adds a post to those returned by get_post().
	 *
	 * @param array<string, mixed> $properties Post properties, ID included.
	 */
	private function add_post( array $properties ): void {
		$post                    = new WP_Post( $properties );
		$this->posts[ $post->ID ] = $post;
	}

	/**
	 * Calls a handler as the plugin does.
	 *
	 * @param string $type      ACF field type.
	 * @param mixed  $raw_value Unformatted value.
	 * @return string Handler result.
	 */
	private function handle( string $type, $raw_value ): string {
		$handlers = wpca_get_field_handlers();
		$this->assertArrayHasKey( $type, $handlers );
		return (string) call_user_func( $handlers[ $type ], array( 'type' => $type ), $raw_value, new WP_Post( array( 'ID' => 1 ) ) );
	}

	/**
	 * Text types share the handler and convert HTML; non-text values are skipped.
	 */
	public function test_text_types(): void {
		foreach ( array( 'text', 'textarea', 'wysiwyg' ) as $type ) {
			$this->assertSame( "- A\n- B", $this->handle( $type, '<ul><li>A</li><li>B</li></ul>' ) );
			$this->assertSame( '', $this->handle( $type, '' ) );
			$this->assertSame( '', $this->handle( $type, null ) );
			$this->assertSame( '', $this->handle( $type, array( 'x' ) ) );
		}
	}

	/**
	 * Valid addresses are kept, trimmed; invalid or empty values are skipped.
	 */
	public function test_email(): void {
		$this->assertSame( 'ict@example.org', $this->handle( 'email', ' ict@example.org ' ) );
		$this->assertSame( '', $this->handle( 'email', 'not an address' ) );
		$this->assertSame( '', $this->handle( 'email', '' ) );
		$this->assertSame( '', $this->handle( 'email', null ) );
	}

	/**
	 * Files give title, description and URL; caption replaces a missing description.
	 */
	public function test_file(): void {
		$this->add_post(
			array(
				'ID'           => 10,
				'post_type'    => 'attachment',
				'post_status'  => 'inherit',
				'post_title'   => 'Regolamento d&#8217;uso',
				'post_content' => '<p>Norme per l&#8217;uso della rete.</p>',
				'post_excerpt' => 'Didascalia',
			)
		);
		$this->add_post(
			array(
				'ID'           => 11,
				'post_type'    => 'attachment',
				'post_status'  => 'inherit',
				'post_title'   => 'Modulo',
				'post_excerpt' => 'Modulo di richiesta',
			)
		);

		$this->assertSame(
			"Regolamento d’uso\nNorme per l’uso della rete.\nhttps://example.org/wp-content/uploads/file-10.pdf",
			$this->handle( 'file', 10 )
		);
		$this->assertSame(
			"Modulo\nModulo di richiesta\nhttps://example.org/wp-content/uploads/file-11.pdf",
			$this->handle( 'file', '11' )
		);
	}

	/**
	 * Missing attachments, other post types and invalid IDs are skipped.
	 */
	public function test_file_skips_missing_or_invalid(): void {
		$this->add_post(
			array(
				'ID'        => 12,
				'post_type' => 'page',
			)
		);
		$this->assertSame( '', $this->handle( 'file', 99 ) );
		$this->assertSame( '', $this->handle( 'file', 12 ) );
		$this->assertSame( '', $this->handle( 'file', '' ) );
		$this->assertSame( '', $this->handle( 'file', 'abc' ) );
		$this->assertSame( '', $this->handle( 'file', -3 ) );
		$this->assertSame( '', $this->handle( 'file', null ) );
	}

	/**
	 * Relationships give the titles of published posts only, in the saved order.
	 */
	public function test_relationships(): void {
		$this->add_post(
			array(
				'ID'         => 20,
				'post_title' => 'Servizio Sistemi Informativi',
			)
		);
		$this->add_post(
			array(
				'ID'          => 21,
				'post_title'  => 'Bozza',
				'post_status' => 'draft',
			)
		);
		$this->add_post(
			array(
				'ID'         => 22,
				'post_title' => 'Ricerca &amp; <em>Sviluppo</em>',
			)
		);
		$this->add_post(
			array(
				'ID'          => 23,
				'post_title'  => 'Privato',
				'post_status' => 'private',
			)
		);

		foreach ( array( 'relationship', 'post_object' ) as $type ) {
			$this->assertSame( 'Ricerca & Sviluppo, Servizio Sistemi Informativi', $this->handle( $type, array( '22', '21', 20, 99, 'x' ) ) );
			$this->assertSame( 'Servizio Sistemi Informativi', $this->handle( $type, '20' ) );
			$this->assertSame( '', $this->handle( $type, array( 21, 23 ) ) );
			$this->assertSame( '', $this->handle( $type, array() ) );
			$this->assertSame( '', $this->handle( $type, '' ) );
		}
	}

	/**
	 * Fixed date cases: raw values as stored by ACF, ISO 8601 output.
	 *
	 * @return array<string, array{0: string, 1: mixed, 2: string}> Type, raw value and expected text.
	 */
	public function provide_dates(): array {
		return array(
			'date'                    => array( 'date_picker', '20261202', '2026-12-02' ),
			'date as integer'         => array( 'date_picker', 20261202, '2026-12-02' ),
			'date with dashes'        => array( 'date_picker', '2026-12-02', '2026-12-02' ),
			'date overflow'           => array( 'date_picker', '20261332', '' ),
			'date not a date'         => array( 'date_picker', 'domani', '' ),
			'date empty'              => array( 'date_picker', '', '' ),
			'date and time'           => array( 'date_time_picker', '2026-12-02 14:30:00', '2026-12-02 14:30' ),
			'date and time no secs'   => array( 'date_time_picker', '2026-12-02 14:30', '2026-12-02 14:30' ),
			'date and time invalid'   => array( 'date_time_picker', '2026-12-02 25:00:00', '' ),
			'time'                    => array( 'time_picker', '14:30:00', '14:30' ),
			'time without seconds'    => array( 'time_picker', '09:05', '09:05' ),
			'time invalid'            => array( 'time_picker', '14:61:00', '' ),
			'time null'               => array( 'time_picker', null, '' ),
		);
	}

	/**
	 * Dates and times become ISO 8601; invalid values are skipped.
	 *
	 * @dataProvider provide_dates
	 *
	 * @param string $type      ACF field type.
	 * @param mixed  $raw_value Unformatted value.
	 * @param string $expected  Expected text.
	 */
	public function test_dates( string $type, $raw_value, string $expected ): void {
		$this->assertSame( $expected, $this->handle( $type, $raw_value ) );
	}

	/**
	 * The wpca_field_handlers filter can add handlers; invalid entries are dropped.
	 */
	public function test_handlers_filter(): void {
		Filters\expectApplied( 'wpca_field_handlers' )->andReturnUsing(
			static function ( array $handlers ): array {
				$handlers['custom'] = static function (): string {
					return 'custom text';
				};
				$handlers['broken'] = 'no_such_function';
				$handlers[0]        = 'trim';
				return $handlers;
			}
		);

		$handlers = wpca_get_field_handlers();
		$this->assertArrayHasKey( 'custom', $handlers );
		$this->assertArrayHasKey( 'text', $handlers );
		$this->assertArrayNotHasKey( 'broken', $handlers );
		$this->assertArrayNotHasKey( 0, $handlers );
	}

	/**
	 * A filter that returns something other than an array leaves the default handlers.
	 */
	public function test_handlers_filter_returning_non_array(): void {
		Filters\expectApplied( 'wpca_field_handlers' )->andReturn( 'oops' );
		$this->assertArrayHasKey( 'file', wpca_get_field_handlers() );
	}

	/**
	 * Empty values: null, false, blank strings and arrays of empty items; not zero.
	 */
	public function test_empty_values(): void {
		foreach ( array( null, false, '', "  \n", array(), array( '', null ) ) as $value ) {
			$this->assertTrue( wpca_is_empty_value( $value ), var_export( $value, true ) );
		}
		foreach ( array( 0, '0', 'x', array( '', 12 ) ) as $value ) {
			$this->assertFalse( wpca_is_empty_value( $value ), var_export( $value, true ) );
		}
	}

	/**
	 * The reason of a skipped field follows the value and the handler of the plugin.
	 *
	 * @dataProvider skip_status_cases
	 *
	 * @param string $type      ACF field type.
	 * @param mixed  $raw_value Unformatted value.
	 * @param string $handler   Handler.
	 * @param string $expected  Status.
	 */
	public function test_skip_status( string $type, $raw_value, string $handler, string $expected ): void {
		$this->assertSame( $expected, wpca_get_skip_status( $type, $raw_value, $handler ) );
	}

	/**
	 * Cases of test_skip_status().
	 *
	 * @return array<string, array{0: string, 1: mixed, 2: string, 3: string}> Cases.
	 */
	public function skip_status_cases(): array {
		return array(
			'empty email'              => array( 'email', '', 'wpca_handle_email_field', 'empty' ),
			'malformed email'          => array( 'email', 'invalid address', 'wpca_handle_email_field', 'invalid' ),
			'date in another format'   => array( 'date_picker', '02/12/2026', 'wpca_handle_date_field', 'invalid' ),
			'html without text'        => array( 'wysiwyg', '<p>&nbsp;</p>', 'wpca_handle_text_field', 'empty' ),
			'text field with an array' => array( 'text', array( 'a' ), 'wpca_handle_text_field', 'invalid' ),
			'missing attachment'       => array( 'file', 123, 'wpca_handle_file_field', 'unavailable' ),
			'unpublished related post' => array( 'relationship', array( '45' ), 'wpca_handle_post_titles_field', 'unavailable' ),
			'empty relationship'       => array( 'relationship', array(), 'wpca_handle_post_titles_field', 'empty' ),
			'custom handler'           => array( 'email', 'x@example.org', 'my_handler', 'skipped' ),
			'type of another plugin'   => array( 'color_picker', '#fff', 'my_handler', 'skipped' ),
		);
	}
}
