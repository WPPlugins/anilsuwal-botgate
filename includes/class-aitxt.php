<?php
/**
 * ai.txt (Spawning format).
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Publishes /ai.txt in the format of Spawning's ai.txt generator: robots.txt
 * syntax with file extension patterns, saying which types of files may be
 * used to train AI. Few AI companies read it, so it complements robots.txt.
 */
class BotGate_Aitxt {

	const QUERY_VAR = 'botgate_aitxt';
	const REWRITE   = '^ai\.txt$';

	/**
	 * File types and their extensions, in the generator's order.
	 */
	const TYPES = array(
		'text'   => array( 'txt', 'pdf', 'doc', 'docx', 'odt', 'rtf', 'tex', 'wks', 'wpd', 'wps', 'html' ),
		'images' => array( 'bmp', 'gif', 'ico', 'jpeg', 'jpg', 'png', 'svg', 'tif', 'tiff', 'webp' ),
		'audio'  => array( 'aac', 'aiff', 'amr', 'flac', 'm4a', 'mp3', 'oga', 'opus', 'wav', 'wma' ),
		'video'  => array( 'mp4', 'webm', 'ogg', 'avi', 'mov', 'wmv', 'flv', 'mkv' ),
		'code'   => array( 'py', 'js', 'java', 'c', 'cpp', 'cs', 'h', 'css', 'php', 'swift', 'go', 'rb', 'pl', 'sh', 'sql' ),
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'add_query_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 1 );
	}

	/**
	 * Adds the /ai.txt rewrite rule.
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
	 * Labels of the file types.
	 *
	 * @return array Type => label.
	 */
	public static function get_type_labels() {
		return array(
			'text'   => __( 'Text and documents', 'anilsuwal-botgate' ),
			'images' => __( 'Images', 'anilsuwal-botgate' ),
			'audio'  => __( 'Audio', 'anilsuwal-botgate' ),
			'video'  => __( 'Video', 'anilsuwal-botgate' ),
			'code'   => __( 'Code', 'anilsuwal-botgate' ),
		);
	}

	/**
	 * Valid, unique type keys.
	 *
	 * @param mixed $types Raw list.
	 * @return string[]
	 */
	public static function sanitize_types( $types ) {
		return array_values( array_intersect( array_keys( self::TYPES ), array_map( 'sanitize_key', (array) $types ) ) );
	}

	/**
	 * Public URL of ai.txt.
	 *
	 * @return string
	 */
	public static function get_url() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return add_query_arg( self::QUERY_VAR, '1', home_url( '/' ) );
		}
		return home_url( '/ai.txt' );
	}

	/**
	 * ai.txt content. Refused types come first as Disallow lines, then the
	 * others as Allow lines, then the rule for web pages.
	 *
	 * @param string[] $refused Types AI may not train on.
	 * @return string
	 */
	public static function build( array $refused ) {
		$refused = self::sanitize_types( $refused );

		// Machine-read file: kept in English so it reads the same for every visitor.
		$lines = array(
			'# ai.txt: which files on this site may be used to train AI (Spawning format)',
			'# Prevent datasets from using the following file types',
			'User-Agent: *',
		);
		foreach ( array( true, false ) as $disallow ) {
			foreach ( self::TYPES as $type => $extensions ) {
				if ( in_array( $type, $refused, true ) !== $disallow ) {
					continue;
				}
				foreach ( $extensions as $extension ) {
					$lines[] = ( $disallow ? 'Disallow: *.' : 'Allow: *.' ) . $extension;
				}
			}
		}

		// Web pages are text, so refusing text covers the pages themselves.
		if ( count( $refused ) === count( self::TYPES ) ) {
			$lines[] = 'Disallow: /';
			$lines[] = 'Disallow: *';
		} elseif ( in_array( 'text', $refused, true ) ) {
			$lines[] = 'Disallow: /';
		} else {
			$lines[] = 'Allow: /';
		}

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Outputs ai.txt, or a 404 while it is off.
	 */
	public static function serve() {
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		$settings = BotGate::get_settings();
		if ( empty( $settings['aitxt']['enabled'] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		BotGate::serve_file( self::build( (array) $settings['aitxt']['types'] ), 'text/plain; charset=utf-8' );
	}
}
