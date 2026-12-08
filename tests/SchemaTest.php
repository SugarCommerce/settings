<?php
/**
 * What kind of value a setting holds.
 *
 * @package SugarCommerce\Settings
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Tests;

use SugarCommerce\Settings\Schema;
use PHPUnit\Framework\TestCase;

/**
 * Read as its type, refused when it is not one, and described the same way
 * to whatever asks for its JSON Schema.
 */
final class SchemaTest extends TestCase {

	public function test_a_setting_that_says_no_type_is_left_as_it_is(): void {
		$this->assertSame( '', Schema::type( [ 'default' => 1 ] ) );
		$this->assertSame( '', Schema::type( [ 'type' => 'number' ] ) );
		$this->assertSame( '14', Schema::cast( [ 'default' => 1 ], '14' ) );
		$this->assertSame( '', Schema::problem( [], 'anything' ) );
	}

	/**
	 * What a toggle stored -- "1", "0", 1, 0 -- reads as true or false.
	 */
	public function test_a_bool_reads_as_true_or_false(): void {
		$bool = [ 'type' => 'bool', 'default' => false ];

		$this->assertTrue( Schema::cast( $bool, '1' ) );
		$this->assertTrue( Schema::cast( $bool, 1 ) );
		$this->assertFalse( Schema::cast( $bool, '0' ) );
		$this->assertFalse( Schema::cast( $bool, 0 ) );
		$this->assertTrue( Schema::cast( [ 'type' => 'bool', 'default' => true ], null ) );
	}

	public function test_a_whole_number_reads_as_an_int_within_its_limits(): void {
		$int = [ 'type' => 'int', 'default' => 14, 'min' => 0, 'max' => 365 ];

		$this->assertSame( 30, Schema::cast( $int, '30' ) );
		$this->assertSame( 365, Schema::cast( $int, 9000 ) );
		$this->assertSame( 0, Schema::cast( $int, '-4' ) );
	}

	/**
	 * "eighty" is not 0 and "8.5" is not 8: a value that is not a whole
	 * number has not answered.
	 */
	public function test_what_is_not_a_number_reads_as_the_default(): void {
		$int = [ 'type' => 'int', 'default' => 14 ];

		$this->assertSame( 14, Schema::cast( $int, 'eighty' ) );
		$this->assertSame( 14, Schema::cast( $int, '8.5' ) );
		$this->assertSame( 14, Schema::cast( $int, [ 3 ] ) );
	}

	/**
	 * With no default the caller's fallback stands in, as it always did.
	 */
	public function test_with_no_default_the_fallback_stands_in(): void {
		$this->assertSame( 'fallback', Schema::cast( [ 'type' => 'int' ], null, 'fallback' ) );
		$this->assertSame( 0, Schema::cast( [ 'type' => 'int' ], 'eighty', 0 ) );
	}

	public function test_a_percent_is_a_float_from_nought_to_a_hundred(): void {
		$percent = [ 'type' => 'percent', 'default' => 10 ];

		$this->assertSame( 12.5, Schema::cast( $percent, '12.5' ) );
		$this->assertSame( 100.0, Schema::cast( $percent, 140 ) );
		$this->assertSame( 'Enter a number from 0 to 100.', Schema::problem( $percent, 140 ) );
		$this->assertSame( '', Schema::problem( $percent, 12.5 ) );
	}

	public function test_a_duration_is_never_below_nought(): void {
		$days = [ 'type' => 'duration', 'unit' => 'days', 'default' => 7 ];

		$this->assertSame( 0, Schema::cast( $days, -3 ) );
		$this->assertSame( 'Enter 0 or more.', Schema::problem( $days, -3 ) );
		$this->assertSame( 'days', Schema::unit( $days ) );
	}

	public function test_money_is_minor_units(): void {
		$money = [ 'type' => 'money', 'default' => 0, 'min' => 0, 'currency' => static fn(): string => 'gbp' ];

		$this->assertSame( 4900, Schema::cast( $money, '4900' ) );
		$this->assertSame( 0, Schema::cast( $money, '49.00' ) );
		$this->assertSame( 'GBP', Schema::currency( $money ) );
		$this->assertSame( 'Enter an amount.', Schema::problem( $money, '49.999' ) );
		$this->assertSame( '', Schema::problem( $money, 4900 ) );
		$this->assertNotSame( '', Schema::problem( $money, -1 ) );
	}

	/**
	 * A number is read from what was typed: not clamped, and not turned
	 * into the least it may be.
	 */
	public function test_a_number_is_read_from_what_was_typed(): void {
		$int = [ 'type' => 'int', 'min' => 0, 'max' => 365 ];

		$this->assertSame( 500, Schema::coerce( $int, ' 500 ' ) );
		$this->assertSame( 'abc', Schema::coerce( $int, 'abc' ) );
		$this->assertSame( '8.5', Schema::coerce( $int, '8.5' ) );
		$this->assertSame( '', Schema::coerce( $int, null ) );
		$this->assertSame( 0.25, Schema::coerce( [ 'type' => 'float' ], '0.25' ) );
		$this->assertSame( 'kept', Schema::coerce( [ 'type' => 'string' ], 'kept' ) );

		$this->assertSame( 'Enter a whole number.', Schema::problem( $int, 'abc' ) );
		$this->assertSame( 'Enter a whole number.', Schema::problem( $int, '8.5' ) );
		$this->assertSame( 'Enter a number from 0 to 365.', Schema::problem( $int, 500 ) );
		$this->assertSame( 'Enter 5 or less.', Schema::problem( [ 'type' => 'int', 'max' => 5 ], 6 ) );
		$this->assertSame( '', Schema::problem( $int, 365 ) );
	}

	/**
	 * Empty is the box's `required` to refuse, not the type's.
	 */
	public function test_empty_passes(): void {
		$this->assertSame( '', Schema::problem( [ 'type' => 'int', 'min' => 1 ], '' ) );
		$this->assertSame( '', Schema::problem( [ 'type' => 'email' ], null ) );
	}

	public function test_text_email_and_web_addresses(): void {
		$this->assertSame( 'Use no more than 3 characters.', Schema::problem( [ 'type' => 'string', 'max' => 3 ], 'four' ) );
		$this->assertSame( 'Use at least 2 characters.', Schema::problem( [ 'type' => 'string', 'min' => 2 ], 'a' ) );
		$this->assertSame( '', Schema::problem( [ 'type' => 'email' ], 'shop@example.com' ) );
		$this->assertNotSame( '', Schema::problem( [ 'type' => 'email' ], 'not an address' ) );
		$this->assertSame( '', Schema::problem( [ 'type' => 'url' ], 'https://example.com/path' ) );
		$this->assertNotSame( '', Schema::problem( [ 'type' => 'url' ], 'javascript:alert(1)' ) );
		$this->assertNotSame( '', Schema::problem( [ 'type' => 'url' ], 'example.com' ) );
		$this->assertSame( 'text', Schema::cast( [ 'type' => 'string', 'default' => '' ], 'text' ) );
		$this->assertSame( '', Schema::cast( [ 'type' => 'string', 'default' => '' ], [ 'no' ] ) );
	}

	public function test_an_enum_is_one_of_its_options(): void {
		$enum = [ 'type' => 'enum', 'default' => 'grid', 'options' => [ 'grid', 'list' ] ];

		$this->assertSame( 'list', Schema::cast( $enum, 'list' ) );
		$this->assertSame( 'grid', Schema::cast( $enum, 'table' ) );
		$this->assertSame( 'Choose one of the options.', Schema::problem( $enum, 'table' ) );
		$this->assertSame( '', Schema::problem( $enum, 'list' ) );

		// Grouped under headings, and drawn as cards with more than a
		// label: each is one option.
		$this->assertSame( '', Schema::problem( [ 'type' => 'enum' ], 'eu', [ 'Europe' => [ 'eu' => 'EU' ], 'Asia' => [ 'jp' => 'JP' ] ] ) );
		$this->assertSame( 'Choose one of the options.', Schema::problem( [ 'type' => 'enum' ], 'Europe', [ 'Europe' => [ 'eu' => 'EU' ] ] ) );
		$this->assertSame( '', Schema::problem( [ 'type' => 'enum' ], 'card', [ 'card' => [ 'label' => 'Card', 'description' => 'Pay by card' ] ] ) );

		// The box's own options, where the setting lists none.
		$this->assertSame( 'Choose one of the options.', Schema::problem( [ 'type' => 'enum' ], 'c', [ 'a' => 'A', 'b' => 'B' ] ) );
		$this->assertSame( '', Schema::problem( [ 'type' => 'enum' ], 'b', [ 'a' => 'A', 'b' => 'B' ] ) );
	}

	public function test_a_list_is_several_of_its_options(): void {
		$list = [ 'type' => 'list', 'default' => [ 'a' ], 'options' => [ 'a' => 'A', 'b' => 'B' ], 'max' => 1 ];

		$this->assertSame( [ 'b' ], Schema::cast( $list, [ 'b', 'z' ] ) );
		$this->assertSame( [ 'a' ], Schema::cast( $list, 'a' ) );
		$this->assertSame( 'Choose from the options.', Schema::problem( $list, [ 'z' ] ) );
		$this->assertSame( 'Choose no more than 1.', Schema::problem( $list, [ 'a', 'b' ] ) );
		$this->assertSame( '', Schema::problem( $list, [ 'a' ] ) );
	}

	public function test_its_json_schema(): void {
		$this->assertSame( [ 'type' => 'boolean' ], Schema::json( [ 'type' => 'bool' ] ) );
		$this->assertSame(
			[
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 365,
			],
			Schema::json( [ 'type' => 'int', 'min' => 0, 'max' => 365 ] )
		);
		$this->assertSame( [ 'type' => 'string', 'enum' => [ 'a', 'b' ] ], Schema::json( [ 'type' => 'enum' ], [ 'a' => 'A', 'b' => 'B' ] ) );
		$this->assertSame( 'integer', Schema::json( [ 'type' => 'money', 'currency' => 'GBP' ] )['type'] );
		$this->assertStringContainsString( 'GBP', Schema::json( [ 'type' => 'money', 'currency' => 'GBP' ] )['description'] );
		$this->assertSame( [], Schema::json( [] ) );
	}

	/**
	 * The box is told its setting's limits, so the browser holds to them,
	 * and the check its save makes.
	 */
	public function test_the_box_is_told_what_its_setting_says(): void {
		$field = Schema::field( [ 'type' => 'number' ], [ 'type' => 'int', 'min' => 0, 'max' => 365 ] );

		$this->assertSame( 0, $field['min'] );
		$this->assertSame( 365, $field['max'] );
		$this->assertSame( 500, $field['sanitize_callback']( '500' ) );
		$this->assertSame( 'Enter a number from 0 to 365.', $field['validate']( 500 ) );
		$this->assertTrue( $field['validate']( 30 ) );

		$money = Schema::field( [ 'type' => 'money' ], [ 'type' => 'money', 'currency' => 'eur', 'min' => 0 ] );

		$this->assertTrue( $money['minor'] );
		$this->assertSame( 'eur', $money['currency'] );

		// A currency worked out is handed on to be asked when the box is
		// drawn or saved, not while the screen is taken in.
		$asked = static fn(): string => 'GBP';

		$this->assertSame( $asked, Schema::field( [ 'type' => 'money' ], [ 'type' => 'money', 'currency' => $asked ] )['currency'] );
		$this->assertArrayNotHasKey( 'sanitize_callback', $money );

		// A box that reads no limits is given none.
		$this->assertArrayNotHasKey( 'min', Schema::field( [ 'type' => 'select' ], [ 'type' => 'int', 'min' => 0 ] ) );
		$this->assertSame( [ 'type' => 'text' ], Schema::field( [ 'type' => 'text' ], [] ) );
	}

	/**
	 * The box's own rule still runs, after the setting's.
	 */
	public function test_the_box_keeps_its_own_rule(): void {
		$field = Schema::field(
			[
				'type'     => 'text',
				'validate' => static fn( $value ) => 'ok' === $value ? true : 'Say ok.',
			],
			[ 'type' => 'string', 'max' => 5 ]
		);

		$this->assertSame( 'Use no more than 5 characters.', $field['validate']( 'too long' ) );
		$this->assertSame( 'Say ok.', $field['validate']( 'no' ) );
		$this->assertTrue( $field['validate']( 'ok' ) );
	}
}
