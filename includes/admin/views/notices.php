<?php
/**
 * Notices shown above every tab: setup wizard, bots added by an update, reset done.
 *
 * @package BotGate
 *
 * @var array  $settings Settings.
 * @var string $tab      Current tab.
 */

defined( 'ABSPATH' ) || exit;

$botgate_new_message = BotGate_New_Bots::get_message( $settings );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag set by our own redirect.
$botgate_notice = isset( $_GET['botgate_notice'] ) ? sanitize_key( wp_unslash( $_GET['botgate_notice'] ) ) : '';
?>
<?php if ( 'reset' === $botgate_notice ) : ?>
	<div class="notice notice-success inline botgate-notice">
		<p><?php esc_html_e( 'Settings reset to their defaults. The recommended preset is active.', 'anilsuwal-botgate' ); ?></p>
	</div>
<?php endif; ?>

<?php if ( BotGate::needs_setup() ) : ?>
	<div class="notice notice-info inline botgate-notice">
		<p><?php esc_html_e( 'Choose how AI bots may use your site in three short steps. Until then, the recommended preset is on: AI training bots are blocked, AI search is allowed.', 'anilsuwal-botgate' ); ?></p>
		<p class="botgate-notice-actions">
			<a class="button button-primary" href="<?php echo esc_url( BotGate_Admin::tab_url( 'setup' ) ); ?>"><?php esc_html_e( 'Start setup', 'anilsuwal-botgate' ); ?></a>
			<a class="button-link" href="<?php echo esc_url( BotGate_Admin::action_url( 'botgate_skip_setup' ) ); ?>"><?php esc_html_e( 'Skip setup', 'anilsuwal-botgate' ); ?></a>
		</p>
	</div>
<?php endif; ?>

<?php if ( '' !== $botgate_new_message ) : ?>
	<div class="notice notice-info inline botgate-notice" id="botgate-new-bots">
		<p><?php echo esc_html( $botgate_new_message ); ?></p>
		<p class="botgate-notice-actions">
			<?php if ( 'bots' !== $tab ) : ?>
				<a class="button" href="<?php echo esc_url( BotGate_Admin::tab_url( 'bots' ) . '#botgate-bots-title' ); ?>"><?php esc_html_e( 'Review the bots', 'anilsuwal-botgate' ); ?></a>
			<?php endif; ?>
			<a class="button-link" href="<?php echo esc_url( BotGate_Admin::action_url( 'botgate_dismiss_new_bots' ) ); ?>"><?php esc_html_e( 'Dismiss', 'anilsuwal-botgate' ); ?></a>
		</p>
	</div>
<?php endif; ?>
