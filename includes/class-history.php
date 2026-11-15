<?php
/**
 * Settings change history.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the last changes to BotGate's settings: when, by whom, and what.
 *
 * Entries store change codes, not sentences, so each viewer reads them in
 * their own language.
 */
class BotGate_History {

	const OPTION = 'botgate_history';
	const MAX    = 20;

	const SOURCE_ADMIN = 'admin';
	const SOURCE_CLI   = 'cli';
	const SOURCE_REST  = 'rest';
	const SOURCE_SETUP = 'setup';
	const SOURCE_RESET = 'reset';

	/**
	 * Source set by the code making the change, or '' to detect it.
	 *
	 * @var string
	 */
	private static $source = '';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'update_option_' . BotGate::OPTION, array( __CLASS__, 'record' ), 10, 2 );
		add_action( 'add_option_' . BotGate::OPTION, array( __CLASS__, 'record_added' ), 10, 2 );
	}

	/**
	 * Sets where the next changes come from, such as the setup wizard.
	 *
	 * @param string $source One of the SOURCE_* constants, or '' to detect it.
	 */
	public static function set_source( $source ) {
		self::$source = (string) $source;
	}

	/**
	 * Where the current change comes from.
	 *
	 * @return string
	 */
	public static function get_source() {
		if ( '' !== self::$source ) {
			return self::$source;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return self::SOURCE_CLI;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return self::SOURCE_REST;
		}
		return self::SOURCE_ADMIN;
	}

	/**
	 * Records a settings change. Runs on update_option_botgate_settings.
	 *
	 * @param mixed $old Previous value.
	 * @param mixed $new New value.
	 */
	public static function record( $old, $new ) {
		$source = self::get_source();
		if ( self::SOURCE_RESET === $source ) {
			$changes = array( array( 'type' => 'reset' ) );
		} else {
			$changes = self::diff( $old, $new );
			if ( $changes && self::SOURCE_SETUP === $source ) {
				array_unshift( $changes, array( 'type' => 'setup' ) );
			}
		}
		if ( ! $changes ) {
			return;
		}

		$entries = self::get_entries();
		array_unshift(
			$entries,
			array(
				'time'    => time(),
				'user'    => get_current_user_id(),
				'source'  => $source,
				'changes' => $changes,
			)
		);
		update_option( self::OPTION, array_slice( $entries, 0, self::MAX ), false );
	}

	/**
	 * Records a save that WordPress made by adding the option. It does that
	 * while the stored value still equals the registered default, so the
	 * first change after a new install, or after a reset, arrives here.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 */
	public static function record_added( $option, $value ) {
		self::record( BotGate::get_defaults(), $value );
	}

	/**
	 * Saved entries, newest first.
	 *
	 * @return array List of [ 'time', 'user', 'source', 'changes' ].
	 */
	public static function get_entries() {
		$entries = get_option( self::OPTION, array() );
		return is_array( $entries ) ? array_values( array_filter( $entries, 'is_array' ) ) : array();
	}

	/**
	 * What changed between two settings values.
	 *
	 * @param mixed $old Previous value.
	 * @param mixed $new New value.
	 * @return array List of changes: [ 'type' => string, ... ].
	 */
	public static function diff( $old, $new ) {
		$before  = BotGate::normalize_settings( $old );
		$after   = BotGate::normalize_settings( $new );
		$changes = array();

		if ( $before['preset'] !== $after['preset'] ) {
			$changes[] = array(
				'type'   => 'preset',
				'preset' => (string) $after['preset'],
			);
		}

		$old_bots = wp_list_pluck( BotGate_Bot_List::sanitize_custom_bots( $before['custom_bots'] ), 'token' );
		$new_bots = wp_list_pluck( BotGate_Bot_List::sanitize_custom_bots( $after['custom_bots'] ), 'token' );
		foreach ( array(
			'bots_added'   => array_diff( $new_bots, $old_bots ),
			'bots_removed' => array_diff( $old_bots, $new_bots ),
		) as $type => $bots ) {
			if ( $bots ) {
				$changes[] = array(
					'type' => $type,
					'bots' => array_values( $bots ),
				);
			}
		}

		// Bots added or removed above have no state on one side, so they are not listed again.
		$map_before = BotGate::get_blocked_map( $before );
		$map_after  = BotGate::get_blocked_map( $after );
		$switched   = array(
			'blocked' => array(),
			'allowed' => array(),
		);
		foreach ( $map_after as $token => $is_blocked ) {
			if ( isset( $map_before[ $token ] ) && $map_before[ $token ] !== $is_blocked ) {
				$switched[ $is_blocked ? 'blocked' : 'allowed' ][] = $token;
			}
		}
		foreach ( $switched as $type => $bots ) {
			if ( $bots ) {
				$changes[] = array(
					'type' => $type,
					'bots' => $bots,
				);
			}
		}

		if ( BotGate_Robots::sanitize_paths( $before['paths'] ) !== BotGate_Robots::sanitize_paths( $after['paths'] )
			|| array_values( (array) $before['quick_paths'] ) !== array_values( (array) $after['quick_paths'] ) ) {
			$changes[] = array( 'type' => 'paths' );
		}

		foreach ( array( 'signals', 'tdmrep', 'aitxt' ) as $group ) {
			if ( $before[ $group ] == $after[ $group ] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Same keys and values, in any order.
				continue;
			}
			$was = ! empty( $before[ $group ]['enabled'] );
			$is  = ! empty( $after[ $group ]['enabled'] );
			$changes[] = array(
				'type'  => $group,
				'state' => $was === $is ? 'changed' : ( $is ? 'on' : 'off' ),
			);
		}

		if ( $before['noai'] != $after['noai'] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Same keys and values, in any order.
			$changes[] = array( 'type' => 'noai' );
		}
		if ( $before['llms'] != $after['llms'] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Same keys and values, in any order.
			$changes[] = array( 'type' => 'llms' );
		}
		if ( $before['warn_physical_robots'] !== $after['warn_physical_robots'] || $before['delete_on_uninstall'] !== $after['delete_on_uninstall'] ) {
			$changes[] = array( 'type' => 'settings' );
		}

		// Keys BotGate does not own, such as the Pro add-on's.
		if ( ! $changes && $before != $after ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Same keys and values, in any order.
			$changes[] = array( 'type' => 'other' );
		}

		return $changes;
	}

	/**
	 * One change as a sentence in the current language.
	 *
	 * @param array $change Change from diff().
	 * @return string Plain text.
	 */
	public static function describe( array $change ) {
		$type  = isset( $change['type'] ) ? $change['type'] : '';
		$state = isset( $change['state'] ) ? $change['state'] : '';
		$bots  = isset( $change['bots'] ) ? array_map( 'strval', (array) $change['bots'] ) : array();

		switch ( $type ) {
			case 'preset':
				$presets = BotGate_Bot_List::get_presets();
				if ( isset( $change['preset'], $presets[ $change['preset'] ] ) ) {
					/* translators: %s: preset name, e.g. "Block training, allow search". */
					return sprintf( __( 'Applied the preset "%s"', 'anilsuwal-botgate' ), $presets[ $change['preset'] ]['title'] );
				}
				return __( 'Switched to custom rules', 'anilsuwal-botgate' );
			case 'blocked':
				return self::describe_bots(
					$bots,
					/* translators: %s: list of bot user agents. */
					__( 'Blocked %s', 'anilsuwal-botgate' ),
					/* translators: %d: number of bots. */
					_n( 'Blocked %d bot', 'Blocked %d bots', count( $bots ), 'anilsuwal-botgate' )
				);
			case 'allowed':
				return self::describe_bots(
					$bots,
					/* translators: %s: list of bot user agents. */
					__( 'Allowed %s', 'anilsuwal-botgate' ),
					/* translators: %d: number of bots. */
					_n( 'Allowed %d bot', 'Allowed %d bots', count( $bots ), 'anilsuwal-botgate' )
				);
			case 'bots_added':
				/* translators: %s: list of bot user agents. */
				return sprintf( __( 'Added %s to the bot list', 'anilsuwal-botgate' ), implode( ', ', $bots ) );
			case 'bots_removed':
				/* translators: %s: list of bot user agents. */
				return sprintf( __( 'Removed %s from the bot list', 'anilsuwal-botgate' ), implode( ', ', $bots ) );
			case 'paths':
				return __( 'Changed the folder rules', 'anilsuwal-botgate' );
			case 'signals':
				if ( 'on' === $state ) {
					return __( 'Turned on Content Signals', 'anilsuwal-botgate' );
				}
				return 'off' === $state ? __( 'Turned off Content Signals', 'anilsuwal-botgate' ) : __( 'Changed the Content Signals', 'anilsuwal-botgate' );
			case 'tdmrep':
				if ( 'on' === $state ) {
					return __( 'Turned on the TDMRep reservation', 'anilsuwal-botgate' );
				}
				return 'off' === $state ? __( 'Turned off the TDMRep reservation', 'anilsuwal-botgate' ) : __( 'Changed the TDMRep policy URL', 'anilsuwal-botgate' );
			case 'aitxt':
				if ( 'on' === $state ) {
					return __( 'Turned on ai.txt', 'anilsuwal-botgate' );
				}
				return 'off' === $state ? __( 'Turned off ai.txt', 'anilsuwal-botgate' ) : __( 'Changed the ai.txt file types', 'anilsuwal-botgate' );
			case 'noai':
				return __( 'Changed the noai and noimageai tags', 'anilsuwal-botgate' );
			case 'llms':
				return __( 'Changed the llms.txt content', 'anilsuwal-botgate' );
			case 'settings':
				return __( 'Changed the general settings', 'anilsuwal-botgate' );
			case 'setup':
				return __( 'Finished the setup wizard', 'anilsuwal-botgate' );
			case 'reset':
				return __( 'Reset all settings to their defaults', 'anilsuwal-botgate' );
			default:
				return __( 'Changed other settings', 'anilsuwal-botgate' );
		}
	}

	/**
	 * Lists bots by name, or counts them when there are many.
	 *
	 * @param string[] $bots   Tokens.
	 * @param string   $list   Format with %s for the list.
	 * @param string   $counts Format with %d for the count.
	 * @return string
	 */
	private static function describe_bots( array $bots, $list, $counts ) {
		return count( $bots ) > 5 ? sprintf( $counts, count( $bots ) ) : sprintf( $list, implode( ', ', $bots ) );
	}

	/**
	 * Who made a change.
	 *
	 * @param array $entry Entry from get_entries().
	 * @return string Plain text.
	 */
	public static function get_author( array $entry ) {
		$source = isset( $entry['source'] ) ? $entry['source'] : '';
		$user   = ! empty( $entry['user'] ) ? get_userdata( (int) $entry['user'] ) : false;
		$name   = $user ? $user->display_name : '';

		if ( self::SOURCE_CLI === $source ) {
			return '' === $name ? 'WP-CLI' : $name . ' (WP-CLI)';
		}
		if ( '' === $name ) {
			$name = __( 'Unknown user', 'anilsuwal-botgate' );
		}
		/* translators: %s: user display name. */
		return self::SOURCE_REST === $source ? sprintf( __( '%s (REST API)', 'anilsuwal-botgate' ), $name ) : $name;
	}
}
