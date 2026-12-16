<?php
/**
 * Writing a value from code.
 *
 * @package SugarCommerce\Settings
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Tests;

use SugarCommerce\Settings\Page;
use PHPUnit\Framework\TestCase;

final class SetValueTest extends TestCase {

	protected function setUp(): void {
		sf_reset_globals();

		parent::setUp();
	}

	protected function tearDown(): void {
		foreach ( array_keys( Page::all() ) as $id ) {
			Page::unregister( (string) $id );
		}

		sf_reset_globals();

		parent::tearDown();
	}

	private function page(): Page {
		return new Page(
			'sf_set',
			[
				'option_name' => 'sf_set',
				'menu_slug'   => 'sf-set',
				'tabs'        => [ 'one' => 'One' ],
				'fields'      => [
					'plain'  => [ 'type' => 'text', 'tab' => 'one' ],
					'secret' => [ 'type' => 'password', 'tab' => 'one', 'encrypted' => true ],
					'other'  => [ 'type' => 'text', 'tab' => 'one' ],
				],
			]
		);
	}

	public function test_a_value_round_trips(): void {
		$page = $this->page();

		$this->assertTrue( $page->set_value( 'plain', 'hello' ) );
		$this->assertSame( 'hello', $page->get_value( 'plain' ) );
	}

	/**
	 * The reason this method exists. update_option() would store plaintext
	 * where ciphertext is expected, and the read side authenticates before
	 * decrypting -- so it comes back empty rather than as what was written.
	 */
	public function test_an_encrypted_value_round_trips(): void {
		$page = $this->page();

		$this->assertTrue( $page->set_value( 'secret', 'sk_test_example' ) );
		$this->assertSame( 'sk_test_example', $page->get_value( 'secret' ) );
	}

	/**
	 * Stored encrypted, not merely returned correctly.
	 */
	public function test_an_encrypted_value_is_not_stored_in_the_clear(): void {
		$this->page()->set_value( 'secret', 'sk_test_example' );

		$stored = get_option( 'sf_set', [] );

		$this->assertNotSame( 'sk_test_example', $stored['secret'] ?? null );
		$this->assertNotEmpty( $stored['secret'] ?? '' );
	}

	/**
	 * Targeted, unlike a form save, which deletes every field absent from
	 * its input.
	 */
	public function test_writing_one_field_leaves_the_others_alone(): void {
		$page = $this->page();

		$page->set_value( 'plain', 'first' );
		$page->set_value( 'other', 'second' );
		$page->set_value( 'plain', 'changed' );

		$this->assertSame( 'changed', $page->get_value( 'plain' ) );
		$this->assertSame( 'second', $page->get_value( 'other' ) );
	}

	/**
	 * A field nobody can change keeps what it holds when another is written.
	 *
	 * set_value() hands the option back whole, and a field set skips a locked
	 * field: with nothing to start from, skipping it was losing it.
	 */
	public function test_writing_one_field_keeps_what_a_locked_one_holds(): void {
		define( 'SF_LOCKED_KEY', 'from wp-config.php' );

		$stored = [
			'plain'    => 'first',
			'disabled' => 'kept',
			'readonly' => 'kept',
			'badged'   => 'kept',
			'constant' => 'kept',
		];

		$GLOBALS['fk_options']['sf_locked'] = $stored;

		$page = new Page(
			'sf_locked',
			[
				'option_name' => 'sf_locked',
				'tabs'        => [ 'one' => 'One' ],
				'fields'      => [
					'plain'    => [ 'type' => 'text' ],
					'disabled' => [ 'type' => 'text', 'disabled' => true ],
					'readonly' => [ 'type' => 'text', 'readonly' => true ],
					'badged'   => [ 'type' => 'text', 'badge' => 'Pro' ],
					'constant' => [ 'type' => 'text', 'constant' => 'SF_LOCKED_KEY' ],
				],
			]
		);

		$this->assertTrue( $page->set_value( 'plain', 'changed' ) );
		$this->assertSame( [ 'plain' => 'changed' ] + $stored, get_option( 'sf_locked' ) );

		// A write that brings its own value for one does not change it.
		update_option( 'sf_locked', array_fill_keys( array_keys( $stored ), 'forged' ) );

		$this->assertSame( [ 'plain' => 'forged' ] + $stored, get_option( 'sf_locked' ) );
	}

	/**
	 * A setting shown by another's default is written while the other has
	 * never been saved.
	 *
	 * The values written hold nothing for a setting nobody has saved, and a
	 * condition read nothing as "not met": the write said it had worked and
	 * the value was gone.
	 */
	public function test_a_value_shown_by_a_default_is_written(): void {
		$page = new Page(
			'sf_shown',
			[
				'option_name' => 'sf_shown',
				'tabs'        => [ 'one' => 'One' ],
				'fields'      => [
					'mode'     => [
						'type'    => 'select',
						'options' => [
							'live' => 'Live',
							'test' => 'Test',
						],
						'default' => 'live',
					],
					'live_key' => [
						'type'      => 'text',
						'show_when' => [ 'mode' => 'live' ],
					],
					'test_key' => [
						'type'      => 'text',
						'show_when' => [ 'mode' => 'test' ],
					],
				],
			]
		);

		$this->assertTrue( $page->set_value( 'live_key', 'pk_live' ) );
		$this->assertSame( 'pk_live', $page->get_value( 'live_key' ) );

		$page->set_value( 'test_key', 'pk_test' );

		$this->assertSame( [ 'live_key' => 'pk_live' ], get_option( 'sf_shown' ), 'One the default hides is dropped, as a form save drops it.' );

		$page->set_value( 'mode', 'test' );

		$this->assertSame( [ 'mode' => 'test' ], get_option( 'sf_shown' ), 'And so is one a saved choice hides.' );
	}

	/**
	 * A constant standing in for a setting decides what it shows, whatever
	 * the option still holds for it.
	 */
	public function test_a_value_shown_by_a_constant_is_written(): void {
		define( 'SF_SHOWN_MODE', 'live' );

		$GLOBALS['fk_options']['sf_constant'] = [ 'mode' => 'test' ];

		$page = new Page(
			'sf_constant',
			[
				'option_name' => 'sf_constant',
				'tabs'        => [ 'one' => 'One' ],
				'fields'      => [
					'mode'     => [
						'type'     => 'text',
						'constant' => 'SF_SHOWN_MODE',
					],
					'live_key' => [
						'type'      => 'text',
						'show_when' => [ 'mode' => 'live' ],
					],
				],
			]
		);

		$page->set_value( 'live_key', 'pk_live' );

		$this->assertSame(
			[
				'mode'     => 'test',
				'live_key' => 'pk_live',
			],
			get_option( 'sf_constant' )
		);
	}

	/**
	 * Read before the page is registered, an encrypted value is still the
	 * value.
	 *
	 * The helper falls back to the option when the page is not registered
	 * yet, and it used to hand back what the option held — the ciphertext —
	 * as though it were the key.
	 */
	public function test_an_encrypted_value_is_readable_before_the_page_is_registered(): void {
		$page = $this->page();

		$page->set_value( 'secret', 'sk_test_example' );
		$page->set_value( 'plain', 'hello' );

		Page::unregister( 'sf_set' );

		$this->assertSame( 'sk_test_example', Page::options( 'sf_set' )->get( 'secret' ) );
		$this->assertSame( 'hello', Page::options( 'sf_set' )->get( 'plain' ) );
		$this->assertSame( 'fallback', Page::options( 'sf_set' )->get( 'missing', 'fallback' ) );
	}

	public function test_an_unknown_field_writes_nothing(): void {
		$this->assertFalse( $this->page()->set_value( 'nothing', 'x' ) );
	}

	public function test_a_value_can_be_removed(): void {
		$page = $this->page();

		$page->set_value( 'plain', 'hello' );

		$this->assertTrue( $page->delete_value( 'plain' ) );
		$this->assertNull( $page->get_value( 'plain' ) );
		$this->assertFalse( $page->delete_value( 'nothing' ) );
	}
}
