<?php
/**
 * Contains the Signature_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Signature;

/**
 * Tests the signatures of the values rendered for the public endpoints.
 *
 * @covers \Sgdd\Signature
 */
final class Signature_Test extends WP_UnitTestCase {

	/**
	 * Tests that a signed path is accepted only unchanged and with the same visibility.
	 */
	public function test_path(): void {
		$signature = Signature::sign_path( array( 'root', 'folder' ), 'public' );

		$this->assertTrue( Signature::verify_path( $signature, array( 'root', 'folder' ), 'public' ) );
		$this->assertFalse( Signature::verify_path( $signature, array( 'root' ), 'public' ) );
		$this->assertFalse( Signature::verify_path( $signature, array( 'root', 'other' ), 'public' ) );
		$this->assertFalse( Signature::verify_path( $signature, array( 'root', 'folder' ), 'logged-in' ) );
		$this->assertFalse( Signature::verify_path( 'forged', array( 'root', 'folder' ), 'public' ) );
	}

	/**
	 * Tests that signatures of different kinds of values don't match.
	 */
	public function test_kinds(): void {
		$this->assertNotSame( Signature::sign( 'file', 'abc' ), Signature::sign( 'path', 'abc', 'public' ) );
		$this->assertTrue( Signature::verify( Signature::sign( 'file', 'abc' ), 'file', 'abc' ) );
	}
}
