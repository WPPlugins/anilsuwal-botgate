<?php
/**
 * Screen 1 – AI Bots.
 *
 * @package BotGate
 *
 * @var array $settings Settings.
 * @var bool  $is_pro      Whether Pro is active.
 * @var bool  $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_bots      = BotGate_Bot_List::get_bots();
$botgate_presets   = BotGate_Bot_List::get_presets();
$botgate_blocked   = BotGate::get_blocked_map( $settings );
$botgate_preset    = array_key_exists( $settings['preset'], $botgate_presets ) ? $settings['preset'] : BotGate_Bot_List::PRESET_CUSTOM;
$botgate_conflicts = BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) );
$botgate_n_blocked = count( array_filter( $botgate_blocked ) );
$botgate_n_allowed = count( $botgate_blocked ) - $botgate_n_blocked;
?>
<form method="post" action="options.php" id="botgate-bots-form" class="botgate-form">
	<?php settings_fields( BotGate_Admin::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( BotGate::OPTION ); ?>[_tab]" value="bots">
	<input type="hidden" name="<?php echo esc_attr( BotGate::OPTION ); ?>[preset]" id="botgate-preset" value="<?php echo esc_attr( $botgate_preset ); ?>">

	<?php if ( $botgate_conflicts ) : ?>
		<div class="notice notice-warning inline botgate-notice">
			<p><strong><?php esc_html_e( 'Your robots.txt rules may not reach AI crawlers:', 'anilsuwal-botgate' ); ?></strong></p>
			<ul>
				<?php foreach ( $botgate_conflicts as $botgate_conflict ) : ?>
					<li><?php echo esc_html( $botgate_conflict['message'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="botgate-summary">
		<div class="botgate-card botgate-stat">
			<span class="botgate-stat-label"><?php esc_html_e( 'AI bots blocked', 'anilsuwal-botgate' ); ?></span>
			<span class="botgate-stat-value" id="botgate-count-blocked"><?php echo esc_html( number_format_i18n( $botgate_n_blocked ) ); ?></span>
		</div>
		<div class="botgate-card botgate-stat">
			<span class="botgate-stat-label"><?php esc_html_e( 'AI bots allowed', 'anilsuwal-botgate' ); ?></span>
			<span class="botgate-stat-value" id="botgate-count-allowed"><?php echo esc_html( number_format_i18n( $botgate_n_allowed ) ); ?></span>
		</div>
		<div class="botgate-card botgate-stat">
			<span class="botgate-stat-label"><?php esc_html_e( 'robots.txt rules', 'anilsuwal-botgate' ); ?></span>
			<?php if ( $botgate_conflicts ) : ?>
				<span class="botgate-stat-text is-warning">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of problems found. */
							_n( 'Active, %d conflict found', 'Active, %d conflicts found', count( $botgate_conflicts ), 'anilsuwal-botgate' ),
							count( $botgate_conflicts )
						)
					);
					?>
				</span>
			<?php else : ?>
				<span class="botgate-stat-text"><?php esc_html_e( 'Active, no conflicts', 'anilsuwal-botgate' ); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<div class="botgate-columns">
		<div class="botgate-main">
			<section class="botgate-card" aria-labelledby="botgate-presets-title">
				<h2 id="botgate-presets-title"><?php esc_html_e( 'Quick presets', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Pick a starting point, then fine-tune any bot below.', 'anilsuwal-botgate' ); ?></p>
				<div class="botgate-presets">
					<?php foreach ( $botgate_presets as $botgate_key => $botgate_p ) : ?>
						<button type="button" class="botgate-preset" data-preset="<?php echo esc_attr( $botgate_key ); ?>" aria-pressed="<?php echo $botgate_key === $botgate_preset ? 'true' : 'false'; ?>">
							<span class="botgate-preset-title"><?php echo esc_html( $botgate_p['title'] ); ?></span>
							<span class="botgate-preset-desc"><?php echo esc_html( $botgate_p['description'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="botgate-custom-note" id="botgate-custom-note" <?php echo BotGate_Bot_List::PRESET_CUSTOM === $botgate_preset ? '' : 'hidden'; ?>>
					<?php esc_html_e( 'Custom rules: you changed individual bots.', 'anilsuwal-botgate' ); ?>
				</p>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-bots-title">
				<h2 id="botgate-bots-title"><?php esc_html_e( 'AI crawlers', 'anilsuwal-botgate' ); ?></h2>
				<div class="botgate-table-wrap">
					<table class="botgate-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Bot', 'anilsuwal-botgate' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Company', 'anilsuwal-botgate' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Purpose', 'anilsuwal-botgate' ); ?></th>
								<th scope="col" class="botgate-col-access"><?php esc_html_e( 'Access', 'anilsuwal-botgate' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $botgate_bots as $botgate_token => $botgate_bot ) :
								$botgate_is_blocked   = ! empty( $botgate_blocked[ $botgate_token ] );
								/* translators: %s: bot user agent, e.g. GPTBot. */
								$botgate_switch_label = sprintf( __( 'Allow %s', 'anilsuwal-botgate' ), $botgate_token );
								?>
								<tr>
									<th scope="row" class="botgate-bot-name"><code><?php echo esc_html( $botgate_token ); ?></code></th>
									<td><?php echo esc_html( $botgate_bot['company'] ); ?></td>
									<td>
										<span class="botgate-chip botgate-chip-<?php echo esc_attr( $botgate_bot['purpose'] ); ?>">
											<?php echo esc_html( BotGate_Bot_List::get_purpose_label( $botgate_bot['purpose'] ) ); ?>
										</span>
									</td>
									<td class="botgate-col-access">
										<input type="hidden"
											name="<?php echo esc_attr( BotGate::OPTION ); ?>[blocked][<?php echo esc_attr( $botgate_token ); ?>]"
											value="<?php echo $botgate_is_blocked ? '1' : '0'; ?>"
											data-bot="<?php echo esc_attr( $botgate_token ); ?>">
										<button type="button" class="botgate-switch" role="switch"
											data-bot="<?php echo esc_attr( $botgate_token ); ?>"
											aria-checked="<?php echo $botgate_is_blocked ? 'false' : 'true'; ?>"
											aria-label="<?php echo esc_attr( $botgate_switch_label ); ?>">
											<span class="botgate-switch-label" aria-hidden="true"><?php echo $botgate_is_blocked ? esc_html__( 'Blocked', 'anilsuwal-botgate' ) : esc_html__( 'Allowed', 'anilsuwal-botgate' ); ?></span>
											<span class="botgate-switch-track" aria-hidden="true"><span class="botgate-switch-thumb"></span></span>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		</div>

		<aside class="botgate-side">
			<section class="botgate-card" aria-labelledby="botgate-robots-title">
				<h2 id="botgate-robots-title"><?php esc_html_e( 'robots.txt preview', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'These rules are added to your virtual robots.txt.', 'anilsuwal-botgate' ); ?></p>
				<pre class="botgate-code" id="botgate-robots-preview" tabindex="0" aria-live="polite"><?php echo BotGate_Admin::highlight( BotGate_Robots::build_block( $botgate_blocked ), 'robots' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></pre>
				<p class="botgate-small">
					<a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'View live robots.txt', 'anilsuwal-botgate' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
					</a>
				</p>
			</section>

			<?php submit_button( __( 'Save changes', 'anilsuwal-botgate' ), 'primary botgate-save', 'submit', false ); ?>

			<?php if ( $show_upsell ) : ?>
				<p class="botgate-small botgate-muted">
					<?php esc_html_e( 'Some bots ignore robots.txt.', 'anilsuwal-botgate' ); ?>
					<a href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pro adds server-level blocking.', 'anilsuwal-botgate' ); ?></a>
				</p>
			<?php endif; ?>
		</aside>
	</div>
</form>
