<?php
/**
 * Site Health integration.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a robots.txt conflict test under Tools → Site Health.
 */
class BotGate_Site_Health {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_tests' ) );
	}

	/**
	 * Registers the test.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public static function register_tests( $tests ) {
		$tests['direct']['botgate_robots'] = array(
			'label' => __( 'BotGate robots.txt rules', 'anilsuwal-botgate' ),
			'test'  => array( __CLASS__, 'test_robots' ),
		);
		return $tests;
	}

	/**
	 * Runs the robots.txt test.
	 *
	 * @return array
	 */
	public static function test_robots() {
		$settings  = BotGate::get_settings();
		$conflicts = BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) );

		$result = array(
			'label'       => __( 'BotGate AI crawler rules are active in robots.txt', 'anilsuwal-botgate' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'BotGate', 'anilsuwal-botgate' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'No conflicts found. Your AI crawler rules are served in the virtual robots.txt.', 'anilsuwal-botgate' ) . '</p>',
			'actions'     => sprintf(
				'<p><a href="%s">%s</a></p>',
				esc_url( admin_url( 'options-general.php?page=botgate' ) ),
				esc_html__( 'Manage AI bot access', 'anilsuwal-botgate' )
			),
			'test'        => 'botgate_robots',
		);

		if ( $conflicts ) {
			// These two mean crawlers never get BotGate's rules; the others make them less reliable.
			$is_critical = (bool) array_intersect( array( 'physical_file', 'block_removed' ), wp_list_pluck( $conflicts, 'code' ) );

			$result['status']         = $is_critical ? 'critical' : 'recommended';
			$result['label']          = __( 'BotGate robots.txt rules may not reach AI crawlers', 'anilsuwal-botgate' );
			$result['badge']['color'] = $is_critical ? 'red' : 'orange';

			$items = '';
			foreach ( $conflicts as $conflict ) {
				$items .= '<li>' . esc_html( $conflict['message'] ) . '</li>';
			}
			$result['description'] = '<p>' . esc_html__( 'BotGate found settings that affect your robots.txt:', 'anilsuwal-botgate' ) . '</p><ul>' . $items . '</ul>';
		}

		return $result;
	}
}
