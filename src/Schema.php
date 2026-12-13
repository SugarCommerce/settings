<?php
/**
 * Schema
 *
 * @package     SugarCommerce\Settings
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Rules;
use SugarCommerce\Fields\Value;

/**
 * What kind of value a setting holds, said once, so saving, reading and the
 * box on the screen agree.
 *
 * A page's `settings` say of each key its `default`, and with this its
 * `type` and the limits on it:
 *
 *     'settings' => [
 *         'days_to_pay' => [ 'type' => 'int', 'default' => 14, 'min' => 0, 'max' => 365 ],
 *         'minimum'     => [ 'type' => 'money', 'default' => 0, 'min' => 0, 'currency' => 'GBP' ],
 *         'layout'      => [ 'type' => 'enum', 'default' => 'grid', 'options' => [ 'grid', 'list' ] ],
 *     ]
 *
 * The types (TYPES): `bool`; `int` and `float`, with `min` and `max`;
 * `percent`, a number from 0 to 100 unless told otherwise; `duration`, a
 * whole number of a `unit` (`days` unless told otherwise), never below
 * nought; `money`, minor units of a `currency` (a code, or a Closure
 * giving one), `min` and `max` in minor units; `string`, `min` and `max`
 * its length; `email`; `url`, http or https; `enum`, one of its
 * `options` (a list, keys => labels, or a Closure; the box's own options
 * when it says none); `list`, several of its `options` (any strings when
 * it says none), `min` and `max` how many; `array`, any array, its shape
 * the box's.
 *
 * Read (cast()): the value as its type, within its limits; one stored
 * that cannot be read as it is the default. Saved: the box is given the
 * limits (field()) -- the browser enforces them, the money field parses
 * in the currency -- and a value that is not of the type, or outside
 * them, is refused under the box and the stored value kept, never
 * clamped or cut down to one nobody typed (problem()). A number is read
 * from what was typed, not from what the number box would have made of
 * it. A key that says no `type` is as it always was.
 *
 * @since 1.0.0
 */
final class Schema {

	/**
	 * The types a setting can be.
	 *
	 * @var string[]
	 */
	public const array TYPES = [ 'bool', 'int', 'float', 'percent', 'duration', 'money', 'string', 'email', 'url', 'enum', 'list', 'array' ];

	/**
	 * The types read as numbers from what was typed.
	 *
	 * @var string[]
	 */
	private const array NUMBERS = [ 'int', 'float', 'percent', 'duration' ];

	/**
	 * The boxes that read a `min` and a `max`.
	 *
	 * @var string[]
	 */
	private const array NUMBER_BOXES = [ 'number', 'range', 'percentage', 'money' ];

	/**
	 * The units a duration can be counted in.
	 *
	 * @var string[]
	 */
	public const array UNITS = [ 'seconds', 'minutes', 'hours', 'days', 'weeks', 'months', 'years' ];

	/**
	 * A setting's type, or '' for one that says none (or one this does not
	 * know).
	 *
	 * @param array<string, mixed> $setting The setting.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function type( array $setting ): string {
		$type = $setting['type'] ?? '';

		return is_string( $type ) && in_array( $type, self::TYPES, true ) ? $type : '';
	}

	/**
	 * A setting's lower and upper limit, as its type has them: a percent is
	 * 0 to 100 and a duration at least nought, unless the setting says
	 * otherwise.
	 *
	 * @param array<string, mixed> $setting The setting.
	 *
	 * @return array{0: int|float|null, 1: int|float|null}
	 * @since 1.0.0
	 */
	public static function limits( array $setting ): array {
		$type = self::type( $setting );
		$min  = is_numeric( $setting['min'] ?? null ) ? $setting['min'] + 0 : null;
		$max  = is_numeric( $setting['max'] ?? null ) ? $setting['max'] + 0 : null;

		if ( 'percent' === $type ) {
			$min ??= 0;
			$max ??= 100;
		}

		if ( 'duration' === $type ) {
			$min ??= 0;
		}

		if ( in_array( $type, [ 'int', 'duration', 'money', 'string', 'list' ], true ) ) {
			$min = null === $min ? null : (int) ceil( $min );
			$max = null === $max ? null : (int) floor( $max );
		}

		return [ $min, $max ];
	}

	/**
	 * A stored value, read as its setting's type.
	 *
	 * Within the setting's limits, and its options where it lists them. A
	 * value that cannot be read as the type -- "eighty" for a number, an
	 * array for text -- has not answered, and the default stands in for
	 * it; with no default, the fallback.
	 *
	 * @param array<string, mixed> $setting  The setting.
	 * @param mixed                $value    What is stored.
	 * @param mixed                $fallback What stands in when nothing does.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function cast( array $setting, mixed $value, mixed $fallback = null ): mixed {
		$type = self::type( $setting );

		if ( '' === $type ) {
			return $value;
		}

		$typed = self::read( $type, $setting, $value );

		if ( null !== $typed ) {
			return $typed;
		}

		if ( ! array_key_exists( 'default', $setting ) ) {
			return $fallback;
		}

		$default = $setting['default'] instanceof \Closure ? ( $setting['default'] )() : $setting['default'];

		return self::read( $type, $setting, $default ) ?? $default;
	}

	/**
	 * A value read as a type, or null when it is not one.
	 *
	 * @param string               $type    The type.
	 * @param array<string, mixed> $setting The setting.
	 * @param mixed                $value   The value.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	private static function read( string $type, array $setting, mixed $value ): mixed {
		if ( null === $value ) {
			return null;
		}

		[ $min, $max ] = self::limits( $setting );

		switch ( $type ) {
			case 'bool':
				return Value::is_on( $value );

			case 'int':
			case 'duration':
			case 'money':
				$number = self::whole( $value );

				return null === $number ? null : (int) self::within( $number, $min, $max );

			case 'float':
			case 'percent':
				$number = self::number( $value );

				return null === $number ? null : (float) self::within( $number, $min, $max );

			case 'string':
			case 'email':
			case 'url':
				return is_scalar( $value ) && ! is_bool( $value ) ? (string) $value : null;

			case 'enum':
				if ( ! is_scalar( $value ) || is_bool( $value ) || '' === (string) $value ) {
					return null;
				}

				$options = self::listed( $setting );

				return null === $options || in_array( (string) $value, $options, true ) ? (string) $value : null;

			case 'list':
				if ( ! is_array( $value ) ) {
					return null;
				}

				$options = self::listed( $setting );
				$items   = array_values( array_map( 'strval', array_filter( $value, static fn( $item ): bool => is_scalar( $item ) && ! is_bool( $item ) ) ) );

				return null === $options ? $items : array_values( array_intersect( $items, $options ) );

			case 'array':
				return is_array( $value ) ? $value : null;
		}

		return null;
	}

	/**
	 * What is wrong with a value for a setting: '' when nothing is.
	 *
	 * Asked of what a save would store -- a number as read from what was
	 * typed (coerce()), money as the money field parsed it -- and of what
	 * an ability or a constant hands over. Empty passes: whether a setting
	 * may be empty is the box's `required`.
	 *
	 * @param array<string, mixed> $setting The setting.
	 * @param mixed                $value   The value.
	 * @param array<string, mixed> $options The box's options, for a choice
	 *                                      whose setting lists none.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function problem( array $setting, mixed $value, array $options = [] ): string {
		$type = self::type( $setting );

		if ( '' === $type || null === $value || '' === $value || ( [] === $value && 'list' !== $type ) ) {
			return '';
		}

		[ $min, $max ] = self::limits( $setting );

		switch ( $type ) {
			case 'bool':
				return is_bool( $value ) || in_array( $value, [ 0, 1, '0', '1' ], true ) ? '' : __( 'Choose on or off.', 'sugarcommerce' );

			case 'int':
			case 'duration':
				if ( ! is_int( $value ) ) {
					return __( 'Enter a whole number.', 'sugarcommerce' );
				}

				return self::outside( $value, $min, $max );

			case 'float':
			case 'percent':
				if ( ! is_int( $value ) && ! is_float( $value ) ) {
					return __( 'Enter a number.', 'sugarcommerce' );
				}

				return self::outside( $value, $min, $max );

			case 'money':
				if ( ! is_int( $value ) ) {
					return __( 'Enter an amount.', 'sugarcommerce' );
				}

				// Said in minor units, as it is given: the money box says
				// the same in the currency, before this is asked.
				return self::outside( $value, $min, $max, true );

			case 'string':
				if ( ! is_string( $value ) ) {
					return __( 'Enter text.', 'sugarcommerce' );
				}

				return self::length( $value, $min, $max );

			case 'email':
				return is_string( $value ) && is_email( $value ) ? '' : __( 'Enter an email address, such as name@example.com.', 'sugarcommerce' );

			case 'url':
				return is_string( $value ) && self::is_url( $value ) ? '' : __( 'Enter a web address that starts with https://.', 'sugarcommerce' );

			case 'enum':
				$listed = self::listed( $setting ) ?? self::keys( $options );

				if ( ! is_scalar( $value ) || is_bool( $value ) || ( [] !== $listed && ! in_array( (string) $value, $listed, true ) ) ) {
					return __( 'Choose one of the options.', 'sugarcommerce' );
				}

				return '';

			case 'list':
				return self::list_problem( $setting, $value, $options, $min, $max );

			case 'array':
				return is_array( $value ) ? '' : __( 'Choose from the options.', 'sugarcommerce' );
		}

		return '';
	}

	/**
	 * What is wrong with several choices: '' when nothing is.
	 *
	 * @param array<string, mixed> $setting The setting.
	 * @param mixed                $value   The value.
	 * @param array<string, mixed> $options The box's options.
	 * @param int|float|null       $min     The fewest.
	 * @param int|float|null       $max     The most.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function list_problem( array $setting, mixed $value, array $options, int|float|null $min, int|float|null $max ): string {
		if ( ! is_array( $value ) ) {
			return __( 'Choose from the options.', 'sugarcommerce' );
		}

		$listed = self::listed( $setting ) ?? self::keys( $options );

		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) || is_bool( $item ) || ( [] !== $listed && ! in_array( (string) $item, $listed, true ) ) ) {
				return __( 'Choose from the options.', 'sugarcommerce' );
			}
		}

		if ( null !== $min && count( $value ) < $min ) {
			/* translators: %d: how many must be chosen at least. */
			return sprintf( _n( 'Choose at least %d.', 'Choose at least %d.', (int) $min, 'sugarcommerce' ), (int) $min );
		}

		if ( null !== $max && count( $value ) > $max ) {
			/* translators: %d: how many may be chosen at most. */
			return sprintf( _n( 'Choose no more than %d.', 'Choose no more than %d.', (int) $max, 'sugarcommerce' ), (int) $max );
		}

		return '';
	}

	/**
	 * A submitted value as a save reads it for a number: what was typed,
	 * as an int or a float, never clamped or turned into the least it may
	 * be; text that is not a number is handed on as it was typed, for
	 * problem() to refuse. Anything else is handed on as it is.
	 *
	 * @param array<string, mixed> $setting The setting.
	 * @param mixed                $raw     What was submitted.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function coerce( array $setting, mixed $raw ): mixed {
		$type = self::type( $setting );

		if ( ! in_array( $type, self::NUMBERS, true ) ) {
			return $raw;
		}

		if ( null === $raw || is_bool( $raw ) || is_array( $raw ) || is_object( $raw ) ) {
			return '';
		}

		$typed = trim( (string) $raw );

		if ( '' === $typed ) {
			return '';
		}

		if ( in_array( $type, [ 'int', 'duration' ], true ) ) {
			return self::whole( $typed ) ?? sanitize_text_field( $typed );
		}

		return self::number( $typed ) ?? sanitize_text_field( $typed );
	}

	/**
	 * A box on the screen, told what its setting says: its limits, its
	 * options where the box has none, its currency, and the check a save
	 * puts its value to (problem(), then the box's own `validate`).
	 *
	 * @param array<string, mixed> $field   The box.
	 * @param array<string, mixed> $setting Its setting.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public static function field( array $field, array $setting ): array {
		$type = self::type( $setting );

		if ( '' === $type ) {
			return $field;
		}

		[ $min, $max ] = self::limits( $setting );

		// Said on a box that reads them, so the browser holds to them too.
		$box = (string) ( $field['type'] ?? 'text' );

		if ( in_array( $box, self::NUMBER_BOXES, true ) ) {
			$field = array_filter(
				[
					'min' => $min,
					'max' => $max,
				],
				static fn( $limit ): bool => null !== $limit
			) + $field;

			if ( in_array( $type, [ 'float', 'percent' ], true ) && ! isset( $field['step'] ) ) {
				$field['step'] = 'any';
			}
		}

		// The currency as said -- a Closure is asked when the box is drawn
		// or saved, not now, while the screen is being taken in.
		if ( 'money' === $type && 'money' === $box ) {
			$field['minor']    = true;
			$field['currency'] = $setting['currency'] ?? '';
		}

		if ( isset( $setting['options'] ) && ! isset( $field['options'] ) && in_array( $type, [ 'enum', 'list' ], true ) ) {
			$field['options'] = $setting['options'];
		}

		// A number as typed, for problem(): the number box clamps, and
		// turns what is not a number into its least.
		if ( in_array( $type, self::NUMBERS, true ) && ! isset( $field['sanitize_callback'] ) ) {
			$field['sanitize_callback'] = static fn( $raw ): mixed => self::coerce( $setting, $raw );
		}

		// A choice as chosen, for problem(): a select drops one it does
		// not list, and the default would come back unannounced.
		if ( 'enum' === $type && ! isset( $field['sanitize_callback'] ) ) {
			$field['sanitize_callback'] = static fn( $raw ): string => is_scalar( $raw ) && ! is_bool( $raw ) ? sanitize_text_field( (string) $raw ) : '';
		}

		$own = $field['validate'] ?? null;

		$field['validate'] = static function ( $value, $box = null ) use ( $setting, $own ) {
			$options = $box instanceof Field ? $box->options() : [];
			$problem = self::problem( $setting, $value, $options );

			if ( '' !== $problem ) {
				return $problem;
			}

			if ( null === $own || '' === $own ) {
				return true;
			}

			if ( $box instanceof Field && ( is_string( $own ) || is_callable( $own ) ) ) {
				$said = Rules::check( $own, $value, $box );

				return '' === $said ? true : $said;
			}

			return is_callable( $own ) ? $own( $value ) : true;
		};

		return $field;
	}

	/**
	 * The JSON Schema of a setting's value, for a REST route or an ability.
	 *
	 * @param array<string, mixed> $setting The setting.
	 * @param array<string, mixed> $options The box's options, for a choice
	 *                                      whose setting lists none.
	 *
	 * @return array<string, mixed> Empty for a setting that says no type.
	 * @since 1.0.0
	 */
	public static function json( array $setting, array $options = [] ): array {
		$type = self::type( $setting );

		if ( '' === $type ) {
			return [];
		}

		[ $min, $max ] = self::limits( $setting );

		$listed = self::listed( $setting ) ?? self::keys( $options );

		$schema = match ( $type ) {
			'bool'                      => [ 'type' => 'boolean' ],
			'int', 'duration'           => [
				'type'    => 'integer',
				'minimum' => $min,
				'maximum' => $max,
			],
			'float', 'percent'          => [
				'type'    => 'number',
				'minimum' => $min,
				'maximum' => $max,
			],
			'money'                     => [
				'type'        => 'integer',
				'minimum'     => $min,
				'maximum'     => $max,
				/* translators: %s: currency code, such as GBP. */
				'description' => sprintf( __( 'An amount in minor units of %s: 4900 is 49.00.', 'sugarcommerce' ), self::currency( $setting ) ),
			],
			'string'                    => [
				'type'      => 'string',
				'minLength' => $min,
				'maxLength' => $max,
			],
			'email'                     => [
				'type'   => 'string',
				'format' => 'email',
			],
			'url'                       => [
				'type'   => 'string',
				'format' => 'uri',
			],
			'enum'                      => [ 'type' => 'string' ] + ( [] === $listed ? [] : [ 'enum' => $listed ] ),
			'list'                      => [
				'type'     => 'array',
				'items'    => [ 'type' => 'string' ] + ( [] === $listed ? [] : [ 'enum' => $listed ] ),
				'minItems' => $min,
				'maxItems' => $max,
			],
			default                     => [ 'type' => [ 'array', 'object' ] ],
		};

		if ( 'duration' === $type ) {
			/* translators: %s: a unit of time, such as days. */
			$schema['description'] = sprintf( __( 'A number of %s.', 'sugarcommerce' ), self::unit( $setting ) );
		}

		return array_filter( $schema, static fn( $part ): bool => null !== $part );
	}

	/**
	 * The unit a duration is counted in.
	 *
	 * @param array<string, mixed> $setting The setting.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function unit( array $setting ): string {
		$unit = $setting['unit'] ?? 'days';

		return is_string( $unit ) && in_array( $unit, self::UNITS, true ) ? $unit : 'days';
	}

	/**
	 * The currency a money setting is in.
	 *
	 * @param array<string, mixed> $setting The setting.
	 *
	 * @return string ISO-4217, uppercase; '' when it names none.
	 * @since 1.0.0
	 */
	public static function currency( array $setting ): string {
		$currency = $setting['currency'] ?? '';
		$currency = $currency instanceof \Closure ? $currency() : $currency;

		return is_string( $currency ) ? strtoupper( trim( $currency ) ) : '';
	}

	/**
	 * The options a setting lists, as the values they stand for: null when
	 * it lists none.
	 *
	 * A Closure is not called on a read: options worked out from the
	 * database are for a save, not for every request.
	 *
	 * @param array<string, mixed> $setting The setting.
	 *
	 * @return string[]|null
	 * @since 1.0.0
	 */
	private static function listed( array $setting ): ?array {
		$options = $setting['options'] ?? null;

		return is_array( $options ) ? self::keys( $options ) : null;
	}

	/**
	 * A list of options as the values they stand for: a plain list's
	 * items, a map's keys, a group's options.
	 *
	 * @param array<int|string, mixed> $options The options.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private static function keys( array $options ): array {
		if ( array_is_list( $options ) && [] !== $options && ! is_array( $options[0] ) ) {
			return array_map( 'strval', $options );
		}

		$keys = [];

		foreach ( $options as $value => $label ) {
			// A group of options, under its heading; an option drawn with
			// more than its label (a card's) is one option.
			if ( is_array( $label ) && ! isset( $label['label'] ) && ! isset( $label['title'] ) ) {
				$keys = array_merge( $keys, self::keys( $label ) );

				continue;
			}

			$keys[] = (string) $value;
		}

		return $keys;
	}

	/**
	 * A value as a whole number, or null when it is not one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return int|null
	 * @since 1.0.0
	 */
	private static function whole( mixed $value ): ?int {
		if ( is_int( $value ) ) {
			return $value;
		}

		if ( is_float( $value ) && floor( $value ) === $value && abs( $value ) <= PHP_INT_MAX ) {
			return (int) $value;
		}

		if ( is_string( $value ) && 1 === preg_match( '/^\s*[-+]?\d{1,18}\s*$/', $value ) ) {
			return (int) trim( $value );
		}

		return null;
	}

	/**
	 * A value as a number, or null when it is not one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return int|float|null
	 * @since 1.0.0
	 */
	private static function number( mixed $value ): int|float|null {
		if ( is_int( $value ) || is_float( $value ) ) {
			return is_finite( (float) $value ) ? $value : null;
		}

		if ( is_string( $value ) && 1 === preg_match( '/^\s*[-+]?(\d+\.?\d*|\.\d+)\s*$/', $value ) ) {
			return (float) trim( $value );
		}

		return null;
	}

	/**
	 * A number held within its limits.
	 *
	 * @param int|float      $number The number.
	 * @param int|float|null $min    The least.
	 * @param int|float|null $max    The most.
	 *
	 * @return int|float
	 * @since 1.0.0
	 */
	private static function within( int|float $number, int|float|null $min, int|float|null $max ): int|float {
		if ( null !== $min && $number < $min ) {
			return $min;
		}

		if ( null !== $max && $number > $max ) {
			return $max;
		}

		return $number;
	}

	/**
	 * What is wrong with a number for its limits: '' when nothing is.
	 *
	 * @param int|float      $number The number.
	 * @param int|float|null $min    The least.
	 * @param int|float|null $max    The most.
	 * @param bool           $minor  Whether it is money, in minor units.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function outside( int|float $number, int|float|null $min, int|float|null $max, bool $minor = false ): string {
		if ( ( null === $min || $number >= $min ) && ( null === $max || $number <= $max ) ) {
			return '';
		}

		$show = static fn( int|float $limit ): string => is_float( $limit ) && floor( $limit ) === $limit ? (string) (int) $limit : (string) $limit;

		if ( $minor ) {
			return null === $min || $number >= $min
				/* translators: %s: the most allowed, in minor units such as cents. */
				? sprintf( __( 'Enter an amount of %s minor units or less.', 'sugarcommerce' ), $show( (float) $max ) )
				/* translators: %s: the least allowed, in minor units such as cents. */
				: sprintf( __( 'Enter an amount of %s minor units or more.', 'sugarcommerce' ), $show( $min ) );
		}

		if ( null !== $min && null !== $max ) {
			/* translators: 1: the least allowed, 2: the most allowed. */
			return sprintf( __( 'Enter a number from %1$s to %2$s.', 'sugarcommerce' ), $show( $min ), $show( $max ) );
		}

		if ( null !== $min ) {
			/* translators: %s: the least allowed. */
			return sprintf( __( 'Enter %s or more.', 'sugarcommerce' ), $show( $min ) );
		}

		/* translators: %s: the most allowed. */
		return sprintf( __( 'Enter %s or less.', 'sugarcommerce' ), $show( (float) $max ) );
	}

	/**
	 * What is wrong with text for its length: '' when nothing is.
	 *
	 * @param string   $text The text.
	 * @param int|null $min  The fewest characters.
	 * @param int|null $max  The most.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function length( string $text, int|float|null $min, int|float|null $max ): string {
		$length = mb_strlen( $text );

		if ( null !== $min && $length < $min ) {
			/* translators: %d: the fewest characters allowed. */
			return sprintf( _n( 'Use at least %d character.', 'Use at least %d characters.', (int) $min, 'sugarcommerce' ), (int) $min );
		}

		if ( null !== $max && $length > $max ) {
			/* translators: %d: the most characters allowed. */
			return sprintf( _n( 'Use no more than %d character.', 'Use no more than %d characters.', (int) $max, 'sugarcommerce' ), (int) $max );
		}

		return '';
	}

	/**
	 * Whether text is a web address: http or https, with a host.
	 *
	 * @param string $url The text.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function is_url( string $url ): bool {
		$parts = wp_parse_url( $url );

		return is_array( $parts )
			&& in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), [ 'http', 'https' ], true )
			&& '' !== (string) ( $parts['host'] ?? '' )
			&& false !== filter_var( $url, FILTER_VALIDATE_URL );
	}
}
