<?php
/**
 * Virtual robots.txt rules and conflict detection.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds BotGate rules to the virtual robots.txt. Never edits a physical file.
 */
class BotGate_Robots {

	const BEGIN        = '# BEGIN BotGate';
	const END          = '# END BotGate';
	const NONE_BLOCKED = '# No AI bots are blocked.';
	const MAX_PATHS    = 50;
	const MAX_PATH_LEN = 200;

	/**
	 * Content signal keys (settings key => robots.txt key), in output order.
	 */
	const SIGNALS = array(
		'search'   => 'search',
		'ai_input' => 'ai-input',
		'ai_train' => 'ai-train',
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 20 );
	}

	/**
	 * Appends the BotGate block to robots.txt output.
	 *
	 * @param string $output Current robots.txt output.
	 * @return string
	 */
	public static function filter_robots_txt( $output ) {
		$settings = BotGate::get_settings();
		$output   = self::strip_block( (string) $output );
		$block    = self::build_block( BotGate::get_blocked_map( $settings ), self::get_block_options( $settings, $output ) );

		$output = rtrim( $output );
		if ( '' !== $output ) {
			$output .= "\n\n";
		}

		return $output . $block;
	}

	/**
	 * Removes an existing BotGate block, so the filter never duplicates rules.
	 *
	 * @param string $output robots.txt output.
	 * @return string
	 */
	public static function strip_block( $output ) {
		$pattern = '/' . preg_quote( self::BEGIN, '/' ) . '.*?' . preg_quote( self::END, '/' ) . '\R?/s';
		return (string) preg_replace( $pattern, '', $output );
	}

	/**
	 * Options for build_block() from the settings.
	 *
	 * @param array       $settings Settings.
	 * @param string|null $output   robots.txt output the block is added to, or null to build it.
	 * @return array
	 */
	public static function get_block_options( array $settings, $output = null ) {
		$quick = isset( $settings['quick_paths'] ) ? (array) $settings['quick_paths'] : array();
		$paths = self::sanitize_paths( array_merge( self::get_quick_path_list( $quick ), (array) $settings['paths'] ) );
		if ( $paths && null === $output ) {
			$output = self::get_virtual_robots();
		}

		return array(
			'signals' => empty( $settings['signals']['enabled'] ) ? '' : self::signals_value( $settings['signals'] ),
			'paths'   => $paths,
			'inherit' => $paths ? self::get_global_rules( (string) $output ) : array(),
		);
	}

	/**
	 * Builds the rules block for a blocked map.
	 *
	 * Keep in sync with buildRobots() in assets/js/admin.js.
	 *
	 * @param array $blocked Token => bool.
	 * @param array $options {
	 *     Optional.
	 *
	 *     @type string   $signals Content-Signal value, or '' for none.
	 *     @type string[] $paths   Folders the allowed bots may not crawl.
	 *     @type string[] $inherit Rules of the 'User-agent: *' group. A bot that gets a group of its
	 *                             own stops reading that group, so its rules are repeated.
	 * }
	 * @return string
	 */
	public static function build_block( array $blocked, array $options = array() ) {
		$options = wp_parse_args(
			$options,
			array(
				'signals' => '',
				'paths'   => array(),
				'inherit' => array(),
			)
		);
		$groups  = array();
		$allowed = array();

		if ( '' !== $options['signals'] ) {
			// The empty Disallow ends the group without restricting anything, so it cannot merge with the next one.
			$groups[] = array( 'User-agent: *', 'Content-Signal: ' . $options['signals'], 'Disallow:' );
		}

		foreach ( $blocked as $token => $is_blocked ) {
			$token = BotGate_Bot_List::sanitize_token( $token );
			if ( '' === $token ) {
				continue;
			}
			if ( $is_blocked ) {
				$groups[] = array( 'User-agent: ' . $token, 'Disallow: /' );
			} else {
				$allowed[] = 'User-agent: ' . $token;
			}
		}

		$paths = self::sanitize_paths( $options['paths'] );
		if ( $paths && $allowed ) {
			$rules = array();
			foreach ( $paths as $path ) {
				$rules[] = 'Disallow: ' . $path;
			}
			foreach ( (array) $options['inherit'] as $rule ) {
				if ( ! in_array( $rule, $rules, true ) ) {
					$rules[] = $rule;
				}
			}
			$groups[] = array_merge( $allowed, $rules );
		}

		$lines = array( self::BEGIN );
		foreach ( $groups as $i => $group ) {
			if ( $i > 0 ) {
				$lines[] = '';
			}
			$lines = array_merge( $lines, $group );
		}

		if ( ! $groups ) {
			// Machine-read file: kept in English so it reads the same for every visitor.
			$lines[] = self::NONE_BLOCKED;
		}

		$lines[] = self::END;

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Common places to keep the allowed AI bots out of, with one checkbox each.
	 *
	 * @return array Key => [ 'label' => string, 'paths' => string[] ].
	 */
	public static function get_quick_paths() {
		$uploads = wp_upload_dir( null, false );
		$uploads = isset( $uploads['baseurl'] ) ? (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) : '';
		$search  = isset( $GLOBALS['wp_rewrite'] ) && $GLOBALS['wp_rewrite'] instanceof WP_Rewrite ? $GLOBALS['wp_rewrite']->search_base : 'search';

		return array(
			'uploads' => array(
				'label' => __( 'Media uploads', 'anilsuwal-botgate' ),
				'paths' => array( trailingslashit( '' === $uploads ? '/wp-content/uploads' : $uploads ) ),
			),
			'feeds'   => array(
				'label' => __( 'RSS feeds', 'anilsuwal-botgate' ),
				'paths' => array( '/feed/', '/*/feed/', '/*?feed=' ),
			),
			'search'  => array(
				'label' => __( 'Search results', 'anilsuwal-botgate' ),
				'paths' => array( '/*?s=', '/' . trim( (string) $search, '/' ) . '/' ),
			),
			'rest'    => array(
				'label' => __( 'REST API', 'anilsuwal-botgate' ),
				'paths' => array( '/' . trim( rest_get_url_prefix(), '/' ) . '/', '/*?rest_route=' ),
			),
		);
	}

	/**
	 * Paths of the chosen quick folder rules.
	 *
	 * @param string[] $keys Keys from get_quick_paths().
	 * @return string[]
	 */
	public static function get_quick_path_list( array $keys ) {
		if ( ! $keys ) {
			return array();
		}
		$paths = array();
		foreach ( self::get_quick_paths() as $key => $rule ) {
			if ( in_array( $key, $keys, true ) ) {
				$paths = array_merge( $paths, $rule['paths'] );
			}
		}
		return $paths;
	}

	/**
	 * Content-Signal value, e.g. "search=yes, ai-input=yes, ai-train=no".
	 *
	 * @param array $signals Signal settings: 'yes', 'no' or '' (not set) per key.
	 * @return string '' when no signal is set.
	 */
	public static function signals_value( array $signals ) {
		$parts = array();
		foreach ( self::SIGNALS as $key => $name ) {
			if ( isset( $signals[ $key ] ) && in_array( $signals[ $key ], array( 'yes', 'no' ), true ) ) {
				$parts[] = $name . '=' . $signals[ $key ];
			}
		}
		return implode( ', ', $parts );
	}

	/**
	 * Cleans folder rules: one path per line or array item, starting with "/",
	 * with characters outside the robots.txt path set percent-encoded. "?" stays,
	 * so a rule can match a query string such as "/*?s=".
	 *
	 * Keep in sync with sanitizePath() in assets/js/admin.js.
	 *
	 * @param string|array $raw Paths.
	 * @return string[]
	 */
	public static function sanitize_paths( $raw ) {
		$raw   = is_array( $raw ) ? $raw : preg_split( '/\R/', (string) $raw );
		$paths = array();

		foreach ( $raw as $path ) {
			$path = trim( (string) wp_check_invalid_utf8( (string) $path ) );
			if ( '' === $path ) {
				continue;
			}
			if ( '/' !== $path[0] ) {
				$path = '/' . $path;
			}
			$path = (string) preg_replace_callback(
				"#[^A-Za-z0-9\\-._~!$&'()*+,;=:@%/?]#u",
				function ( $m ) {
					return rawurlencode( $m[0] );
				},
				$path
			);
			$path = substr( $path, 0, self::MAX_PATH_LEN );

			// "/" or "/*" would block the whole site: that is what the Blocked switch is for.
			if ( '' === trim( $path, '/*' ) || in_array( $path, $paths, true ) ) {
				continue;
			}
			$paths[] = $path;
			if ( count( $paths ) >= self::MAX_PATHS ) {
				break;
			}
		}

		return $paths;
	}

	/**
	 * The rules every crawler reads: Allow and Disallow lines of the
	 * 'User-agent: *' groups, outside the BotGate block.
	 *
	 * @param string $output robots.txt content.
	 * @return string[] Lines such as "Disallow: /wp-admin/".
	 */
	public static function get_global_rules( $output ) {
		$rules = array();
		foreach ( BotGate_Robots_Tester::parse( self::strip_block( $output ) ) as $group ) {
			if ( ! in_array( '*', $group['agents'], true ) ) {
				continue;
			}
			foreach ( $group['rules'] as $rule ) {
				$line = ( $rule['allow'] ? 'Allow: ' : 'Disallow: ' ) . $rule['path'];
				if ( '' !== $rule['path'] && ! in_array( $line, $rules, true ) ) {
					$rules[] = $line;
				}
			}
		}
		return $rules;
	}

	/**
	 * The virtual robots.txt, built the way do_robots() builds it but
	 * without sending headers, so it can be used on any screen.
	 *
	 * @return string
	 */
	public static function get_virtual_robots() {
		$site_path = (string) wp_parse_url( site_url(), PHP_URL_PATH );
		$output    = "User-agent: *\nDisallow: {$site_path}/wp-admin/\nAllow: {$site_path}/wp-admin/admin-ajax.php\n";

		/** This filter is documented in wp-includes/functions.php */
		return (string) apply_filters( 'robots_txt', $output, (bool) get_option( 'blog_public' ) );
	}

	/**
	 * Detects setups that stop the virtual robots.txt from working as expected.
	 *
	 * @param bool $include_physical Whether to check for a physical robots.txt file.
	 * @return array List of [ 'code' => string, 'message' => string ].
	 */
	public static function get_conflicts( $include_physical = true ) {
		$conflicts = array();

		$physical = self::physical_file_path( 'robots.txt' );
		$editor   = self::get_seo_editor();

		if ( $include_physical && '' !== $physical ) {
			$message = __( 'A physical robots.txt file exists in your site root. It overrides the virtual robots.txt, so BotGate rules are not served. Delete or rename the file to let BotGate manage your rules.', 'anilsuwal-botgate' );
			if ( 'yoast' === $editor['plugin'] ) {
				/* translators: %s: where to find the editor, e.g. "Yoast SEO → Tools → File editor". */
				$message .= ' ' . sprintf( __( 'Your SEO plugin can edit this file: %s.', 'anilsuwal-botgate' ), $editor['location'] );
			}
			$conflicts[] = array(
				'code'    => 'physical_file',
				'message' => $message,
			);
		}

		if ( '' === $physical ) {
			$virtual = self::get_virtual_robots();
			if ( false === strpos( $virtual, self::BEGIN ) ) {
				$conflicts[] = array(
					'code'    => 'block_removed',
					'message' => __( 'Another plugin or your theme changes robots.txt after BotGate and removes its rules, so AI crawlers never see them.', 'anilsuwal-botgate' ),
				);
			}
		} else {
			$virtual = is_readable( $physical ) ? (string) file_get_contents( $physical ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		}

		$overlaps = self::find_overlaps( $virtual );
		if ( $overlaps ) {
			$message = sprintf(
				/* translators: %s: list of bot user agents, e.g. "GPTBot, CCBot". */
				__( 'Other rules in your robots.txt also name %s. Crawlers combine every group that names them, so those rules can override what you set in BotGate.', 'anilsuwal-botgate' ),
				implode( ', ', $overlaps )
			);
			if ( '' !== $editor['plugin'] ) {
				/* translators: %s: where to find the editor, e.g. "Rank Math SEO → General Settings → Edit robots.txt". */
				$message .= ' ' . sprintf( __( 'Check the robots.txt editor in your SEO plugin: %s.', 'anilsuwal-botgate' ), $editor['location'] );
			}
			$conflicts[] = array(
				'code'    => 'duplicate_agents',
				'message' => $message,
			);
		}

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			$conflicts[] = array(
				'code'    => 'discourage_search',
				'message' => __( 'Your site is set to discourage search engines (Settings → Reading). All crawlers are told to stay away, including AI search bots you allow.', 'anilsuwal-botgate' ),
			);
		}

		$home_path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== trim( $home_path, '/' ) ) {
			$conflicts[] = array(
				'code'    => 'subdirectory',
				'message' => __( 'Your site lives in a subdirectory. Crawlers only read robots.txt from the root of the domain, so rules served by WordPress are ignored.', 'anilsuwal-botgate' ),
			);
		}

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			$conflicts[] = array(
				'code'    => 'plain_permalinks',
				'message' => __( 'Plain permalinks are enabled. Many servers only route /robots.txt and /llms.txt to WordPress when pretty permalinks are on (Settings → Permalinks).', 'anilsuwal-botgate' ),
			);
		}

		/**
		 * Filters detected robots.txt conflicts.
		 *
		 * @param array $conflicts Conflicts.
		 */
		return (array) apply_filters( 'botgate_robots_conflicts', $conflicts );
	}

	/**
	 * Bots BotGate manages that robots.txt also names outside the BotGate block.
	 *
	 * @param string $text robots.txt content.
	 * @return string[] User agent tokens, as BotGate lists them.
	 */
	public static function find_overlaps( $text ) {
		$managed = array();
		foreach ( array_keys( BotGate_Bot_List::get_bots() ) as $token ) {
			$managed[ strtolower( $token ) ] = $token;
		}

		$found = array();
		foreach ( BotGate_Robots_Tester::parse( self::strip_block( (string) $text ) ) as $group ) {
			foreach ( $group['agents'] as $agent ) {
				if ( isset( $managed[ $agent ] ) && ! in_array( $managed[ $agent ], $found, true ) ) {
					$found[] = $managed[ $agent ];
				}
			}
		}
		return $found;
	}

	/**
	 * The active SEO plugin that can edit robots.txt, and where its editor is.
	 * Menu names are the SEO plugins' own, so they are not translated here.
	 *
	 * @return array [ 'plugin' => 'yoast'|'rank_math'|'aioseo'|'', 'location' => string ].
	 */
	public static function get_seo_editor() {
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return array(
				'plugin'   => 'rank_math',
				'location' => 'Rank Math SEO → General Settings → Edit robots.txt',
			);
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return array(
				'plugin'   => 'aioseo',
				'location' => 'All in One SEO → Tools → Robots.txt Editor',
			);
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			return array(
				'plugin'   => 'yoast',
				'location' => 'Yoast SEO → Tools → File editor',
			);
		}
		return array(
			'plugin'   => '',
			'location' => '',
		);
	}

	/**
	 * Whether a physical file exists in the site root.
	 *
	 * @param string $filename File name.
	 * @return bool
	 */
	public static function physical_file_exists( $filename ) {
		return '' !== self::physical_file_path( $filename );
	}

	/**
	 * Path of a physical file in the site root.
	 *
	 * @param string $filename File name.
	 * @return string Absolute path, or '' when there is no such file.
	 */
	public static function physical_file_path( $filename ) {
		$paths = array( trailingslashit( ABSPATH ) . $filename );

		if ( ! function_exists( 'get_home_path' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( function_exists( 'get_home_path' ) ) {
			$paths[] = trailingslashit( get_home_path() ) . $filename;
		}

		foreach ( array_unique( $paths ) as $path ) {
			if ( file_exists( $path ) ) {
				return $path;
			}
		}
		return '';
	}
}
