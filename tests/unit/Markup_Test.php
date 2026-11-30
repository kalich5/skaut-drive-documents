<?php
/**
 * Contains the Markup_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Blocks\Markup;

/**
 * Tests the shared HTML helpers of the blocks.
 *
 * @covers \Sgdd\Blocks\Markup
 */
final class Markup_Test extends WP_UnitTestCase {

	/**
	 * Tests the conversion of dimensions to CSS lengths.
	 */
	public function test_css_length(): void {
		$this->assertSame( '100px', Markup::css_length( '100', 'x' ) );
		$this->assertSame( '80vh', Markup::css_length( '80vh', 'x' ) );
		$this->assertSame( '50%', Markup::css_length( '50%', 'x' ) );
		$this->assertSame( 'x', Markup::css_length( '1px;background:red', 'x' ) );
		$this->assertSame( 'x', Markup::css_length( array(), 'x' ) );
	}

	/**
	 * Tests that errors are only shown to editors.
	 */
	public function test_error_visibility(): void {
		wp_set_current_user( 0 );
		$this->assertSame( '', Markup::error( 'Message' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertStringContainsString( 'Message', Markup::error( 'Message' ) );
	}

	/**
	 * Tests that error messages are escaped.
	 */
	public function test_error_escaping(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertStringNotContainsString( '<script>', Markup::error( '<script>alert(1)</script>' ) );
	}
}
