<?php
/**
 * Plugin Name:       BotGate – AI Crawler Control
 * Description:       Control which AI bots can read your content through robots.txt rules, and publish an llms.txt file for AI search tools.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Anil Suwal
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       anilsuwal-botgate
 * Domain Path:       /languages
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

define( 'BOTGATE_VERSION', '1.1.0' );
define( 'BOTGATE_FILE', __FILE__ );
define( 'BOTGATE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOTGATE_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'BOTGATE_PRO_URL' ) ) {
	define( 'BOTGATE_PRO_URL', '' );
}

require_once BOTGATE_DIR . 'includes/class-bot-list.php';
require_once BOTGATE_DIR . 'includes/class-new-bots.php';
require_once BOTGATE_DIR . 'includes/class-robots.php';
require_once BOTGATE_DIR . 'includes/class-robots-tester.php';
require_once BOTGATE_DIR . 'includes/class-live-check.php';
require_once BOTGATE_DIR . 'includes/class-multilingual.php';
require_once BOTGATE_DIR . 'includes/class-llms.php';
require_once BOTGATE_DIR . 'includes/class-tdmrep.php';
require_once BOTGATE_DIR . 'includes/class-aitxt.php';
require_once BOTGATE_DIR . 'includes/class-noai.php';
require_once BOTGATE_DIR . 'includes/class-history.php';
require_once BOTGATE_DIR . 'includes/class-rest.php';
require_once BOTGATE_DIR . 'includes/class-site-health.php';
require_once BOTGATE_DIR . 'includes/class-botgate.php';

if ( is_admin() ) {
	require_once BOTGATE_DIR . 'includes/admin/class-admin.php';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once BOTGATE_DIR . 'includes/class-cli.php';
	WP_CLI::add_command( 'botgate', 'BotGate_CLI' );
}

register_activation_hook( __FILE__, array( 'BotGate', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BotGate', 'deactivate' ) );

BotGate::instance();
