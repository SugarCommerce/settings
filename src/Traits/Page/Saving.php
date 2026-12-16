<?php
/**
 * Settings Page: Saving
 *
 * @package     SugarCommerce\Settings
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Traits\Page;

use SugarCommerce\Fields\Conditions;
use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\Context\ConstantContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Support\Badge;

/**
 * Registering the option and sanitizing a save: only the tab sent, refused values kept as typed.
 *
 * Part of Page: only the class uses it.
 *
 * @since 1.0.0
 */
trait Saving {

	/**
	 * Register the option with WordPress's Settings API.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function register_settings(): void {
		register_setting(
			(string) $this->config['option_group'],
			(string) $this->config['option_name'],
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
				'default'           => [],
			]
		);

		// options.php runs its own capability check before it saves, and it
		// does not know what the menu was registered with: it asks this
		// filter and falls back to manage_options. Without it a page
		// registered for a lower capability drew for its users and then
		// refused every save with "Sorry, you are not allowed to manage
		// options."
		add_filter( 'option_page_capability_' . (string) $this->config['option_group'], [ $this, 'option_page_capability' ] );
	}

	/**
	 * The capability options.php checks before it saves this page's option.
	 *
	 * The same one that gates the menu, the render and the admin-post
	 * handlers, so the user who can see the page can save it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function option_page_capability(): string {
		return (string) $this->config['capability'];
	}

	/**
	 * Produce the array to store from a submitted or supplied one.
	 *
	 * `update_option()` runs `sanitize_option()` before it compares values, so
	 * this is the single gate every write passes through — the form's, an
	 * import's, a reset's, and any that consuming code makes itself. Two
	 * consequences shape it.
	 *
	 * It must not write anything. A `update_option()` call from in here would
	 * re-enter this method from inside itself, so the values are collected in
	 * an array rather than staged in the option's own context.
	 *
	 * And it must be safe to run twice on its own output, because a caller is
	 * free to hand back what it just read. That is why an already-encrypted
	 * value passes through the encrypting context untouched.
	 *
	 * @param mixed $input Values to sanitize.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : [];

		// Every write is sanitised against the fields, wherever it is made.
		$this->build();

		// A submission carries one tab, so the fields it does not carry must
		// be left alone rather than read as cleared. Anything else — an
		// import, a reset, a direct update_option() — is a write of the whole
		// value and is sanitized against every field.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the nonce before the option is sanitized.
		$tab = isset( $_POST[ $this->tab_input() ] ) ? sanitize_key( wp_unslash( $_POST[ $this->tab_input() ] ) ) : '';
		$tab = isset( $this->tabs[ $tab ] ) ? $tab : '';

		// And within it one subpage ('' for the tab itself), whose fields
		// alone it carries. A submission that names none is the whole
		// tab's, as a form drawn before there were subpages was.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
		$subpage = isset( $_POST[ $this->subpage_input() ] ) ? sanitize_key( wp_unslash( $_POST[ $this->subpage_input() ] ) ) : null;
		$subpage = null === $subpage || isset( $this->subpages[ $tab ][ $subpage ] ) ? $subpage : '';

		$collector = new ArrayContext( $this->seed( $tab, $input ) );

		$set = new FieldSet(
			$this->fields_governed_by( $tab, $input, $subpage ),
			$this->decorate( $collector ),
			(string) $this->config['option_name']
		);

		// Re-slashed because the Settings API unslashes before it gets here
		// and the field set unslashes at its own boundary. Without this the
		// values are unslashed twice and every backslash a user typed is
		// eaten by the save that stores it.
		$set->save( wp_slash( $input ) );

		$values = '' === $tab ? $this->with_locked( $set, $collector->values() ) : $collector->values();

		return $this->ordered_like_stored( $this->with_refused( $set, $values ) );
	}

	/**
	 * The values a pass produced, with what a locked field holds put back.
	 *
	 * The field set writes nothing for a field nobody can change -- disabled,
	 * read-only, under a badge, or with a constant standing in for it -- and
	 * a whole-value write starts from none of the page's values, so such a
	 * field's went missing: a helper that updated one setting, an import or a
	 * reset of another tab threw away the settings of a lapsed licence, and
	 * the stored key behind a constant in wp-config.php.
	 *
	 * @param FieldSet             $set    The set that has just saved.
	 * @param array<string, mixed> $values The values it produced.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function with_locked( FieldSet $set, array $values ): array {
		$stored = $this->options->values();

		foreach ( $set->fields() as $field ) {
			$locked = (bool) $field->get( 'disabled' )
				|| (bool) $field->get( 'readonly' )
				|| Badge::locks( $field )
				|| $this->is_overridden( $field );

			if ( $locked && array_key_exists( $field->key(), $stored ) ) {
				$values[ $field->key() ] = $stored[ $field->key() ];
			}
		}

		return $values;
	}

	/**
	 * Report each field the set refused, and keep what it held.
	 *
	 * The messages go to the Settings API under this page's option name,
	 * which is where options.php looks once every option is updated: it adds
	 * "Settings saved." only when nothing has been registered, carries
	 * whatever has into the transient the next load reads, and
	 * settings_errors() prints them at the top of the page. A refused email
	 * address is therefore reported as such rather than announced as saved.
	 * Guarded, because the Settings API is admin-only and this gate also
	 * runs for a write from cron or a webhook, where there is no page to
	 * report to.
	 *
	 * The stored value is put back by hand for the write that would
	 * otherwise lose it. A form save seeds the collector with everything
	 * stored and the set leaves a failing field alone, so it survives on its
	 * own; a whole-value write seeds no field at all, and without this the
	 * value would be dropped — which is the one thing the kit promises a
	 * refused value is not.
	 *
	 * @param FieldSet             $set    The set that just saved.
	 * @param array<string, mixed> $values What it collected.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function with_refused( FieldSet $set, array $values ): array {
		$stored = $this->options->values();

		foreach ( $set->errors() as $key => $message ) {
			if ( array_key_exists( $key, $stored ) ) {
				$values[ $key ] = $stored[ $key ];
			}

			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( (string) $this->config['option_name'], (string) $key, $message, 'error' );
			}
		}

		return $values;
	}

	/**
	 * Put a sanitized array back into the order the option is stored in.
	 *
	 * Cosmetic in the database and not cosmetic above it. `update_option()`
	 * compares the new value with the old before deciding to write, and an
	 * array comparison is order-sensitive, so a pass that reordered the keys
	 * reported a change on every save that changed nothing — a write, a cache
	 * invalidation and an `updated_option` firing each time anything touched
	 * the option.
	 *
	 * @param array<string, mixed> $values Sanitized values.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function ordered_like_stored( array $values ): array {
		$ordered = [];

		foreach ( array_keys( $this->options->values() ) as $key ) {
			if ( array_key_exists( $key, $values ) ) {
				$ordered[ $key ] = $values[ $key ];
			}
		}

		// Anything the store did not already hold keeps the order it was
		// collected in, which is the order the fields are configured in.
		return $ordered + $values;
	}

	/**
	 * Which fields a sanitize pass governs.
	 *
	 * A form submission governs every field on the tab it came from, present
	 * or not: an unticked checkbox and an emptied select are both absent from
	 * a submission, and reading absence as "leave it alone" is how unticking
	 * a box never saves.
	 *
	 * A write that is not a submission governs only the keys it carries. The
	 * same reasoning inverted: nothing about `update_option( $option, [ 'a'
	 * => 1 ] )` says the caller has an opinion on the other forty fields, and
	 * treating absence as "off" there wrote a 0 for every checkbox and number
	 * field on the page on any write from a cron job or a helper.
	 *
	 * A subpage's submission governs that subpage's fields, and the tab's
	 * own submission the tab's: each is a form of its own, and a field on
	 * the other is not on the screen it came from.
	 *
	 * @param string               $tab     The tab being saved, or empty for a
	 *                                      whole-value write.
	 * @param array<string, mixed> $input   The values being sanitized.
	 * @param string|null          $subpage The subpage being saved ('' for the
	 *                                      tab itself), or null for all of it.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	private function fields_governed_by( string $tab, array $input, ?string $subpage = null ): array {
		if ( '' !== $tab ) {
			return $this->fields_for_tab( $tab, $subpage );
		}

		return $this->without_met_conditions( array_intersect_key( $this->fields, $input ), $input );
	}

	/**
	 * The fields of a whole-value write, with the condition taken off each
	 * one that what a setting stands at shows.
	 *
	 * A condition is read from the values being written, which hold nothing
	 * for a setting nobody has saved -- it is at its default -- and an old
	 * value, if any, for one a constant stands in for. Read so, a field the
	 * screen draws counted as hidden, and writing it dropped it.
	 *
	 * Only ever takes a condition off: a field the values themselves show is
	 * written as it always was.
	 *
	 * @param array<string, array<string, mixed>> $fields The fields governed.
	 * @param array<string, mixed>                $input  The values being sanitized.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	private function without_met_conditions( array $fields, array $input ): array {
		foreach ( $fields as $key => $field ) {
			$conditions = Conditions::from( is_array( $field ) ? $field['show_when'] ?? $field['depends'] ?? [] : [] );

			if ( $conditions->is_empty() || $conditions->are_met( $input ) ) {
				continue;
			}

			if ( $conditions->are_met( $this->standing_values( $conditions->fields(), $input ) + $input ) ) {
				unset( $fields[ $key ]['show_when'], $fields[ $key ]['depends'] );
			}
		}

		return $fields;
	}

	/**
	 * What each of some settings stands at, where the values being written
	 * do not say: its default, or the constant standing in for it.
	 *
	 * @param string[]             $keys  The settings.
	 * @param array<string, mixed> $input The values being sanitized.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function standing_values( array $keys, array $input ): array {
		$standing = [];

		foreach ( $keys as $key ) {
			$field = $this->set()->field( $key );

			if ( null !== $field && ( ! array_key_exists( $key, $input ) || $this->is_overridden( $field ) ) ) {
				$standing[ $key ] = $this->get_value( $key );
			}
		}

		return $standing;
	}

	/**
	 * Whether a constant stands in for a field.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private function is_overridden( Field $field ): bool {
		return $this->context instanceof ConstantContext && $this->context->overrides( $field );
	}

	/**
	 * The values a sanitize pass starts from.
	 *
	 * @param string               $tab   The tab being saved, or empty for a whole-value write.
	 * @param array<string, mixed> $input The values being sanitized.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function seed( string $tab, array $input = [] ): array {
		$stored = $this->options->values();

		if ( '' !== $tab ) {
			return $stored;
		}

		// A field this write hides with its `show_when`, and that is asked
		// to keep what it holds (`keep_when_hidden`), is left untouched by
		// the field set, so what it holds has to be here to be kept: a
		// whole-value write -- any helper's update of one setting --
		// otherwise dropped the keys of every service but the chosen one.
		// A field the write shows is written as it always was.
		$kept = array_filter(
			array_intersect_key( $this->fields, $input ),
			static fn( $field ): bool => is_array( $field )
				&& ! empty( $field['keep_when_hidden'] )
				&& ! Conditions::from( $field['show_when'] ?? $field['depends'] ?? [] )->are_met( $input )
		);

		// Otherwise a whole-value write governs every field, so no field
		// carries over. Keys the option holds that are not fields do:
		// another plugin's filter may have put them there and this is not
		// the place to drop them.
		return array_diff_key( $stored, $this->fields ) + array_intersect_key( $stored, $kept );
	}
}
