<?php
/**
 * WP-CLI commands.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Manages AI crawler access and llms.txt.
 *
 * ## EXAMPLES
 *
 *     # Show the active preset, counts and conflicts.
 *     $ wp botgate status
 *
 *     # Block AI training, allow AI search.
 *     $ wp botgate preset balanced
 *
 *     # Check whether GPTBot may crawl a page.
 *     $ wp botgate test /members/ --bot=GPTBot
 *
 *     # Keep the allowed AI bots out of a folder.
 *     $ wp botgate paths add /members/
 */
class BotGate_CLI {

	/**
	 * Shows the active preset, how many bots are blocked and any conflicts.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate status
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function status( $args, $assoc_args ) {
		$settings = BotGate::get_settings();
		$blocked  = BotGate::get_blocked_map( $settings );

		$options = BotGate_Robots::get_block_options( $settings );
		$noai    = BotGate_Noai::get_directives( $settings );
		$lines   = array(
			'Preset'       => $settings['preset'],
			'Blocked'      => sprintf( '%d of %d bots', count( array_filter( $blocked ) ), count( $blocked ) ),
			'Folder rules' => $options['paths'] ? implode( ' ', $options['paths'] ) : 'none',
			'Signals'      => empty( $settings['signals']['enabled'] ) ? 'off' : BotGate_Robots::signals_value( $settings['signals'] ),
			'TDMRep'       => empty( $settings['tdmrep']['enabled'] ) ? 'off' : BotGate_Tdmrep::get_url(),
			'noai tags'    => '' === $noai ? 'off' : $noai,
			'ai.txt'       => empty( $settings['aitxt']['enabled'] ) ? 'off' : BotGate_Aitxt::get_url(),
			'llms.txt'     => BotGate_Llms::get_url(),
		);
		foreach ( $lines as $label => $value ) {
			WP_CLI::log( str_pad( $label . ':', 14 ) . $value );
		}

		$conflicts = BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) );
		foreach ( $conflicts as $conflict ) {
			WP_CLI::warning( $conflict['message'] );
		}
		$new = BotGate_New_Bots::get_new();
		if ( $new ) {
			WP_CLI::log( 'New bots in this update: ' . implode( ', ', $new ) . '. Run `wp botgate bots` to review them.' );
		}
		if ( ! $conflicts ) {
			WP_CLI::success( 'No conflicts found.' );
		}
	}

	/**
	 * Lists the AI bots and their access.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate bots --format=csv
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function bots( $args, $assoc_args ) {
		$settings = BotGate::get_settings();
		$blocked  = BotGate::get_blocked_map( $settings );
		$items    = array();

		foreach ( BotGate_Bot_List::get_bots( $settings['custom_bots'] ) as $token => $bot ) {
			$items[] = array(
				'bot'     => $token,
				'company' => $bot['custom'] ? '(custom)' : $bot['company'],
				'purpose' => $bot['purpose'],
				'access'  => empty( $blocked[ $token ] ) ? 'allowed' : 'blocked',
			);
		}

		WP_CLI\Utils\format_items( WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, array( 'bot', 'company', 'purpose', 'access' ) );
	}

	/**
	 * Applies a preset to every bot.
	 *
	 * ## OPTIONS
	 *
	 * <preset>
	 * : Preset to apply.
	 * ---
	 * options:
	 *   - balanced
	 *   - block_all
	 *   - allow_all
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate preset block_all
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function preset( $args, $assoc_args ) {
		if ( ! array_key_exists( $args[0], BotGate_Bot_List::get_presets() ) ) {
			WP_CLI::error( 'Unknown preset. Use balanced, block_all or allow_all.' );
		}
		$this->save( array( 'preset' => $args[0] ) );
		WP_CLI::success( 'Preset applied: ' . $args[0] );
	}

	/**
	 * Allows one or more bots. Switches the rules to custom.
	 *
	 * ## OPTIONS
	 *
	 * <bot>...
	 * : User agent tokens, as listed by `wp botgate bots`.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate allow GPTBot ClaudeBot
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function allow( $args, $assoc_args ) {
		$this->set_access( $args, false );
	}

	/**
	 * Blocks one or more bots. Switches the rules to custom.
	 *
	 * ## OPTIONS
	 *
	 * <bot>...
	 * : User agent tokens, as listed by `wp botgate bots`.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate block PerplexityBot
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function block( $args, $assoc_args ) {
		$this->set_access( $args, true );
	}

	/**
	 * Prints the rules BotGate adds to robots.txt.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate robots
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function robots( $args, $assoc_args ) {
		$settings = BotGate::get_settings();
		WP_CLI::log( rtrim( BotGate_Robots::build_block( BotGate::get_blocked_map( $settings ), BotGate_Robots::get_block_options( $settings ) ) ) );
	}

	/**
	 * Checks whether bots may crawl a URL, using the robots.txt crawlers get.
	 *
	 * ## OPTIONS
	 *
	 * <url>
	 * : Page URL or path on this site.
	 *
	 * [--bot=<bot>]
	 * : User agent token. Without it, every bot is checked.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate test /members/ --bot=GPTBot
	 *     $ wp botgate test https://example.com/shop/
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function test( $args, $assoc_args ) {
		$path = BotGate_Robots_Tester::get_path( $args[0] );
		if ( false === $path ) {
			WP_CLI::error( 'That URL is not on this site.' );
		}

		$bot    = BotGate_Bot_List::sanitize_token( (string) WP_CLI\Utils\get_flag_value( $assoc_args, 'bot', '' ) );
		$tokens = '' !== $bot ? array( $bot ) : array_keys( BotGate_Bot_List::get_bots() );
		$robots = BotGate_Robots_Tester::get_robots();
		$items  = array();

		foreach ( $tokens as $token ) {
			$result  = BotGate_Robots_Tester::check( $robots['text'], $token, $path );
			$items[] = array(
				'bot'    => $token,
				'access' => $result['allowed'] ? 'allowed' : 'blocked',
				'rule'   => $result['rule'],
			);
		}

		if ( 'physical' === $robots['source'] ) {
			WP_CLI::warning( 'Checked against the physical robots.txt file.' );
		}
		WP_CLI\Utils\format_items( WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, array( 'bot', 'access', 'rule' ) );
	}

	/**
	 * Prints llms.txt.
	 *
	 * ## OPTIONS
	 *
	 * [--regenerate]
	 * : Rebuild the file instead of using the cached copy.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate llms --regenerate
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function llms( $args, $assoc_args ) {
		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'regenerate', false ) ) {
			BotGate_Llms::flush_cache();
		}
		WP_CLI::log( rtrim( BotGate_Llms::get_content() ) );
	}

	/**
	 * Adds a bot to the list. It follows the presets, based on its purpose.
	 *
	 * ## OPTIONS
	 *
	 * <bot>
	 * : User agent token, e.g. ExampleBot.
	 *
	 * [--purpose=<purpose>]
	 * : What the bot collects content for.
	 * ---
	 * default: training
	 * options:
	 *   - training
	 *   - search
	 *   - user
	 *   - other
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate add-bot ExampleBot --purpose=search
	 *
	 * @subcommand add-bot
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function add_bot( $args, $assoc_args ) {
		$token = BotGate_Bot_List::sanitize_token( $args[0] );
		$bots  = BotGate_Bot_List::get_bots();
		if ( '' === $token ) {
			WP_CLI::error( 'Enter a user agent, such as ExampleBot.' );
		}
		if ( in_array( strtolower( $token ), array_map( 'strtolower', array_keys( $bots ) ), true ) ) {
			WP_CLI::error( sprintf( '%s is already in the list.', $token ) );
		}

		$settings = BotGate::get_settings();
		$custom   = BotGate_Bot_List::sanitize_custom_bots( $settings['custom_bots'] );
		if ( count( $custom ) >= BotGate_Bot_List::MAX_CUSTOM ) {
			WP_CLI::error( sprintf( 'You can add up to %d bots.', BotGate_Bot_List::MAX_CUSTOM ) );
		}
		$custom[] = array(
			'token'   => $token,
			'purpose' => (string) WP_CLI\Utils\get_flag_value( $assoc_args, 'purpose', BotGate_Bot_List::PURPOSE_TRAINING ),
		);

		$this->save( array( 'custom_bots' => $custom ) );
		$blocked = BotGate::get_blocked_map();
		WP_CLI::success( sprintf( 'Added %s (%s).', $token, empty( $blocked[ $token ] ) ? 'allowed' : 'blocked' ) );
	}

	/**
	 * Removes a bot you added.
	 *
	 * ## OPTIONS
	 *
	 * <bot>
	 * : User agent token.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate remove-bot ExampleBot
	 *
	 * @subcommand remove-bot
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function remove_bot( $args, $assoc_args ) {
		$settings = BotGate::get_settings();
		$custom   = BotGate_Bot_List::sanitize_custom_bots( $settings['custom_bots'] );
		$kept     = array_values(
			array_filter(
				$custom,
				function ( $bot ) use ( $args ) {
					return strtolower( $bot['token'] ) !== strtolower( $args[0] );
				}
			)
		);

		if ( count( $kept ) === count( $custom ) ) {
			if ( isset( array_change_key_case( BotGate_Bot_List::get_known_bots() )[ strtolower( $args[0] ) ] ) ) {
				WP_CLI::error( sprintf( '%s ships with BotGate and cannot be removed. Use `wp botgate allow` or `wp botgate block`.', $args[0] ) );
			}
			WP_CLI::error( sprintf( 'Unknown bot: %s. Run `wp botgate bots` to list them.', $args[0] ) );
		}

		$this->save( array( 'custom_bots' => $kept ) );
		WP_CLI::success( sprintf( 'Removed %s.', $args[0] ) );
	}

	/**
	 * Lists, adds or removes folder rules: folders the allowed AI bots may not crawl.
	 *
	 * ## OPTIONS
	 *
	 * [<action>]
	 * : What to do.
	 * ---
	 * default: list
	 * options:
	 *   - list
	 *   - add
	 *   - remove
	 *   - clear
	 * ---
	 *
	 * [<path>...]
	 * : Paths for add and remove, such as /members/.
	 *
	 * [--quick=<rules>]
	 * : Comma-separated quick rules to turn on with add, or off with remove: uploads, feeds, search, rest.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate paths
	 *     $ wp botgate paths add /members/ /drafts/
	 *     $ wp botgate paths add --quick=uploads,feeds
	 *     $ wp botgate paths remove /drafts/
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function paths( $args, $assoc_args ) {
		$action   = $args ? array_shift( $args ) : 'list';
		$settings = BotGate::get_settings();
		$paths    = BotGate_Robots::sanitize_paths( $settings['paths'] );
		$quick    = array_values( (array) $settings['quick_paths'] );
		$keys     = array_filter( array_map( 'trim', explode( ',', (string) WP_CLI\Utils\get_flag_value( $assoc_args, 'quick', '' ) ) ) );
		$unknown  = array_diff( $keys, array_keys( BotGate_Robots::get_quick_paths() ) );

		if ( $unknown ) {
			WP_CLI::error( 'Unknown quick rule: ' . implode( ', ', $unknown ) . '. Use uploads, feeds, search or rest.' );
		}

		switch ( $action ) {
			case 'list':
				foreach ( BotGate_Robots::get_quick_paths() as $key => $rule ) {
					WP_CLI::log( sprintf( '%s %-8s %s', in_array( $key, $quick, true ) ? '[x]' : '[ ]', $key, implode( ' ', $rule['paths'] ) ) );
				}
				WP_CLI::log( $paths ? implode( "\n", $paths ) : 'No folder rules of your own.' );
				return;
			case 'add':
				$paths = BotGate_Robots::sanitize_paths( array_merge( $paths, $args ) );
				$quick = array_values( array_unique( array_merge( $quick, $keys ) ) );
				break;
			case 'remove':
				$remove = BotGate_Robots::sanitize_paths( $args );
				$paths  = array_values( array_diff( $paths, $remove ) );
				$quick  = array_values( array_diff( $quick, $keys ) );
				break;
			case 'clear':
				$paths = array();
				$quick = array();
				break;
			default:
				WP_CLI::error( 'Use list, add, remove or clear.' );
		}

		$this->save(
			array(
				'paths'       => $paths,
				'quick_paths' => $quick,
			)
		);
		WP_CLI::success( 'Folder rules saved.' );
	}

	/**
	 * Shows or changes the Content Signals in robots.txt.
	 *
	 * ## OPTIONS
	 *
	 * [--enable]
	 * : Add the Content-Signal line to robots.txt.
	 *
	 * [--disable]
	 * : Remove it.
	 *
	 * [--search=<value>]
	 * : Search results: yes, no or unset.
	 *
	 * [--ai-input=<value>]
	 * : AI answers: yes, no or unset.
	 *
	 * [--ai-train=<value>]
	 * : AI training: yes, no or unset.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate signals
	 *     $ wp botgate signals --enable --ai-train=no
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function signals( $args, $assoc_args ) {
		$settings = BotGate::get_settings();
		$signals  = $settings['signals'];
		$changed  = false;

		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'enable', false ) ) {
			$signals['enabled'] = true;
			$changed            = true;
		}
		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'disable', false ) ) {
			$signals['enabled'] = false;
			$changed            = true;
		}
		foreach ( array(
			'search'   => 'search',
			'ai-input' => 'ai_input',
			'ai-train' => 'ai_train',
		) as $flag => $key ) {
			if ( ! isset( $assoc_args[ $flag ] ) ) {
				continue;
			}
			$value = 'unset' === $assoc_args[ $flag ] ? '' : $assoc_args[ $flag ];
			if ( ! in_array( $value, array( 'yes', 'no', '' ), true ) ) {
				WP_CLI::error( sprintf( '--%s must be yes, no or unset.', $flag ) );
			}
			$signals[ $key ] = $value;
			$changed         = true;
		}

		if ( $changed ) {
			$this->save( array( 'signals' => $signals ) );
			$settings = BotGate::get_settings();
		}

		$value = BotGate_Robots::signals_value( $settings['signals'] );
		WP_CLI::log( empty( $settings['signals']['enabled'] ) ? 'Content Signals: off' : 'Content-Signal: ' . ( '' === $value ? '(none set)' : $value ) );
	}

	/**
	 * Resets every BotGate setting to its default.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Answer yes to the confirmation message.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate reset --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function reset( $args, $assoc_args ) {
		WP_CLI::confirm( 'Reset all BotGate settings to their defaults?', $assoc_args );
		BotGate::reset_settings();
		WP_CLI::success( 'Settings reset. The recommended preset is active.' );
	}

	/**
	 * Shows the last changes to BotGate's settings.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate history
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function history( $args, $assoc_args ) {
		$items = array();
		foreach ( BotGate_History::get_entries() as $entry ) {
			$items[] = array(
				'time'    => gmdate( 'Y-m-d H:i:s', (int) $entry['time'] ) . ' UTC',
				'who'     => BotGate_History::get_author( $entry ),
				'changes' => implode( '; ', array_map( array( 'BotGate_History', 'describe' ), (array) $entry['changes'] ) ),
			);
		}
		if ( ! $items ) {
			WP_CLI::log( 'No changes recorded yet.' );
			return;
		}
		WP_CLI\Utils\format_items( WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, array( 'time', 'who', 'changes' ) );
	}

	/**
	 * Downloads your live robots.txt and compares it with what BotGate expects.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp botgate check-live
	 *
	 * @subcommand check-live
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function check_live( $args, $assoc_args ) {
		$result = BotGate_Live_Check::run();
		WP_CLI::log( 'Checked ' . $result['url'] );
		foreach ( $result['items'] as $item ) {
			$message = $item['message'] . ( $item['lines'] ? "\n  " . implode( "\n  ", $item['lines'] ) : '' );
			if ( 'good' === $item['status'] ) {
				WP_CLI::success( $message );
			} else {
				WP_CLI::warning( $message );
			}
		}
	}

	/**
	 * Sets bots to allowed or blocked.
	 *
	 * @param string[] $tokens  User agent tokens.
	 * @param bool     $blocked Whether to block.
	 */
	private function set_access( array $tokens, $blocked ) {
		$unknown = BotGate::set_access( $tokens, $blocked );
		if ( $unknown ) {
			WP_CLI::error( sprintf( 'Unknown bot: %s. Run `wp botgate bots` to list them.', implode( ', ', $unknown ) ) );
		}
		WP_CLI::success( sprintf( '%s: %s', $blocked ? 'Blocked' : 'Allowed', implode( ', ', $tokens ) ) );
	}

	/**
	 * Saves settings through the same sanitizer as the settings screen.
	 *
	 * @param array $input Settings to change.
	 */
	private function save( array $input ) {
		BotGate::update_settings( $input );
	}
}
