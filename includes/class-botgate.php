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

	const OPTION = 'botgate_settings';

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
	 * Activation: seed defaults and register the llms.txt rewrite rule.
	 */
	public static function activate() {
		add_option( self::OPTION, self::get_defaults() );
		BotGate_Llms::add_rewrite_rule();
		flush_rewrite_rules( false );
	}

	/**
	 * Deactivation: remove the llms.txt rewrite rule.
	 */
	public static function deactivate() {
		BotGate_Llms::remove_rewrite_rule();
		flush_rewrite_rules( false );
		delete_transient( BotGate_Llms::CACHE_KEY );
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
			'llms'                 => array(
				'site_name'          => '',
				'description'        => '',
				'pages'              => array(),
				'categories'         => array(),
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
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings         = wp_parse_args( $saved, $defaults );
		$settings['llms'] = wp_parse_args(
			isset( $saved['llms'] ) && is_array( $saved['llms'] ) ? $saved['llms'] : array(),
			$defaults['llms']
		);

		if ( ! is_array( $settings['blocked'] ) ) {
			$settings['blocked'] = array();
		}

		return $settings;
	}

	/**
	 * Effective blocked state for every known bot (token => bool).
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

		$preset = $settings['preset'];
		if ( BotGate_Bot_List::PRESET_CUSTOM !== $preset && array_key_exists( $preset, BotGate_Bot_List::get_presets() ) ) {
			return BotGate_Bot_List::get_preset_blocked( $preset );
		}

		$defaults = BotGate_Bot_List::get_preset_blocked( BotGate_Bot_List::PRESET_BALANCED );
		$map      = array();
		foreach ( $defaults as $token => $default ) {
			$map[ $token ] = isset( $settings['blocked'][ $token ] ) ? (bool) $settings['blocked'][ $token ] : $default;
		}
		return $map;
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
