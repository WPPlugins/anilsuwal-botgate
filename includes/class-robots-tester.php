<?php
/**
 * robots.txt tester.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Answers "may this bot crawl this URL?" the way crawlers read robots.txt (RFC 9309).
 */
class BotGate_Robots_Tester {

	/**
	 * Splits robots.txt into groups.
	 *
	 * Consecutive User-agent lines share a group; a User-agent line after a
	 * rule starts a new one. Other lines (Sitemap, Content-Signal...) are skipped.
	 *
	 * @param string $text robots.txt content.
	 * @return array List of [ 'agents' => string[] (lowercase), 'rules' => [ [ 'allow' => bool, 'path' => string ] ] ].
	 */
	public static function parse( $text ) {
		$groups   = array();
		$current  = -1;
		$in_rules = false;

		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( (string) preg_replace( '/#.*/', '', $line ) );
			if ( ! preg_match( '/^([A-Za-z-]+)\s*:\s*(.*)$/', $line, $m ) ) {
				continue;
			}
			$key   = strtolower( $m[1] );
			$value = trim( $m[2] );

			if ( 'user-agent' === $key ) {
				if ( -1 === $current || $in_rules ) {
					$groups[] = array(
						'agents' => array(),
						'rules'  => array(),
					);
					$current  = count( $groups ) - 1;
					$in_rules = false;
				}
				$groups[ $current ]['agents'][] = strtolower( $value );
			} elseif ( ( 'allow' === $key || 'disallow' === $key ) && -1 !== $current ) {
				$groups[ $current ]['rules'][] = array(
					'allow' => 'allow' === $key,
					'path'  => $value,
				);
				$in_rules = true;
			}
		}

		return $groups;
	}

	/**
	 * Checks a path for a bot.
	 *
	 * The bot reads the groups that name it, or the '*' groups when none do.
	 * The longest matching rule wins; on a tie, Allow wins.
	 *
	 * @param string $text  robots.txt content.
	 * @param string $agent User agent token, e.g. GPTBot.
	 * @param string $path  Path and query, e.g. /members/?page=2.
	 * @return array [ 'allowed' => bool, 'rule' => string ] where rule is the deciding line, or ''.
	 */
	public static function check( $text, $agent, $path ) {
		$groups = self::parse( $text );
		$agent  = strtolower( (string) $agent );

		$rules = array();
		$named = false;
		foreach ( $groups as $group ) {
			if ( in_array( $agent, $group['agents'], true ) ) {
				$named = true;
				$rules = array_merge( $rules, $group['rules'] );
			}
		}
		if ( ! $named ) {
			foreach ( $groups as $group ) {
				if ( in_array( '*', $group['agents'], true ) ) {
					$rules = array_merge( $rules, $group['rules'] );
				}
			}
		}

		$best = null;
		if ( '/robots.txt' !== $path ) {
			foreach ( $rules as $rule ) {
				if ( '' === $rule['path'] || ! self::matches( $rule['path'], $path ) ) {
					continue;
				}
				$length = strlen( $rule['path'] );
				if ( null === $best || $length > $best['length'] || ( $length === $best['length'] && $rule['allow'] && ! $best['allow'] ) ) {
					$best = $rule + array( 'length' => $length );
				}
			}
		}

		return array(
			'allowed' => null === $best || $best['allow'],
			'rule'    => null === $best ? '' : ( $best['allow'] ? 'Allow: ' : 'Disallow: ' ) . $best['path'],
		);
	}

	/**
	 * Whether a rule pattern matches a path. Supports "*" and a trailing "$".
	 *
	 * @param string $pattern Rule path.
	 * @param string $path    Path and query.
	 * @return bool
	 */
	private static function matches( $pattern, $path ) {
		$anchored = '$' === substr( $pattern, -1 );
		if ( $anchored ) {
			$pattern = substr( $pattern, 0, -1 );
		}
		$parts = array_map(
			function ( $part ) {
				return preg_quote( $part, '#' );
			},
			explode( '*', $pattern )
		);
		return 1 === preg_match( '#^' . implode( '.*', $parts ) . ( $anchored ? '$' : '' ) . '#', $path );
	}

	/**
	 * Path and query of a URL on this site.
	 *
	 * @param string $url Full URL or path.
	 * @return string|false Path starting with "/", or false for another site.
	 */
	public static function get_path( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '/';
		}
		if ( '/' !== $url[0] ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( null === $host || false === $host ) {
				$url  = 'https://' . $url;
				$host = wp_parse_url( $url, PHP_URL_HOST );
			}
			if ( strtolower( (string) $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				return false;
			}
		}

		$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		return ( '' === $path ? '/' : $path ) . ( '' === $query ? '' : '?' . $query );
	}

	/**
	 * The robots.txt crawlers get: the physical file when there is one, else the virtual one.
	 *
	 * @return array [ 'text' => string, 'source' => 'physical'|'virtual' ].
	 */
	public static function get_robots() {
		$file = BotGate_Robots::physical_file_path( 'robots.txt' );
		if ( '' !== $file && is_readable( $file ) ) {
			return array(
				'text'   => (string) file_get_contents( $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
				'source' => 'physical',
			);
		}
		return array(
			'text'   => BotGate_Robots::get_virtual_robots(),
			'source' => 'virtual',
		);
	}

	/**
	 * Checks a path for several bots against the robots.txt crawlers get.
	 *
	 * @param string   $path   Path and query.
	 * @param string[] $tokens User agent tokens, or none for every bot BotGate manages.
	 * @return array [ 'source' => 'physical'|'virtual', 'results' => [ [ 'bot', 'allowed', 'rule' ] ] ].
	 */
	public static function check_all( $path, array $tokens = array() ) {
		$robots  = self::get_robots();
		$results = array();
		foreach ( $tokens ? $tokens : array_keys( BotGate_Bot_List::get_bots() ) as $token ) {
			$results[] = array( 'bot' => (string) $token ) + self::check( $robots['text'], $token, $path );
		}
		return array(
			'source'  => $robots['source'],
			'results' => $results,
		);
	}

	/**
	 * Handles the admin AJAX test: one bot, or every bot when 'all' is set.
	 */
	public static function ajax_test() {
		check_ajax_referer( 'botgate_robots_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'anilsuwal-botgate' ) ), 403 );
		}

		$all  = ! empty( $_POST['all'] );
		$bot  = isset( $_POST['bot'] ) ? BotGate_Bot_List::sanitize_token( sanitize_text_field( wp_unslash( $_POST['bot'] ) ) ) : '';
		$path = self::get_path( isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '' );
		if ( ( ! $all && '' === $bot ) || false === $path ) {
			wp_send_json_error( array( 'message' => __( 'Enter a page on this site, such as /about/.', 'anilsuwal-botgate' ) ) );
		}

		if ( $all ) {
			wp_send_json_success( self::check_all( $path ) );
		}

		$robots = self::get_robots();
		wp_send_json_success( self::check( $robots['text'], $bot, $path ) + array( 'source' => $robots['source'] ) );
	}
}
