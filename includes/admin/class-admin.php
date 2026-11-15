<?php
/**
 * Admin settings screen.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings → BotGate: menu, tabs, Settings API and assets.
 */
class BotGate_Admin {

	const PAGE  = 'botgate';
	const GROUP = 'botgate';

	/**
	 * Admin screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Whether the saved notice was already added (sanitize can run twice per request).
	 *
	 * @var bool
	 */
	private static $notice_added = false;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_botgate_llms_preview', array( 'BotGate_Llms', 'ajax_preview' ) );
		add_action( 'wp_ajax_botgate_robots_test', array( 'BotGate_Robots_Tester', 'ajax_test' ) );
		add_action( 'wp_ajax_botgate_live_check', array( 'BotGate_Live_Check', 'ajax_check' ) );
		add_action( 'admin_post_botgate_reset', array( __CLASS__, 'handle_reset' ) );
		add_action( 'admin_post_botgate_dismiss_new_bots', array( __CLASS__, 'handle_dismiss_new_bots' ) );
		add_action( 'admin_post_botgate_skip_setup', array( __CLASS__, 'handle_skip_setup' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_dashboard_widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BOTGATE_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'removable_query_args', array( __CLASS__, 'removable_query_args' ) );
	}

	/**
	 * Removes BotGate's one-time notice flag from the address bar after it shows.
	 *
	 * @param string[] $args Query args.
	 * @return string[]
	 */
	public static function removable_query_args( $args ) {
		$args[] = 'botgate_notice';
		return $args;
	}

	/**
	 * Adds Settings → BotGate.
	 */
	public static function add_menu() {
		self::$hook = (string) add_options_page(
			__( 'BotGate – AI Crawler Control', 'anilsuwal-botgate' ),
			__( 'BotGate', 'anilsuwal-botgate' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Registers the settings option.
	 */
	public static function register_setting() {
		register_setting(
			self::GROUP,
			BotGate::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => BotGate::get_defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::tab_url( 'bots' ) ),
				esc_html__( 'Settings', 'anilsuwal-botgate' )
			)
		);
		return $links;
	}

	/**
	 * Tabs.
	 *
	 * @return array Slug => [ 'label' => string, 'pro' => bool ].
	 */
	public static function get_tabs() {
		$tabs = array(
			'bots'     => array(
				'label' => __( 'AI Bots', 'anilsuwal-botgate' ),
				'pro'   => false,
			),
			'llms'     => array(
				'label' => __( 'llms.txt', 'anilsuwal-botgate' ),
				'pro'   => false,
			),
			'log'      => array(
				'label' => __( 'Visit log', 'anilsuwal-botgate' ),
				'pro'   => true,
			),
			'settings' => array(
				'label' => __( 'Settings', 'anilsuwal-botgate' ),
				'pro'   => false,
			),
		);

		// The free Visit log tab only describes the Pro feature; hide it while there is nothing to link to.
		if ( ! BotGate::is_pro() && ! BotGate::show_upsell() ) {
			unset( $tabs['log'] );
		}

		/**
		 * Filters the admin tabs. Render a custom tab with the
		 * 'botgate_render_tab_{slug}' action.
		 *
		 * @param array $tabs Tabs.
		 */
		return (array) apply_filters( 'botgate_admin_tabs', $tabs );
	}

	/**
	 * Current tab slug.
	 *
	 * @return string
	 */
	public static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'bots';
		// The setup wizard is a screen of its own, outside the tab bar.
		return 'setup' === $tab || array_key_exists( $tab, self::get_tabs() ) ? $tab : 'bots';
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	public static function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => self::PAGE,
				'tab'  => $tab,
			),
			admin_url( 'options-general.php' )
		);
	}

	/**
	 * Loads CSS and JS on the BotGate screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'index.php' === $hook && current_user_can( 'manage_options' ) ) {
			// The dashboard widget only needs the styles.
			wp_enqueue_style( 'botgate-admin', BOTGATE_URL . 'assets/css/admin.css', array(), BOTGATE_VERSION );
			return;
		}
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}

		wp_enqueue_style( 'botgate-admin', BOTGATE_URL . 'assets/css/admin.css', array(), BOTGATE_VERSION );
		wp_enqueue_script( 'botgate-admin', BOTGATE_URL . 'assets/js/admin.js', array(), BOTGATE_VERSION, true );

		$quick = array();
		foreach ( BotGate_Robots::get_quick_paths() as $key => $rule ) {
			$quick[ $key ] = $rule['paths'];
		}

		$presets = array();
		foreach ( array_keys( BotGate_Bot_List::get_presets() ) as $preset ) {
			$presets[ $preset ] = BotGate_Bot_List::get_preset_blocked( $preset );
		}

		wp_localize_script(
			'botgate-admin',
			'botgateAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'botgate_llms_preview' ),
				'testNonce'     => wp_create_nonce( 'botgate_robots_test' ),
				'liveNonce'     => wp_create_nonce( 'botgate_live_check' ),
				'presets'       => $presets,
				'quickPaths'    => $quick,
				'signalPresets' => self::get_signal_presets(),
				'inherit'       => BotGate_Robots::get_global_rules( BotGate_Robots::get_virtual_robots() ),
				'maxPaths'      => BotGate_Robots::MAX_PATHS,
				'maxPathLength' => BotGate_Robots::MAX_PATH_LEN,
				'maxCustomBots' => BotGate_Bot_List::MAX_CUSTOM,
				'begin'         => BotGate_Robots::BEGIN,
				'end'           => BotGate_Robots::END,
				'empty'         => BotGate_Robots::NONE_BLOCKED,
				'downloadName'  => 'botgate-robots.txt',
				'i18n'          => array(
					'allowed'      => __( 'Allowed', 'anilsuwal-botgate' ),
					'blocked'      => __( 'Blocked', 'anilsuwal-botgate' ),
					/* translators: %d: number of characters typed. */
					'chars'        => __( '%d / 300 characters', 'anilsuwal-botgate' ),
					'previewError' => __( 'Could not refresh the preview. Your settings are not affected.', 'anilsuwal-botgate' ),
					'unsaved'      => __( 'You have unsaved changes.', 'anilsuwal-botgate' ),
					'botEmpty'     => __( 'Enter a user agent, such as ExampleBot.', 'anilsuwal-botgate' ),
					/* translators: %s: bot user agent, e.g. ExampleBot. */
					'botExists'    => __( '%s is already in the list.', 'anilsuwal-botgate' ),
					/* translators: %d: maximum number of bots. */
					'botLimit'     => __( 'You can add up to %d bots.', 'anilsuwal-botgate' ),
					/* translators: %s: bot user agent, e.g. ExampleBot. */
					'botAdded'     => __( '%s added. Save changes to update robots.txt.', 'anilsuwal-botgate' ),
					/* translators: %s: bot user agent, e.g. ExampleBot. */
					'allowBot'     => __( 'Allow %s', 'anilsuwal-botgate' ),
					/* translators: %s: bot user agent, e.g. ExampleBot. */
					'removeBot'    => __( 'Remove %s', 'anilsuwal-botgate' ),
					'copied'       => __( 'Rules copied.', 'anilsuwal-botgate' ),
					'copyError'    => __( 'Could not copy. Select the rules and copy them by hand.', 'anilsuwal-botgate' ),
					/* translators: %s: robots.txt rule, e.g. "Disallow: /members/". */
					'testAllowed'  => __( 'Allowed by %s', 'anilsuwal-botgate' ),
					/* translators: %s: robots.txt rule, e.g. "Disallow: /members/". */
					'testBlocked'  => __( 'Blocked by %s', 'anilsuwal-botgate' ),
					'testNoRule'   => __( 'Allowed: no rule matches this page.', 'anilsuwal-botgate' ),
					'testPhysical' => __( 'Checked against the physical robots.txt file.', 'anilsuwal-botgate' ),
					'testError'    => __( 'Could not run the test.', 'anilsuwal-botgate' ),
					/* translators: 1: number of bots allowed. 2: number of bots blocked. */
					'testSummary'  => __( '%1$d allowed, %2$d blocked on this page.', 'anilsuwal-botgate' ),
					'testNoMatch'  => __( 'No rule matches', 'anilsuwal-botgate' ),
					'colBot'       => __( 'Bot', 'anilsuwal-botgate' ),
					'colResult'    => __( 'Result', 'anilsuwal-botgate' ),
					/* translators: 1: number of bots shown. 2: number of bots in the list. */
					'showing'      => __( 'Showing %1$d of %2$d bots', 'anilsuwal-botgate' ),
					'liveChecking' => __( 'Checking your live robots.txt...', 'anilsuwal-botgate' ),
					'liveError'    => __( 'Could not run the check.', 'anilsuwal-botgate' ),
					/* translators: %s: robots.txt URL. */
					'liveChecked'  => __( 'Checked %s', 'anilsuwal-botgate' ),
					'resetConfirm' => __( 'Reset all BotGate settings to their defaults? This cannot be undone.', 'anilsuwal-botgate' ),
					/* translators: %s: section heading, e.g. "Pages". */
					'moveUp'       => __( 'Move %s up', 'anilsuwal-botgate' ),
					/* translators: %s: section heading, e.g. "Pages". */
					'moveDown'     => __( 'Move %s down', 'anilsuwal-botgate' ),
					/* translators: 1: section heading, e.g. "Pages". 2: position. 3: number of sections. */
					'moved'        => __( '%1$s moved to position %2$d of %3$d.', 'anilsuwal-botgate' ),
					/* translators: 1: step number. 2: number of steps. */
					'stepOf'       => __( 'Step %1$d of %2$d', 'anilsuwal-botgate' ),
				),
				'llmsSections'  => 'llms' === self::current_tab() ? BotGate_Llms::get_section_titles() : array(),
			)
		);
	}

	/**
	 * Sanitizes the settings option.
	 *
	 * Each tab posts a hidden '_tab' field so only that tab's keys change.
	 * Without it (programmatic update_option), every known key is sanitized.
	 *
	 * @param mixed $input Raw value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$current = BotGate::get_settings();
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$tab    = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$output = $current;
		unset( $output['_tab'] );

		if ( '' === $tab || 'bots' === $tab ) {
			$output = self::sanitize_bots( $input, $output, $tab );
		}
		if ( 'bots' === $tab ) {
			// The table showed every bot, so none is new any more.
			BotGate_New_Bots::mark_seen();
		}
		if ( '' === $tab || 'llms' === $tab ) {
			$output = self::sanitize_llms( $input, $output, $tab );
			BotGate_Llms::flush_cache();
		}
		if ( 'setup' === $tab ) {
			$output = self::sanitize_setup( $input, $output );
		}
		if ( 'settings' === $tab ) {
			$output['warn_physical_robots'] = ! empty( $input['warn_physical_robots'] );
			$output['delete_on_uninstall']  = ! empty( $input['delete_on_uninstall'] );
		} elseif ( '' === $tab ) {
			foreach ( array( 'warn_physical_robots', 'delete_on_uninstall' ) as $key ) {
				if ( isset( $input[ $key ] ) ) {
					$output[ $key ] = (bool) $input[ $key ];
				}
			}
		}

		if ( '' !== $tab && ! self::$notice_added ) {
			self::$notice_added = true;
			add_settings_error(
				BotGate::OPTION,
				'botgate_saved',
				self::saved_message( $tab ),
				'success'
			);
		}

		/**
		 * Filters sanitized settings. Lets the Pro add-on store its own keys.
		 *
		 * @param array  $output  Sanitized settings.
		 * @param array  $input   Raw input.
		 * @param string $tab     Tab that was saved, or '' for a programmatic update.
		 */
		return (array) apply_filters( 'botgate_sanitize_settings', $output, $input, $tab );
	}

	/**
	 * Sanitizes bot access settings.
	 *
	 * @param array  $input  Raw input.
	 * @param array  $output Settings so far.
	 * @param string $tab    Tab that was saved, or '' for a programmatic update.
	 * @return array
	 */
	private static function sanitize_bots( array $input, array $output, $tab ) {
		// On the AI Bots tab an empty list or unticked box is not submitted at all, so an absent key means "none".
		// A programmatic update only changes what it sends.
		$on_tab = 'bots' === $tab;

		if ( $on_tab || isset( $input['custom_bots'] ) ) {
			$output['custom_bots'] = BotGate_Bot_List::sanitize_custom_bots( isset( $input['custom_bots'] ) ? $input['custom_bots'] : array() );
		}
		if ( $on_tab || isset( $input['paths'] ) ) {
			$output['paths'] = BotGate_Robots::sanitize_paths( isset( $input['paths'] ) ? $input['paths'] : array() );
		}
		if ( $on_tab || isset( $input['quick_paths'] ) ) {
			$raw = isset( $input['quick_paths'] ) ? array_map( 'sanitize_key', (array) $input['quick_paths'] ) : array();

			$output['quick_paths'] = array_values( array_intersect( array_keys( BotGate_Robots::get_quick_paths() ), $raw ) );
		}
		if ( $on_tab || isset( $input['signals'] ) ) {
			$raw = isset( $input['signals'] ) && is_array( $input['signals'] ) ? $input['signals'] : array();

			$output['signals']['enabled'] = $on_tab || isset( $raw['enabled'] ) ? ! empty( $raw['enabled'] ) : (bool) $output['signals']['enabled'];
			foreach ( array_keys( BotGate_Robots::SIGNALS ) as $key ) {
				if ( isset( $raw[ $key ] ) ) {
					$output['signals'][ $key ] = in_array( $raw[ $key ], array( 'yes', 'no', '' ), true ) ? $raw[ $key ] : '';
				}
			}
		}
		if ( $on_tab || isset( $input['tdmrep'] ) ) {
			$raw    = isset( $input['tdmrep'] ) && is_array( $input['tdmrep'] ) ? $input['tdmrep'] : array();
			$policy = isset( $raw['policy'] ) ? trim( (string) $raw['policy'] ) : $output['tdmrep']['policy'];

			$output['tdmrep'] = array(
				'enabled' => $on_tab || isset( $raw['enabled'] ) ? ! empty( $raw['enabled'] ) : (bool) $output['tdmrep']['enabled'],
				'policy'  => preg_match( '#^https?://#i', $policy ) ? esc_url_raw( $policy, array( 'http', 'https' ) ) : '',
			);
		}
		if ( $on_tab || isset( $input['noai'] ) ) {
			$raw = isset( $input['noai'] ) && is_array( $input['noai'] ) ? $input['noai'] : array();
			foreach ( array( 'text', 'images' ) as $key ) {
				$output['noai'][ $key ] = $on_tab || isset( $raw[ $key ] ) ? ! empty( $raw[ $key ] ) : (bool) $output['noai'][ $key ];
			}
		}
		if ( $on_tab || isset( $input['aitxt'] ) ) {
			$raw = isset( $input['aitxt'] ) && is_array( $input['aitxt'] ) ? $input['aitxt'] : array();

			$output['aitxt']['enabled'] = $on_tab || isset( $raw['enabled'] ) ? ! empty( $raw['enabled'] ) : (bool) $output['aitxt']['enabled'];
			if ( $on_tab || isset( $raw['types'] ) ) {
				$output['aitxt']['types'] = BotGate_Aitxt::sanitize_types( isset( $raw['types'] ) ? $raw['types'] : array() );
			}
		}

		if ( ! isset( $input['preset'] ) && ! isset( $input['blocked'] ) ) {
			return $output;
		}
		$bots = BotGate_Bot_List::get_bots( $output['custom_bots'] );

		$valid  = array_merge( array_keys( BotGate_Bot_List::get_presets() ), array( BotGate_Bot_List::PRESET_CUSTOM ) );
		$preset = isset( $input['preset'] ) ? sanitize_key( $input['preset'] ) : BotGate_Bot_List::PRESET_CUSTOM;
		if ( ! in_array( $preset, $valid, true ) ) {
			$preset = BotGate_Bot_List::PRESET_CUSTOM;
		}

		if ( BotGate_Bot_List::PRESET_CUSTOM === $preset ) {
			$raw     = isset( $input['blocked'] ) && is_array( $input['blocked'] ) ? $input['blocked'] : array();
			$blocked = array();
			foreach ( $bots as $token => $bot ) {
				if ( isset( $raw[ $token ] ) ) {
					$blocked[ $token ] = ! empty( $raw[ $token ] );
				} elseif ( isset( $output['blocked'][ $token ] ) ) {
					$blocked[ $token ] = (bool) $output['blocked'][ $token ];
				} else {
					$blocked[ $token ] = $bot['default_blocked'];
				}
			}
		} else {
			$blocked = BotGate_Bot_List::get_preset_blocked( $preset, $bots );
		}

		$output['preset']  = $preset;
		$output['blocked'] = $blocked;
		return $output;
	}

	/**
	 * Sanitizes llms.txt settings.
	 *
	 * @param array  $input  Raw input.
	 * @param array  $output Settings so far.
	 * @param string $tab    Tab that was saved, or '' for a programmatic update.
	 * @return array
	 */
	private static function sanitize_llms( array $input, array $output, $tab ) {
		if ( ! isset( $input['llms'] ) || ! is_array( $input['llms'] ) ) {
			return $output;
		}
		$raw    = $input['llms'];
		$llms   = $output['llms'];
		$on_tab = 'llms' === $tab;

		if ( isset( $raw['site_name'] ) ) {
			$llms['site_name'] = sanitize_text_field( $raw['site_name'] );
		}
		if ( isset( $raw['description'] ) ) {
			$llms['description'] = sanitize_textarea_field( $raw['description'] );
		}

		// On the llms.txt tab unchecked boxes and groups are not submitted at all, so an absent key means "none".
		// A programmatic update only changes what it sends.
		if ( $on_tab || isset( $raw['pages'] ) ) {
			$llms['pages'] = isset( $raw['pages'] ) ? self::sanitize_ids( $raw['pages'] ) : array();
		}
		if ( $on_tab || isset( $raw['categories'] ) ) {
			$llms['categories'] = isset( $raw['categories'] ) ? self::sanitize_ids( $raw['categories'] ) : array();
		}
		if ( $on_tab || isset( $raw['post_types'] ) ) {
			$llms['post_types'] = isset( $raw['post_types'] )
				? array_values( array_intersect( array_map( 'sanitize_key', (array) $raw['post_types'] ), array_keys( BotGate_Llms::get_post_types() ) ) )
				: array();
		}
		if ( $on_tab || isset( $raw['sections'] ) ) {
			$llms['sections'] = BotGate_Llms::sanitize_sections( isset( $raw['sections'] ) ? $raw['sections'] : array() );
		}
		foreach ( array( 'category_archives', 'languages' ) as $key ) {
			if ( $on_tab || isset( $raw[ $key ] ) ) {
				$llms[ $key ] = ! empty( $raw[ $key ] );
			}
		}

		if ( isset( $raw['links'] ) ) {
			$llms['links'] = BotGate_Llms::sanitize_links( $raw['links'] );
		}
		if ( isset( $raw['exclude'] ) ) {
			$llms['exclude'] = BotGate_Llms::sanitize_exclude( $raw['exclude'] );
		}

		if ( isset( $raw['posts_per_category'] ) ) {
			$llms['posts_per_category'] = max( 1, min( BotGate_Llms::MAX_PER_CAT, absint( $raw['posts_per_category'] ) ) );
		}

		$output['llms'] = $llms;
		return $output;
	}

	/**
	 * Sanitizes the setup wizard: a preset, the usage signals it suggests, and
	 * the llms.txt description and pages. Other settings are kept.
	 *
	 * @param array $input  Raw input.
	 * @param array $output Settings so far.
	 * @return array
	 */
	private static function sanitize_setup( array $input, array $output ) {
		$presets = self::get_signal_presets();
		$preset  = isset( $input['preset'] ) && isset( $presets[ $input['preset'] ] ) ? $input['preset'] : BotGate_Bot_List::PRESET_BALANCED;

		$output = self::sanitize_bots( array( 'preset' => $preset ), $output, '' );

		$output['signals']            = array_merge( $output['signals'], $presets[ $preset ] );
		$output['signals']['enabled'] = ! empty( $input['signals']['enabled'] );
		$output['tdmrep']['enabled']  = ! empty( $input['tdmrep']['enabled'] );
		$output['noai']               = array(
			'text'   => ! empty( $input['noai'] ),
			'images' => ! empty( $input['noai'] ),
		);

		$raw = isset( $input['llms'] ) && is_array( $input['llms'] ) ? $input['llms'] : array();
		if ( isset( $raw['description'] ) ) {
			$output['llms']['description'] = sanitize_textarea_field( $raw['description'] );
		}
		$output['llms']['pages'] = isset( $raw['pages'] ) ? self::sanitize_ids( $raw['pages'] ) : array();

		BotGate::finish_setup();
		BotGate_New_Bots::mark_seen();
		BotGate_History::set_source( BotGate_History::SOURCE_SETUP );
		BotGate_Llms::flush_cache();
		return $output;
	}

	/**
	 * Content signal values each preset suggests. The AI Bots screen applies
	 * them together with the preset's bot switches.
	 *
	 * @return array Preset => [ signal key => 'yes'|'no' ].
	 */
	public static function get_signal_presets() {
		return array(
			BotGate_Bot_List::PRESET_BALANCED  => array(
				'search'   => 'yes',
				'ai_input' => 'yes',
				'ai_train' => 'no',
			),
			BotGate_Bot_List::PRESET_BLOCK_ALL => array(
				'search'   => 'yes',
				'ai_input' => 'no',
				'ai_train' => 'no',
			),
			BotGate_Bot_List::PRESET_ALLOW_ALL => array(
				'search'   => 'yes',
				'ai_input' => 'yes',
				'ai_train' => 'yes',
			),
		);
	}

	/**
	 * Positive, unique integer IDs.
	 *
	 * @param mixed $ids Raw IDs.
	 * @return int[]
	 */
	private static function sanitize_ids( $ids ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	}

	/**
	 * Notice shown after saving a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	private static function saved_message( $tab ) {
		switch ( $tab ) {
			case 'bots':
				return __( 'Settings saved. Your robots.txt is updated.', 'anilsuwal-botgate' );
			case 'llms':
				return __( 'Settings saved. Your llms.txt is regenerated.', 'anilsuwal-botgate' );
			case 'setup':
				return __( 'BotGate is set up. Your robots.txt and llms.txt are updated.', 'anilsuwal-botgate' );
			default:
				return __( 'Settings saved.', 'anilsuwal-botgate' );
		}
	}

	/**
	 * Renders the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab      = self::current_tab();
		$tabs     = self::get_tabs();
		$settings = BotGate::get_settings();
		$is_pro      = BotGate::is_pro();
		$show_upsell = BotGate::show_upsell();

		echo '<div class="wrap botgate-wrap">';
		include BOTGATE_DIR . 'includes/admin/views/header.php';
		if ( 'setup' !== $tab ) {
			include BOTGATE_DIR . 'includes/admin/views/notices.php';
		}

		echo '<div class="botgate-tab-panel" id="botgate-tab-' . esc_attr( $tab ) . '">';
		if ( has_action( 'botgate_render_tab_' . $tab ) ) {
			/**
			 * Renders a tab. Used by the Pro add-on and custom tabs.
			 *
			 * @param array $settings Settings.
			 */
			do_action( 'botgate_render_tab_' . $tab, $settings );
		} else {
			$view = BOTGATE_DIR . 'includes/admin/views/tab-' . $tab . '.php';
			if ( file_exists( $view ) ) {
				include $view;
			}
		}
		echo '</div></div>';
	}

	/**
	 * Settings → BotGate → Settings: resets every setting.
	 */
	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'anilsuwal-botgate' ), 403 );
		}
		check_admin_referer( 'botgate_reset' );

		BotGate::reset_settings();
		wp_safe_redirect( add_query_arg( 'botgate_notice', 'reset', self::tab_url( 'settings' ) ) );
		exit;
	}

	/**
	 * Dismisses the notice about bots added by an update.
	 */
	public static function handle_dismiss_new_bots() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'anilsuwal-botgate' ), 403 );
		}
		check_admin_referer( 'botgate_dismiss_new_bots' );

		BotGate_New_Bots::mark_seen();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::tab_url( 'bots' ) );
		exit;
	}

	/**
	 * Skips the setup wizard.
	 */
	public static function handle_skip_setup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'anilsuwal-botgate' ), 403 );
		}
		check_admin_referer( 'botgate_skip_setup' );

		BotGate::finish_setup();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::tab_url( 'bots' ) );
		exit;
	}

	/**
	 * Link that runs an admin-post action.
	 *
	 * @param string $action Action name, also used for the nonce.
	 * @return string
	 */
	public static function action_url( $action ) {
		return wp_nonce_url( add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) ), $action );
	}

	/**
	 * Invites a new install to the setup wizard, on the Dashboard and Plugins screens.
	 */
	public static function setup_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( 'manage_options' ) || ! BotGate::needs_setup() ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p><strong><?php esc_html_e( 'BotGate is active.', 'anilsuwal-botgate' ); ?></strong> <?php esc_html_e( 'Choose how AI bots may use your site in three short steps. Until then, the recommended preset is on: AI training bots are blocked, AI search is allowed.', 'anilsuwal-botgate' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::tab_url( 'setup' ) ); ?>"><?php esc_html_e( 'Start setup', 'anilsuwal-botgate' ); ?></a>
				<a class="button" href="<?php echo esc_url( self::action_url( 'botgate_skip_setup' ) ); ?>"><?php esc_html_e( 'Skip setup', 'anilsuwal-botgate' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Adds the BotGate widget to the Dashboard.
	 */
	public static function add_dashboard_widget() {
		if ( current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget( 'botgate_status', __( 'BotGate – AI Crawler Control', 'anilsuwal-botgate' ), array( __CLASS__, 'render_dashboard_widget' ) );
		}
	}

	/**
	 * Renders the Dashboard widget.
	 */
	public static function render_dashboard_widget() {
		$settings    = BotGate::get_settings();
		$show_upsell = BotGate::show_upsell();
		include BOTGATE_DIR . 'includes/admin/views/dashboard-widget.php';
	}

	/**
	 * Highlights a code preview. Keep in sync with highlight() in assets/js/admin.js.
	 *
	 * @param string $text Plain text.
	 * @param string $type 'robots' or 'markdown'.
	 * @return string Safe HTML.
	 */
	public static function highlight( $text, $type ) {
		$lines = explode( "\n", rtrim( (string) $text, "\n" ) );
		$html  = array();

		foreach ( $lines as $line ) {
			if ( 'robots' === $type ) {
				if ( 0 === strpos( $line, '#' ) ) {
					$html[] = '<span class="botgate-code-comment">' . esc_html( $line ) . '</span>';
				} elseif ( 0 === stripos( $line, 'User-agent:' ) ) {
					$html[] = esc_html( 'User-agent: ' ) . '<span class="botgate-code-hl">' . esc_html( trim( substr( $line, 11 ) ) ) . '</span>';
				} else {
					$html[] = esc_html( $line );
				}
			} elseif ( 0 === strpos( $line, '#' ) ) {
				$html[] = '<span class="botgate-code-hl">' . esc_html( $line ) . '</span>';
			} elseif ( 0 === strpos( $line, '>' ) ) {
				$html[] = '<span class="botgate-code-comment">' . esc_html( $line ) . '</span>';
			} else {
				$html[] = esc_html( $line );
			}
		}

		return implode( "\n", $html );
	}

	/**
	 * Gate logo mark.
	 *
	 * @return string SVG markup.
	 */
	public static function logo_svg() {
		return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 21V4"/><path d="M20 21V4"/><path d="M4 8h16"/><path d="M4 15h16"/><path d="M9 8v7"/><path d="M15 8v7"/><path d="M2 21h20"/></svg>';
	}

	/**
	 * Pro badge.
	 *
	 * @return string HTML.
	 */
	public static function pro_badge() {
		return '<span class="botgate-badge botgate-badge-pro">' . esc_html__( 'PRO', 'anilsuwal-botgate' ) . '</span>';
	}
}
