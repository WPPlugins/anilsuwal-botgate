<?php
/**
 * Polylang and WPML support.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thin layer over Polylang and WPML, so llms.txt can be built once per language.
 */
class BotGate_Multilingual {

	/**
	 * Language to restore after switch_to(), for WPML.
	 *
	 * @var string|null
	 */
	private static $previous = null;

	/**
	 * The active multilingual plugin.
	 *
	 * @return string 'polylang', 'wpml' or ''.
	 */
	public static function get_plugin() {
		if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_default_language' ) ) {
			return 'polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'wpml';
		}
		return '';
	}

	/**
	 * Active languages, the default one first.
	 *
	 * @return array Code => [ 'name' => string, 'locale' => string ].
	 */
	public static function get_languages() {
		$languages = array();

		switch ( self::get_plugin() ) {
			case 'polylang':
				foreach ( (array) pll_languages_list( array( 'fields' => '' ) ) as $language ) {
					if ( is_object( $language ) && ! empty( $language->slug ) ) {
						$languages[ sanitize_key( $language->slug ) ] = array(
							'name'   => isset( $language->name ) ? (string) $language->name : (string) $language->slug,
							'locale' => isset( $language->locale ) ? (string) $language->locale : '',
						);
					}
				}
				break;
			case 'wpml':
				foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $language ) {
					$languages[ sanitize_key( $code ) ] = array(
						'name'   => isset( $language['native_name'] ) ? (string) $language['native_name'] : (string) $code,
						'locale' => isset( $language['default_locale'] ) ? (string) $language['default_locale'] : '',
					);
				}
				break;
		}

		$default = self::get_default();
		if ( isset( $languages[ $default ] ) ) {
			$languages = array( $default => $languages[ $default ] ) + $languages;
		}
		return $languages;
	}

	/**
	 * Default language code.
	 *
	 * @return string
	 */
	public static function get_default() {
		switch ( self::get_plugin() ) {
			case 'polylang':
				return sanitize_key( (string) pll_default_language( 'slug' ) );
			case 'wpml':
				return sanitize_key( (string) apply_filters( 'wpml_default_language', null ) );
		}
		return '';
	}

	/**
	 * Locale of a language, e.g. fr_FR.
	 *
	 * @param string $code Language code.
	 * @return string The site locale when unknown.
	 */
	public static function get_locale( $code ) {
		$languages = self::get_languages();
		return isset( $languages[ $code ] ) && '' !== $languages[ $code ]['locale'] ? $languages[ $code ]['locale'] : get_locale();
	}

	/**
	 * Makes the next queries return content in a language. Call restore() after.
	 *
	 * @param string $code Language code.
	 */
	public static function switch_to( $code ) {
		if ( 'wpml' === self::get_plugin() ) {
			self::$previous = (string) apply_filters( 'wpml_current_language', null );
			do_action( 'wpml_switch_language', $code );
		}
	}

	/**
	 * Undoes switch_to().
	 */
	public static function restore() {
		if ( 'wpml' === self::get_plugin() && null !== self::$previous ) {
			do_action( 'wpml_switch_language', self::$previous );
			self::$previous = null;
		}
	}

	/**
	 * Query arguments that limit get_posts() to a language.
	 *
	 * @param string $code Language code.
	 * @return array
	 */
	public static function query_args( $code ) {
		// WPML filters queries by the language set with switch_to().
		return 'polylang' === self::get_plugin() ? array( 'lang' => $code ) : array();
	}

	/**
	 * The translation of a post, page or term in a language.
	 *
	 * @param int    $id   Object ID.
	 * @param string $type Post type or taxonomy.
	 * @param string $code Language code.
	 * @param bool   $term Whether the ID is a term.
	 * @return int 0 when there is no translation.
	 */
	public static function translate( $id, $type, $code, $term = false ) {
		switch ( self::get_plugin() ) {
			case 'polylang':
				$translated = $term ? pll_get_term( $id, $code ) : pll_get_post( $id, $code );
				return absint( $translated );
			case 'wpml':
				return absint( apply_filters( 'wpml_object_id', $id, $type, false, $code ) );
		}
		return absint( $id );
	}
}
