<?php
/**
 * Known AI bot list and presets.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ships the list of known AI crawlers. Updated with each release.
 */
class BotGate_Bot_List {

	const PURPOSE_TRAINING = 'training';
	const PURPOSE_SEARCH   = 'search';
	const PURPOSE_USER     = 'user';

	const PRESET_BALANCED  = 'balanced';
	const PRESET_BLOCK_ALL = 'block_all';
	const PRESET_ALLOW_ALL = 'allow_all';
	const PRESET_CUSTOM    = 'custom';

	/**
	 * Cached bot list.
	 *
	 * @var array|null
	 */
	private static $bots = null;

	/**
	 * Returns the known bots, keyed by user agent token.
	 *
	 * Each entry has: name, company, purpose, default_blocked.
	 *
	 * @return array
	 */
	public static function get_bots() {
		if ( null !== self::$bots ) {
			return self::$bots;
		}

		$bots = array(
			'GPTBot'             => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'OAI-SearchBot'      => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_SEARCH,
			),
			'ChatGPT-User'       => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_USER,
			),
			'ClaudeBot'          => array(
				'company' => 'Anthropic',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Claude-User'        => array(
				'company' => 'Anthropic',
				'purpose' => self::PURPOSE_USER,
			),
			'Google-Extended'    => array(
				'company' => 'Google',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'PerplexityBot'      => array(
				'company' => 'Perplexity',
				'purpose' => self::PURPOSE_SEARCH,
			),
			'CCBot'              => array(
				'company' => 'Common Crawl',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Bytespider'         => array(
				'company' => 'ByteDance',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Applebot-Extended'  => array(
				'company' => 'Apple',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Meta-ExternalAgent' => array(
				'company' => 'Meta',
				'purpose' => self::PURPOSE_TRAINING,
			),
		);

		/**
		 * Filters the list of known AI bots.
		 *
		 * @param array $bots Bots keyed by user agent token. Each has 'company' and 'purpose'
		 *                    ('training', 'search' or 'user'), optionally 'default_blocked'.
		 */
		$bots = apply_filters( 'botgate_bots', $bots );

		$clean = array();
		foreach ( (array) $bots as $token => $bot ) {
			$token = self::sanitize_token( $token );
			if ( '' === $token || ! is_array( $bot ) ) {
				continue;
			}
			$purpose = isset( $bot['purpose'] ) && in_array( $bot['purpose'], self::get_purposes(), true )
				? $bot['purpose']
				: self::PURPOSE_TRAINING;

			$clean[ $token ] = array(
				'name'            => $token,
				'company'         => isset( $bot['company'] ) ? (string) $bot['company'] : '',
				'purpose'         => $purpose,
				'default_blocked' => isset( $bot['default_blocked'] )
					? (bool) $bot['default_blocked']
					: self::PURPOSE_TRAINING === $purpose,
			);
		}

		self::$bots = $clean;
		return self::$bots;
	}

	/**
	 * Valid purpose keys.
	 *
	 * @return string[]
	 */
	public static function get_purposes() {
		return array( self::PURPOSE_TRAINING, self::PURPOSE_SEARCH, self::PURPOSE_USER );
	}

	/**
	 * Human readable purpose label.
	 *
	 * @param string $purpose Purpose key.
	 * @return string
	 */
	public static function get_purpose_label( $purpose ) {
		switch ( $purpose ) {
			case self::PURPOSE_SEARCH:
				return __( 'AI search', 'anilsuwal-botgate' );
			case self::PURPOSE_USER:
				return __( 'User request', 'anilsuwal-botgate' );
			default:
				return __( 'AI training', 'anilsuwal-botgate' );
		}
	}

	/**
	 * Presets with their labels and descriptions.
	 *
	 * @return array
	 */
	public static function get_presets() {
		return array(
			self::PRESET_BALANCED  => array(
				'title'       => __( 'Block training, allow search', 'anilsuwal-botgate' ),
				'description' => __( 'Recommended. Stay visible in AI search without feeding model training.', 'anilsuwal-botgate' ),
			),
			self::PRESET_BLOCK_ALL => array(
				'title'       => __( 'Block all AI bots', 'anilsuwal-botgate' ),
				'description' => __( 'Keep every known AI crawler out of your content.', 'anilsuwal-botgate' ),
			),
			self::PRESET_ALLOW_ALL => array(
				'title'       => __( 'Allow all AI bots', 'anilsuwal-botgate' ),
				'description' => __( 'Let every known AI crawler read your site.', 'anilsuwal-botgate' ),
			),
		);
	}

	/**
	 * Returns the blocked map (token => bool) for a preset.
	 *
	 * @param string $preset Preset key.
	 * @return array
	 */
	public static function get_preset_blocked( $preset ) {
		$map = array();
		foreach ( self::get_bots() as $token => $bot ) {
			switch ( $preset ) {
				case self::PRESET_BLOCK_ALL:
					$map[ $token ] = true;
					break;
				case self::PRESET_ALLOW_ALL:
					$map[ $token ] = false;
					break;
				default:
					$map[ $token ] = $bot['default_blocked'];
			}
		}
		return $map;
	}

	/**
	 * Keeps only characters valid in a robots.txt user agent token.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	public static function sanitize_token( $token ) {
		return (string) preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $token );
	}
}
