<?php
/**
 * Dashboard widget: BotGate at a glance.
 *
 * @package BotGate
 *
 * @var array $settings    Settings.
 * @var bool  $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_blocked   = BotGate::get_blocked_map( $settings );
$botgate_n_blocked = count( array_filter( $botgate_blocked ) );
$botgate_conflicts = BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) );
$botgate_presets   = BotGate_Bot_List::get_presets();
$botgate_new       = BotGate_New_Bots::get_message( $settings );
$botgate_on        = __( 'On', 'anilsuwal-botgate' );
$botgate_off       = __( 'Off', 'anilsuwal-botgate' );
$botgate_signals   = array(
	__( 'Content Signals', 'anilsuwal-botgate' ) => ! empty( $settings['signals']['enabled'] ),
	__( 'TDMRep', 'anilsuwal-botgate' )          => ! empty( $settings['tdmrep']['enabled'] ),
	__( 'noai tags', 'anilsuwal-botgate' )       => '' !== BotGate_Noai::get_directives( $settings ),
	__( 'ai.txt', 'anilsuwal-botgate' )          => ! empty( $settings['aitxt']['enabled'] ),
);
?>
<div class="botgate-widget">
	<div class="botgate-widget-stats">
		<p>
			<span class="botgate-widget-value"><?php echo esc_html( number_format_i18n( $botgate_n_blocked ) ); ?></span>
			<span class="botgate-widget-label"><?php esc_html_e( 'AI bots blocked', 'anilsuwal-botgate' ); ?></span>
		</p>
		<p>
			<span class="botgate-widget-value"><?php echo esc_html( number_format_i18n( count( $botgate_blocked ) - $botgate_n_blocked ) ); ?></span>
			<span class="botgate-widget-label"><?php esc_html_e( 'AI bots allowed', 'anilsuwal-botgate' ); ?></span>
		</p>
	</div>

	<p>
		<?php
		echo esc_html(
			isset( $botgate_presets[ $settings['preset'] ] )
				? $botgate_presets[ $settings['preset'] ]['title']
				: __( 'Custom rules: you changed individual bots.', 'anilsuwal-botgate' )
		);
		?>
	</p>

	<?php if ( '' !== $botgate_new ) : ?>
		<p class="botgate-widget-warning"><?php echo esc_html( $botgate_new ); ?></p>
	<?php endif; ?>

	<ul class="botgate-widget-list">
		<li>
			<span><?php esc_html_e( 'robots.txt rules', 'anilsuwal-botgate' ); ?></span>
			<?php if ( $botgate_conflicts ) : ?>
				<a class="botgate-widget-warning" href="<?php echo esc_url( BotGate_Admin::tab_url( 'bots' ) ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of problems found. */
							_n( 'Active, %d conflict found', 'Active, %d conflicts found', count( $botgate_conflicts ), 'anilsuwal-botgate' ),
							count( $botgate_conflicts )
						)
					);
					?>
				</a>
			<?php else : ?>
				<strong><?php esc_html_e( 'Active, no conflicts', 'anilsuwal-botgate' ); ?></strong>
			<?php endif; ?>
		</li>
		<?php foreach ( $botgate_signals as $botgate_label => $botgate_is_on ) : ?>
			<li><span><?php echo esc_html( $botgate_label ); ?></span> <strong><?php echo esc_html( $botgate_is_on ? $botgate_on : $botgate_off ); ?></strong></li>
		<?php endforeach; ?>
		<li>
			<span><?php esc_html_e( 'llms.txt', 'anilsuwal-botgate' ); ?></span>
			<a href="<?php echo esc_url( BotGate_Llms::get_url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'View file', 'anilsuwal-botgate' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
			</a>
		</li>
	</ul>

	<p class="botgate-widget-actions">
		<a class="button" href="<?php echo esc_url( BotGate_Admin::tab_url( 'bots' ) ); ?>"><?php esc_html_e( 'Manage AI bot access', 'anilsuwal-botgate' ); ?></a>
	</p>

	<?php if ( $show_upsell ) : ?>
		<p class="botgate-widget-pro">
			<?php esc_html_e( 'robots.txt is a request, not a lock. The visit log shows which bots actually read your pages and whether they respected your rules.', 'anilsuwal-botgate' ); ?>
			<a href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Learn about Pro', 'anilsuwal-botgate' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
			</a>
		</p>
	<?php endif; ?>
</div>
