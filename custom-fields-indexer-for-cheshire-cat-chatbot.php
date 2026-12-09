<?php
/**
 * Plugin Name:       Custom Fields Indexer for Cheshire Cat Chatbot
 * Plugin URI:        https://github.com/ScuolaNormaleSuperiore/custom-fields-indexer-for-cheshire-cat-chatbot
 * Description:       Adds selected Advanced Custom Fields (ACF) fields to the documents that Cheshire Cat Chatbot sends to the declarative memory.
 * Version:           0.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Scuola Normale Superiore
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       custom-fields-indexer-for-cheshire-cat-chatbot
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

define( 'WPCA_VERSION', '0.1.0' );
define( 'WPCA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Length in characters above which the preview warns that the document may exceed
 * the token limit of the embedding model. To be checked against the model in use.
 */
define( 'WPCA_LENGTH_WARNING', 20000 );

require_once WPCA_PLUGIN_DIR . 'includes/text.php';
require_once WPCA_PLUGIN_DIR . 'includes/handlers.php';
require_once WPCA_PLUGIN_DIR . 'includes/fields.php';
require_once WPCA_PLUGIN_DIR . 'includes/document.php';
require_once WPCA_PLUGIN_DIR . 'includes/settings.php';

add_filter( 'cheshirecat_declarative_memory_data', 'wpca_filter_declarative_memory_data', 10, 2 );
add_action( 'init', 'wpca_register_settings' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once WPCA_PLUGIN_DIR . 'includes/cli.php';
}
