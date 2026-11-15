<?php
/**
 * Bots added by a plugin update.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tracks which shipped bots the site owner has seen, so an update that adds
 * bots can say so instead of changing robots.txt quietly.
 */
class BotGate_New_Bots {

	const OPTION = 'botgate_seen_bots';

	/**
	 * Shipped bots the site owner has not seen yet, in list order.
	 *
	 * Sites from before this option existed fall back to the bots in their
	 * saved settings: saving stores the state of every bot known at the time.
	 *
	 * @return string[] User agent tokens.
	 */
	public static function get_new() {
		$seen = get_option( self::OPTION, null );
		if ( ! is_array( $seen ) ) {
			$saved = get_option( BotGate::OPTION, array() );
			if ( ! is_array( $saved ) || empty( $saved['blocked'] ) || ! is_array( $saved['blocked'] ) ) {
				return array();
			}
			$seen = array_keys( $saved['blocked'] );
		}

		$seen = array_map( 'strtolower', array_map( 'strval', $seen ) );
		$new  = array();
		foreach ( array_keys( BotGate_Bot_List::get_known_bots() ) as $token ) {
			if ( ! in_array( strtolower( $token ), $seen, true ) ) {
				$new[] = $token;
			}
		}
		return $new;
	}

	/**
	 * Marks every shipped bot as seen.
	 */
	public static function mark_seen() {
		update_option( self::OPTION, array_keys( BotGate_Bot_List::get_known_bots() ), false );
	}

	/**
	 * Notice text for the new bots, or '' when there are none.
	 *
	 * @param array|null $settings Settings, or null to load them.
	 * @return string Plain text.
	 */
	public static function get_message( $settings = null ) {
		$new = self::get_new();
		if ( ! $new ) {
			return '';
		}
		if ( null === $settings ) {
			$settings = BotGate::get_settings();
		}

		$blocked = BotGate::get_blocked_map( $settings );
		$items   = array();
		foreach ( $new as $token ) {
			$items[] = sprintf(
				/* translators: 1: bot user agent, e.g. GPTBot. 2: "blocked" or "allowed". */
				__( '%1$s (%2$s)', 'anilsuwal-botgate' ),
				$token,
				empty( $blocked[ $token ] ) ? __( 'allowed', 'anilsuwal-botgate' ) : __( 'blocked', 'anilsuwal-botgate' )
			);
		}

		$presets = BotGate_Bot_List::get_presets();
		if ( isset( $presets[ $settings['preset'] ] ) ) {
			/* translators: %s: preset name, e.g. "Block training, allow search". */
			$rule = sprintf( __( 'They follow your preset, "%s".', 'anilsuwal-botgate' ), $presets[ $settings['preset'] ]['title'] );
		} else {
			$rule = __( 'They use the recommended setting: AI training bots are blocked, the others are allowed.', 'anilsuwal-botgate' );
		}

		return sprintf(
			/* translators: 1: number of bots. 2: list of bots with their access, e.g. "GPTBot (blocked), OAI-SearchBot (allowed)". */
			_n( 'This BotGate update added %1$d AI bot: %2$s.', 'This BotGate update added %1$d AI bots: %2$s.', count( $new ), 'anilsuwal-botgate' ),
			count( $new ),
			implode( ', ', $items )
		) . ' ' . $rule;
	}
}
