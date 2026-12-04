<?php
/**
 * Minimal WP_Post for the unit tests, which run without WordPress.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

if ( ! class_exists( 'WP_Post' ) ) {
	/**
	 * Post with the properties used by the plugin.
	 */
	final class WP_Post {

		/**
		 * Post ID.
		 *
		 * @var int
		 */
		public $ID = 0;

		/**
		 * Post type.
		 *
		 * @var string
		 */
		public $post_type = 'post';

		/**
		 * Post status.
		 *
		 * @var string
		 */
		public $post_status = 'publish';

		/**
		 * Post title.
		 *
		 * @var string
		 */
		public $post_title = '';

		/**
		 * Post content.
		 *
		 * @var string
		 */
		public $post_content = '';

		/**
		 * Post excerpt, the caption of an attachment.
		 *
		 * @var string
		 */
		public $post_excerpt = '';

		/**
		 * Builds a post from its properties.
		 *
		 * @param array<string, mixed> $properties Property values.
		 */
		public function __construct( array $properties = array() ) {
			foreach ( $properties as $name => $value ) {
				$this->$name = $value;
			}
		}
	}
}
