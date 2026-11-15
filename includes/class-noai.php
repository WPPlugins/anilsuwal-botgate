<?php
/**
 * Site-wide noai and noimageai directives.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds "noai" and "noimageai" to every page, as a robots meta tag and an
 * X-Robots-Tag header. They are not part of a standard and few crawlers read
 * them, so they complement robots.txt rather than replace it.
 */
class BotGate_Noai {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'send_headers', array( __CLASS__, 'send_headers' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_meta' ), 1 );
	}

	/**
	 * Directives from the settings.
	 *
	 * @param array|null $settings Settings, or null to load them.
	 * @return string e.g. "noai, noimageai", or '' when off.
	 */
	public static function get_directives( $settings = null ) {
		if ( null === $settings ) {
			$settings = BotGate::get_settings();
		}

		$directives = array();
		if ( ! empty( $settings['noai']['text'] ) ) {
			$directives[] = 'noai';
		}
		if ( ! empty( $settings['noai']['images'] ) ) {
			$directives[] = 'noimageai';
		}
		return implode( ', ', $directives );
	}

	/**
	 * Adds the X-Robots-Tag header to front-end responses.
	 */
	public static function send_headers() {
		$directives = self::get_directives();
		if ( '' === $directives || headers_sent() ) {
			return;
		}
		header( 'X-Robots-Tag: ' . $directives, false );
	}

	/**
	 * Prints the robots meta tag. A second robots tag is fine: crawlers
	 * combine them, and this one works whichever SEO plugin prints the first.
	 */
	public static function print_meta() {
		$directives = self::get_directives();
		if ( '' === $directives ) {
			return;
		}
		echo '<meta name="robots" content="' . esc_attr( $directives ) . '">' . "\n";
	}
}
