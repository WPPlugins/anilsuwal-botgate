<?php
/**
 * Uninstall: removes BotGate options and transients.
 *
 * @package BotGate
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Removes data for the current site, unless the user opted to keep it.
 */
function botgate_uninstall_site() {
	$settings = get_option( 'botgate_settings' );
	if ( is_array( $settings ) && isset( $settings['delete_on_uninstall'] ) && ! $settings['delete_on_uninstall'] ) {
		return;
	}

	delete_option( 'botgate_settings' );
	delete_transient( 'botgate_llms_cache' );
}

if ( is_multisite() ) {
	$botgate_site_ids = get_sites(
		array(
			'fields'     => 'ids',
			'number'     => 0,
			'network_id' => get_current_network_id(),
		)
	);
	foreach ( $botgate_site_ids as $botgate_site_id ) {
		switch_to_blog( $botgate_site_id );
		botgate_uninstall_site();
		restore_current_blog();
	}
} else {
	botgate_uninstall_site();
}
