<?php
/**
 * TDMRep: text and data mining reservation.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Publishes a TDM rights reservation (W3C TDMRep) in /.well-known/tdmrep.json,
 * an HTTP header and a meta tag. The opt-out format for text and data mining
 * used in the EU (DSM Directive, Article 4).
 */
class BotGate_Tdmrep {

	const QUERY_VAR = 'botgate_tdmrep';
	const REWRITE   = '^\.well-known/tdmrep\.json$';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'add_query_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 1 );
		add_action( 'send_headers', array( __CLASS__, 'send_headers' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_meta' ), 1 );
	}

	/**
	 * Adds the /.well-known/tdmrep.json rewrite rule.
	 */
	public static function add_rewrite_rule() {
		add_rewrite_rule( self::REWRITE, 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Removes the rewrite rule from the current request, before a flush on deactivation.
	 */
	public static function remove_rewrite_rule() {
		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite && isset( $wp_rewrite->extra_rules_top[ self::REWRITE ] ) ) {
			unset( $wp_rewrite->extra_rules_top[ self::REWRITE ] );
		}
	}

	/**
	 * Flushes rewrite rules once if ours is missing (plugin updates).
	 */
	public static function maybe_flush_rewrite_rules() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return;
		}
		$rules = get_option( 'rewrite_rules' );
		if ( is_array( $rules ) && ! isset( $rules[ self::REWRITE ] ) ) {
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Registers the query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Saved TDMRep settings when the reservation is on.
	 *
	 * @return array|null [ 'policy' => string ], or null when off.
	 */
	public static function get_reservation() {
		$settings = BotGate::get_settings();
		return empty( $settings['tdmrep']['enabled'] ) ? null : $settings['tdmrep'];
	}

	/**
	 * Public URL of tdmrep.json.
	 *
	 * @return string
	 */
	public static function get_url() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return add_query_arg( self::QUERY_VAR, '1', home_url( '/' ) );
		}
		return home_url( '/.well-known/tdmrep.json' );
	}

	/**
	 * tdmrep.json content: one rule that covers the whole site.
	 *
	 * @param array $tdmrep TDMRep settings.
	 * @return string
	 */
	public static function build_json( array $tdmrep ) {
		$entry = array(
			'location'        => trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) . '*',
			'tdm-reservation' => 1,
		);
		if ( ! empty( $tdmrep['policy'] ) ) {
			$entry['tdm-policy'] = $tdmrep['policy'];
		}
		return wp_json_encode( array( $entry ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
	}

	/**
	 * Outputs tdmrep.json, or a 404 while the reservation is off.
	 */
	public static function serve() {
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		$tdmrep = self::get_reservation();
		if ( null === $tdmrep ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Access-Control-Allow-Origin: *' );

		// JSON built by wp_json_encode() from sanitized settings.
		echo self::build_json( $tdmrep ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Adds the tdm-reservation header to front-end responses.
	 */
	public static function send_headers() {
		$tdmrep = self::get_reservation();
		if ( null === $tdmrep || headers_sent() ) {
			return;
		}
		header( 'tdm-reservation: 1' );
		if ( ! empty( $tdmrep['policy'] ) ) {
			header( 'tdm-policy: ' . esc_url_raw( $tdmrep['policy'] ) );
		}
	}

	/**
	 * Prints the tdm-reservation meta tag.
	 */
	public static function print_meta() {
		$tdmrep = self::get_reservation();
		if ( null === $tdmrep ) {
			return;
		}
		echo '<meta name="tdm-reservation" content="1">' . "\n";
		if ( ! empty( $tdmrep['policy'] ) ) {
			echo '<meta name="tdm-policy" content="' . esc_url( $tdmrep['policy'] ) . '">' . "\n";
		}
	}
}
