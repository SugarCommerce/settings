<?php
/**
 * A page whose settings say what they are.
 *
 * @package SugarCommerce\Settings
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Tests;

use SugarCommerce\Settings\Page;
use PHPUnit\Framework\TestCase;

/**
 * Read as their type whether or not the screen is built, refused under the
 * box on a save when they are not one, and kept as they were.
 */
final class TypedSettingsTest extends TestCase {

	protected function setUp(): void {
		sf_reset_globals();

		$_POST = [];
		$_GET  = [];

		parent::setUp();
	}

	protected function tearDown(): void {
		foreach ( array_keys( Page::all() ) as $id ) {
			Page::unregister( (string) $id );
		}

		$_POST = [];
		sf_reset_globals();

		parent::tearDown();
	}

	/**
	 * A page with typed settings and a deferred screen.
	 *
	 * @return Page
	 */
	private function page(): Page {
		return Page::register(
			'sf_typed',
			[
				'option_name' => 'sf_typed',
				'menu_slug'   => 'sf-typed',
				'settings'    => [
					'days'   => [
						'type'    => 'int',
						'default' => 14,
						'min'     => 0,
						'max'     => 365,
					],
					'on'     => [
						'type'    => 'bool',
						'default' => true,
					],
					'layout' => [
						'type'    => 'enum',
						'default' => 'grid',
					],
					'name'   => [ 'type' => 'string' ],
				],
				'screen'      => static fn(): array => [
					'tabs'   => [ 'one' => 'One' ],
					'fields' => [
						'days'   => [
							'type' => 'number',
							'tab'  => 'one',
						],
						'on'     => [
							'type' => 'toggle',
							'tab'  => 'one',
						],
						'layout' => [
							'type'    => 'select',
							'tab'     => 'one',
							'options' => [
								'grid' => 'Grid',
								'list' => 'List',
							],
						],
						'name'   => [
							'type' => 'text',
							'tab'  => 'one',
						],
					],
				],
			]
		);
	}

	/**
	 * Submit the tab, as options.php would.
	 *
	 * @param array<string, mixed> $input Submitted values.
	 *
	 * @return void
	 */
	private function submit( array $input ): void {
		$_POST['sf_typed_tab'] = 'one';

		update_option( 'sf_typed', $input );
	}

	/**
	 * Read as its type with no screen built: what a toggle stored, a number
	 * stored as text.
	 */
	public function test_a_read_is_typed_before_the_screen_is_built(): void {
		$page = $this->page();

		$GLOBALS['fk_options']['sf_typed'] = [
			'days' => '30',
			'on'   => '0',
		];

		$this->assertSame( 30, $page->get_value( 'days' ) );
		$this->assertFalse( $page->get_value( 'on' ) );
		$this->assertSame( 'grid', $page->get_value( 'layout' ) );
		$this->assertFalse( $page->is_built() );
	}

	public function test_a_default_is_typed(): void {
		$page = $this->page();

		$this->assertSame( 14, $page->get_value( 'days' ) );
		$this->assertTrue( $page->get_value( 'on' ) );

		// No default: the caller's fallback, as it was.
		$this->assertSame( 'Shop', $page->get_value( 'name', 'Shop' ) );
	}

	public function test_a_good_value_is_saved_as_its_type(): void {
		$page = $this->page();

		$this->submit(
			[
				'days'   => '30',
				'on'     => '1',
				'layout' => 'list',
			]
		);

		$this->assertSame( 30, $GLOBALS['fk_options']['sf_typed']['days'] );
		$this->assertSame( 30, $page->get_value( 'days' ) );
		$this->assertSame( 'list', $page->get_value( 'layout' ) );
		$this->assertTrue( $page->get_value( 'on' ) );
		$this->assertSame( [], $GLOBALS['sf_errors'] );
	}

	/**
	 * Not clamped to the most it may be, nor turned into the least: refused
	 * under its box, and what was stored stays.
	 */
	public function test_a_number_out_of_range_is_refused_and_the_old_value_kept(): void {
		$page = $this->page();

		$this->submit( [ 'days' => '30' ] );
		$this->submit( [ 'days' => '500' ] );

		$this->assertSame( 30, $page->get_value( 'days' ) );
		$this->assertSame( 'days', $GLOBALS['sf_errors'][0]['code'] ?? '' );
		$this->assertSame( 'Enter a number from 0 to 365.', $GLOBALS['sf_errors'][0]['message'] ?? '' );
	}

	public function test_what_is_not_a_number_is_refused(): void {
		$page = $this->page();

		$this->submit( [ 'days' => '30' ] );
		$this->submit( [ 'days' => 'thirty' ] );

		$this->assertSame( 30, $page->get_value( 'days' ) );
		$this->assertSame( 'Enter a whole number.', $GLOBALS['sf_errors'][0]['message'] ?? '' );
	}

	/**
	 * A select drops a choice it does not list, and the default came back
	 * unannounced.
	 */
	public function test_a_choice_not_offered_is_refused(): void {
		$page = $this->page();

		$this->submit( [ 'layout' => 'list' ] );
		$this->submit( [ 'layout' => 'table' ] );

		$this->assertSame( 'list', $page->get_value( 'layout' ) );
		$this->assertSame( 'Choose one of the options.', $GLOBALS['sf_errors'][0]['message'] ?? '' );
	}

	/**
	 * The box is drawn with its setting's limits.
	 */
	public function test_the_box_carries_the_limits(): void {
		$page = $this->page();

		$this->assertSame( 0, $page->get_field( 'days' )['min'] ?? null );
		$this->assertSame( 365, $page->get_field( 'days' )['max'] ?? null );
	}

	/**
	 * A write from code is put to the same check, and a refused one stores
	 * nothing.
	 */
	public function test_a_write_from_code_is_refused_too(): void {
		$page = $this->page();

		$this->assertTrue( $page->set_value( 'days', 60 ) );
		$this->assertFalse( $page->set_value( 'days', 900 ) );
		$this->assertFalse( $page->set_value( 'layout', 'table' ) );

		$this->assertSame( 60, $page->get_value( 'days' ) );
		$this->assertSame( 'grid', $page->get_value( 'layout' ) );
	}

	/**
	 * A whole-value write hands back what it read; written again it is the
	 * same.
	 */
	public function test_a_typed_value_survives_a_whole_value_write(): void {
		$page = $this->page();

		$this->submit( [ 'days' => '45' ] );

		$_POST = [];
		update_option( 'sf_typed', $GLOBALS['fk_options']['sf_typed'] );

		$this->assertSame( 45, $page->get_value( 'days' ) );
	}

	/**
	 * A setting read while the screen's fields are taken in -- a default
	 * worked out from another -- is answered from the settings, and does
	 * not leave a field set made of half the fields, untyped, for every
	 * write after it.
	 */
	public function test_a_read_while_the_screen_is_taken_in_leaves_the_boxes_typed(): void {
		$page = Page::register(
			'sf_typed',
			[
				'option_name' => 'sf_typed',
				'menu_slug'   => 'sf-typed',
				'settings'    => [
					'base' => [
						'type'    => 'int',
						'default' => 5,
					],
					'days' => [
						'type'    => 'int',
						'default' => static fn(): int => Page::get( 'sf_typed' )->get_value( 'base' ) + 1,
						'max'     => 365,
					],
				],
				'screen'      => static fn(): array => [
					'tabs'   => [ 'one' => 'One' ],
					'fields' => [
						'base' => [
							'type' => 'number',
							'tab'  => 'one',
						],
						'days' => [
							'type' => 'number',
							'tab'  => 'one',
						],
					],
				],
			]
		);

		$this->assertSame( 365, $page->get_field( 'days' )['max'] );
		$this->assertSame( 6, $page->get_value( 'days' ) );
		$this->assertFalse( $page->set_value( 'days', 900 ) );
		$this->assertTrue( $page->set_value( 'days', 30 ) );
		$this->assertSame( 30, $page->get_value( 'days' ) );
	}
}
