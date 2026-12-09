<?php
/**
 * Integration tests of the notices.
 *
 * Cheshire Cat Chatbot is not installed in the test environment.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

/**
 * Notices on real WordPress and ACF.
 */
final class NoticesTest extends TestCase {

	/**
	 * Returns the notices by code.
	 *
	 * @return array<string, array{code: string, severity: string, data: array<string, int|string>}> Notices.
	 */
	private function notices(): array {
		return array_column( wpca_get_notices(), null, 'code' );
	}

	/**
	 * Without Cheshire Cat Chatbot, only its absence is reported: ACF is active.
	 */
	public function test_reports_only_the_missing_cheshire_cat(): void {
		$this->assertSame( array( 'cheshire_cat_inactive' ), array_keys( $this->notices() ) );
	}

	/**
	 * An error of the filter is recorded and reported.
	 */
	public function test_reports_an_error_recorded_by_the_filter(): void {
		$post_id = self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		$this->select_fields( array( 'field_wpca_summary' ) );
		add_filter(
			'wpca_field_handlers',
			static function ( array $handlers ): array {
				$handlers['textarea'] = static function (): string {
					throw new \RuntimeException( 'Handler failure' );
				};
				return $handlers;
			}
		);
		update_field( 'field_wpca_summary', 'Text', $post_id );

		$data = array( 'content' => 'Original' );
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_ini_set -- Keeps the expected error_log line out of the test output.
		$log = ini_set( 'error_log', '/dev/null' );
		$this->assertSame( $data, apply_filters( 'cheshirecat_declarative_memory_data', $data, $this->existing_post( $post_id ) ) );
		ini_set( 'error_log', (string) $log ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_ini_set -- Restores the log.

		$notice = $this->notices()['last_error'];
		$this->assertSame( $post_id, $notice['data']['post_id'] );
		$this->assertSame( 'Handler failure', $notice['data']['message'] );
	}

	/**
	 * Post types enabled earlier and no longer applicable are reported.
	 *
	 * The automatic cleanup removes a post type no longer indexed when Cheshire Cat
	 * Chatbot changes its selection; the notice covers the cases where it could not
	 * run, such as ACF inactive at that moment. The cleanup is unhooked to reproduce them.
	 */
	public function test_reports_post_types_no_longer_applicable(): void {
		update_option(
			'wpca_fields',
			array(
				self::POST_TYPE => array( 'field_wpca_summary' ),
				'page'          => array( 'field_wpca_page_note' ),
			)
		);
		remove_action( 'add_option_cheshire_plugin_declarative_memory_post_types', 'wpca_revalidate_fields' );
		remove_action( 'update_option_cheshire_plugin_declarative_memory_post_types', 'wpca_revalidate_fields' );
		// Afterwards Cheshire Cat Chatbot stops indexing pages and the theme removes the fields of the test post type.
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( self::POST_TYPE, 'post' ) );
		acf_remove_local_field_group( 'group_wpca_details' );
		acf_remove_local_field_group( 'group_wpca_intro' );

		$notices = $this->notices();

		$this->assertSame( array( 'post_type' => 'page' ), $notices['type_not_indexed']['data'] );
		$this->assertSame( array( 'post_type' => self::POST_TYPE ), $notices['type_without_fields']['data'] );
	}
}
