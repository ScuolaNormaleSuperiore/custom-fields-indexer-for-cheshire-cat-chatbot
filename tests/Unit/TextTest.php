<?php
/**
 * Tests of the conversion from HTML to plain text.
 *
 * @package Custom_Fields_Indexer_For_Cheshire_Cat_Chatbot
 */

namespace WPCA\Tests\Unit;

/**
 * Fixed cases of wpca_html_to_text() and wpca_clean_title().
 */
final class TextTest extends TestCase {

	/**
	 * Fixed conversion cases.
	 *
	 * @return array<string, array{0: string, 1: string}> HTML and expected text.
	 */
	public function provide_conversions(): array {
		return array(
			'plain text'                     => array( 'Testo semplice', 'Testo semplice' ),
			'empty HTML'                     => array( '<p></p>', '' ),
			'only non-breaking spaces'       => array( '<p>&nbsp;</p><p> </p>', '' ),
			'paragraphs'                     => array( "<p>Primo.</p>\n<p>Secondo.</p>", "Primo.\n\nSecondo." ),
			'line break'                     => array( 'Riga uno<br />Riga due', "Riga uno\nRiga due" ),
			'newlines without tags'          => array( "Uno\nDue\n\n\n\nTre", "Uno\nDue\n\nTre" ),
			'windows newlines'               => array( "Uno\r\nDue", "Uno\nDue" ),
			'heading and text'               => array( '<h2>Titolo</h2><p>Testo</p>', "Titolo\n\nTesto" ),
			'unordered list'                 => array( "<ul>\n <li>Uno</li>\n <li>Due</li>\n</ul>", "- Uno\n- Due" ),
			'ordered list'                   => array( '<ol><li>Primo</li><li>Secondo</li></ol>', "- Primo\n- Secondo" ),
			'list after text'                => array( '<p>Elenco:</p><ul><li>A</li></ul><p>Fine.</p>', "Elenco:\n\n- A\n\nFine." ),
			'paragraph and br inside item'   => array( '<ul><li><p>Uno</p></li><li>Due<br>e mezzo</li></ul>', "- Uno\n- Due e mezzo" ),
			'empty list item'                => array( '<ul><li>Uno</li><li> </li><li>Due</li></ul>', "- Uno\n- Due" ),
			'nested list'                    => array(
				"<ol>\n <li>Passo:\n<ul>\n <li>Windows</li>\n <li>Mac\n<ul><li>Intel</li></ul></li>\n</ul>\n</li>\n <li>Fine</li>\n</ol>",
				"- Passo:\n  - Windows\n  - Mac\n    - Intel\n- Fine",
			),
			'table'                          => array(
				"<table>\n<tr><th>Profilo</th><th>Costo</th></tr>\n<tr><td>Studenti</td><td>Gratuito</td></tr>\n</table>",
				"Profilo | Costo\nStudenti | Gratuito",
			),
			'table cell with line break'     => array( '<table><tr><td>A<br>B</td><td>C</td></tr></table>', 'A B | C' ),
			'link keeps text without url'    => array( '<a href="https://example.org">la guida</a> per Mac', 'la guida per Mac' ),
			'inline tags keep spaces'        => array( 'Usare <strong>GlobalProtect</strong> <em>Agent</em>.', 'Usare GlobalProtect Agent.' ),
			'script removed'                 => array( 'Prima<script>alert(1)</script> dopo', 'Prima dopo' ),
			'escaped markup stays literal'   => array( 'Il tag &lt;b&gt; rende grassetto', 'Il tag <b> rende grassetto' ),
			'entities decoded'               => array( 'R&amp;S &egrave; l&#8217;ufficio&nbsp;ICT', 'R&S è l’ufficio ICT' ),
			'multiple spaces'                => array( "Troppi   spazi\t qui  ", 'Troppi spazi qui' ),
			'indent mark in input is removed' => array( "A\x01B", 'AB' ),
			'continuation mark is removed'    => array( "A\x02B", 'AB' ),
			'paragraph double quoted >'       => array( '<p title="x > y">Visible</p>', 'Visible' ),
			'paragraph single quoted >'       => array( "<p title='x > y'>Visible</p>", 'Visible' ),
			'list double quoted >'            => array( '<ul title="x > y"><li title="x > y">One</li><li>Two</li></ul>', "- One\n- Two" ),
			'list single quoted >'            => array( "<ol title='x > y'><li title='x > y'>One</li><li>Two</li></ol>", "- One\n- Two" ),
			'table double quoted >'           => array( '<table title="x > y"><tr title="x > y"><th title="x > y">A</th><td title="x > y">B</td></tr></table>', 'A | B' ),
			'table single quoted >'           => array( "<table title='x > y'><tr title='x > y'><th title='x > y'>A</th><td title='x > y'>B</td></tr></table>", 'A | B' ),
			'opposite attribute quotes'       => array( '<p title="It\'s x > y" data-note=\'Say "x > y"\'>Visible</p>', 'Visible' ),
			'tags inside attribute'           => array( '<p title="<ul><li>Hidden</li></ul>">Visible</p>', 'Visible' ),
			'comment with unmatched quote'    => array( "<!-- Don't show this -->\n<p>First's text</p><p>Second</p>", "First's text\n\nSecond" ),
			'long quoted attribute'           => array( '<p title="' . str_repeat( 'x', 5000 ) . ' > y">Visible</p>', 'Visible' ),
			'unordered list continuation'     => array(
				'<ul><li>Parent<ul><li>Child</li></ul>Tail</li><li>Next</li></ul>',
				"- Parent\n  - Child\nTail\n- Next",
			),
			'ordered list continuation'       => array(
				'<ol><li>Parent<ol><li>Child</li></ol><p>Tail<br>more</p></li><li>Next</li></ol>',
				"- Parent\n  - Child\nTail more\n- Next",
			),
			'multilevel list continuation'    => array(
				'<ul><li>Root<ol><li>Branch<ul><li>Leaf</li></ul>Branch tail</li></ol>Root tail</li><li>Next</li></ul>',
				"- Root\n  - Branch\n    - Leaf\n  Branch tail\nRoot tail\n- Next",
			),
			'inline list continuation'        => array(
				'<ul><li>Parent<ul><li>Child</li></ul><em>Tail</em> <strong>more</strong></li></ul>',
				"- Parent\n  - Child\nTail more",
			),
			'multiple sublists continuation'  => array(
				'<ul><li>Before<ul><li>First</li></ul>Between<ol><li>Second</li></ol>After</li></ul>',
				"- Before\n  - First\nBetween\n  - Second\nAfter",
			),
			'no visible list continuation'    => array(
				"<ul><li>Parent<ul><li>Child</li></ul> \n&nbsp;<!-- Hidden --><p> </p></li><li>Next</li></ul>",
				"- Parent\n  - Child\n- Next",
			),
			'hidden tags before continuation' => array(
				'<ul><li>Parent<ul><li>Child</li></ul><script>hidden();</script><style>.hidden{}</style> Tail</li></ul>',
				"- Parent\n  - Child\nTail",
			),
			'multilevel no continuation'      => array(
				'<ul><li>Root<ol><li>Branch<ul><li>Leaf</li></ul></li><li>Sibling</li></ol></li><li>Next</li></ul>',
				"- Root\n  - Branch\n    - Leaf\n  - Sibling\n- Next",
			),
		);
	}

	/**
	 * HTML is converted into plain text with structure and without markup.
	 *
	 * @dataProvider provide_conversions
	 *
	 * @param string $html     Input HTML.
	 * @param string $expected Expected text.
	 */
	public function test_html_to_text( string $html, string $expected ): void {
		$this->assertSame( $expected, wpca_html_to_text( $html ) );
	}

	/**
	 * A real wysiwyg value: the "Get started" field of the VPN service on the ICT site.
	 */
	public function test_real_service_steps(): void {
		$html = "<ol>\n \t<li>Scaricare il software <strong>GlobalProtect Agent</strong> dal link di download ufficiale.</li>\n"
			. " \t<li>Seguire le istruzioni per il proprio sistema operativo:\n<ul>\n \t<li>Windows: consultare la guida dedicata per Windows.</li>\n"
			. " \t<li>Linux: consultare la pagina <em>Installare la VPN per Linux</em>.</li>\n</ul>\n</li>\n"
			. " \t<li>Al termine dell'installazione, avviare GlobalProtect Agent.</li>\n</ol>";

		$this->assertSame(
			"- Scaricare il software GlobalProtect Agent dal link di download ufficiale.\n"
			. "- Seguire le istruzioni per il proprio sistema operativo:\n"
			. "  - Windows: consultare la guida dedicata per Windows.\n"
			. "  - Linux: consultare la pagina Installare la VPN per Linux.\n"
			. "- Al termine dell'installazione, avviare GlobalProtect Agent.",
			wpca_html_to_text( $html )
		);
	}

	/**
	 * Titles keep apostrophes, decode entities, lose tags and stay on one line.
	 */
	public function test_clean_title(): void {
		$this->assertSame( "Servizio d'Ateneo", wpca_clean_title( "Servizio d'Ateneo" ) );
		$this->assertSame( 'Ricerca & Sviluppo', wpca_clean_title( 'Ricerca &amp; Sviluppo' ) );
		$this->assertSame( 'Titolo in grassetto', wpca_clean_title( 'Titolo <b>in grassetto</b>' ) );
		$this->assertSame( 'Riga uno Riga due', wpca_clean_title( 'Riga uno<br>Riga due' ) );
	}
}
