<?php
/**
 * Settings Subpage
 *
 * @package     SugarCommerce\Settings
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Settings;

/**
 * The top of a tab's subpage.
 *
 * A tab with pages under it -- Payments, and a page for each payment
 * gateway -- lists them on the tab, and each opens as a page of its own
 * cards. This is what tells a person where they are on one: the way back
 * to the tab, the subpage's title with how it stands beside it, a line on
 * what it is, and anything it has to say before the cards, said in place
 * rather than across the top of the screen.
 *
 * Nothing here decides which cards are on the page or what is stored.
 */
final class Subpage {

	/**
	 * The header.
	 *
	 * @param array<string, mixed>             $subpage    `title`, `description` (markup), `status`.
	 * @param string                           $back_url   The tab's address.
	 * @param string                           $back_label The tab's label.
	 * @param array<int, array<string, mixed>> $notices    Each `message` (markup) and `type`
	 *                                                     (`error`, `warning`, `success`, `info`).
	 *
	 * @return string
	 */
	public static function header( array $subpage, string $back_url, string $back_label, array $notices = [] ): string {
		$description = (string) ( $subpage['description'] ?? '' );

		return sprintf(
			'<div class="field-kit__settings-subpage">' .
			'<a class="field-kit__settings-back" href="%1$s">%2$s<span>%3$s</span></a>' .
			'<div class="field-kit__settings-subpage-head"><h2 class="field-kit__settings-subpage-title">%4$s%5$s</h2>%6$s</div>' .
			'%7$s</div>',
			esc_url( $back_url ),
			Cards::icon( 'heroicons-outline:arrow-left', [ 'size' => 16 ] ),
			esc_html( $back_label ),
			esc_html( (string) ( $subpage['title'] ?? '' ) ),
			Cards::status_pill( $subpage['status'] ?? null ),
			'' === $description ? '' : sprintf( '<div class="field-kit__settings-subpage-description">%s</div>', wp_kses_post( $description ) ),
			self::notices( $notices )
		);
	}

	/**
	 * What the subpage has to say, as core's inline notices.
	 *
	 * Inline, so core's script leaves them where they are rather than
	 * moving them to the top of the screen; not dismissible, because each
	 * goes when its cause does.
	 *
	 * @param array<int, array<string, mixed>> $notices The notices.
	 *
	 * @return string
	 */
	private static function notices( array $notices ): string {
		$markup = '';

		foreach ( $notices as $notice ) {
			$message = is_array( $notice ) ? (string) ( $notice['message'] ?? '' ) : '';

			if ( '' === $message ) {
				continue;
			}

			$type = (string) ( $notice['type'] ?? 'info' );

			$markup .= wp_get_admin_notice(
				wp_kses_post( $message ),
				[
					'type'               => in_array( $type, [ 'error', 'warning', 'success', 'info' ], true ) ? $type : 'info',
					'additional_classes' => [ 'inline', 'field-kit__settings-subpage-notice' ],
					'paragraph_wrap'     => ! str_starts_with( ltrim( $message ), '<p' ),
				]
			);
		}

		return $markup;
	}
}
