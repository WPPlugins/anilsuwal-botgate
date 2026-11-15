<?php
/**
 * Live robots.txt check.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Downloads the site's public robots.txt, the way a crawler would, and
 * compares it with what BotGate expects. Catches a CDN, host or cache that
 * serves something else. The only request goes to the site itself.
 */
class BotGate_Live_Check {

	/**
	 * Most lines from outside WordPress to show.
	 */
	const MAX_EXTRA = 5;

	/**
	 * robots.txt URL at the root of the domain, where crawlers look for it.
	 *
	 * @return string
	 */
	public static function get_url() {
		$parts = wp_parse_url( home_url( '/' ) );
		$host  = isset( $parts['host'] ) ? $parts['host'] : '';
		$port  = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		return ( isset( $parts['scheme'] ) ? $parts['scheme'] : 'https' ) . '://' . $host . $port . '/robots.txt';
	}

	/**
	 * Fetches the live robots.txt and compares it.
	 *
	 * @return array [ 'url' => string, 'items' => [ [ 'status' => 'good'|'warning'|'error', 'message' => string, 'lines' => string[] ] ] ].
	 */
	public static function run() {
		$url      = self::get_url();
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 10,
				'redirection' => 3,
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'url'   => $url,
				'items' => array(
					self::item(
						'error',
						/* translators: %s: error message. */
						sprintf( __( 'Could not load your live robots.txt: %s', 'anilsuwal-botgate' ), $response->get_error_message() )
					),
				),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return array(
				'url'   => $url,
				'items' => array(
					self::item(
						'error',
						/* translators: %d: HTTP status code, e.g. 404. */
						sprintf( __( 'Your live robots.txt answered with HTTP status %d instead of the file.', 'anilsuwal-botgate' ), $code )
					),
				),
			);
		}

		return array(
			'url'   => $url,
			'items' => self::compare( (string) wp_remote_retrieve_body( $response ) ),
		);
	}

	/**
	 * Compares a downloaded robots.txt with the one WordPress serves.
	 *
	 * @param string $live Downloaded robots.txt.
	 * @return array Items, as in run().
	 */
	public static function compare( $live ) {
		$settings = BotGate::get_settings();
		$expected = BotGate_Robots_Tester::get_robots();
		$block    = BotGate_Robots::build_block( BotGate::get_blocked_map( $settings ), BotGate_Robots::get_block_options( $settings ) );
		$items    = array();

		$found = self::extract_block( $live );
		if ( '' === $found ) {
			$items[] = self::item( 'warning', __( 'BotGate\'s rules are missing from your live robots.txt. A physical robots.txt file, your host or a CDN may be serving a different file.', 'anilsuwal-botgate' ) );
		} elseif ( self::rule_lines( $found ) !== self::rule_lines( $block ) ) {
			$items[] = self::item( 'warning', __( 'Your live robots.txt has older BotGate rules. A cache or CDN may be serving an old copy: clear it, or wait for it to expire.', 'anilsuwal-botgate' ) );
		} else {
			$items[] = self::item( 'good', __( 'Your live robots.txt has BotGate\'s current rules.', 'anilsuwal-botgate' ) );
		}

		$extra = array_values( array_diff( self::rule_lines( BotGate_Robots::strip_block( $live ) ), self::rule_lines( $expected['text'] ) ) );
		if ( $extra ) {
			$items[] = self::item(
				'warning',
				sprintf(
					/* translators: %d: number of lines. */
					_n(
						'Your live robots.txt has %d line that WordPress did not add, for example from a CDN such as Cloudflare\'s managed robots.txt:',
						'Your live robots.txt has %d lines that WordPress did not add, for example from a CDN such as Cloudflare\'s managed robots.txt:',
						count( $extra ),
						'anilsuwal-botgate'
					),
					count( $extra )
				),
				array_slice( $extra, 0, self::MAX_EXTRA )
			);
		}

		$overlaps = BotGate_Robots::find_overlaps( $live );
		if ( $overlaps ) {
			$items[] = self::item(
				'warning',
				sprintf(
					/* translators: %s: list of bot user agents, e.g. "GPTBot, CCBot". */
					__( 'Other rules in your robots.txt also name %s. Crawlers combine every group that names them, so those rules can override what you set in BotGate.', 'anilsuwal-botgate' ),
					implode( ', ', $overlaps )
				)
			);
		}

		return $items;
	}

	/**
	 * The BotGate block in a robots.txt, or '' when there is none.
	 *
	 * @param string $text robots.txt content.
	 * @return string
	 */
	private static function extract_block( $text ) {
		$pattern = '/' . preg_quote( BotGate_Robots::BEGIN, '/' ) . '.*?' . preg_quote( BotGate_Robots::END, '/' ) . '/s';
		return preg_match( $pattern, (string) $text, $m ) ? $m[0] : '';
	}

	/**
	 * Lines that carry rules: no comments, no blank lines, single spaces.
	 *
	 * @param string $text robots.txt content.
	 * @return string[]
	 */
	private static function rule_lines( $text ) {
		$lines = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( (string) preg_replace( array( '/#.*/', '/\s+/' ), array( '', ' ' ), $line ) );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}
		return $lines;
	}

	/**
	 * One result.
	 *
	 * @param string   $status  'good', 'warning' or 'error'.
	 * @param string   $message Plain text.
	 * @param string[] $lines   Lines to show under the message.
	 * @return array
	 */
	private static function item( $status, $message, array $lines = array() ) {
		return array(
			'status'  => $status,
			'message' => $message,
			'lines'   => $lines,
		);
	}

	/**
	 * Handles the admin AJAX check.
	 */
	public static function ajax_check() {
		check_ajax_referer( 'botgate_live_check', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'anilsuwal-botgate' ) ), 403 );
		}
		wp_send_json_success( self::run() );
	}
}
