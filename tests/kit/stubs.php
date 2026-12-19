<?php
/**
 * WordPress stubs for the test suite.
 *
 * This is a library, not a plugin: there is no WordPress to load. The
 * WordPress functions the rendering and sanitizing paths touch are stubbed
 * here, kept as close to core's real behaviour as the tests depend on and no
 * closer.
 *
 * Separate from the bootstrap so a library that builds on the kit can require
 * exactly these and add its own on top. Two copies of a stub drift, and a
 * stub that no longer behaves like core is a test that proves nothing.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/*
 * The salts a real install defines. Without them EncryptedContext reports
 * itself unavailable and its tests skip — which is the one path that must not
 * go unexercised, since it is what keeps a credential out of a database dump.
 */
foreach ( [ 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'LOGGED_IN_SALT' ] as $fk_salt ) {
	if ( ! defined( $fk_salt ) ) {
		define( $fk_salt, 'test-salt-' . strtolower( $fk_salt ) . '-0123456789abcdef' );
	}
}


// Records the handles asked for, so a test can see a stylesheet was.
if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( $handle ) {
		$GLOBALS['fk_enqueued_styles'][] = (string) $handle;
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url, $protocols = null ) {
		$url = filter_var( (string) $url, FILTER_SANITIZE_URL ) ?: '';

		// Core's rule that matters here: a scheme not on the list is no URL.
		if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $url, $scheme ) && ! in_array( strtolower( $scheme[1] ), $protocols ?? wp_allowed_protocols(), true ) ) {
			return '';
		}

		return $url;
	}
}

if ( ! function_exists( 'wp_allowed_protocols' ) ) {
	function wp_allowed_protocols() {
		return [ 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' ];
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $text ) {
		return strip_tags( (string) $text, '<a><p><strong><em><br><ul><ol><li><code>' );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/*
	 * Core drops a script or style element's *content* as well as its tags,
	 * which strip_tags() alone does not — so the stub used to leave
	 * "Acme alert(1)" where WordPress leaves "Acme", and a test asserting the
	 * stub encoded the wrong expectation in the dangerous direction.
	 */
	function wp_strip_all_tags( $text, $remove_breaks = false ) {
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text ) ?? '';
		$text = strip_tags( $text );

		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text ) ?? '';
		}

		return trim( $text );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( (string) $str ) ) ?? '' );
	}
}

if ( ! function_exists( 'wp_check_invalid_utf8' ) ) {
	function wp_check_invalid_utf8( $text, $strip = false ) {
		return mb_check_encoding( (string) $text, 'UTF-8' ) ? (string) $text : '';
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( wp_strip_all_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return filter_var( trim( (string) $email ), FILTER_VALIDATE_EMAIL ) ?: '';
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $key ) ?? '' );
	}
}

if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $color ) ? $color : '';
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

/*
 * Added when PageHeaderTest first exercised the header and found it calling a
 * function no test had ever reached. It works on a real site because
 * WordPress defines it — which is exactly why the gap was invisible.
 */
if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

/*
 * The echoing pair. Missing for the same reason the two above were: nothing
 * in this package calls them, and a consumer that did only found out when a
 * test finally rendered the component doing it.
 */
if ( ! function_exists( 'esc_attr_e' ) ) {
	function esc_attr_e( $text, $domain = 'default' ) {
		echo esc_attr__( $text, $domain );
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( $text, $domain = 'default' ) {
		echo esc_html__( $text, $domain );
	}
}

if ( ! function_exists( 'wp_editor' ) ) {
	function wp_editor( $content, $editor_id, $settings = [] ) {
		// The settings core would hand TinyMCE, when a test gives the
		// stylesheets it would start from: through the filter core runs.
		if ( isset( $GLOBALS['fk_mce_css'] ) ) {
			$GLOBALS['fk_mce_init'][ $editor_id ] = apply_filters(
				empty( $settings['teeny'] ) ? 'tiny_mce_before_init' : 'teeny_mce_before_init',
				[ 'content_css' => $GLOBALS['fk_mce_css'] ],
				$editor_id
			);
		}

		printf(
			'<textarea id="%s" name="%s" rows="%d">%s</textarea>',
			htmlspecialchars( (string) $editor_id, ENT_QUOTES ),
			htmlspecialchars( (string) ( $settings['textarea_name'] ?? $editor_id ), ENT_QUOTES ),
			(int) ( $settings['textarea_rows'] ?? 10 ),
			htmlspecialchars( (string) $content, ENT_QUOTES )
		);
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $maybeint ) {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '', $scheme = 'admin' ) {
		return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( $path = '', $plugin = '' ) {
		return 'https://example.test/wp-content/plugins/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action = -1 ) {
		return 'testnonce';
	}
}

if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post = 0 ) {
		$attachment = $GLOBALS['fk_attachments'][ (int) $post ] ?? null;

		return null === $attachment ? 'Item ' . (int) $post : (string) ( $attachment['name'] ?? 'Item ' . (int) $post );
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key = '', $single = false ) {
		$value = $GLOBALS['fk_meta']['post'][ $post_id ][ $key ] ?? '';

		return $single ? $value : (array) $value;
	}
}

if ( ! function_exists( 'get_userdata' ) ) {
	function get_userdata( $user_id ) {
		return $GLOBALS['fk_userdata'][ (int) $user_id ] ?? null;
	}
}

if ( ! function_exists( 'get_term' ) ) {
	function get_term( $term, $taxonomy = '' ) {
		return is_scalar( $term ) ? ( $GLOBALS['fk_terms'][ (int) $term ] ?? null ) : null;
	}
}

/*
 * The smallest WP_Error a validation callback can return: a message, and the
 * function that tells it apart from a string. Nothing here reads codes or
 * data, so the stub carries neither.
 */
if ( ! class_exists( 'WP_Error' ) ) {
	/*
	 * Enough of core's WP_Error for a consumer's suite as well as this one:
	 * the sibling libraries load these stubs first and skip their own, so a
	 * method missing here is a method missing from every test that runs
	 * after it.
	 */
	class WP_Error {
		public $errors     = [];
		public $error_data = [];

		public function __construct( $code = '', $message = '', $data = '' ) {
			if ( '' !== $code ) {
				$this->add( $code, $message, $data );
			}
		}

		public function add( $code, $message, $data = '' ) {
			$this->errors[ $code ][] = $message;

			if ( '' !== $data ) {
				$this->error_data[ $code ] = $data;
			}
		}

		public function add_data( $data, $code = '' ) {
			$this->error_data[ '' === $code ? $this->get_error_code() : $code ] = $data;
		}

		public function has_errors() {
			return [] !== $this->errors;
		}

		public function get_error_codes() {
			return array_keys( $this->errors );
		}

		public function get_error_code() {
			return $this->get_error_codes()[0] ?? '';
		}

		public function get_error_messages( $code = '' ) {
			if ( '' === $code ) {
				return array_merge( ...array_values( $this->errors ) ?: [ [] ] );
			}

			return $this->errors[ $code ] ?? [];
		}

		public function get_error_message( $code = '' ) {
			return $this->get_error_messages( $code )[0] ?? '';
		}

		public function get_error_data( $code = '' ) {
			return $this->error_data[ '' === $code ? $this->get_error_code() : $code ] ?? null;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

/*
 * Validation rules. is_email() and sanitize_title() are approximated only as
 * far as the rule tests depend on: an address without a domain is refused,
 * and a title with capitals or spaces comes back changed.
 */
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email, $deprecated = false ) {
		return filter_var( (string) $email, FILTER_VALIDATE_EMAIL ) ? (string) $email : false;
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title, $fallback_title = '', $context = 'save' ) {
		$title = strtolower( strip_tags( (string) $title ) );
		$title = preg_replace( '/[^a-z0-9 _-]/', '', $title ) ?? '';
		$title = preg_replace( '/[\s-]+/', '-', $title ) ?? '';

		return trim( $title, '-' );
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = 'default' ) {
		return 1 === (int) $number ? $single : $plural;
	}
}

/**
 * An attachment a test has described, if it described one.
 *
 * Registered in $GLOBALS rather than passed, because these are functions the
 * code under test calls directly. Absent, every stub behaves as it always
 * did -- an image with a thumbnail -- so nothing that predates this changes.
 */
if ( ! function_exists( 'fk_test_attachment' ) ) {
	function fk_test_attachment( $attachment_id ) {
		return $GLOBALS['fk_attachments'][ (int) $attachment_id ] ?? null;
	}
}

if ( ! function_exists( 'wp_get_attachment_image' ) ) {
	function wp_get_attachment_image( $attachment_id, $size = 'thumbnail', $icon = false, $attr = '' ) {
		$attachment = fk_test_attachment( $attachment_id );

		// What core does for anything that is not an image, and the reason
		// the gallery needs something else to draw.
		if ( null !== $attachment && 0 !== strpos( (string) ( $attachment['mime'] ?? 'image/png' ), 'image/' ) ) {
			return '';
		}

		return sprintf( '<img src="test.png" alt="%s" />', htmlspecialchars( (string) ( is_array( $attr ) ? ( $attr['alt'] ?? '' ) : '' ), ENT_QUOTES ) );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url, $protocols = null, $_context = 'display' ) {
		return htmlspecialchars( (string) $url, ENT_QUOTES );
	}
}

if ( ! function_exists( 'get_post_mime_type' ) ) {
	function get_post_mime_type( $post = null ) {
		$attachment = fk_test_attachment( $post );

		return null === $attachment ? 'image/png' : (string) ( $attachment['mime'] ?? 'image/png' );
	}
}

if ( ! function_exists( 'wp_get_attachment_url' ) ) {
	function wp_get_attachment_url( $attachment_id ) {
		$attachment = fk_test_attachment( $attachment_id );

		return null === $attachment
			? 'https://example.test/uploads/file.pdf'
			: (string) ( $attachment['url'] ?? '' );
	}
}

if ( ! function_exists( 'wp_oembed_get' ) ) {
	function wp_oembed_get( $url, $args = '' ) {
		return '<iframe src="' . htmlspecialchars( (string) $url, ENT_QUOTES ) . '"></iframe>';
	}
}

if ( ! function_exists( 'wp_slash' ) ) {
	function wp_slash( $value ) {
		return $value;
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( (string) $value );
	}
}

if ( ! function_exists( 'get_metadata' ) ) {
	function get_metadata( $meta_type, $object_id, $meta_key = '', $single = false ) {
		return $GLOBALS['fk_meta'][ $meta_type ][ $object_id ][ $meta_key ] ?? ( $single ? '' : [] );
	}
}

if ( ! function_exists( 'update_metadata' ) ) {
	function update_metadata( $meta_type, $object_id, $meta_key, $meta_value, $prev = '' ) {
		$GLOBALS['fk_meta'][ $meta_type ][ $object_id ][ $meta_key ] = $meta_value;
		return true;
	}
}

if ( ! function_exists( 'delete_metadata' ) ) {
	function delete_metadata( $meta_type, $object_id, $meta_key, $meta_value = '', $delete_all = false ) {
		unset( $GLOBALS['fk_meta'][ $meta_type ][ $object_id ][ $meta_key ] );
		return true;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default_value = false ) {
		return $GLOBALS['fk_options'][ $option ] ?? $default_value;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $option, $value, $autoload = null ) {
		$GLOBALS['fk_options'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( '_doing_it_wrong' ) ) {
	function _doing_it_wrong( $function_name, $message, $version ) {
		$GLOBALS['fk_doing_it_wrong'][] = $message;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		$GLOBALS['fk_actions'][ $hook ][] = $callback;
		return true;
	}
}

if ( ! function_exists( 'remove_filter' ) ) {
	function remove_filter( $hook, $callback, $priority = 10 ) {
		if ( ! isset( $GLOBALS['fk_filters'][ $hook ] ) ) {
			return false;
		}

		$GLOBALS['fk_filters'][ $hook ] = array_values(
			array_filter(
				$GLOBALS['fk_filters'][ $hook ],
				static fn( $registered ) => $registered !== $callback
			)
		);

		return true;
	}
}

if ( ! function_exists( 'get_editor_stylesheets' ) ) {
	function get_editor_stylesheets() {
		return $GLOBALS['fk_editor_styles'] ?? [];
	}
}

if ( ! function_exists( 'remove_action' ) ) {
	function remove_action( $hook, $callback, $priority = 10 ) {
		if ( ! isset( $GLOBALS['fk_actions'][ $hook ] ) ) {
			return false;
		}

		$GLOBALS['fk_actions'][ $hook ] = array_values(
			array_filter(
				$GLOBALS['fk_actions'][ $hook ],
				static fn( $registered ) => $registered !== $callback
			)
		);

		return true;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $hook, ...$args ) {
		foreach ( $GLOBALS['fk_actions'][ $hook ] ?? [] as $callback ) {
			$callback( ...$args );
		}
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
		$GLOBALS['fk_filters'][ $hook ][] = $callback;
		return true;
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	function register_rest_route( $namespace, $route, $args = [], $override = false ) {
		$GLOBALS['fk_routes'][] = $namespace . $route;
		return true;
	}
}

if ( ! function_exists( 'wp_salt' ) ) {
	/*
	 * Deterministic within a run, like core's, so the encryption tests can
	 * round-trip without salt constants in the bootstrap -- which is also
	 * how the WordPress test suite itself runs.
	 */
	function wp_salt( $scheme = 'auth' ) {
		// Too short for security's Keys on purpose, so a form signs no
		// stamp unless a test gives it a salt of its own (fk_salt).
		return $GLOBALS['fk_salt'] ?? 'fk-test-salt-' . $scheme;
	}
}

if ( ! function_exists( 'wp_hash' ) ) {
	function wp_hash( $data, $scheme = 'auth', $algo = 'md5' ) {
		return hash_hmac( $algo, (string) $data, wp_salt( $scheme ) );
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		return $GLOBALS['fk_logged_in'] ?? true;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability, ...$args ) {
		// The screens deny by listing: pf_ for the metabox, tf_ terms, uf_
		// users, qe_ quick edit, be_ bulk edit. The engine sets fk_user_can.
		foreach ( [ 'pf_denied', 'tf_denied', 'uf_denied', 'qe_denied', 'be_denied' ] as $key ) {
			if ( in_array( $capability, (array) ( $GLOBALS[ $key ] ?? [] ), true ) ) {
				return false;
			}
		}

		return $GLOBALS['fk_user_can'][ $capability ] ?? true;
	}
}

if ( ! function_exists( 'rest_authorization_required_code' ) ) {
	function rest_authorization_required_code() {
		return 401;
	}
}

if ( ! function_exists( 'wpautop' ) ) {
	function wpautop( $text, $br = true ) {
		return '<p>' . (string) $text . '</p>';
	}
}

if ( ! function_exists( 'register_meta' ) ) {
	function register_meta( $object_type, $meta_key, $args = [] ) {
		$GLOBALS['fk_meta_registry'][ $object_type ][ $meta_key ] = $args;

		return true;
	}
}

/*
 * Front-end context, for Value.
 *
 * Driven by globals rather than arguments so a test can put the request into
 * a state — "viewing post 5" — and then ask the code under test what it makes
 * of it, which is how the real functions behave.
 */

if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $post = 0 ) {
		return $GLOBALS['fk_permalinks'][ (int) $post ] ?? false;
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
}

if ( ! function_exists( 'is_category' ) ) {
	function is_category( $category = '' ) {
		return 'category' === ( $GLOBALS['fk_archive'] ?? '' );
	}
}

if ( ! function_exists( 'is_tag' ) ) {
	function is_tag( $tag = '' ) {
		return 'tag' === ( $GLOBALS['fk_archive'] ?? '' );
	}
}

if ( ! function_exists( 'is_tax' ) ) {
	function is_tax( $taxonomy = '', $term = '' ) {
		return 'tax' === ( $GLOBALS['fk_archive'] ?? '' );
	}
}

if ( ! function_exists( 'is_author' ) ) {
	function is_author( $author = '' ) {
		return 'author' === ( $GLOBALS['fk_archive'] ?? '' );
	}
}

if ( ! function_exists( 'is_singular' ) ) {
	function is_singular( $post_types = '' ) {
		return (bool) ( $GLOBALS['fk_is_singular'] ?? false );
	}
}

if ( ! function_exists( 'get_queried_object_id' ) ) {
	function get_queried_object_id() {
		return (int) ( $GLOBALS['fk_queried_object'] ?? 0 );
	}
}

/*
 * wp_kses, for the tooltip.
 *
 * Not an approximation of core's parser — a stub cannot be — but enough to
 * assert the contract that matters here: markup outside the allow-list does
 * not survive.
 */

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $content, $allowed = [], $protocols = [] ) {
		$tags = implode( '', array_map( static fn( $tag ) => '<' . $tag . '>', array_keys( (array) $allowed ) ) );

		return strip_tags( (string) $content, $tags );
	}
}

if ( ! function_exists( 'number_format_i18n' ) ) {
	function number_format_i18n( $number, $decimals = 0 ) {
		return number_format( (float) $number, (int) $decimals );
	}
}

/*
 * The site's own gradient presets. Core defines a dozen and a theme adds its
 * own; both arrive grouped by origin.
 */
if ( ! function_exists( 'wp_get_global_settings' ) ) {
	function wp_get_global_settings( $path = [], $context = [] ) {
		return $GLOBALS['fk_global_settings'] ?? [];
	}
}

if ( ! function_exists( 'sanitize_html_class' ) ) {
	/**
	 * Copied from core: the value is printed into a class attribute.
	 *
	 * @param string $class_name Class name.
	 * @param string $fallback   Fallback.
	 *
	 * @return string
	 */
	function sanitize_html_class( $class_name, $fallback = '' ): string {
		$sanitized = preg_replace( '/%[a-f0-9]{2}/i', '', (string) $class_name );
		$sanitized = preg_replace( '/[^A-Za-z0-9_-]/', '', $sanitized );

		if ( '' === $sanitized && $fallback ) {
			return sanitize_html_class( $fallback );
		}

		return $sanitized;
	}
}

/*
 * What the option presets read. Each one is driven by a global a test sets,
 * and answers empty otherwise, so a preset asked for on a bare site is a
 * preset with nothing in it rather than a fatal.
 */

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		foreach ( $GLOBALS['fk_filters'][ $hook ] ?? [] as $callback ) {
			$value = $callback( $value, ...$args );
		}

		return $value;
	}
}

if ( ! function_exists( 'wp_roles' ) ) {
	/**
	 * The roles object, reduced to the one method the presets call.
	 *
	 * @return object
	 */
	function wp_roles() {
		return new class() {
			public function get_names(): array {
				return $GLOBALS['fk_roles'] ?? [];
			}
		};
	}
}

if ( ! function_exists( 'translate_user_role' ) ) {
	function translate_user_role( $name, $domain = 'default' ) {
		return $name;
	}
}

/**
 * Registered objects -- post types or taxonomies -- matching a query.
 *
 * Core's get_post_types() and get_taxonomies() both take an array of
 * property => value and return the objects whose properties match every one,
 * as names or as the objects themselves. That filtering is what the presets
 * lean on to say "public only", so the stub does it rather than returning
 * the lot.
 *
 * @param array  $objects Registered objects, keyed by name.
 * @param array  $args    Property => value to match.
 * @param string $output  'names' or 'objects'.
 *
 * @return array
 */
if ( ! function_exists( 'fk_test_matching_objects' ) ) {
	function fk_test_matching_objects( array $objects, array $args, string $output ): array {
		$matching = array_filter(
			$objects,
			static function ( $object ) use ( $args ): bool {
				foreach ( $args as $property => $value ) {
					if ( ( $object->$property ?? null ) !== $value ) {
						return false;
					}
				}

				return true;
			}
		);

		return 'objects' === $output ? $matching : array_keys( $matching );
	}
}

if ( ! function_exists( 'get_post_types' ) ) {
	function get_post_types( $args = [], $output = 'names', $operator = 'and' ) {
		return fk_test_matching_objects( $GLOBALS['fk_post_types'] ?? [], (array) $args, (string) $output );
	}
}

if ( ! function_exists( 'get_taxonomies' ) ) {
	function get_taxonomies( $args = [], $output = 'names', $operator = 'and' ) {
		return fk_test_matching_objects( $GLOBALS['fk_taxonomies'] ?? [], (array) $args, (string) $output );
	}
}

if ( ! function_exists( 'get_pages' ) ) {
	/**
	 * No return type: core's returns false as well as an array, and the
	 * guard for that has to be reachable.
	 *
	 * @param array $args Unused.
	 *
	 * @return mixed
	 */
	function get_pages( $args = [] ) {
		return $GLOBALS['fk_pages'] ?? [];
	}
}

if ( ! function_exists( 'wp_get_registered_image_subsizes' ) ) {
	function wp_get_registered_image_subsizes() {
		return $GLOBALS['fk_image_sizes'] ?? [];
	}
}

if ( ! function_exists( 'wp_get_theme' ) ) {
	/**
	 * The theme object, reduced to the one method the presets call.
	 *
	 * @return object
	 */
	function wp_get_theme() {
		return new class() {
			public function get_page_templates( $post = null, $post_type = 'page' ): array {
				return $GLOBALS['fk_page_templates'] ?? [];
			}
		};
	}
}

if ( ! function_exists( 'wp_get_schedules' ) ) {
	function wp_get_schedules() {
		return $GLOBALS['fk_schedules'] ?? [];
	}
}

/*
 * wp-money is suggested rather than required, so the currency type is tested
 * against a stand-in with a handful of currencies in it. A namespaced class
 * cannot live in this file of global functions, so it sits beside it.
 */
if ( ! class_exists( 'SugarCommerce\Money\Currencies' ) ) {
	require_once __DIR__ . '/stubs/Currencies.php';
}

/*
 * The REST classes, for the controllers. In a file of their own for the same
 * reason as the currencies: classes, not functions.
 */
require_once __DIR__ . '/stubs/Rest.php';

/*
 * WP 7.1's icon registry, holding core's collection as core registers it on
 * init: a copy of wp-includes/images/icon-library in tests/fixtures. Core
 * puts each icon through kses, which drops the `fill` from the <svg>; the
 * copy loses it here too, so the set is tested against what core hands out.
 */
if ( ! class_exists( 'WP_Icons_Registry' ) ) {
	require_once __DIR__ . '/stubs/IconsRegistry.php';
}

/*
 * A template part, recorded and drawn as its name, so a test can see which
 * part was asked for and what it was given.
 */
if ( ! function_exists( 'get_template_part' ) ) {
	function get_template_part( $slug, $name = null, $args = [] ) {
		$GLOBALS['fk_template_parts'][] = [ $slug, $name, $args ];

		echo '<part ' . $slug . ( null === $name ? '' : '-' . $name ) . '>';

		return true;
	}
}

/**
 * Core's wp_parse_url() (wp-includes/http.php): parse_url(), which on
 * PHP 8.3 needs none of core's old workarounds.
 */
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- The stub of the function that wraps it.
	}
}

/*
 * Core's list parsers, as WordPress 7.2 has them (wp-includes/functions.php):
 * commas or spaces between, non-scalar entries dropped, each id once. Keys
 * are kept, as core keeps them.
 */
if ( ! function_exists( 'wp_parse_list' ) ) {
	function wp_parse_list( $input_list ): array {
		if ( is_int( $input_list ) ) {
			$input_list = array( (string) $input_list );
		} elseif ( ! is_array( $input_list ) ) {
			$parsed_list = preg_split( '/[\s,]+/', $input_list, -1, PREG_SPLIT_NO_EMPTY );
			return is_array( $parsed_list ) ? $parsed_list : array();
		}

		return array_filter( $input_list, 'is_scalar' );
	}
}

if ( ! function_exists( 'wp_parse_id_list' ) ) {
	function wp_parse_id_list( $input_list ): array {
		return array_unique( array_map( 'absint', wp_parse_list( $input_list ) ) );
	}
}

/*
 * Core's admin notice, giving the markup WordPress 7.2 gives: its tag
 * processor adds the id and any attributes in name order ahead of the class,
 * and the classes in the order asked for. Checked against core's own output.
 * Both filters run, as core runs them.
 */
if ( ! function_exists( 'wp_get_admin_notice' ) ) {
	function wp_get_admin_notice( $message, $args = array() ) {
		$args = array_merge(
			array(
				'type'               => '',
				'dismissible'        => false,
				'id'                 => '',
				'additional_classes' => array(),
				'attributes'         => array(),
				'paragraph_wrap'     => true,
			),
			(array) $args
		);
		$args = apply_filters( 'wp_admin_notice_args', $args, $message );

		$classes    = array( 'notice' );
		$attributes = array();

		if ( is_string( $args['id'] ) && '' !== trim( $args['id'] ) ) {
			$attributes['id'] = trim( $args['id'] );
		}

		if ( is_string( $args['type'] ) && '' !== trim( $args['type'] ) ) {
			$classes[] = 'notice-' . trim( $args['type'] );
		}

		if ( true === $args['dismissible'] ) {
			$classes[] = 'is-dismissible';
		}

		if ( is_array( $args['additional_classes'] ) ) {
			foreach ( $args['additional_classes'] as $class_name ) {
				$classes[] = $class_name;
			}
		}

		if ( is_array( $args['attributes'] ) ) {
			foreach ( $args['attributes'] as $name => $value ) {
				if ( is_int( $name ) ) {
					$attributes[ $value ] = true;
				} elseif ( true === $value ) {
					$attributes[ $name ] = true;
				} elseif ( false !== $value ) {
					$attributes[ $name ] = trim( (string) $value );
				}
			}
		}

		// The tag processor writes the attributes it adds in name order,
		// ahead of the class it started with.
		ksort( $attributes );

		$markup = '<div';

		foreach ( $attributes as $name => $value ) {
			$markup .= true === $value ? ' ' . $name : ' ' . $name . '="' . esc_attr( $value ) . '"';
		}

		$wrap    = false !== $args['paragraph_wrap'];
		$markup .= ' class="' . implode( ' ', array_unique( $classes ) ) . '">' . ( $wrap ? '<p>' : '' ) . $message . ( $wrap ? '</p>' : '' ) . '</div>';

		return apply_filters( 'wp_admin_notice_markup', $markup, $message, $args );
	}
}
