<?php
/**
 * Screen 4 – Settings.
 *
 * @package BotGate
 *
 * @var array $settings Settings.
 * @var bool  $is_pro      Whether Pro is active.
 * @var bool  $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_history = BotGate_History::get_entries();
?>
<form method="post" action="options.php" class="botgate-form botgate-narrow botgate-sheet">
	<?php settings_fields( BotGate_Admin::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( BotGate::OPTION ); ?>[_tab]" value="settings">

	<section class="botgate-card" aria-labelledby="botgate-general-title">
		<h2 id="botgate-general-title"><?php esc_html_e( 'General', 'anilsuwal-botgate' ); ?></h2>

		<label class="botgate-check">
			<input type="checkbox" name="<?php echo esc_attr( BotGate::OPTION ); ?>[warn_physical_robots]" value="1" <?php checked( ! empty( $settings['warn_physical_robots'] ) ); ?> aria-describedby="botgate-warn-help">
			<span><?php esc_html_e( 'Show a warning if a physical robots.txt exists', 'anilsuwal-botgate' ); ?></span>
		</label>
		<p class="botgate-help" id="botgate-warn-help"><?php esc_html_e( 'A robots.txt file in your site root overrides the rules BotGate adds.', 'anilsuwal-botgate' ); ?></p>

		<label class="botgate-check">
			<input type="checkbox" name="<?php echo esc_attr( BotGate::OPTION ); ?>[delete_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?> aria-describedby="botgate-uninstall-help">
			<span><?php esc_html_e( 'Delete all data on uninstall', 'anilsuwal-botgate' ); ?></span>
		</label>
		<p class="botgate-help" id="botgate-uninstall-help"><?php esc_html_e( 'Removes BotGate settings and cached files when you delete the plugin.', 'anilsuwal-botgate' ); ?></p>
	</section>

	<?php
	/**
	 * Fires after the free settings card. Used by the Pro add-on.
	 *
	 * @param array $settings Settings.
	 */
	do_action( 'botgate_settings_tab_fields', $settings );
	?>

	<div class="botgate-actions botgate-savebar">
		<?php submit_button( __( 'Save changes', 'anilsuwal-botgate' ), 'primary', 'submit', false ); ?>
		<span class="botgate-savebar-status" role="status"></span>
		<a class="botgate-small botgate-savebar-end" href="<?php echo esc_url( BotGate_Admin::tab_url( 'setup' ) ); ?>"><?php esc_html_e( 'Run the setup wizard again', 'anilsuwal-botgate' ); ?></a>
	</div>
</form>

<?php
/**
 * Fires after the settings form, for cards with forms of their own (the Pro
 * add-on's license and settings import / export).
 *
 * @param array $settings Settings.
 */
do_action( 'botgate_settings_tab_after', $settings );
?>

<section class="botgate-card botgate-narrow" aria-labelledby="botgate-history-title">
	<h2 id="botgate-history-title"><?php esc_html_e( 'Recent changes', 'anilsuwal-botgate' ); ?></h2>
	<?php if ( $botgate_history ) : ?>
		<p class="botgate-muted">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of changes kept. */
					__( 'The last %d changes to BotGate settings, from this screen, WP-CLI or the REST API.', 'anilsuwal-botgate' ),
					BotGate_History::MAX
				)
			);
			?>
		</p>
		<div class="botgate-table-wrap">
			<table class="botgate-table botgate-history">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'When', 'anilsuwal-botgate' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Who', 'anilsuwal-botgate' ); ?></th>
						<th scope="col"><?php esc_html_e( 'What changed', 'anilsuwal-botgate' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $botgate_history as $botgate_entry ) : ?>
						<tr>
							<td>
								<time datetime="<?php echo esc_attr( gmdate( 'c', (int) $botgate_entry['time'] ) ); ?>" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $botgate_entry['time'] ) ); ?>">
									<?php
									/* translators: %s: time since the change, e.g. "5 mins". */
									echo esc_html( sprintf( __( '%s ago', 'anilsuwal-botgate' ), human_time_diff( (int) $botgate_entry['time'] ) ) );
									?>
								</time>
							</td>
							<td><?php echo esc_html( BotGate_History::get_author( $botgate_entry ) ); ?></td>
							<td>
								<ul class="botgate-history-changes">
									<?php foreach ( (array) $botgate_entry['changes'] as $botgate_change ) : ?>
										<li><?php echo esc_html( BotGate_History::describe( (array) $botgate_change ) ); ?></li>
									<?php endforeach; ?>
								</ul>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php else : ?>
		<p class="botgate-muted"><?php esc_html_e( 'No changes yet. Changes saved from now on are listed here.', 'anilsuwal-botgate' ); ?></p>
	<?php endif; ?>
</section>

<section class="botgate-card botgate-narrow" aria-labelledby="botgate-reset-title">
	<h2 id="botgate-reset-title"><?php esc_html_e( 'Reset settings', 'anilsuwal-botgate' ); ?></h2>
	<p class="botgate-muted"><?php esc_html_e( 'Puts every BotGate setting back to its default: the recommended preset, no bots or folder rules of your own, usage signals off, and an llms.txt with only your site name and description.', 'anilsuwal-botgate' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="botgate-reset-form">
		<input type="hidden" name="action" value="botgate_reset">
		<?php wp_nonce_field( 'botgate_reset' ); ?>
		<button type="submit" class="button botgate-button-danger"><?php esc_html_e( 'Reset to defaults', 'anilsuwal-botgate' ); ?></button>
	</form>
</section>

<?php if ( $show_upsell ) : ?>
	<section class="botgate-card botgate-narrow botgate-pro-card" aria-labelledby="botgate-pro-settings-title">
		<h2 id="botgate-pro-settings-title"><?php esc_html_e( 'More settings in Pro', 'anilsuwal-botgate' ); ?> <?php echo BotGate_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></h2>
		<ul class="botgate-list">
			<li><?php esc_html_e( 'Email alerts when an unknown bot crosses a request threshold', 'anilsuwal-botgate' ); ?></li>
			<li><?php esc_html_e( 'Visit log retention of 7, 30 or 90 days', 'anilsuwal-botgate' ); ?></li>
			<li><?php esc_html_e( 'Block IP ranges for bots that fake their user agent', 'anilsuwal-botgate' ); ?></li>
			<li><?php esc_html_e( 'Import and export settings as JSON', 'anilsuwal-botgate' ); ?></li>
		</ul>
		<a class="button" href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Learn about Pro', 'anilsuwal-botgate' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
		</a>
	</section>
<?php endif; ?>
