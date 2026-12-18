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
	const PURPOSE_OTHER    = 'other';

	const PRESET_BALANCED  = 'balanced';
	const PRESET_BLOCK_ALL = 'block_all';
	const PRESET_ALLOW_ALL = 'allow_all';
	const PRESET_CUSTOM    = 'custom';

	const MAX_CUSTOM = 50;

	const DOCS_OPENAI     = 'https://developers.openai.com/api/docs/bots';
	const DOCS_ANTHROPIC  = 'https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler';
	const DOCS_PERPLEXITY = 'https://docs.perplexity.ai/docs/resources/perplexity-crawlers';

	/**
	 * Cached list of the bots that ship with the plugin.
	 *
	 * @var array|null
	 */
	private static $bots = null;

	/**
	 * Returns every bot BotGate manages: the shipped list, then the bots the
	 * site owner added. Keyed by user agent token.
	 *
	 * Each entry has: name, company, purpose, default_blocked, docs, custom.
	 *
	 * @param array|null $custom Custom bots ([ 'token', 'purpose' ] pairs), or null for the saved ones.
	 * @return array
	 */
	public static function get_bots( $custom = null ) {
		$bots = self::get_known_bots();

		foreach ( self::sanitize_custom_bots( null === $custom ? self::get_saved_custom_bots() : $custom ) as $bot ) {
			$bots[ $bot['token'] ] = array(
				'name'            => $bot['token'],
				'company'         => '',
				'purpose'         => $bot['purpose'],
				'default_blocked' => self::PURPOSE_TRAINING === $bot['purpose'],
				'docs'            => '',
				'custom'          => true,
			);
		}

		return $bots;
	}

	/**
	 * Returns the bots that ship with the plugin, keyed by user agent token.
	 *
	 * @return array
	 */
	public static function get_known_bots() {
		if ( null !== self::$bots ) {
			return self::$bots;
		}

		$bots = array(
			'GPTBot'                       => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => self::DOCS_OPENAI,
			),
			'OAI-SearchBot'                => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_SEARCH,
				'docs'    => self::DOCS_OPENAI,
			),
			'ChatGPT-User'                 => array(
				'company' => 'OpenAI',
				'purpose' => self::PURPOSE_USER,
				'docs'    => self::DOCS_OPENAI,
			),
			'ClaudeBot'                    => array(
				'company' => 'Anthropic',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => self::DOCS_ANTHROPIC,
			),
			'Claude-User'                  => array(
				'company' => 'Anthropic',
				'purpose' => self::PURPOSE_USER,
				'docs'    => self::DOCS_ANTHROPIC,
			),
			'Google-Extended'              => array(
				'company' => 'Google',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://developers.google.com/crawling/docs/crawlers-fetchers/google-common-crawlers',
			),
			'PerplexityBot'                => array(
				'company' => 'Perplexity',
				'purpose' => self::PURPOSE_SEARCH,
				'docs'    => self::DOCS_PERPLEXITY,
			),
			'CCBot'                        => array(
				'company' => 'Common Crawl',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://commoncrawl.org/ccbot',
			),
			'Bytespider'                   => array(
				'company' => 'ByteDance',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Applebot-Extended'            => array(
				'company' => 'Apple',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://support.apple.com/en-us/119829',
			),
			'Meta-ExternalAgent'           => array(
				'company' => 'Meta',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Claude-SearchBot'             => array(
				'company' => 'Anthropic',
				'purpose' => self::PURPOSE_SEARCH,
				'docs'    => self::DOCS_ANTHROPIC,
			),
			'Perplexity-User'              => array(
				'company' => 'Perplexity',
				'purpose' => self::PURPOSE_USER,
				'docs'    => self::DOCS_PERPLEXITY,
			),
			'Meta-ExternalFetcher'         => array(
				'company' => 'Meta',
				'purpose' => self::PURPOSE_USER,
			),
			'FacebookBot'                  => array(
				'company' => 'Meta',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Amazonbot'                    => array(
				'company' => 'Amazon',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://developer.amazon.com/docs/amazonbot/amazonbot.html',
			),
			'DuckAssistBot'                => array(
				'company' => 'DuckDuckGo',
				'purpose' => self::PURPOSE_SEARCH,
				'docs'    => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot',
			),
			'MistralAI-User'               => array(
				'company' => 'Mistral AI',
				'purpose' => self::PURPOSE_USER,
				'docs'    => 'https://docs.mistral.ai/robots',
			),
			'cohere-ai'                    => array(
				'company' => 'Cohere',
				'purpose' => self::PURPOSE_USER,
			),
			'cohere-training-data-crawler' => array(
				'company' => 'Cohere',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'YouBot'                       => array(
				'company' => 'You.com',
				'purpose' => self::PURPOSE_SEARCH,
			),
			'AI2Bot'                       => array(
				'company' => 'Allen Institute for AI',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://allenai.org/crawler',
			),
			'Diffbot'                      => array(
				'company' => 'Diffbot',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'ImagesiftBot'                 => array(
				'company' => 'Hive',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://imagesift.com/about',
			),
			'omgili'                       => array(
				'company' => 'Webz.io',
				'purpose' => self::PURPOSE_TRAINING,
				'docs'    => 'https://webz.io/blog/company/from-omgilibot-to-the-webzbot-duo-a-powerful-leap-for-ethical-and-comprehensive-data-collection/',
			),
			'PanguBot'                     => array(
				'company' => 'Huawei',
				'purpose' => self::PURPOSE_TRAINING,
			),
			'Timpibot'                     => array(
				'company' => 'Timpi',
				'purpose' => self::PURPOSE_TRAINING,
			),
		);

		/**
		 * Filters the list of known AI bots.
		 *
		 * @param array $bots Bots keyed by user agent token. Each has 'company' and 'purpose'
		 *                    ('training', 'search', 'user' or 'other'), optionally 'default_blocked' and
		 *                    'docs' (an https:// link to the company's page about the bot).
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
				'docs'            => isset( $bot['docs'] ) && 0 === strpos( (string) $bot['docs'], 'https://' ) ? esc_url_raw( $bot['docs'], array( 'https' ) ) : '',
				'custom'          => false,
			);
		}

		self::$bots = $clean;
		return self::$bots;
	}

	/**
	 * Clears the cached list, e.g. after the botgate_bots filter changes.
	 */
	public static function reset_cache() {
		self::$bots = null;
	}

	/**
	 * Custom bots from the saved settings. Read straight from the option:
	 * BotGate::get_settings() builds its defaults from this list.
	 *
	 * @return array
	 */
	private static function get_saved_custom_bots() {
		$saved = get_option( BotGate::OPTION, array() );
		return is_array( $saved ) && isset( $saved['custom_bots'] ) ? (array) $saved['custom_bots'] : array();
	}

	/**
	 * Cleans a list of custom bots: valid tokens and purposes, no duplicates,
	 * nothing that repeats a shipped bot, at most MAX_CUSTOM entries.
	 *
	 * @param mixed $raw List of [ 'token' => string, 'purpose' => string ].
	 * @return array
	 */
	public static function sanitize_custom_bots( $raw ) {
		$seen = array_map( 'strtolower', array_keys( self::get_known_bots() ) );
		$out  = array();

		foreach ( (array) $raw as $bot ) {
			if ( ! is_array( $bot ) || ! isset( $bot['token'] ) ) {
				continue;
			}
			$token = self::sanitize_token( $bot['token'] );
			if ( '' === $token || in_array( strtolower( $token ), $seen, true ) ) {
				continue;
			}
			$purpose = isset( $bot['purpose'] ) && in_array( $bot['purpose'], self::get_purposes(), true )
				? $bot['purpose']
				: self::PURPOSE_TRAINING;

			$seen[] = strtolower( $token );
			$out[]  = array(
				'token'   => $token,
				'purpose' => $purpose,
			);
			if ( count( $out ) >= self::MAX_CUSTOM ) {
				break;
			}
		}

		return $out;
	}

	/**
	 * Valid purpose keys.
	 *
	 * @return string[]
	 */
	public static function get_purposes() {
		return array( self::PURPOSE_TRAINING, self::PURPOSE_SEARCH, self::PURPOSE_USER, self::PURPOSE_OTHER );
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
			case self::PURPOSE_OTHER:
				return __( 'Other', 'anilsuwal-botgate' );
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
	 * @param string     $preset Preset key.
	 * @param array|null $bots   Bots from get_bots(), or null for the saved list.
	 * @return array
	 */
	public static function get_preset_blocked( $preset, $bots = null ) {
		$map = array();
		foreach ( null === $bots ? self::get_bots() : $bots as $token => $bot ) {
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
