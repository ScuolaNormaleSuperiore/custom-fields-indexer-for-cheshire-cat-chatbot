<?php
/**
 * Tests of the collection of the notices.
 *
 * Every test runs in a separate process, because whether Cheshire Cat Chatbot and
 * ACF are loaded depends on global constants and functions.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Notices of the plugin page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class NoticesTest extends TestCase {

	/**
	 * Temporary plugin directory of the test, if any.
	 *
	 * @var string
	 */
	private $dir = '';

	/**
	 * Removes the temporary plugin directory.
	 */
	protected function tearDown(): void {
		if ( '' !== $this->dir ) {
			unlink( $this->dir . 'inc/declarative-memory.php' );
			rmdir( $this->dir . 'inc' );
			rmdir( $this->dir );
		}
		parent::tearDown();
	}

	/**
	 * Loads Cheshire Cat Chatbot: defines its constants, with a plugin directory whose
	 * file applies the filter or not.
	 *
	 * @param bool $constant Whether the constant of the patch is defined.
	 * @param bool $filter   Whether the file applies the filter.
	 */
	private function given_cheshire_cat( bool $constant, bool $filter ): void {
		$this->dir = sys_get_temp_dir() . '/wpca-notices-' . uniqid() . '/';
		mkdir( $this->dir . 'inc', 0777, true );
		file_put_contents(
			$this->dir . 'inc/declarative-memory.php',
			$filter ? "<?php apply_filters( 'cheshirecat_declarative_memory_data', \$data, \$post );" : '<?php'
		);
		define( 'CHESHIRE_CAT_PLUGIN_DIR', $this->dir );
		if ( $constant ) {
			define( 'CHESHIRE_CAT_DECLARATIVE_DATA_FILTER', true );
		}
		Functions\when( 'trailingslashit' )->alias(
			static function ( string $path ): string {
				return rtrim( $path, '/\\' ) . '/';
			}
		);
	}

	/**
	 * Configures the options read by the notices.
	 *
	 * @param array<string, mixed> $options Option values by name.
	 */
	private function given_options( array $options ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $name, $default_value = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default_value;
			}
		);
	}

	/**
	 * Returns the codes of the notices.
	 *
	 * @return array<int, string> Codes.
	 */
	private function codes(): array {
		return array_column( wpca_get_notices(), 'code' );
	}

	/**
	 * Without Cheshire Cat Chatbot and ACF: both reported, the patch and the post types are not checked.
	 */
	public function test_reports_missing_plugins(): void {
		$this->given_options( array( 'wpca_fields' => array( 'service' => array( 'field_features' ) ) ) );

		$this->assertSame( array( 'cheshire_cat_inactive', 'acf_inactive' ), $this->codes() );
	}

	/**
	 * Patch applied, ACF active, valid configuration: no notice.
	 */
	public function test_no_notice_when_everything_works(): void {
		$this->given_cheshire_cat( true, true );
		$this->given_options(
			array(
				'cheshire_plugin_declarative_memory_post_types' => array( 'service' ),
				'wpca_fields' => array( 'service' => array( 'field_features' ) ),
			)
		);
		Functions\when( 'post_type_exists' )->justReturn( true );
		Functions\when( 'acf_get_field_groups' )->justReturn( array( array( 'key' => 'group_service' ) ) );
		Functions\when( 'acf_get_fields' )->justReturn(
			array(
				array(
					'key'  => 'field_features',
					'type' => 'wysiwyg',
				),
			)
		);

		$this->assertSame( array(), wpca_get_notices() );
	}

	/**
	 * Each state of the patch gives its notice, with the missing point.
	 *
	 * @dataProvider provide_patch_states
	 *
	 * @param bool                 $constant Whether the constant is defined.
	 * @param bool                 $filter   Whether the file applies the filter.
	 * @param string               $code     Expected code.
	 * @param array<string, mixed> $data     Expected data.
	 */
	public function test_reports_the_state_of_the_patch( bool $constant, bool $filter, string $code, array $data ): void {
		$this->given_cheshire_cat( $constant, $filter );
		$this->given_options( array() );

		$notice = wpca_get_notices()[0];

		$this->assertSame( $code, $notice['code'] );
		$this->assertSame( 'error', $notice['severity'] );
		$this->assertSame( $data, $notice['data'] );
	}

	/**
	 * States of the patch with a notice.
	 *
	 * @return array<string, array{0: bool, 1: bool, 2: string, 3: array<string, mixed>}> Cases.
	 */
	public function provide_patch_states(): array {
		return array(
			'missing'           => array( false, false, 'patch_missing', array() ),
			'only the constant' => array( true, false, 'patch_partial', array( 'missing' => 'filter' ) ),
			'only the filter'   => array( false, true, 'patch_partial', array( 'missing' => 'constant' ) ),
		);
	}

	/**
	 * A file that cannot be read is reported with its path.
	 */
	public function test_reports_an_unverifiable_patch_with_its_path(): void {
		define( 'CHESHIRE_CAT_PLUGIN_DIR', sys_get_temp_dir() . '/wpca-missing-' . uniqid() );
		Functions\when( 'trailingslashit' )->alias(
			static function ( string $path ): string {
				return rtrim( $path, '/\\' ) . '/';
			}
		);
		$this->given_options( array() );

		$notice = wpca_get_notices()[0];

		$this->assertSame( 'patch_unverifiable', $notice['code'] );
		$this->assertSame( CHESHIRE_CAT_PLUGIN_DIR . '/inc/declarative-memory.php', $notice['data']['path'] );
	}

	/**
	 * The last error of the filter is reported with time, post and message.
	 */
	public function test_reports_the_last_error(): void {
		$this->given_cheshire_cat( true, true );
		$this->given_options(
			array(
				'wpca_last_error' => array(
					'time'    => 1765000000,
					'post_id' => 42,
					'message' => 'Boom',
				),
			)
		);
		Functions\when( 'acf_get_field_groups' )->justReturn( array() );
		Functions\when( 'acf_get_fields' )->justReturn( array() );

		$this->assertSame(
			array(
				array(
					'code'     => 'last_error',
					'severity' => 'warning',
					'data'     => array(
						'time'    => 1765000000,
						'post_id' => 42,
						'message' => 'Boom',
					),
				),
			),
			wpca_get_notices()
		);
	}

	/**
	 * Enabled post types no longer indexed or without supported fields are reported.
	 */
	public function test_reports_post_types_no_longer_applicable(): void {
		$this->given_cheshire_cat( true, true );
		$this->given_options(
			array(
				'cheshire_plugin_declarative_memory_post_types' => array( 'service', 'news' ),
				'wpca_fields' => array(
					'service' => array( 'field_features' ),
					'faq'     => array( 'field_service' ),
					'news'    => array( 'field_summary' ),
				),
			)
		);
		Functions\when( 'post_type_exists' )->justReturn( true );
		Functions\when( 'acf_get_field_groups' )->alias(
			static function ( array $filter ): array {
				return 'service' === $filter['post_type'] ? array( array( 'key' => 'group_service' ) ) : array();
			}
		);
		Functions\when( 'acf_get_fields' )->justReturn(
			array(
				array(
					'key'  => 'field_features',
					'type' => 'wysiwyg',
				),
			)
		);

		$this->assertSame(
			array(
				array(
					'code'     => 'type_not_indexed',
					'severity' => 'warning',
					'data'     => array( 'post_type' => 'faq' ),
				),
				array(
					'code'     => 'type_without_fields',
					'severity' => 'warning',
					'data'     => array( 'post_type' => 'news' ),
				),
			),
			wpca_get_notices()
		);
	}
}
