<?php
/**
 * Main loader.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers hooks and owns the settings option.
 */
class BotGate {

	const OPTION       = 'botgate_settings';
	const SETUP_OPTION = 'botgate_setup';

	/**
	 * Singleton instance.
	 *
	 * @var BotGate|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton.
	 *
	 * @return BotGate
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	/**
	 * Registers hooks.
	 */
	private function init() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		BotGate_Robots::init();
		BotGate_Llms::init();
		BotGate_Tdmrep::init();
		BotGate_Aitxt::init();
		BotGate_Noai::init();
		BotGate_History::init();
		BotGate_REST::init();
		BotGate_Site_Health::init();

		if ( is_admin() && class_exists( 'BotGate_Admin' ) ) {
			BotGate_Admin::init();
		}
	}

	/**
	 * Loads the translations bundled in /languages. Language packs from
	 * translate.wordpress.org in wp-content/languages/plugins take precedence.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'anilsuwal-botgate', false, dirname( plugin_basename( BOTGATE_FILE ) ) . '/languages' );
	}

	/**
	 * Activation: seed defaults and register the rewrite rules for the files BotGate serves.
	 *
	 * A new install also gets the setup wizard and starts with every shipped bot marked as seen.
	 */
	public static function activate() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::SETUP_OPTION, 'pending' );
			BotGate_New_Bots::mark_seen();
		}
		add_option( self::OPTION, self::get_defaults() );
		BotGate_Llms::add_rewrite_rule();
		BotGate_Tdmrep::add_rewrite_rule();
		BotGate_Aitxt::add_rewrite_rule();
		flush_rewrite_rules( false );
	}

	/**
	 * Deactivation: remove the rewrite rules.
	 */
	public static function deactivate() {
		BotGate_Llms::remove_rewrite_rule();
		BotGate_Tdmrep::remove_rewrite_rule();
		BotGate_Aitxt::remove_rewrite_rule();
		flush_rewrite_rules( false );
		BotGate_Llms::flush_cache();
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'preset'               => BotGate_Bot_List::PRESET_BALANCED,
			'blocked'              => BotGate_Bot_List::get_preset_blocked( BotGate_Bot_List::PRESET_BALANCED ),
			'custom_bots'          => array(),
			'paths'                => array(),
			'quick_paths'          => array(),
			'signals'              => array(
				'enabled'  => false,
				'search'   => 'yes',
				'ai_input' => 'yes',
				'ai_train' => 'no',
			),
			'tdmrep'               => array(
				'enabled' => false,
				'policy'  => '',
			),
			'noai'                 => array(
				'text'   => false,
				'images' => false,
			),
			'aitxt'                => array(
				'enabled' => false,
				'types'   => array_keys( BotGate_Aitxt::TYPES ),
			),
			'llms'                 => array(
				'site_name'          => '',
				'description'        => '',
				'pages'              => array(),
				'categories'         => array(),
				'post_types'         => array(),
				'links'              => array(),
				'exclude'            => array(),
				'sections'           => array(),
				'category_archives'  => false,
				'languages'          => false,
				'posts_per_category' => 10,
			),
			'warn_physical_robots' => true,
			'delete_on_uninstall'  => true,
		);
	}

	/**
	 * Saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		return self::normalize_settings( get_option( self::OPTION, array() ) );
	}

	/**
	 * Merges a stored settings value with the defaults, one level deep for grouped keys.
	 *
	 * @param mixed $saved Stored value.
	 * @return array
	 */
	public static function normalize_settings( $saved ) {
		$defaults = self::get_defaults();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, $defaults );
		foreach ( array( 'llms', 'signals', 'tdmrep', 'noai', 'aitxt' ) as $group ) {
			$settings[ $group ] = wp_parse_args(
				isset( $saved[ $group ] ) && is_array( $saved[ $group ] ) ? $saved[ $group ] : array(),
				$defaults[ $group ]
			);
		}

		foreach ( array( 'blocked', 'custom_bots', 'paths', 'quick_paths' ) as $list ) {
			if ( ! is_array( $settings[ $list ] ) ) {
				$settings[ $list ] = array();
			}
		}

		return $settings;
	}

	/**
	 * Effective blocked state for every bot, shipped and custom (token => bool).
	 *
	 * Bots added in a newer release that have no saved state follow the
	 * active preset, or their recommended default when in custom mode.
	 *
	 * @param array|null $settings Settings, or null to load them.
	 * @return array
	 */
	public static function get_blocked_map( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}

		$bots   = BotGate_Bot_List::get_bots( isset( $settings['custom_bots'] ) ? $settings['custom_bots'] : array() );
		$preset = $settings['preset'];
		if ( BotGate_Bot_List::PRESET_CUSTOM !== $preset && array_key_exists( $preset, BotGate_Bot_List::get_presets() ) ) {
			return BotGate_Bot_List::get_preset_blocked( $preset, $bots );
		}

		$defaults = BotGate_Bot_List::get_preset_blocked( BotGate_Bot_List::PRESET_BALANCED, $bots );
		$map      = array();
		foreach ( $defaults as $token => $default ) {
			$map[ $token ] = isset( $settings['blocked'][ $token ] ) ? (bool) $settings['blocked'][ $token ] : $default;
		}
		return $map;
	}

	/**
	 * Saves settings through the same sanitizer as the settings screen. Only
	 * the keys in $input change. Used by WP-CLI, the REST API and the admin actions.
	 *
	 * @param array $input Settings to change.
	 * @return bool Whether the option changed.
	 */
	public static function update_settings( array $input ) {
		if ( ! class_exists( 'BotGate_Admin' ) ) {
			require_once BOTGATE_DIR . 'includes/admin/class-admin.php';
		}
		return update_option( self::OPTION, BotGate_Admin::sanitize( $input ) );
	}

	/**
	 * Allows or blocks bots and switches the rules to custom.
	 *
	 * @param string[] $tokens  User agent tokens, matched case-insensitively.
	 * @param bool     $blocked Whether to block.
	 * @return string[] Tokens that are not on the list. Nothing is saved when there are any.
	 */
	public static function set_access( array $tokens, $blocked ) {
		$map     = self::get_blocked_map();
		$lookup  = array_change_key_case( array_combine( array_keys( $map ), array_keys( $map ) ) );
		$unknown = array();

		foreach ( $tokens as $token ) {
			$key = strtolower( (string) $token );
			if ( isset( $lookup[ $key ] ) ) {
				$map[ $lookup[ $key ] ] = (bool) $blocked;
			} else {
				$unknown[] = (string) $token;
			}
		}

		if ( ! $unknown ) {
			self::update_settings(
				array(
					'preset'  => BotGate_Bot_List::PRESET_CUSTOM,
					'blocked' => $map,
				)
			);
		}
		return $unknown;
	}

	/**
	 * Resets BotGate's settings to their defaults. Keys BotGate does not own,
	 * such as the Pro add-on's, are kept.
	 */
	public static function reset_settings() {
		$saved = get_option( self::OPTION, array() );

		BotGate_History::set_source( BotGate_History::SOURCE_RESET );
		self::update_settings( array_merge( is_array( $saved ) ? $saved : array(), self::get_defaults() ) );
		BotGate_History::set_source( '' );
		BotGate_New_Bots::mark_seen();
		BotGate_Llms::flush_cache();

		/**
		 * Fires after BotGate's settings are reset to their defaults.
		 */
		do_action( 'botgate_settings_reset' );
	}

	/**
	 * Whether the setup wizard is waiting to run.
	 *
	 * @return bool
	 */
	public static function needs_setup() {
		return 'pending' === get_option( self::SETUP_OPTION, '' );
	}

	/**
	 * Marks the setup wizard as finished or skipped.
	 */
	public static function finish_setup() {
		update_option( self::SETUP_OPTION, 'done' );
	}

	/**
	 * Sends a generated file with an ETag and Last-Modified date, or 304 Not
	 * Modified when the client already has this version. Ends the request.
	 *
	 * @param string $content      File content.
	 * @param string $content_type Content-Type header value.
	 * @param int    $modified     Unix time the content was generated, or 0 when unknown.
	 */
	public static function serve_file( $content, $content_type, $modified = 0 ) {
		$etag = '"' . md5( $content ) . '"';

		status_header( 200 );
		header( 'Content-Type: ' . $content_type );
		header( 'X-Content-Type-Options: nosniff' );
		// The file changes whenever the content does, so caches must check back, and get a 304 when nothing changed.
		header( 'Cache-Control: no-cache' );
		header( 'ETag: ' . $etag );
		if ( $modified > 0 ) {
			header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $modified ) . ' GMT' );
		}

		$if_none_match     = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) : '';
		$if_modified_since = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ) : '';
		if ( self::is_not_modified( $etag, $modified, $if_none_match, $if_modified_since ) ) {
			status_header( 304 );
			exit;
		}

		// Plain text or JSON built from sanitized settings and published content; HTML escaping would corrupt it.
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Whether a conditional request matches the current version (RFC 9110).
	 * If-None-Match takes precedence over If-Modified-Since.
	 *
	 * @param string $etag              Current ETag, quoted.
	 * @param int    $modified          Current Last-Modified time, or 0.
	 * @param string $if_none_match     If-None-Match request header, or ''.
	 * @param string $if_modified_since If-Modified-Since request header, or ''.
	 * @return bool
	 */
	public static function is_not_modified( $etag, $modified, $if_none_match, $if_modified_since ) {
		if ( '' !== $if_none_match ) {
			foreach ( explode( ',', $if_none_match ) as $tag ) {
				$tag = trim( $tag );
				// Weak tags compare equal, and servers that compress responses add a suffix such as -gzip.
				$tag = (string) preg_replace( array( '#^W/#', '/-(?:gzip|br|deflate|zstd)"$/' ), array( '', '"' ), $tag );
				if ( '*' === $tag || $etag === $tag ) {
					return true;
				}
			}
			return false;
		}

		if ( $modified > 0 && '' !== $if_modified_since ) {
			$since = strtotime( $if_modified_since );
			return false !== $since && $since >= $modified;
		}
		return false;
	}

	/**
	 * Whether the Pro add-on is active.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		return (bool) apply_filters( 'botgate_is_pro', defined( 'BOTGATE_PRO_VERSION' ) );
	}

	/**
	 * Upgrade link, or '' while Pro is not on sale.
	 *
	 * @return string
	 */
	public static function get_pro_url() {
		return (string) apply_filters( 'botgate_pro_url', BOTGATE_PRO_URL );
	}

	/**
	 * Whether to show Pro upgrade links and teasers: only when Pro is not
	 * active and there is a real page to send people to.
	 *
	 * @return bool
	 */
	public static function show_upsell() {
		return ! self::is_pro() && '' !== self::get_pro_url();
	}
}
