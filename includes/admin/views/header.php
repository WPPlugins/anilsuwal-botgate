<?php
/**
 * Shared header and tab bar.
 *
 * @package BotGate
 *
 * @var string $tab    Current tab.
 * @var array  $tabs   Tabs.
 * @var bool   $is_pro      Whether Pro is active.
 * @var bool   $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_version_parts = explode( '.', BOTGATE_VERSION );
$botgate_short_version = $botgate_version_parts[0] . '.' . ( isset( $botgate_version_parts[1] ) ? $botgate_version_parts[1] : '0' );
?>
<div class="botgate-header">
	<div class="botgate-brand">
		<span class="botgate-logo"><?php echo BotGate_Admin::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
		<h1><?php esc_html_e( 'BotGate', 'anilsuwal-botgate' ); ?></h1>
		<?php if ( $is_pro ) : ?>
			<span class="botgate-badge botgate-badge-pro"><?php esc_html_e( 'PRO', 'anilsuwal-botgate' ); ?></span>
		<?php else : ?>
			<span class="botgate-badge botgate-badge-free">
				<?php
				/* translators: %s: plugin version, e.g. 1.0. */
				echo esc_html( sprintf( __( 'Free %s', 'anilsuwal-botgate' ), $botgate_short_version ) );
				?>
			</span>
		<?php endif; ?>
	</div>
	<div class="botgate-header-actions">
		<?php if ( $show_upsell ) : ?>
			<a class="button botgate-upgrade" href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Upgrade to Pro', 'anilsuwal-botgate' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
</div>

<?php if ( 'setup' === $tab ) : ?>
	<h2 class="botgate-setup-title"><?php esc_html_e( 'Set up BotGate', 'anilsuwal-botgate' ); ?></h2>
<?php else : ?>
<nav class="botgate-tabs" aria-label="<?php esc_attr_e( 'BotGate sections', 'anilsuwal-botgate' ); ?>">
	<?php foreach ( $tabs as $botgate_slug => $botgate_tab ) : ?>
		<a href="<?php echo esc_url( BotGate_Admin::tab_url( $botgate_slug ) ); ?>"
			class="botgate-tab<?php echo $botgate_slug === $tab ? ' is-active' : ''; ?>"
			<?php echo $botgate_slug === $tab ? 'aria-current="page"' : ''; ?>>
			<?php echo esc_html( $botgate_tab['label'] ); ?>
			<?php
			if ( ! empty( $botgate_tab['pro'] ) && $show_upsell ) {
				echo BotGate_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method.
			}
			?>
		</a>
	<?php endforeach; ?>
</nav>
<?php endif; ?>
<hr class="wp-header-end">
