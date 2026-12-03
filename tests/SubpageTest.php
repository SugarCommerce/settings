<?php
/**
 * A tab's subpages.
 *
 * @package SugarCommerce\Settings
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Tests;

use SugarCommerce\Settings\Page;
use PHPUnit\Framework\TestCase;
use SF_Redirect;

/**
 * A tab can have pages under it -- Payments, then a page for each gateway.
 * What is tested is what that changes: which cards each page draws, what a
 * save from each governs, how each is linked to and back from, and that a
 * reset pressed on one resets that one.
 */
final class SubpageTest extends TestCase {

	protected function setUp(): void {
		sf_reset_globals();

		$_POST = [];
		$_GET  = [];

		foreach ( array_keys( Page::all() ) as $id ) {
			Page::unregister( (string) $id );
		}
	}

	/**
	 * A page whose Payments tab has a page for Stripe.
	 *
	 * @return Page
	 */
	private function page(): Page {
		return new Page(
			'sf_sub',
			[
				'option_name'   => 'sf_sub',
				'menu_slug'     => 'sf-sub',
				'parent_slug'   => 'my-plugin',
				'appearance'    => 'modern',
				'layout'        => 'sidebar',
				'reset_button'  => true,
				'tabs'          => [
					'general'  => 'General',
					'payments' => [
						'label'    => 'Payments',
						'subpages' => [
							'stripe' => [
								'title'       => 'Stripe',
								'description' => 'Cards on Stripe’s page.',
								'status'      => static fn(): array => [
									'label' => 'Ready',
									'tone'  => 'success',
								],
								'notices'     => static fn(): array => [
									[
										'message' => '3 items were not sent.',
										'type'    => 'warning',
									],
								],
							],
							'paypal' => 'PayPal',
						],
					],
				],
				'sections'      => [
					'mode'   => [ 'title' => 'Test mode' ],
					'keys'   => [
						'title'   => 'Keys',
						'subpage' => 'stripe',
					],
					'ppkeys' => [
						'title'   => 'PayPal keys',
						'subpage' => 'paypal',
					],
					'typo'   => [
						'title'   => 'Typo',
						'subpage' => 'nowhere',
					],

					// A card that only explains, on Stripe's page.
					'about'  => [
						'title'       => 'About Stripe',
						'description' => 'Only on Stripe’s page.',
						'tab'         => 'payments',
						'subpage'     => 'stripe',
					],
				],
				'fields'        => [
					'name'      => [
						'type' => 'text',
						'tab'  => 'general',
					],
					'test_mode' => [
						'type'    => 'toggle',
						'label'   => 'Test mode',
						'tab'     => 'payments',
						'section' => 'mode',
						'default' => 1,
					],
					'key'       => [
						'type'    => 'text',
						'label'   => 'Stripe key',
						'tab'     => 'payments',
						'section' => 'keys',
					],
					'charge'    => [
						'type'    => 'toggle',
						'label'   => 'Charge tax',
						'tab'     => 'payments',
						'section' => 'keys',
					],
					'pp_id'     => [
						'type'    => 'text',
						'label'   => 'PayPal id',
						'tab'     => 'payments',
						'section' => 'ppkeys',
					],
					'stray'     => [
						'type'    => 'text',
						'label'   => 'Stray',
						'tab'     => 'payments',
						'section' => 'typo',
					],
				],
			]
		);
	}

	/**
	 * Render a view and return what it printed.
	 *
	 * @param Page                  $page The page.
	 * @param array<string, string> $get  The query.
	 *
	 * @return string
	 */
	private function render( Page $page, array $get ): string {
		$_GET = $get;

		ob_start();

		try {
			$page->render_page();
		} finally {
			$html = (string) ob_get_clean();
			$_GET = [];
		}

		return $html;
	}

	/**
	 * Save a view, the way options.php would.
	 *
	 * @param Page                 $page    The page.
	 * @param string               $tab     The tab.
	 * @param string|null          $subpage The subpage, or null for a form that names none.
	 * @param array<string, mixed> $input   What the form sent.
	 *
	 * @return void
	 */
	private function submit( Page $page, string $tab, ?string $subpage, array $input ): void {
		$_POST = [ 'sf_sub_tab' => $tab ];

		if ( null !== $subpage ) {
			$_POST['sf_sub_subpage'] = $subpage;
		}

		update_option( $page->get_option_name(), $input );

		$_POST = [];
	}

	public function test_the_tab_draws_only_its_own_cards(): void {
		$html = $this->render( $this->page(), [ 'tab' => 'payments' ] );

		$this->assertStringContainsString( 'Test mode', $html );
		$this->assertStringNotContainsString( 'Stripe key', $html );
		$this->assertStringNotContainsString( 'PayPal id', $html );
		$this->assertStringNotContainsString( 'field-kit__settings-subpage', $html );
		$this->assertStringNotContainsString( 'Only on Stripe’s page.', $html );

		// A section naming a subpage the tab does not have stays on the tab,
		// where it can be seen, rather than vanishing.
		$this->assertStringContainsString( 'Stray', $html );
		$this->assertStringContainsString( 'name="sf_sub_subpage" value=""', $html );
	}

	public function test_a_subpage_draws_its_header_and_its_cards_only(): void {
		$html = $this->render(
			$this->page(),
			[
				'tab'     => 'payments',
				'section' => 'stripe',
			]
		);

		$this->assertStringContainsString( 'Stripe key', $html );
		$this->assertStringContainsString( 'Charge tax', $html );
		$this->assertStringContainsString( 'Only on Stripe’s page.', $html );
		$this->assertStringNotContainsString( 'Test mode', $html );
		$this->assertStringNotContainsString( 'PayPal id', $html );
		$this->assertStringNotContainsString( 'Stray', $html );

		// "Settings › Payments › Stripe": the tab is the way back.
		$this->assertMatchesRegularExpression( '#field-kit__settings-title">[^<]*<span class="field-kit__settings-title-sep" aria-hidden="true">&rsaquo;</span> <a class="field-kit__settings-title-section" href="[^"]*page=sf-sub&amp;tab=payments">Payments</a> <span class="field-kit__settings-title-sep" aria-hidden="true">&rsaquo;</span> <span class="field-kit__settings-title-page">Stripe</span></h1>#', $html );
		$this->assertStringNotContainsString( 'field-kit__settings-back', $html );
		$this->assertMatchesRegularExpression( '#<h2 class="field-kit__settings-subpage-title">Stripe<span class="field-kit__settings-card-status field-kit__settings-card-status--success">Ready</span></h2>#', $html );
		$this->assertStringContainsString( 'Cards on Stripe’s page.', $html );
		$this->assertMatchesRegularExpression( '#<div class="notice notice-warning inline field-kit__settings-subpage-notice"><p>3 items were not sent\.</p></div>#', $html );
		$this->assertStringContainsString( 'name="sf_sub_subpage" value="stripe"', $html );

		// The tab stays the current one in the sidebar.
		$this->assertMatchesRegularExpression( '#field-kit__settings-sidebar-link--current" data-tab="payments"#', $html );
	}

	public function test_a_subpage_with_a_logo_draws_it_as_its_title(): void {
		$html = \SugarCommerce\Settings\Subpage::header(
			[
				'title' => 'Stripe',
				'logo'  => 'https://example.test/stripe.svg',
			]
		);

		$this->assertStringContainsString( '<h2 class="field-kit__settings-subpage-title"><img class="field-kit__settings-subpage-logo" src="https://example.test/stripe.svg" alt="Stripe"></h2>', $html );
	}

	public function test_an_unknown_subpage_is_the_tab(): void {
		$html = $this->render(
			$this->page(),
			[
				'tab'     => 'payments',
				'section' => 'nowhere',
			]
		);

		$this->assertStringContainsString( 'Test mode', $html );
		$this->assertStringNotContainsString( 'Stripe key', $html );
	}

	public function test_a_subpage_save_governs_its_own_fields_only(): void {
		$page = $this->page();

		update_option(
			'sf_sub',
			[
				'test_mode' => 1,
				'key'       => 'old',
				'charge'    => 1,
				'pp_id'     => 'pp',
			]
		);

		// Stripe's page: the toggle unticked is off; the tab's own test mode
		// toggle and PayPal's id, absent from this form, are left alone.
		$this->submit( $page, 'payments', 'stripe', [ 'key' => 'new' ] );

		$this->assertSame( 'new', $page->get_value( 'key' ) );
		$this->assertSame( 0, $page->get_value( 'charge' ) );
		$this->assertSame( 1, $page->get_value( 'test_mode' ) );
		$this->assertSame( 'pp', $page->get_value( 'pp_id' ) );

		// The tab itself: its toggle unticked is off, Stripe's fields stand.
		$this->submit( $page, 'payments', '', [] );

		$this->assertSame( 0, $page->get_value( 'test_mode' ) );
		$this->assertSame( 'new', $page->get_value( 'key' ) );
		$this->assertSame( 'pp', $page->get_value( 'pp_id' ) );
	}

	public function test_a_form_naming_no_subpage_is_the_whole_tab(): void {
		$page = $this->page();

		update_option(
			'sf_sub',
			[
				'test_mode' => 1,
				'key'       => 'old',
			]
		);

		$this->submit( $page, 'payments', null, [ 'key' => 'new' ] );

		$this->assertSame( 'new', $page->get_value( 'key' ) );
		$this->assertSame( 0, $page->get_value( 'test_mode' ) );
	}

	public function test_an_unknown_subpage_saves_as_the_tab(): void {
		$page = $this->page();

		update_option( 'sf_sub', [ 'key' => 'old' ] );

		$this->submit( $page, 'payments', 'nowhere', [ 'key' => 'new' ] );

		$this->assertSame( 'old', $page->get_value( 'key' ) );
	}

	public function test_the_url_of_a_subpage(): void {
		$page = $this->page();

		$this->assertSame( 'https://example.test/wp-admin/admin.php?page=sf-sub&tab=payments&section=stripe', $page->url( 'payments', 'stripe' ) );
		$this->assertSame( 'https://example.test/wp-admin/admin.php?page=sf-sub&tab=payments', $page->url( 'payments' ) );
		$this->assertSame( 'https://example.test/wp-admin/admin.php?page=sf-sub', $page->url() );
		$this->assertSame( [ 'stripe', 'paypal' ], array_keys( $page->get_subpages( 'payments' ) ) );
		$this->assertSame( 'PayPal', $page->get_subpages( 'payments' )['paypal']['title'] );
	}

	public function test_a_reset_on_a_subpage_resets_that_subpage(): void {
		$page = $this->page();

		update_option(
			'sf_sub',
			[
				'test_mode' => 0,
				'key'       => 'old',
				'pp_id'     => 'pp',
			]
		);

		$_POST = [
			'_wpnonce' => 'nonce',
			'tab'      => 'payments',
			'subpage'  => 'stripe',
		];

		try {
			$page->handle_reset();
		} catch ( SF_Redirect $redirect ) {
			$this->assertStringContainsString( 'tab=payments&section=stripe', $redirect->getMessage() );
		}

		$values = $page->get_values();

		$this->assertArrayNotHasKey( 'key', $values );
		$this->assertSame( 0, $values['test_mode'] );
		$this->assertSame( 'pp', $values['pp_id'] );
	}
}
