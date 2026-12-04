<?php
/**
 * Deletes the options of the plugin when it is uninstalled.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpca_fields' );
delete_option( 'wpca_last_error' );
