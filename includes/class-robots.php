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
	const NONE_BLOCKED ='# No AI bots are blocked.';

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
		$output = self::strip_block( (string) $output );
		$block  = self::build_block( BotGate::get_blocked_map() );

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
	 * Builds the rules block for a blocked map.
	 *
	 * Keep in sync with buildRobots() in assets/js/admin.js.
	 *
	 * @param array $blocked Token => bool.
	 * @return string
	 */
	public static function build_block( array $blocked ) {
		$lines = array( self::BEGIN );
		$count = 0;

		foreach ( $blocked as $token => $is_blocked ) {
			if ( ! $is_blocked ) {
				continue;
			}
			$token = BotGate_Bot_List::sanitize_token( $token );
			if ( '' === $token ) {
				continue;
			}
			if ( $count > 0 ) {
				$lines[] = '';
			}
			$lines[] = 'User-agent: ' . $token;
			$lines[] = 'Disallow: /';
			++$count;
		}

		if ( 0 === $count ) {
			// Machine-read file: kept in English so it reads the same for every visitor.
			$lines[] = self::NONE_BLOCKED;
		}

		$lines[] = self::END;

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Detects setups that stop the virtual robots.txt from working as expected.
	 *
	 * @param bool $include_physical Whether to check for a physical robots.txt file.
	 * @return array List of [ 'code' => string, 'message' => string ].
	 */
	public static function get_conflicts( $include_physical = true ) {
		$conflicts = array();

		if ( $include_physical && self::physical_file_exists( 'robots.txt' ) ) {
			$conflicts[] = array(
				'code'    => 'physical_file',
				'message' => __( 'A physical robots.txt file exists in your site root. It overrides the virtual robots.txt, so BotGate rules are not served. Delete or rename the file to let BotGate manage your rules.', 'anilsuwal-botgate' ),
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
	 * Whether a physical file exists in the site root.
	 *
	 * @param string $filename File name.
	 * @return bool
	 */
	public static function physical_file_exists( $filename ) {
		$paths = array( trailingslashit( ABSPATH ) . $filename );

		if ( ! function_exists( 'get_home_path' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( function_exists( 'get_home_path' ) ) {
			$paths[] = trailingslashit( get_home_path() ) . $filename;
		}

		foreach ( array_unique( $paths ) as $path ) {
			if ( file_exists( $path ) ) {
				return true;
			}
		}
		return false;
	}
}
