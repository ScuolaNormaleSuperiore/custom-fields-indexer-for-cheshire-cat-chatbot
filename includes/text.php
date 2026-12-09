<?php
/**
 * Conversion of HTML into plain text.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

defined( 'ABSPATH' ) || exit;

/*
 * Placeholder for the indentation of nested list items. It survives the whitespace
 * normalization and becomes a space at the end. Removed from the input first.
 */
const WPCA_INDENT_MARK = "\x01";

/*
 * Marks an optional parent continuation after a sublist. Removed with the whole
 * line when no visible text follows, so list formatting does not add blank lines.
 */
const WPCA_LIST_CONTINUATION_MARK = "\x02";

/**
 * Converts HTML into plain text, keeping the structure of paragraphs, lists and tables.
 *
 * Steps: structural tags become text; strip_shortcodes; wp_strip_all_tags, as
 * Cheshire Cat Chatbot does for post_content; HTML entities decoded last, so a
 * text written as &lt;b&gt; stays the literal text <b>; whitespace normalized.
 *
 * @param string $html HTML or plain text.
 * @return string Plain text without markup.
 */
function wpca_html_to_text( string $html ): string {
	$text = str_replace( array( "\r\n", "\r", WPCA_INDENT_MARK, WPCA_LIST_CONTINUATION_MARK ), array( "\n", "\n", '', '' ), $html );
	$text = wpca_html_structure_to_text( $text );
	$text = strip_shortcodes( $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return wpca_normalize_whitespace( $text );
}

/**
 * Cleans a post or attachment title, read from post_title without the the_title filter.
 *
 * @param string $title Raw title.
 * @return string Title on one line, without markup.
 */
function wpca_clean_title( string $title ): string {
	return trim( (string) preg_replace( '/\s*\n\s*/', ' ', wpca_html_to_text( $title ) ) );
}

/**
 * Replaces the structural HTML tags with line breaks, list dashes and cell separators.
 *
 * - Paragraphs, br, headings, div and similar block tags become line breaks.
 * - Each list item, ordered or not, starts with "- "; nested
 *   items are indented by two spaces per level.
 * - Text after a sublist resumes on a new line at the parent's indentation,
 *   without another dash. Empty continuation lines are discarded.
 * - Table cells are separated by " | ", one line per row.
 * - Inside list items and tables, block tags and line breaks become spaces, so
 *   that each text segment or table row stays on one line.
 *
 * Other tags are kept, for wp_strip_all_tags to remove them.
 *
 * @param string $html HTML.
 * @return string HTML with the structural tags replaced.
 */
function wpca_html_structure_to_text( string $html ): string {
	// Keep quoted attributes and comments whole: their contents are not document text or structural tags.
	$tokens = preg_split( '/(<!--.*?-->|<(?:[^>"\']++|"[^"]*"|\'[^\']*\')*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	if ( false === $tokens ) {
		return $html;
	}

	$block_tags = array( 'address', 'article', 'aside', 'blockquote', 'br', 'caption', 'dd', 'div', 'dl', 'dt', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'nav', 'p', 'pre', 'section' );
	$text       = '';
	$list_depth = 0;
	$table_rows = 0;
	$cells      = 0;

	foreach ( $tokens as $token ) {
		$inline = $list_depth > 0 || $table_rows > 0;
		if ( ! preg_match( '#^<\s*(/?)\s*([a-z][a-z0-9]*)#i', $token, $match ) ) {
			$text .= $inline ? str_replace( "\n", ' ', $token ) : $token;
			continue;
		}

		$closing = '/' === $match[1];
		$name    = strtolower( $match[2] );

		switch ( $name ) {
			case 'ul':
			case 'ol':
				$list_depth = $closing ? max( 0, $list_depth - 1 ) : $list_depth + 1;
				if ( $closing && $list_depth > 0 ) {
					$text .= "\n" . WPCA_LIST_CONTINUATION_MARK . str_repeat( WPCA_INDENT_MARK . WPCA_INDENT_MARK, $list_depth - 1 );
				} elseif ( $closing || 1 === $list_depth ) {
					$text .= "\n";
				}
				break;
			case 'li':
				if ( ! $closing ) {
					$text .= "\n" . str_repeat( WPCA_INDENT_MARK . WPCA_INDENT_MARK, max( 0, $list_depth - 1 ) ) . '- ';
				}
				break;
			case 'table':
				$table_rows = $closing ? max( 0, $table_rows - 1 ) : $table_rows + 1;
				$text      .= "\n";
				break;
			case 'tr':
				if ( ! $closing ) {
					$cells = 0;
					$text .= "\n";
				}
				break;
			case 'td':
			case 'th':
				if ( ! $closing ) {
					$text .= $cells > 0 ? ' | ' : '';
					++$cells;
				}
				break;
			default:
				if ( in_array( $name, $block_tags, true ) ) {
					$text .= $inline ? ' ' : "\n";
				} else {
					$text .= $token;
				}
		}
	}
	return $text;
}

/**
 * Normalizes whitespace: one space at most between words, no spaces at line ends,
 * at most one blank line in a row, no empty list items or generated continuations.
 *
 * @param string $text Plain text.
 * @return string Normalized text.
 */
function wpca_normalize_whitespace( string $text ): string {
	$text  = str_replace( "\xC2\xA0", ' ', $text );
	$text  = (string) preg_replace( '/[ \t\f]+/', ' ', $text );
	$lines = array();
	foreach ( explode( "\n", $text ) as $line ) {
		$line = trim( $line );
		if ( 0 === strpos( $line, WPCA_LIST_CONTINUATION_MARK ) ) {
			// Keep the parent's indentation, but discard formatting spaces before its text.
			$line = (string) preg_replace( '/^' . WPCA_LIST_CONTINUATION_MARK . '(' . WPCA_INDENT_MARK . '*)[ \t\f]*/', '$1', $line );
			if ( '' === str_replace( WPCA_INDENT_MARK, '', $line ) ) {
				continue;
			}
		}
		if ( 1 === preg_match( '/^' . WPCA_INDENT_MARK . '*-$/', $line ) ) {
			continue;
		}
		$lines[] = $line;
	}
	$text = (string) preg_replace( '/\n{3,}/', "\n\n", implode( "\n", $lines ) );
	return str_replace( WPCA_INDENT_MARK, ' ', trim( $text ) );
}
