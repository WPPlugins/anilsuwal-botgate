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
		add_filter( 'plugin_action_links_' . plugin_basename( BOTGATE_FILE ), array( __CLASS__, 'action_links' ) );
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
		return array_key_exists( $tab, self::get_tabs() ) ? $tab : 'bots';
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
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}

		wp_enqueue_style( 'botgate-admin', BOTGATE_URL . 'assets/css/admin.css', array(), BOTGATE_VERSION );
		wp_enqueue_script( 'botgate-admin', BOTGATE_URL . 'assets/js/admin.js', array(), BOTGATE_VERSION, true );

		$presets = array();
		foreach ( array_keys( BotGate_Bot_List::get_presets() ) as $preset ) {
			$presets[ $preset ] = BotGate_Bot_List::get_preset_blocked( $preset );
		}

		wp_localize_script(
			'botgate-admin',
			'botgateAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'botgate_llms_preview' ),
				'presets' => $presets,
				'begin'   => BotGate_Robots::BEGIN,
				'end'     => BotGate_Robots::END,
				'empty'   => BotGate_Robots::NONE_BLOCKED,
				'i18n'    => array(
					'allowed'      => __( 'Allowed', 'anilsuwal-botgate' ),
					'blocked'      => __( 'Blocked', 'anilsuwal-botgate' ),
					/* translators: %d: number of characters typed. */
					'chars'        => __( '%d / 300 characters', 'anilsuwal-botgate' ),
					'previewError' => __( 'Could not refresh the preview. Your settings are not affected.', 'anilsuwal-botgate' ),
					'unsaved'      => __( 'You have unsaved changes.', 'anilsuwal-botgate' ),
				),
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
			$output = self::sanitize_bots( $input, $output );
		}
		if ( '' === $tab || 'llms' === $tab ) {
			$output = self::sanitize_llms( $input, $output );
			BotGate_Llms::flush_cache();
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
	 * @param array $input  Raw input.
	 * @param array $output Settings so far.
	 * @return array
	 */
	private static function sanitize_bots( array $input, array $output ) {
		if ( ! isset( $input['preset'] ) && ! isset( $input['blocked'] ) ) {
			return $output;
		}

		$valid  = array_merge( array_keys( BotGate_Bot_List::get_presets() ), array( BotGate_Bot_List::PRESET_CUSTOM ) );
		$preset = isset( $input['preset'] ) ? sanitize_key( $input['preset'] ) : BotGate_Bot_List::PRESET_CUSTOM;
		if ( ! in_array( $preset, $valid, true ) ) {
			$preset = BotGate_Bot_List::PRESET_CUSTOM;
		}

		if ( BotGate_Bot_List::PRESET_CUSTOM === $preset ) {
			$raw     = isset( $input['blocked'] ) && is_array( $input['blocked'] ) ? $input['blocked'] : array();
			$blocked = array();
			foreach ( array_keys( BotGate_Bot_List::get_bots() ) as $token ) {
				$blocked[ $token ] = isset( $raw[ $token ] )
					? ! empty( $raw[ $token ] )
					: ! empty( $output['blocked'][ $token ] );
			}
		} else {
			$blocked = BotGate_Bot_List::get_preset_blocked( $preset );
		}

		$output['preset']  = $preset;
		$output['blocked'] = $blocked;
		return $output;
	}

	/**
	 * Sanitizes llms.txt settings.
	 *
	 * @param array $input  Raw input.
	 * @param array $output Settings so far.
	 * @return array
	 */
	private static function sanitize_llms( array $input, array $output ) {
		if ( ! isset( $input['llms'] ) || ! is_array( $input['llms'] ) ) {
			return $output;
		}
		$raw  = $input['llms'];
		$llms = $output['llms'];

		if ( isset( $raw['site_name'] ) ) {
			$llms['site_name'] = sanitize_text_field( $raw['site_name'] );
		}
		if ( isset( $raw['description'] ) ) {
			$llms['description'] = sanitize_textarea_field( $raw['description'] );
		}

		// Unchecked checkbox groups are not submitted at all, so an absent key means "none".
		$llms['pages']      = isset( $raw['pages'] ) ? self::sanitize_ids( $raw['pages'] ) : array();
		$llms['categories'] = isset( $raw['categories'] ) ? self::sanitize_ids( $raw['categories'] ) : array();

		if ( isset( $raw['posts_per_category'] ) ) {
			$llms['posts_per_category'] = max( 1, min( BotGate_Llms::MAX_PER_CAT, absint( $raw['posts_per_category'] ) ) );
		}

		$output['llms'] = $llms;
		return $output;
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
