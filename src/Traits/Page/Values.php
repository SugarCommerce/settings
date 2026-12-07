<?php
/**
 * Settings Page: Values
 *
 * @package     SugarCommerce\Settings
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings\Traits\Page;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry as Types;

/**
 * Reading and writing one stored value, and the fields the page holds.
 *
 * Part of Page: only the class uses it.
 *
 * @since 1.0.0
 */
trait Values {

	/**
	 * Get every stored value, as stored.
	 *
	 * Encrypted values are ciphertext here. Read those through get_value(),
	 * which goes through the decorators.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public function get_values(): array {
		return $this->options->values();
	}

	/**
	 * Get one field's value, decrypted, or the constant standing in for it.
	 *
	 * Before a deferred screen is built, the field is what the page's
	 * `settings` say of the key -- its default, its encryption, its
	 * constant -- and the screen is not built for it.
	 *
	 * @param string $field_key Field key.
	 * @param mixed  $fallback  Returned when the field has no value and no default.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public function get_value( string $field_key, mixed $fallback = null ): mixed {
		if ( ! $this->is_built() ) {
			$field = $this->setting( $field_key );
			$value = $this->context->read( 0, $field );
			$value = null === $value || '' === $value ? $field->get( 'default' ) : $value;

			return null === $value || '' === $value ? $fallback : $value;
		}

		$field = $this->set()->field( $field_key );

		if ( null === $field ) {
			return $fallback;
		}

		$value = $field->value();

		return null === $value || '' === $value ? $fallback : $value;
	}

	/**
	 * Write one value, through the same decorators a form save uses.
	 *
	 * The counterpart to get_value(), and the only way to set a field marked
	 * encrypted from code. Writing the option directly stores plaintext where
	 * ciphertext is expected, and the read side authenticates before
	 * decrypting -- so the value comes back as an empty string rather than as
	 * what was written. An activation routine, a WP-CLI command or a test
	 * that sets an API key that way finds it silently missing.
	 *
	 * Targeted rather than going through FieldSet::save(), which iterates
	 * every field in the set and deletes the ones absent from its input.
	 *
	 * @param string $field_key The field.
	 * @param mixed  $value     What to store.
	 *
	 * @return bool False when there is no such field.
	 * @since 1.0.0
	 */
	public function set_value( string $field_key, mixed $value ): bool {
		// A write is rare, and saving sanitises it against its field: a
		// deferred screen is built for it.
		$field = $this->set()->field( $field_key );

		if ( null === $field ) {
			return false;
		}

		$this->context->write( 0, $field, $value );
		$this->options->save();

		return true;
	}

	/**
	 * Remove one value.
	 *
	 * A key no field describes any more -- a setting retired, its value
	 * moved somewhere else -- is removed too. Every save carries such a key
	 * over untouched (another plugin's filter may have put it there), so
	 * this is the one way to take it away.
	 *
	 * @param string $field_key The field, or a key the option holds.
	 *
	 * @return bool False when there is no such field and nothing stored under it.
	 * @since 1.0.0
	 */
	public function delete_value( string $field_key ): bool {
		$field = $this->set()->field( $field_key );

		if ( null === $field ) {
			if ( '' === $field_key || ! array_key_exists( $field_key, $this->options->values() ) ) {
				return false;
			}

			// Straight from the stored values, not through the decorators:
			// there is nothing to decrypt or default for a key with no field.
			$this->options->delete( 0, new Field( $field_key, ( new Types() )->get( 'text' ), [] ) );
			$this->options->save();

			return true;
		}

		$this->context->delete( 0, $field );
		$this->options->save();

		return true;
	}

	/**
	 * Get the field configuration, keyed by field key.
	 *
	 * As configured, with a badged section's badge copied onto each of its
	 * fields.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	public function get_fields(): array {
		$this->build();

		return $this->fields;
	}

	/**
	 * Get one field's configuration.
	 *
	 * @param string $field_key Field key.
	 *
	 * @return array<string, mixed>|null
	 * @since 1.0.0
	 */
	public function get_field( string $field_key ): ?array {
		$this->build();

		return $this->fields[ $field_key ] ?? null;
	}
}
