<?php
/**
 * Tests of the check of the patch of Cheshire Cat Chatbot.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

/**
 * Read-only check of the constant and of the filter line.
 */
final class PatchTest extends TestCase {

	/**
	 * Temporary directory of the test.
	 *
	 * @var string
	 */
	private $dir = '';

	/**
	 * Creates the temporary directory.
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->dir = sys_get_temp_dir() . '/wpca-patch-' . uniqid();
		mkdir( $this->dir );
	}

	/**
	 * Removes the temporary directory.
	 */
	protected function tearDown(): void {
		$files = glob( $this->dir . '/*' );
		foreach ( false === $files ? array() : $files as $file ) {
			unlink( $file );
		}
		rmdir( $this->dir );
		parent::tearDown();
	}

	/**
	 * Writes a file in the temporary directory and returns its path.
	 *
	 * @param string $source File contents.
	 * @return string Path.
	 */
	private function file_with( string $source ): string {
		$path = $this->dir . '/declarative-memory.php';
		file_put_contents( $path, $source );
		return $path;
	}

	/**
	 * The filter line is recognised with any spacing and quote style.
	 *
	 * @dataProvider provide_sources
	 *
	 * @param string $source   PHP source.
	 * @param bool   $expected Whether the filter is applied.
	 */
	public function test_recognises_the_filter_line( string $source, bool $expected ): void {
		$this->assertSame( $expected, wpca_source_applies_filter( $source ) );
	}

	/**
	 * Sources.
	 *
	 * @return array<string, array{0: string, 1: bool}> Cases.
	 */
	public function provide_sources(): array {
		return array(
			'patch line'          => array( "\$data = apply_filters( 'cheshirecat_declarative_memory_data', \$data, \$post );", true ),
			'compact, double'     => array( '$data=apply_filters("cheshirecat_declarative_memory_data",$data,$post);', true ),
			'another filter'      => array( "apply_filters( 'cheshirecat_declarative_memory_data_extra', \$data )", false ),
			'mismatched quotes'   => array( "apply_filters( 'cheshirecat_declarative_memory_data\", \$data )", false ),
			'name without filter' => array( "// cheshirecat_declarative_memory_data\n\$response = \$client->createMemoryPoint( 'declarative', \$data );", false ),
		);
	}

	/**
	 * Constant and filter line present: patch applied.
	 */
	public function test_patch_applied(): void {
		$result = wpca_evaluate_patch( true, $this->file_with( "<?php apply_filters( 'cheshirecat_declarative_memory_data', \$data, \$post );" ) );

		$this->assertSame( 'ok', $result['status'] );
	}

	/**
	 * Neither constant nor filter line: filter missing.
	 */
	public function test_patch_missing(): void {
		$result = wpca_evaluate_patch( false, $this->file_with( "<?php \$client->createMemoryPoint( 'declarative', \$data );" ) );

		$this->assertSame( 'missing', $result['status'] );
	}

	/**
	 * Constant without filter line: partial patch, the filter is missing.
	 */
	public function test_patch_partial_without_filter(): void {
		$result = wpca_evaluate_patch( true, $this->file_with( "<?php \$client->createMemoryPoint( 'declarative', \$data );" ) );

		$this->assertSame( 'partial', $result['status'] );
		$this->assertSame( 'filter', $result['missing'] );
	}

	/**
	 * Filter line without constant: partial patch, the constant is missing.
	 */
	public function test_patch_partial_without_constant(): void {
		$result = wpca_evaluate_patch( false, $this->file_with( "<?php apply_filters( 'cheshirecat_declarative_memory_data', \$data, \$post );" ) );

		$this->assertSame( 'partial', $result['status'] );
		$this->assertSame( 'constant', $result['missing'] );
	}

	/**
	 * A missing file cannot be verified, whatever the constant; the path is reported.
	 */
	public function test_missing_file_is_unverifiable(): void {
		$path = $this->dir . '/missing.php';

		foreach ( array( true, false ) as $constant_defined ) {
			$result = wpca_evaluate_patch( $constant_defined, $path );
			$this->assertSame( 'unverifiable', $result['status'] );
			$this->assertSame( $path, $result['path'] );
		}
	}

	/**
	 * A directory in place of the file cannot be verified.
	 */
	public function test_directory_is_unverifiable(): void {
		$this->assertSame( 'unverifiable', wpca_evaluate_patch( true, $this->dir )['status'] );
	}

	/**
	 * The administration-wide notice appears only for a missing or partial patch with an enabled post type.
	 *
	 * @dataProvider provide_global_notice_cases
	 *
	 * @param string $status   Status of the patch.
	 * @param mixed  $enabled  Value of wpca_fields.
	 * @param bool   $expected Whether the notice is shown.
	 */
	public function test_global_notice( string $status, $enabled, bool $expected ): void {
		$patch = array(
			'status'  => $status,
			'missing' => '',
			'path'    => '',
		);

		$this->assertSame( $expected, wpca_needs_global_notice( $patch, $enabled ) );
	}

	/**
	 * Cases of the administration-wide notice.
	 *
	 * @return array<string, array{0: string, 1: mixed, 2: bool}> Cases.
	 */
	public function provide_global_notice_cases(): array {
		$enabled = array( 'service' => array( 'field_features' ) );
		return array(
			'missing, enabled'       => array( 'missing', $enabled, true ),
			'partial, enabled'       => array( 'partial', $enabled, true ),
			'missing, none enabled'  => array( 'missing', array(), false ),
			'missing, invalid'       => array( 'missing', 'text', false ),
			'ok, enabled'            => array( 'ok', $enabled, false ),
			'unverifiable, enabled'  => array( 'unverifiable', $enabled, false ),
			'plugin inactive, enabled' => array( 'inactive', $enabled, false ),
		);
	}

	/**
	 * Without Cheshire Cat Chatbot loaded, its status is inactive.
	 */
	public function test_status_without_cheshire_cat_is_inactive(): void {
		$this->assertFalse( defined( 'CHESHIRE_CAT_PLUGIN_DIR' ) );
		$this->assertSame( 'inactive', wpca_get_patch_status()['status'] );
	}
}
