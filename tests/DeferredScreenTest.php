<?php
/**
 * A page whose screen is built only where it is wanted.
 *
 * @package SugarCommerce\Settings
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Tests;

use SugarCommerce\Fields\Utils\Runtime;
use SugarCommerce\Settings\Options;
use SugarCommerce\Settings\Page;
use PHPUnit\Framework\TestCase;

final class DeferredScreenTest extends TestCase {

	/**
	 * How many times the screen was built.
	 *
	 * @var int
	 */
	private int $built = 0;

	protected function setUp(): void {
		sf_reset_globals();

		$this->built = 0;

		parent::setUp();
	}

	protected function tearDown(): void {
		foreach ( array_keys( Page::all() ) as $id ) {
			Page::unregister( (string) $id );
		}

		unset( $GLOBALS['wp'] );
		sf_reset_globals();

		parent::tearDown();
	}

	/**
	 * A page that defers its screen, and says what a read needs.
	 *
	 * @param callable|null $during Run while the screen is built.
	 *
	 * @return Page
	 */
	private function page( ?callable $during = null ): Page {
		return Page::register(
			'sf_lazy',
			[
				'option_name' => 'sf_lazy',
				'menu_slug'   => 'sf-lazy',
				'settings'    => [
					'colour'  => [ 'default' => 'blue' ],
					'greeting' => [ 'default' => fn(): string => 'Hello ' . ( ++$GLOBALS['sf_lazy_greeted'] ) ],
					'secret'  => [ 'encrypted' => true ],
					'token'   => [ 'constant' => 'SF_LAZY_TOKEN' ],
				],
				'screen'      => function () use ( $during ): array {
					++$this->built;

					if ( $during ) {
						$during();
					}

					return [
						'tabs'      => [ 'one' => 'One' ],
						'fields'    => [
							'colour'   => [
								'type' => 'text',
								'tab' => 'one',
								'default' => 'blue',
							],
							'greeting' => [
								'type' => 'text',
								'tab' => 'one',
								'default' => 'Hello 1',
							],
							'secret'   => [
								'type' => 'password',
								'tab' => 'one',
								'encrypted' => true,
							],
							'token'    => [
								'type' => 'text',
								'tab' => 'one',
								'constant' => 'SF_LAZY_TOKEN',
							],
							'size'     => [
								'type' => 'number',
								'tab' => 'one',
							],
						],
						'help_tabs' => [ 'a' => [ 'title' => 'A' ] ],
					];
				},
			]
		);
	}

	/**
	 * Registered and read -- a default, a stored value, a constant -- and
	 * the screen is never built.
	 */
	public function test_reading_does_not_build_the_screen(): void {
		$GLOBALS['sf_lazy_greeted'] = 0;

		if ( ! defined( 'SF_LAZY_TOKEN' ) ) {
			define( 'SF_LAZY_TOKEN', 'from-config' );
		}

		$page = $this->page();

		// Stored as it is, not through a save -- which would build it.
		$GLOBALS['fk_options']['sf_lazy'] = [ 'size' => 12 ];

		$this->assertFalse( $page->is_built() );
		$this->assertSame( 'blue', $page->get_value( 'colour' ) );
		$this->assertSame( 12, $page->get_value( 'size' ) );
		$this->assertSame( 'fallback', $page->get_value( 'missing', 'fallback' ) );
		$this->assertSame( 'from-config', $page->get_value( 'token' ) );
		$this->assertSame( 'blue', Page::options( 'sf_lazy' )->get( 'colour' ) );
		$this->assertSame( 'blue', ( new Options( 'sf_lazy', [ 'page' => 'sf_lazy' ] ) )->get( 'colour' ) );

		// A Closure default is worked out once, when first wanted.
		$this->assertSame( 'Hello 1', $page->get_value( 'greeting' ) );
		$this->assertSame( 'Hello 1', $page->get_value( 'greeting' ) );

		$this->assertSame( 0, $this->built );
		$this->assertFalse( $page->is_built() );
		$this->assertSame( 'sf_lazy', $page->get_option_name() );
		$this->assertSame( 'sf-lazy', $page->get_config( 'menu_slug' ) );
		$this->assertSame( 0, $this->built );
	}

	/**
	 * A write is sanitised against the screen's fields, so it builds it --
	 * once -- and an encrypted setting is read back as written.
	 */
	public function test_a_write_builds_it_once(): void {
		$page = $this->page();

		$this->assertTrue( $page->set_value( 'secret', 'sk_live_example' ) );
		$this->assertSame( 1, $this->built );
		$this->assertNotSame( 'sk_live_example', get_option( 'sf_lazy' )['secret'] ?? null );
		$this->assertSame( 'sk_live_example', $page->get_value( 'secret' ) );

		// What it reads afterwards comes from the fields, the same.
		$this->assertSame( 'blue', $page->get_value( 'colour' ) );
		$this->assertTrue( $page->is_built() );
		$this->assertSame( 1, $this->built );
	}

	/**
	 * An encrypted setting written before is read before the screen is
	 * built, decrypted by what the settings say of it.
	 */
	public function test_an_encrypted_setting_reads_before_the_screen(): void {
		$this->page()->set_value( 'secret', 'sk_live_example' );

		Page::unregister( 'sf_lazy' );

		$page = $this->page();

		$this->assertSame( 'sk_live_example', $page->get_value( 'secret' ) );
		$this->assertFalse( $page->is_built() );
	}

	/**
	 * Wherever the screen is wanted -- drawn, saved, its fields asked for,
	 * its Help panel, export -- it is built then, and only once.
	 */
	public function test_the_screen_is_built_where_it_is_wanted(): void {
		$page = $this->page();

		$page->sanitize( [ 'colour' => 'red' ] );
		$this->assertSame( 1, $this->built );

		$again = $this->page();

		$this->assertSame( [ 'colour', 'greeting', 'secret', 'token', 'size' ], array_keys( $again->get_fields() ) );
		$this->assertSame( 'One', $again->get_config( 'tabs' )['one'] );
		$again->export_payload();
		$this->assertSame( 2, $this->built );

		// The menu needs none of it; the screen opening builds it.
		$menu = $this->page();

		$menu->register_menu();
		$this->assertSame( 2, $this->built );
		$this->assertArrayHasKey( 'load-' . $menu->get_hook_suffix(), $GLOBALS['fk_actions'] );

		$GLOBALS['sf_screen'] = new \SF_Screen( $menu->get_hook_suffix() );

		$menu->register_help_tabs();

		$this->assertSame( 3, $this->built );
		$this->assertSame( 'A', $GLOBALS['sf_screen']->help_tabs[0]['title'] );
	}

	/**
	 * A setting read while the screen is being built is answered from the
	 * settings, rather than building it again.
	 */
	public function test_a_read_while_building_is_answered_from_the_settings(): void {
		$seen = null;
		$page = null;
		$page = $this->page(
			function () use ( &$seen, &$page ): void {
				$seen = $page->get_value( 'colour' );
			}
		);

		$this->assertSame( [ 'colour', 'greeting', 'secret', 'token', 'size' ], array_keys( $page->get_fields() ) );
		$this->assertSame( 'blue', $seen );
		$this->assertSame( 1, $this->built );
	}

	/**
	 * A request to the field kit's endpoints -- a search, an action
	 * button -- builds it, so its sources and handlers are there to be
	 * found; any other request does not.
	 */
	public function test_the_kit_endpoints_build_it(): void {
		$page = $this->page();

		$this->assertArrayHasKey( 'rest_api_init', $GLOBALS['fk_actions'] );

		$GLOBALS['wp'] = (object) [ 'query_vars' => [ 'rest_route' => '/wp/v2/posts' ] ];
		$page->serve_endpoints();
		$this->assertSame( 0, $this->built );

		$GLOBALS['wp'] = (object) [ 'query_vars' => [ 'rest_route' => '/' . Runtime::rest_namespace() . '/search' ] ];
		$page->serve_endpoints();
		$this->assertSame( 1, $this->built );
	}

	/**
	 * A page given its screen whole is built as it always was.
	 */
	public function test_a_page_given_its_screen_is_built_at_once(): void {
		$page = Page::register(
			'sf_whole',
			[
				'fields' => [
					'colour' => [
						'type' => 'text',
						'default' => 'green',
					],
				],
			]
		);

		$this->assertTrue( $page->is_built() );
		$this->assertSame( 'green', $page->get_value( 'colour' ) );
	}
}
