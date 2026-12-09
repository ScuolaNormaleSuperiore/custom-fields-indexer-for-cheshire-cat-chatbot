<?php
/**
 * Settings page: post types, fields, saving and link in the plugin list.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slug of the settings page.
 */
const WPCA_SETTINGS_PAGE = 'custom-fields-indexer-for-cheshire-cat-chatbot';

/**
 * Slug of the declarative memory page of Cheshire Cat Chatbot, where the bulk synchronisation runs.
 */
const WPCA_CHESHIRE_CAT_SYNC_PAGE = 'cheshire-cat-declarative-memory-sync';

/**
 * Adds the settings page under Settings.
 */
function wpca_add_settings_page(): void {
	add_options_page(
		__( 'Custom Fields Indexer for Cheshire Cat Chatbot', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		__( 'Custom Fields Indexer', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'manage_options',
		WPCA_SETTINGS_PAGE,
		'wpca_render_settings_page'
	);
}

/**
 * Loads the script of the settings page, only on that page.
 *
 * The script keeps each post type and its fields consistent while the checkboxes
 * change. Without it the page still works: the fields of a post type not enabled
 * are shown checked and ignored when saving.
 *
 * @param mixed $hook_suffix Hook suffix of the current administration page.
 */
function wpca_enqueue_admin_assets( $hook_suffix ): void {
	if ( 'settings_page_' . WPCA_SETTINGS_PAGE !== $hook_suffix ) {
		return;
	}
	wp_enqueue_script(
		'wpca-admin',
		plugins_url( 'assets/js/admin.js', WPCA_PLUGIN_FILE ),
		array(),
		WPCA_VERSION,
		true
	);
}

/**
 * Adds the "Settings" link to the row of the plugin in the plugin list.
 *
 * @param mixed $links Action links.
 * @return mixed Action links, with the settings link first.
 */
function wpca_add_action_links( $links ) {
	if ( ! is_array( $links ) ) {
		return $links;
	}
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=' . WPCA_SETTINGS_PAGE ) ),
		esc_html__( 'Settings', 'custom-fields-indexer-for-cheshire-cat-chatbot' )
	);
	array_unshift( $links, $settings );
	return $links;
}

/**
 * Returns the post types of the settings page with their supported fields.
 *
 * Only candidate post types with at least one supported field are listed. An enabled
 * post type shows its stored keys as checked, so that fields added later stay out;
 * a post type not yet enabled shows all its fields checked.
 *
 * @return array<int, array{post_type: string, label: string, enabled: bool, fields: array<int, array{key: string, name: string, label: string, type: string, checked: bool}>}> Rows.
 */
function wpca_get_settings_rows(): array {
	$rows = array();
	foreach ( wpca_get_candidate_post_types() as $post_type ) {
		$fields = wpca_get_supported_fields( $post_type );
		if ( array() === $fields ) {
			continue;
		}

		$selected = wpca_get_selected_keys( $post_type );
		$enabled  = array() !== $selected;
		$object   = get_post_type_object( $post_type );
		$label    = $object instanceof WP_Post_Type ? wpca_clean_title( (string) ( $object->labels->singular_name ?? $object->label ) ) : '';

		$row = array(
			'post_type' => $post_type,
			'label'     => '' !== $label ? $label : $post_type,
			'enabled'   => $enabled,
			'fields'    => array(),
		);
		foreach ( $fields as $field ) {
			$key             = (string) $field['key'];
			$name            = isset( $field['name'] ) ? (string) $field['name'] : '';
			$field_label     = isset( $field['label'] ) ? wpca_html_to_text( (string) $field['label'] ) : '';
			$row['fields'][] = array(
				'key'     => $key,
				'name'    => $name,
				'label'   => '' !== $field_label ? $field_label : $name,
				'type'    => (string) $field['type'],
				'checked' => $enabled ? in_array( $key, $selected, true ) : true,
			);
		}
		$rows[] = $row;
	}
	return $rows;
}

/**
 * Prints the settings page.
 */
function wpca_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php
		wpca_render_resync_reminder();

		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			echo '<p>' . esc_html__( 'Advanced Custom Fields is not active: no field can be selected.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '</p>';
			echo '</div>';
			return;
		}

		$rows = wpca_get_settings_rows();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wpca_settings' ); ?>
			<p>
				<?php esc_html_e( 'Choose the ACF fields that are added to the documents sent to the declarative memory of the Cat. Only the post types indexed by Cheshire Cat Chatbot that have supported fields are listed.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'A field is not necessarily public because the post is published: check with the preview that no internal data are sent.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?>
			</p>
			<?php if ( array() === $rows ) : ?>
				<p><strong><?php esc_html_e( 'No post type indexed by Cheshire Cat Chatbot has supported ACF fields.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></strong></p>
			<?php else : ?>
				<table class="form-table" role="presentation">
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<?php wpca_render_settings_row( $row ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button(); ?>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/**
 * Prints the row of a post type: the checkbox that enables it and the checkboxes of its fields.
 *
 * @param array{post_type: string, label: string, enabled: bool, fields: array<int, array{key: string, name: string, label: string, type: string, checked: bool}>} $row Row.
 */
function wpca_render_settings_row( array $row ): void {
	$name = 'wpca_fields[' . $row['post_type'] . ']';
	$id   = 'wpca-' . sanitize_html_class( $row['post_type'] );
	?>
	<tr>
		<th scope="row">
			<label for="<?php echo esc_attr( $id ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name . '[enabled]' ); ?>" value="1" data-wpca-type="<?php echo esc_attr( $row['post_type'] ); ?>" <?php checked( $row['enabled'] ); ?> />
				<?php echo esc_html( $row['label'] ); ?>
			</label>
			<br /><code><?php echo esc_html( $row['post_type'] ); ?></code>
		</th>
		<td>
			<fieldset>
				<legend class="screen-reader-text">
					<?php
					/* translators: %s: post type label. */
					echo esc_html( sprintf( __( 'Fields of %s', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $row['label'] ) );
					?>
				</legend>
				<?php foreach ( $row['fields'] as $field ) : ?>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name . '[fields][]' ); ?>" value="<?php echo esc_attr( $field['key'] ); ?>" data-wpca-field-of="<?php echo esc_attr( $row['post_type'] ); ?>" <?php checked( $field['checked'] ); ?> />
						<?php echo esc_html( $field['label'] ); ?>
						<code><?php echo esc_html( $field['name'] ); ?></code>
						<span class="description">(<?php echo esc_html( $field['type'] ); ?>)</span>
					</label><br />
				<?php endforeach; ?>
				<?php if ( ! $row['enabled'] ) : ?>
					<p class="description hide-if-js"><?php esc_html_e( 'Not enabled: the fields are saved only if the post type is enabled.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></p>
				<?php endif; ?>
			</fieldset>
		</td>
	</tr>
	<?php
}

/**
 * After saving, reminds that the documents already in the Cat change only with a new synchronisation.
 */
function wpca_render_resync_reminder(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, set by options.php after a save.
	if ( ! isset( $_GET['settings-updated'] ) ) {
		return;
	}

	$message = esc_html__( 'The documents already in the Cat are not updated: run the bulk synchronisation of Cheshire Cat Chatbot for the post types concerned.', 'custom-fields-indexer-for-cheshire-cat-chatbot' );
	if ( defined( 'CHESHIRE_CAT_PLUGIN_DIR' ) ) {
		$message .= sprintf(
			' <a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . WPCA_CHESHIRE_CAT_SYNC_PAGE ) ),
			esc_html__( 'Go to the synchronisation', 'custom-fields-indexer-for-cheshire-cat-chatbot' )
		);
	}
	echo '<div class="notice notice-info"><p>' . wp_kses( $message, array( 'a' => array( 'href' => array() ) ) ) . '</p></div>';
}
