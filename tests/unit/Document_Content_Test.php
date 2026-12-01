<?php
/**
 * Contains the Document_Content_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Document_Content;
use Sgdd\Spreadsheet_Content;

/**
 * Tests the conversion of documents exported from Google Drive.
 *
 * The fixtures follow the HTML which Google Docs and Google Sheets export.
 *
 * @covers \Sgdd\Document_Content
 * @covers \Sgdd\Spreadsheet_Content
 * @covers \Sgdd\Html_Cleaner
 * @covers \Sgdd\Css_Style
 */
final class Document_Content_Test extends WP_UnitTestCase {

	/**
	 * A Google Docs document exported as HTML.
	 */
	private const DOCUMENT = '<html><head><meta content="text/html; charset=UTF-8" http-equiv="content-type"><style type="text/css">ol{margin:0;padding:0}.c1{color:#000000;font-weight:700;font-size:11pt;font-family:"Arial"}.c0{color:#000000;font-weight:400;font-size:11pt}.c2{padding-top:0pt;text-align:center}.c3{font-style:italic}.c5{background-color:#ffffff;max-width:451.3pt}.title{font-size:26pt}</style></head>'
		. '<body class="c5 doc-content"><p class="c2 title" id="h.1"><span class="c0">Ples 2026</span></p>'
		. '<p class="c4"><span class="c1">Vstupenky</span><span class="c0">&nbsp;jsou v prodeji. </span><span class="c3">Pozor!</span></p>'
		. '<p class="c4"><span class="c0"></span></p>'
		. '<p class="c2"><span class="c0">Na střed</span></p>'
		. '<h1 class="c4" id="h.2"><span class="c0">Program</span></h1>'
		. '<ul class="c6 lst-kix_abc-0 start"><li class="c4 li-bullet-0"><span class="c0">Předtančení</span></li></ul>'
		. '<ul class="c6 lst-kix_abc-1 start"><li class="c4 li-bullet-0"><span class="c0">Vnořené</span></li></ul>'
		. '<p class="c4"><span class="c0"><a class="c7" href="https://www.google.com/url?q=https://example.com/listky&amp;sa=D&amp;source=editors&amp;ust=1&amp;usg=AOv">Koupit</a></span></p>'
		. '<table class="c8"><tr class="c9"><td class="c10" colspan="2" rowspan="1"><p class="c4"><span class="c0">Buňka</span></p></td></tr></table>'
		. '<p class="c4"><span class="c0" onclick="alert(1)">Text</span><script>alert(1)</script></p></body></html>';

	/**
	 * A sheet of a Google Sheets spreadsheet exported as HTML.
	 */
	// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- The exported HTML.
	private const SHEET = '<html><head><meta content="text/html; charset=UTF-8" http-equiv="Content-Type"><link type="text/css" rel="stylesheet" href="resources/sheet.css" ><style type="text/css">.ritz .waffle a { color: inherit; }.ritz .waffle .s0{background-color:#ffffff;text-align:left;font-weight:bold;color:#000000;}.ritz .waffle .s1{background-color:#fce8b2;text-align:right;color:#000000;}.ritz .waffle .s3{background-color:#ffffff;color:#cc0000;}.ritz .waffle .s2{text-align:left;}</style></head>'
		. '<div class="ritz grid-container" dir="ltr"><table class="waffle" cellspacing="0" cellpadding="0"><thead><tr><th class="row-header freezebar-origin-ltr"></th><th id="0C0" style="width:100px;" class="column-headers-background">A</th><th id="0C1" style="width:100px;" class="column-headers-background">B</th><th id="0C2" style="width:100px;" class="column-headers-background">C</th></tr></thead>'
		. '<tbody><tr style="height: 20px"><th id="0R0" style="height: 20px;" class="row-headers-background"><div class="row-header-wrapper" style="line-height: 20px">1</div></th><td class="s0" dir="ltr">Vstupenka</td><td class="s0" dir="ltr">Cena</td><td class="s2"></td></tr>'
		. '<tr style="height: 20px"><th id="0R1" style="height: 20px;" class="row-headers-background"><div class="row-header-wrapper" style="line-height: 20px">2</div></th><td class="s2 softmerge" dir="ltr"><div class="softmerge-inner" style="width:197px;left:-1px">Studentská &amp; <b>sleva</b></div></td><td class="s1" dir="ltr">250 Kč</td><td class="s3">Vyprodáno</td></tr>'
		. '<tr style="height: 20px"><th id="0R2" style="height: 20px;" class="row-headers-background"><div class="row-header-wrapper" style="line-height: 20px">3</div></th><td class="s2" dir="ltr" colspan="2"><a target="_blank" href="https://www.google.com/url?q=https://example.com/&amp;sa=D">Rezervace</a></td><td class="s2"></td></tr>'
		. '<tr style="height: 20px"><th id="0R3" style="height: 20px;" class="row-headers-background"><div class="row-header-wrapper" style="line-height: 20px">4</div></th><td class="s2"></td><td class="s2"></td><td class="s2"></td></tr>'
		. '</tbody></table></div>';

	/**
	 * Tests the structure and formatting of a document.
	 */
	public function test_document(): void {
		$html = Document_Content::from_document( self::DOCUMENT );

		$this->assertStringContainsString( '<h2 style="text-align:center">Ples 2026</h2>', $html );
		$this->assertStringContainsString( '<strong>Vstupenky</strong>', $html );
		$this->assertStringContainsString( '<em>Pozor!</em>', $html );
		$this->assertStringContainsString( '<p style="text-align:center">Na střed</p>', $html );
		$this->assertStringContainsString( '<h2>Program</h2>', $html );
		$this->assertStringContainsString( '<li>Předtančení</li>', $html );
		$this->assertStringContainsString( 'margin-left:1.5em', $html );
		$this->assertStringContainsString( '<a href="https://example.com/listky">Koupit</a>', $html );
		$this->assertStringContainsString( 'colspan="2"', $html );
	}

	/**
	 * Tests that styles, scripts, event handlers and empty paragraphs are removed.
	 */
	public function test_document_cleanup(): void {
		$html = Document_Content::from_document( self::DOCUMENT );

		$this->assertStringNotContainsString( 'font-family', $html );
		$this->assertStringNotContainsString( 'class=', $html );
		$this->assertStringNotContainsString( 'script', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		$this->assertStringNotContainsString( '<p></p>', $html );
	}

	/**
	 * Tests the conversion of a sheet to a clean table.
	 */
	public function test_sheet(): void {
		$html = Spreadsheet_Content::from_sheet( self::SHEET );

		$this->assertStringStartsWith( '<table><tbody><tr>', $html );
		$this->assertStringContainsString( '<td><strong>Vstupenka</strong></td>', $html );
		$this->assertStringContainsString( '<td style="text-align:right;background-color:#fce8b2;color:#000000">250 Kč</td>', $html );
		$this->assertStringContainsString( '<td style="color:#cc0000">Vyprodáno</td>', $html );
		$this->assertStringContainsString( 'Studentská &amp; <strong>sleva</strong>', $html );
		$this->assertStringContainsString( '<td colspan="2"><a href="https://example.com/">Rezervace</a></td>', $html );
		// Row numbers, column letters and the empty last row are removed, the default colours are not kept.
		$this->assertStringNotContainsString( '>1<', $html );
		$this->assertStringNotContainsString( '>A<', $html );
		$this->assertSame( 3, substr_count( $html, '<tr>' ) );
		$this->assertSame( 3, substr_count( explode( '</tr>', $html )[0], '<td' ) );
		$this->assertStringNotContainsString( '#ffffff', $html );
	}

	/**
	 * Tests a spreadsheet exported as a zip of sheets.
	 */
	public function test_spreadsheet(): void {
		$file = wp_tempnam( 'sgdd-test' );
		$zip  = new ZipArchive();
		$zip->open( $file, ZipArchive::OVERWRITE );
		$zip->addFromString( 'Vstupenky.html', self::SHEET );
		$zip->addFromString( 'Prázdný list.html', '<html><body><table class="waffle"><tbody></tbody></table></body></html>' );
		$zip->addFromString( 'resources/sheet.css', '.waffle{}' );
		$zip->close();

		$sheets = Spreadsheet_Content::from_spreadsheet( strval( file_get_contents( $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_delete_file( $file );

		$this->assertSame( array( 'Vstupenky', 'Prázdný list' ), array_column( $sheets, 'name' ) );
		$this->assertStringContainsString( 'Vstupenka', $sheets[0]['html'] );
		$this->assertSame( '', $sheets[1]['html'] );
	}

	/**
	 * Tests the images: links and valid data URIs are kept, anything else is removed.
	 */
	public function test_images(): void {
		$png  = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
		$html = Document_Content::from_document(
			'<html><body>'
			. '<p><span><img alt="Logo" src="' . $png . '"></span></p>'
			. '<p><img alt="Photo" src="https://lh7-rt.googleusercontent.com/docsz/abc"></p>'
			. '<p><img alt="Wrapped" src="data:image/jpeg;base64,/9j/4AAQ&#10;SkZJRg=="></p>'
			. '<p><img alt="Svg" src="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4="></p>'
			. '<p><img alt="Html" src="data:text/html;base64,PHNjcmlwdD4="></p>'
			. '<p><img alt="Script" src="javascript:alert(1)"></p>'
			. '<p><img alt="Broken" src="data:image/png;base64,not valid!"></p>'
			. '<p><img alt="Empty"></p>'
			. '<p><a href="data:text/html;base64,PHNjcmlwdD4=">Link</a></p>'
			. '</body></html>'
		);

		$this->assertStringContainsString( '<img src="' . $png . '" alt="Logo" loading="lazy">', $html );
		$this->assertStringContainsString( 'src="https://lh7-rt.googleusercontent.com/docsz/abc"', $html );
		$this->assertStringContainsString( 'src="data:image/jpeg;base64,/9j/4AAQSkZJRg=="', $html );
		$this->assertSame( 3, substr_count( $html, '<img' ) );
		$this->assertStringNotContainsString( 'svg', $html );
		$this->assertStringNotContainsString( 'text/html', $html );
		$this->assertStringNotContainsString( 'javascript', $html );
		$this->assertStringNotContainsString( 'src=""', $html );
		$this->assertStringNotContainsString( '<p></p>', $html );
	}

	/**
	 * Tests empty input.
	 */
	public function test_empty(): void {
		$this->assertSame( '', Document_Content::from_document( '' ) );
		$this->assertSame( '', Spreadsheet_Content::from_sheet( '' ) );
	}
}
