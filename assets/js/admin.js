/**
 * Settings page of Custom Fields Indexer for Cheshire Cat Chatbot.
 *
 * Keeps each post type and its fields consistent:
 * - unchecking a post type unchecks all its fields, checking it checks them all;
 * - checking a field enables its post type, unchecking the last one disables it.
 * On load, the fields of a post type not enabled are unchecked: the server prints
 * them checked only for when the page works without JavaScript.
 */
( function () {
	'use strict';

	function init() {
		var typeBoxes = document.querySelectorAll( 'input[data-wpca-type]' );

		Array.prototype.forEach.call( typeBoxes, function ( typeBox ) {
			var type = typeBox.getAttribute( 'data-wpca-type' );
			var fieldBoxes = Array.prototype.filter.call(
				document.querySelectorAll( 'input[data-wpca-field-of]' ),
				function ( box ) {
					return box.getAttribute( 'data-wpca-field-of' ) === type;
				}
			);

			function setFields( checked ) {
				fieldBoxes.forEach( function ( box ) {
					box.checked = checked;
				} );
			}

			if ( ! typeBox.checked ) {
				setFields( false );
			}

			typeBox.addEventListener( 'change', function () {
				setFields( typeBox.checked );
			} );

			fieldBoxes.forEach( function ( box ) {
				box.addEventListener( 'change', function () {
					typeBox.checked = fieldBoxes.some( function ( other ) {
						return other.checked;
					} );
				} );
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
