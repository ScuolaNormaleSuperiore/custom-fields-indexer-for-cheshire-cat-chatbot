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
 * Number of recent posts per post type offered in the preview menu.
 */
const WPCA_PREVIEW_CHOICES = 20;

/**
 * Tab of the settings page that shows the preview. Without the tab parameter the page shows the settings.
 */
const WPCA_PREVIEW_TAB = 'preview';

/**
 * Adds the settings page under Settings.
 */
function wpca_add_settings_page(): void {
	add_options_page(
		__( 'Custom Fields Indexer for Cheshire Cat Chatbot', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		__( 'Cheshire ACF Indexer', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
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
		wpca_render_page_notices();

		// Without ACF the notices explain why: no field can be listed.
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			echo '</div>';
			return;
		}

		wpca_render_tabs();
		if ( WPCA_PREVIEW_TAB === wpca_get_current_tab() ) {
			wpca_render_preview_section();
		} else {
			wpca_render_settings_form();
		}
		?>
	</div>
	<?php
}

/**
 * Returns the tab requested in the address: the preview, or the settings for any other value.
 *
 * @return string WPCA_PREVIEW_TAB or 'settings'.
 */
function wpca_get_current_tab(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: it chooses what is shown.
	$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	return WPCA_PREVIEW_TAB === $tab ? WPCA_PREVIEW_TAB : 'settings';
}

/**
 * Returns the address of a tab of the settings page.
 *
 * @param string $tab WPCA_PREVIEW_TAB or 'settings'.
 * @return string URL.
 */
function wpca_get_tab_url( string $tab ): string {
	$url = admin_url( 'options-general.php?page=' . WPCA_SETTINGS_PAGE );
	return WPCA_PREVIEW_TAB === $tab ? add_query_arg( 'tab', WPCA_PREVIEW_TAB, $url ) : $url;
}

/**
 * Prints the tabs of the settings page, with the current one highlighted.
 */
function wpca_render_tabs(): void {
	$tabs    = array(
		'settings'       => __( 'Settings', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		WPCA_PREVIEW_TAB => __( 'Preview', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
	);
	$current = wpca_get_current_tab();
	echo '<nav class="nav-tab-wrapper wp-clearfix" aria-label="' . esc_attr__( 'Sections of the page', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '">';
	foreach ( $tabs as $tab => $label ) {
		printf(
			'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
			esc_url( wpca_get_tab_url( $tab ) ),
			$current === $tab ? ' nav-tab-active' : '',
			$current === $tab ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	echo '</nav>';
}

/**
 * Prints the settings tab: the form with the post types and their fields.
 */
function wpca_render_settings_form(): void {
	$rows = wpca_get_settings_rows();
	?>
	<form method="post" action="options.php">
		<?php settings_fields( 'wpca_settings' ); ?>
		<p>
			<?php esc_html_e( 'Choose the ACF fields that are added to the documents sent to the declarative memory of the Cat. Only the post types indexed by Cheshire Cat Chatbot that have supported fields are listed.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?>
		</p>
		<p>
			<?php
			printf(
				/* translators: %s: link to the Preview tab. */
				esc_html__( 'A field is not necessarily public because the post is published: check with the %s that no internal data are sent.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
				'<a href="' . esc_url( wpca_get_tab_url( WPCA_PREVIEW_TAB ) ) . '">' . esc_html__( 'preview', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '</a>'
			);
			?>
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
	<?php
}

/**
 * Returns the posts offered in the preview menu: the latest published posts of each enabled post type.
 *
 * @return array<string, array{label: string, posts: array<int, string>}> Post titles by ID, by post type.
 */
function wpca_get_preview_choices(): array {
	$choices = array();
	foreach ( wpca_get_settings_rows() as $row ) {
		if ( ! $row['enabled'] ) {
			continue;
		}
		$ids   = get_posts(
			array(
				'post_type'   => $row['post_type'],
				'post_status' => 'publish',
				'numberposts' => WPCA_PREVIEW_CHOICES,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'fields'      => 'ids',
			)
		);
		$posts = array();
		foreach ( $ids as $id ) {
			$id           = (int) $id;
			$title        = wpca_clean_title( get_the_title( $id ) );
			$posts[ $id ] = '' !== $title ? $title : '#' . $id;
		}
		if ( array() !== $posts ) {
			$choices[ $row['post_type'] ] = array(
				'label' => $row['label'],
				'posts' => $posts,
			);
		}
	}
	return $choices;
}

/**
 * Returns the latest published post of a post type, the one opened by its "Preview" link.
 *
 * @param string $post_type Post type.
 * @return int Post ID, 0 if the post type has no published post.
 */
function wpca_get_latest_post_id( string $post_type ): int {
	$ids = get_posts(
		array(
			'post_type'   => $post_type,
			'post_status' => 'publish',
			'numberposts' => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'fields'      => 'ids',
		)
	);
	return array() !== $ids ? (int) $ids[0] : 0;
}

/**
 * Returns the post to preview in the settings page, or why it cannot be previewed.
 *
 * Only published posts of enabled post types: those that would be indexed.
 *
 * @param int $post_id Requested post ID.
 * @return WP_Post|string Post, or 'not_found', 'not_published' or 'type_not_enabled'.
 */
function wpca_get_preview_post( int $post_id ) {
	$post = $post_id > 0 ? get_post( $post_id ) : null;
	if ( ! $post instanceof WP_Post ) {
		return 'not_found';
	}
	if ( 'publish' !== $post->post_status ) {
		return 'not_published';
	}
	if ( array() === wpca_get_selected_keys( $post->post_type ) || ! in_array( $post->post_type, wpca_get_candidate_post_types(), true ) ) {
		return 'type_not_enabled';
	}
	return $post;
}

/**
 * Reads a post ID from the address.
 *
 * Only digits are accepted, checked on the value as received: values such as "12abc",
 * "-5", "1<b>2" or " 12 " are invalid, not cleaned or converted into another ID.
 *
 * @param string $name Query parameter.
 * @return int Post ID; 0 if the parameter is missing or empty; -1 if it is not a valid ID.
 */
function wpca_get_query_post_id( string $name ): int {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read only; validated below: only digits pass, then the value is cast to int.
	$raw = isset( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : '';
	if ( ! is_string( $raw ) || '' === $raw ) {
		return 0;
	}
	return ctype_digit( $raw ) && (int) $raw > 0 ? (int) $raw : -1;
}

/**
 * Returns the post ID requested for the preview: the typed ID, otherwise the one chosen in the menu.
 *
 * @return int Post ID; 0 if none; -1 if the requested value is not a valid ID.
 */
function wpca_get_requested_preview_id(): int {
	$typed = wpca_get_query_post_id( 'wpca_preview_id' );
	return 0 !== $typed ? $typed : wpca_get_query_post_id( 'wpca_preview' );
}

/**
 * Prints the preview section: the choice of the post and the document that would be sent.
 */
function wpca_render_preview_section(): void {
	$choices   = wpca_get_preview_choices();
	$requested = wpca_get_requested_preview_id();
	?>
	<p><?php esc_html_e( 'Shows the document that would be sent to the Cat for a published post of an enabled post type. Nothing is sent.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></p>
	<p>
		<?php
		printf(
			/* translators: %s: link to the Settings tab. */
			esc_html__( 'The preview uses the saved %s: changes not yet saved are not shown.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
			'<a href="' . esc_url( wpca_get_tab_url( 'settings' ) ) . '">' . esc_html__( 'settings', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '</a>'
		);
		?>
	</p>
	<?php if ( array() === $choices ) : ?>
		<p><?php esc_html_e( 'Enable a post type with published posts to preview its documents.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></p>
		<?php
		return;
	endif;
	?>
	<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( WPCA_SETTINGS_PAGE ); ?>" />
		<input type="hidden" name="tab" value="<?php echo esc_attr( WPCA_PREVIEW_TAB ); ?>" />
		<label for="wpca-preview-select"><?php esc_html_e( 'Recent post', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></label>
		<select id="wpca-preview-select" name="wpca_preview">
			<option value=""><?php esc_html_e( '— Choose —', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></option>
			<?php foreach ( $choices as $choice ) : ?>
				<optgroup label="<?php echo esc_attr( $choice['label'] ); ?>">
					<?php foreach ( $choice['posts'] as $id => $title ) : ?>
						<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $requested, $id ); ?>><?php echo esc_html( $title . ' (#' . $id . ')' ); ?></option>
					<?php endforeach; ?>
				</optgroup>
			<?php endforeach; ?>
		</select>
		<label for="wpca-preview-id"><?php esc_html_e( 'or post ID', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></label>
		<input type="number" min="1" class="small-text" id="wpca-preview-id" name="wpca_preview_id" value="" />
		<?php submit_button( __( 'Preview', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), 'secondary', '', false ); ?>
	</form>
	<?php
	if ( 0 !== $requested ) {
		wpca_render_preview( $requested );
	}
}

/**
 * Prints the preview of a post, or why it cannot be previewed.
 *
 * @param int $post_id Requested post ID; -1 if the requested value is not a valid ID.
 */
function wpca_render_preview( int $post_id ): void {
	if ( $post_id <= 0 ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The post ID is not valid: enter a positive whole number.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ) . '</p></div>';
		return;
	}
	$post = wpca_get_preview_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		$reasons = array(
			'not_found'        => __( 'No post has this ID.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
			'not_published'    => __( 'The post is not published: Cheshire Cat Chatbot does not index it.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
			'type_not_enabled' => __( 'The post type of this post is not enabled here or not indexed by Cheshire Cat Chatbot.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		);
		/* translators: 1: post ID, 2: reason. */
		$message = sprintf( __( 'Post %1$d cannot be previewed. %2$s', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $post_id, $reasons[ $post ] ?? '' );
		echo '<div class="notice notice-warning inline"><p>' . esc_html( $message ) . '</p></div>';
		return;
	}

	$preview  = wpca_build_preview( $post );
	$length   = mb_strlen( $preview['content'] );
	$statuses = array(
		'included'     => __( 'Included', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'empty'        => __( 'Empty: skipped', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'invalid'      => __( 'Not valid: skipped', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'unavailable'  => __( 'Linked content missing or not published: skipped', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'skipped'      => __( 'Not usable by its handler: skipped', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'not_selected' => __( 'Not selected', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
		'not_applied'  => __( 'Not added: post type not indexed', 'custom-fields-indexer-for-cheshire-cat-chatbot' ),
	);
	$edit     = get_edit_post_link( $post->ID, 'raw' );
	$title    = wpca_clean_title( $post->post_title );
	?>
	<h3>
		<?php echo esc_html( ( '' !== $title ? $title : '#' . $post->ID ) . ' (#' . $post->ID . ', ' . $post->post_type . ')' ); ?>
		<?php if ( is_string( $edit ) ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></a>
		<?php endif; ?>
	</h3>
	<?php if ( null !== $preview['error'] ) : ?>
		<div class="notice notice-error inline"><p>
			<?php
			/* translators: %s: preview extraction error. */
			echo esc_html( sprintf( __( 'The preview could not add the ACF fields: %s. Only the original content is shown; the field report is unavailable. Nothing was sent.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $preview['error'] ) );
			?>
		</p></div>
	<?php endif; ?>
	<?php if ( $length > WPCA_LENGTH_WARNING ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			/* translators: 1: document length, 2: threshold. */
			echo esc_html( sprintf( __( 'The document has %1$d characters, more than %2$d: it becomes a single vector and may exceed the token limit of the embedding model.', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $length, WPCA_LENGTH_WARNING ) );
			?>
		</p></div>
	<?php endif; ?>
	<p>
		<label for="wpca-preview-document"><strong><?php esc_html_e( 'Document', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></strong></label>
		<?php
		/* translators: %d: number of characters. */
		echo ' ' . esc_html( sprintf( __( '(%d characters)', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $length ) );
		?>
	</p>
	<textarea id="wpca-preview-document" class="large-text code" rows="16" readonly="readonly"><?php echo esc_textarea( $preview['content'] ); ?></textarea>
	<?php
	if ( null !== $preview['error'] ) {
		return;
	}
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Field', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Key', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Type', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Characters', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $preview['fields'] as $field ) : ?>
				<tr>
					<td><?php echo esc_html( $field['label'] ); ?> <code><?php echo esc_html( $field['name'] ); ?></code></td>
					<td><code><?php echo esc_html( $field['key'] ); ?></code></td>
					<td><?php echo esc_html( $field['type'] ); ?></td>
					<td><?php echo esc_html( $statuses[ $field['status'] ] ?? $field['status'] ); ?></td>
					<td><?php echo esc_html( (string) mb_strlen( $field['text'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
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
			<?php
			// The preview uses the saved settings: the link is offered only for a post type already enabled.
			$latest = $row['enabled'] ? wpca_get_latest_post_id( $row['post_type'] ) : 0;
			if ( $latest > 0 ) :
				?>
				<br /><a href="<?php echo esc_url( add_query_arg( 'wpca_preview', $latest, wpca_get_tab_url( WPCA_PREVIEW_TAB ) ) ); ?>" class="wpca-preview-link">
					<?php esc_html_e( 'Preview', 'custom-fields-indexer-for-cheshire-cat-chatbot' ); ?>
					<span class="screen-reader-text">
						<?php
						/* translators: %s: post type label. */
						echo esc_html( sprintf( __( 'the latest published post of %s', 'custom-fields-indexer-for-cheshire-cat-chatbot' ), $row['label'] ) );
						?>
					</span>
				</a>
			<?php endif; ?>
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
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, set to 'true' by options.php after a save.
	$updated = isset( $_GET['settings-updated'] ) && is_string( $_GET['settings-updated'] ) ? sanitize_key( wp_unslash( $_GET['settings-updated'] ) ) : '';
	if ( 'true' !== $updated ) {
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
