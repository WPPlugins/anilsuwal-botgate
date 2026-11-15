<?php
/**
 * Uninstall: removes BotGate options, history and cached files.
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

	global $wpdb;

	foreach ( array( 'botgate_settings', 'botgate_seen_bots', 'botgate_history', 'botgate_setup' ) as $botgate_option ) {
		delete_option( $botgate_option );
	}
	delete_transient( 'botgate_llms_cache' );

	// Each language's llms.txt has its own cache: botgate_llms_cache_{code}.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$botgate_rows = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_botgate_llms_cache_' ) . '%'
		)
	);
	foreach ( $botgate_rows as $botgate_row ) {
		delete_transient( substr( $botgate_row, strlen( '_transient_' ) ) );
	}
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
