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
?>
<form method="post" action="options.php" class="botgate-form botgate-narrow">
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

	<div class="botgate-actions">
		<?php submit_button( __( 'Save changes', 'anilsuwal-botgate' ), 'primary', 'submit', false ); ?>
	</div>
</form>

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
