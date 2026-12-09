<?php
/**
 * Integration tests of the settings page.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Integration;

/**
 * Menu, link in the plugin list, rows, saving from the form and HTML of the page.
 */
final class AdminTest extends TestCase {

	/**
	 * Loads the administration functions used by the page and logs in an administrator.
	 */
	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Removes the request variables set by the tests.
	 */
	public function tear_down(): void {
		unset( $_GET['tab'], $_GET['settings-updated'] );
		parent::tear_down();
	}

	/**
	 * Returns the rows of the settings page by post type.
	 *
	 * @return array<string, array{post_type: string, label: string, enabled: bool, fields: array<int, array{key: string, name: string, label: string, type: string, checked: bool}>}> Rows.
	 */
	private function rows(): array {
		return array_column( wpca_get_settings_rows(), null, 'post_type' );
	}

	/**
	 * Returns the checked field keys of a row.
	 *
	 * @param array{fields: array<int, array{key: string, checked: bool}>} $row Row.
	 * @return array<int, string> Keys.
	 */
	private function checked_keys( array $row ): array {
		return array_values(
			array_map(
				static function ( array $field ): string {
					return $field['key'];
				},
				array_filter(
					$row['fields'],
					static function ( array $field ): bool {
						return $field['checked'];
					}
				)
			)
		);
	}

	/**
	 * Prints the settings page and returns its HTML.
	 *
	 * @return string HTML.
	 */
	private function render(): string {
		ob_start();
		wpca_render_settings_page();
		return (string) ob_get_clean();
	}

	/**
	 * The page is added under Settings for administrators.
	 */
	public function test_page_is_added_under_settings(): void {
		wpca_add_settings_page();

		$this->assertStringContainsString(
			'options-general.php?page=custom-fields-indexer-for-cheshire-cat-chatbot',
			menu_page_url( 'custom-fields-indexer-for-cheshire-cat-chatbot', false )
		);
	}

	/**
	 * The plugin list shows a "Settings" link first.
	 */
	public function test_plugin_list_has_settings_link(): void {
		$links = apply_filters( 'plugin_action_links_' . plugin_basename( WPCA_PLUGIN_FILE ), array( 'deactivate' => '<a href="#">Deactivate</a>' ) );

		$this->assertIsArray( $links );
		$this->assertCount( 2, $links );
		$this->assertStringContainsString( 'options-general.php?page=custom-fields-indexer-for-cheshire-cat-chatbot', (string) reset( $links ) );
	}

	/**
	 * Post types with supported fields are listed; one not enabled has all its fields checked.
	 */
	public function test_rows_without_configuration(): void {
		$rows = $this->rows();

		$this->assertArrayHasKey( self::POST_TYPE, $rows );
		$this->assertArrayHasKey( 'page', $rows );
		$this->assertArrayNotHasKey( 'post', $rows, 'A post type without supported fields is not listed.' );
		$this->assertSame( 'Books', $rows[ self::POST_TYPE ]['label'] );
		$this->assertFalse( $rows[ self::POST_TYPE ]['enabled'] );
		$this->assertSame( self::SUPPORTED_KEYS, $this->checked_keys( $rows[ self::POST_TYPE ] ) );
	}

	/**
	 * An enabled post type has only its stored keys checked: fields added later stay out.
	 */
	public function test_rows_of_an_enabled_post_type(): void {
		$this->select_fields( array( 'field_wpca_body', 'field_wpca_manual' ) );

		$row = $this->rows()[ self::POST_TYPE ];

		$this->assertTrue( $row['enabled'] );
		$this->assertSame( array( 'field_wpca_body', 'field_wpca_manual' ), $this->checked_keys( $row ) );
	}

	/**
	 * Only the post types indexed by Cheshire Cat Chatbot are listed.
	 */
	public function test_rows_follow_the_cheshire_cat_selection(): void {
		update_option( 'cheshire_plugin_declarative_memory_post_types', array( self::POST_TYPE ) );

		$this->assertSame( array( self::POST_TYPE ), array_keys( $this->rows() ) );
	}

	/**
	 * Saving the form keeps the enabled post types and their checked fields only.
	 */
	public function test_saving_the_form(): void {
		update_option(
			'wpca_fields',
			array(
				self::POST_TYPE => array(
					'enabled' => '1',
					'fields'  => array( 'field_wpca_summary', 'field_wpca_related' ),
				),
				'page'          => array( 'fields' => array( 'field_wpca_page_note' ) ),
			)
		);

		$this->assertSame( array( self::POST_TYPE => array( 'field_wpca_summary', 'field_wpca_related' ) ), get_option( 'wpca_fields' ) );
	}

	/**
	 * Unchecking all the fields of an enabled post type disables it.
	 */
	public function test_saving_without_fields_disables_the_post_type(): void {
		$this->select_fields( array( 'field_wpca_body' ) );

		update_option( 'wpca_fields', array( self::POST_TYPE => array( 'enabled' => '1' ) ) );

		$this->assertSame( array(), get_option( 'wpca_fields' ) );
	}

	/**
	 * The page prints the form of the settings with the checkboxes in their state.
	 */
	public function test_page_prints_the_form(): void {
		$this->select_fields( array( 'field_wpca_body' ) );

		$html = $this->render();

		$this->assertStringContainsString( 'action="options.php"', $html );
		$this->assertStringContainsString( "name='option_page' value='wpca_settings'", $html );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertMatchesRegularExpression( '/name="wpca_fields\[wpca_book\]\[enabled\]" value="1" data-wpca-type="wpca_book"\s+checked=\'checked\'/', $html );
		$this->assertMatchesRegularExpression( '/name="wpca_fields\[wpca_book\]\[fields\]\[\]" value="field_wpca_body" data-wpca-field-of="wpca_book"\s+checked=\'checked\'/', $html );
		$this->assertMatchesRegularExpression( '/name="wpca_fields\[wpca_book\]\[fields\]\[\]" value="field_wpca_summary" data-wpca-field-of="wpca_book"\s+\/>/', $html );
		$this->assertMatchesRegularExpression( '/name="wpca_fields\[page\]\[enabled\]" value="1" data-wpca-type="page"\s+\/>/', $html );
		$this->assertStringNotContainsString( 'field_wpca_secret', $html );
	}

	/**
	 * The script of the page is loaded only on the settings page.
	 */
	public function test_script_is_loaded_only_on_the_settings_page(): void {
		wpca_enqueue_admin_assets( 'options-general.php' );
		$this->assertFalse( wp_script_is( 'wpca-admin', 'enqueued' ) );

		wpca_enqueue_admin_assets( 'settings_page_custom-fields-indexer-for-cheshire-cat-chatbot' );
		$this->assertTrue( wp_script_is( 'wpca-admin', 'enqueued' ) );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/js/admin.js' );
		$this->assertStringEndsWith( '/assets/js/admin.js', (string) wp_scripts()->registered['wpca-admin']->src );
	}

	/**
	 * The checkboxes carry the post type that the script uses to link them.
	 */
	public function test_checkboxes_carry_the_post_type_for_the_script(): void {
		$html = $this->render();

		$this->assertStringContainsString( 'data-wpca-type="wpca_book"', $html );
		$this->assertSame( count( self::SUPPORTED_KEYS ), substr_count( $html, 'data-wpca-field-of="wpca_book"' ) );
		$this->assertStringContainsString( 'description hide-if-js', $html );
	}

	/**
	 * Labels coming from ACF are escaped.
	 */
	public function test_page_escapes_labels(): void {
		$this->add_group(
			array(
				'key'      => 'group_wpca_escaping',
				'title'    => 'Escaping',
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => self::POST_TYPE,
						),
					),
				),
				'fields'   => array( $this->field( 'escaped', 'text', 'Bad &lt;script&gt;alert(1)&lt;/script&gt;' ) ),
			)
		);

		$html = $this->render();

		$this->assertStringNotContainsString( '<script>alert(1)', $html );
		$this->assertStringContainsString( 'Bad &lt;script&gt;alert(1)&lt;/script&gt;', $html );
	}

	/**
	 * After a save, the page reminds to run the bulk synchronisation.
	 */
	public function test_page_reminds_the_synchronisation_after_saving(): void {
		$this->assertStringNotContainsString( 'bulk synchronisation', $this->render() );

		$_GET['settings-updated'] = 'false';
		$this->assertStringNotContainsString( 'bulk synchronisation', $this->render(), 'Only the value set by options.php counts.' );

		$_GET['settings-updated'] = 'true';
		$html                     = $this->render();
		unset( $_GET['settings-updated'] );

		$this->assertStringContainsString( 'bulk synchronisation', $html );
	}

	/**
	 * Users without manage_options get nothing.
	 */
	public function test_page_requires_manage_options(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame( '', $this->render() );
	}
	/**
	 * Without the tab parameter the page shows the settings tab, highlighted, and not the preview.
	 */
	public function test_settings_tab_is_the_default(): void {
		$this->select_fields( array( 'field_wpca_body' ) );
		self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );

		$html = $this->render();

		$this->assertMatchesRegularExpression( '/<nav class="nav-tab-wrapper[^"]*"[^>]*>/', $html );
		$this->assertMatchesRegularExpression( '/page=custom-fields-indexer-for-cheshire-cat-chatbot" class="nav-tab nav-tab-active" aria-current="page">Settings</', $html );
		$this->assertMatchesRegularExpression( '/tab=preview" class="nav-tab">Preview</', $html );
		$this->assertStringContainsString( 'action="options.php"', $html );
		$this->assertStringNotContainsString( 'name="wpca_preview"', $html );
	}

	/**
	 * The preview tab shows the choice of the post, without the form of the settings.
	 */
	public function test_preview_tab_shows_only_the_preview(): void {
		$this->select_fields( array( 'field_wpca_body' ) );
		self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		$_GET['tab'] = 'preview';

		$html = $this->render();

		$this->assertMatchesRegularExpression( '/tab=preview" class="nav-tab nav-tab-active" aria-current="page">Preview</', $html );
		$this->assertStringContainsString( 'name="wpca_preview"', $html );
		$this->assertStringContainsString( '<input type="hidden" name="tab" value="preview" />', $html );
		$this->assertStringContainsString( 'The preview uses the saved', $html );
		$this->assertStringNotContainsString( 'action="options.php"', $html );
	}

	/**
	 * An unknown tab shows the settings.
	 */
	public function test_unknown_tab_shows_the_settings(): void {
		$_GET['tab'] = 'other';

		$this->assertSame( 'settings', wpca_get_current_tab() );
		$this->assertStringContainsString( 'action="options.php"', $this->render() );

		$_GET['tab'] = array( 'preview' );
		$this->assertSame( 'settings', wpca_get_current_tab(), 'An array is ignored.' );
	}

	/**
	 * The two tabs link each other.
	 */
	public function test_tabs_link_each_other(): void {
		$this->select_fields( array( 'field_wpca_body' ) );
		self::factory()->post->create( array( 'post_type' => self::POST_TYPE ) );
		$settings_url = esc_url( wpca_get_tab_url( 'settings' ) );
		$preview_url  = esc_url( wpca_get_tab_url( 'preview' ) );

		$this->assertStringEndsWith( 'options-general.php?page=custom-fields-indexer-for-cheshire-cat-chatbot', wpca_get_tab_url( 'settings' ) );
		$this->assertStringContainsString( '<a href="' . $preview_url . '">preview</a>', $this->render() );
		$_GET['tab'] = 'preview';
		$this->assertStringContainsString( '<a href="' . $settings_url . '">settings</a>', $this->render() );
	}

	/**
	 * Each enabled post type links the preview of its latest published post; the others do not.
	 */
	public function test_enabled_post_type_links_the_preview_of_its_latest_post(): void {
		self::factory()->post->create( array( 'post_type' => self::POST_TYPE, 'post_date' => '2026-01-01 10:00:00' ) );
		$latest = self::factory()->post->create( array( 'post_type' => self::POST_TYPE, 'post_date' => '2026-06-01 10:00:00' ) );
		self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->select_fields( array( 'field_wpca_body' ) );

		$html = $this->render();
		$url  = esc_url( add_query_arg( 'wpca_preview', $latest, wpca_get_tab_url( 'preview' ) ) );

		$this->assertSame( 1, substr_count( $html, 'class="wpca-preview-link"' ), 'Only the enabled post type has the link.' );
		$this->assertStringContainsString( '<a href="' . $url . '" class="wpca-preview-link">', $html );
	}

	/**
	 * An enabled post type without published posts has no link.
	 */
	public function test_enabled_post_type_without_posts_has_no_preview_link(): void {
		self::factory()->post->create( array( 'post_type' => self::POST_TYPE, 'post_status' => 'draft' ) );
		$this->select_fields( array( 'field_wpca_body' ) );

		$this->assertStringNotContainsString( 'wpca-preview-link', $this->render() );
	}
}
