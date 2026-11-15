<?php
/**
 * REST API.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Routes under /wp-json/botgate/v1/ for headless sites and automation.
 * Every route needs the same permission as Settings → BotGate.
 */
class BotGate_REST {

	const NAMESPACE_V1 = 'botgate/v1';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public static function register_routes() {
		$permission = array( __CLASS__, 'can_manage' );

		register_rest_route(
			self::NAMESPACE_V1,
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_status' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST, PUT, PATCH',
					'callback'            => array( __CLASS__, 'update_settings' ),
					'permission_callback' => $permission,
				),
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/bots',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_bots' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/bots/(?P<bot>[A-Za-z0-9._-]+)',
			array(
				'methods'             => 'POST, PUT, PATCH',
				'callback'            => array( __CLASS__, 'update_bot' ),
				'permission_callback' => $permission,
				'args'                => array(
					'access' => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array( 'allowed', 'blocked' ),
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/preset',
			array(
				'methods'             => 'POST, PUT, PATCH',
				'callback'            => array( __CLASS__, 'update_preset' ),
				'permission_callback' => $permission,
				'args'                => array(
					'preset' => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array_keys( BotGate_Bot_List::get_presets() ),
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/test',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'test_url' ),
				'permission_callback' => $permission,
				'args'                => array(
					'url' => array(
						'required' => true,
						'type'     => 'string',
					),
					'bot' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Permission callback.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /status: preset, counts, signals, file URLs and conflicts.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_status() {
		$settings = BotGate::get_settings();
		$blocked  = BotGate::get_blocked_map( $settings );

		return rest_ensure_response(
			array(
				'preset'    => $settings['preset'],
				'blocked'   => count( array_filter( $blocked ) ),
				'allowed'   => count( $blocked ) - count( array_filter( $blocked ) ),
				'signals'   => empty( $settings['signals']['enabled'] ) ? '' : BotGate_Robots::signals_value( $settings['signals'] ),
				'tdmrep'    => empty( $settings['tdmrep']['enabled'] ) ? '' : BotGate_Tdmrep::get_url(),
				'noai'      => BotGate_Noai::get_directives( $settings ),
				'ai_txt'    => empty( $settings['aitxt']['enabled'] ) ? '' : BotGate_Aitxt::get_url(),
				'llms_txt'  => BotGate_Llms::get_url(),
				'new_bots'  => BotGate_New_Bots::get_new(),
				'conflicts' => BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) ),
			)
		);
	}

	/**
	 * GET /settings.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( BotGate::get_settings() );
	}

	/**
	 * POST /settings: changes only the keys sent, through the settings screen's sanitizer.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_settings( $request ) {
		$input = $request->get_json_params();
		if ( ! is_array( $input ) || ! $input ) {
			$input = $request->get_body_params();
		}
		if ( ! is_array( $input ) || ! $input ) {
			return new WP_Error( 'botgate_empty', __( 'Send the settings to change as JSON.', 'anilsuwal-botgate' ), array( 'status' => 400 ) );
		}
		unset( $input['_tab'] );

		BotGate::update_settings( $input );
		return self::get_settings();
	}

	/**
	 * GET /bots.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_bots() {
		$settings = BotGate::get_settings();
		$blocked  = BotGate::get_blocked_map( $settings );
		$items    = array();

		foreach ( BotGate_Bot_List::get_bots( $settings['custom_bots'] ) as $token => $bot ) {
			$items[] = array(
				'bot'     => $token,
				'company' => $bot['company'],
				'purpose' => $bot['purpose'],
				'custom'  => $bot['custom'],
				'access'  => empty( $blocked[ $token ] ) ? 'allowed' : 'blocked',
				'docs'    => $bot['docs'],
			);
		}
		return rest_ensure_response( $items );
	}

	/**
	 * POST /bots/{bot}: allows or blocks one bot and switches to custom rules.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_bot( $request ) {
		$bot = (string) $request['bot'];
		if ( BotGate::set_access( array( $bot ), 'blocked' === $request['access'] ) ) {
			/* translators: %s: bot user agent. */
			return new WP_Error( 'botgate_unknown_bot', sprintf( __( 'Unknown bot: %s.', 'anilsuwal-botgate' ), $bot ), array( 'status' => 404 ) );
		}
		return self::get_bots();
	}

	/**
	 * POST /preset.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function update_preset( $request ) {
		BotGate::update_settings( array( 'preset' => (string) $request['preset'] ) );
		return self::get_bots();
	}

	/**
	 * GET /test?url=...&bot=...: whether bots may crawl a page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function test_url( $request ) {
		$path = BotGate_Robots_Tester::get_path( esc_url_raw( (string) $request['url'] ) );
		if ( false === $path ) {
			return new WP_Error( 'botgate_other_site', __( 'Enter a page on this site, such as /about/.', 'anilsuwal-botgate' ), array( 'status' => 400 ) );
		}
		$bot = BotGate_Bot_List::sanitize_token( (string) $request['bot'] );
		return rest_ensure_response( BotGate_Robots_Tester::check_all( $path, '' === $bot ? array() : array( $bot ) ) );
	}
}
