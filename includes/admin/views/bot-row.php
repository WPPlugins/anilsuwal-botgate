<?php
/**
 * One row of the AI crawlers table. Also rendered once with placeholders
 * as the template for bots added on the screen (see assets/js/admin.js).
 *
 * @package BotGate
 *
 * @var array $botgate_row {
 *     @type string $token         User agent token.
 *     @type string $purpose       Purpose key.
 *     @type string $purpose_label Purpose label.
 *     @type string $company       Company name.
 *     @type bool   $custom        Whether the site owner added the bot.
 *     @type bool   $blocked       Whether the bot is blocked.
 *     @type string $index         Position in the custom bot list.
 *     @type string $docs          Link to the company's page about the bot, or ''.
 *     @type bool   $new           Whether a plugin update added the bot.
 * }
 */

defined( 'ABSPATH' ) || exit;

$botgate_option = BotGate::OPTION;
/* translators: %s: bot user agent, e.g. GPTBot. */
$botgate_switch_label = sprintf( __( 'Allow %s', 'anilsuwal-botgate' ), $botgate_row['token'] );
/* translators: %s: bot user agent, e.g. ExampleBot. */
$botgate_remove_label = sprintf( __( 'Remove %s', 'anilsuwal-botgate' ), $botgate_row['token'] );
$botgate_row         += array(
	'docs' => '',
	'new'  => false,
);
?>
<tr data-bot-row="<?php echo esc_attr( $botgate_row['token'] ); ?>"
	data-company="<?php echo esc_attr( $botgate_row['custom'] ? '' : $botgate_row['company'] ); ?>"
	data-custom="<?php echo $botgate_row['custom'] ? '1' : '0'; ?>"
	data-purpose="<?php echo esc_attr( $botgate_row['purpose'] ); ?>">
	<th scope="row" class="botgate-bot-name">
		<code><?php echo esc_html( $botgate_row['token'] ); ?></code>
		<?php if ( $botgate_row['new'] ) : ?>
			<span class="botgate-chip botgate-chip-new"><?php esc_html_e( 'New', 'anilsuwal-botgate' ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $botgate_row['docs'] ) : ?>
			<a class="botgate-bot-docs" href="<?php echo esc_url( $botgate_row['docs'] ); ?>" target="_blank" rel="noopener noreferrer">
				<?php echo esc_html_x( 'About', 'link to the company page about a bot', 'anilsuwal-botgate' ); ?>
				<span class="screen-reader-text">
					<?php
					/* translators: %s: bot user agent, e.g. GPTBot. */
					echo esc_html( sprintf( __( '%s (opens in a new tab)', 'anilsuwal-botgate' ), $botgate_row['token'] ) );
					?>
				</span>
			</a>
		<?php endif; ?>
		<?php if ( $botgate_row['custom'] ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $botgate_option ); ?>[custom_bots][<?php echo esc_attr( $botgate_row['index'] ); ?>][token]" value="<?php echo esc_attr( $botgate_row['token'] ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $botgate_option ); ?>[custom_bots][<?php echo esc_attr( $botgate_row['index'] ); ?>][purpose]" value="<?php echo esc_attr( $botgate_row['purpose'] ); ?>">
			<button type="button" class="button-link botgate-remove-bot" data-bot="<?php echo esc_attr( $botgate_row['token'] ); ?>" aria-label="<?php echo esc_attr( $botgate_remove_label ); ?>">
				<?php esc_html_e( 'Remove', 'anilsuwal-botgate' ); ?>
			</button>
		<?php endif; ?>
	</th>
	<td><?php echo $botgate_row['custom'] ? esc_html__( 'Added by you', 'anilsuwal-botgate' ) : esc_html( $botgate_row['company'] ); ?></td>
	<td>
		<span class="botgate-chip botgate-chip-<?php echo esc_attr( $botgate_row['purpose'] ); ?>">
			<?php echo esc_html( $botgate_row['purpose_label'] ); ?>
		</span>
	</td>
	<td class="botgate-col-access">
		<input type="hidden"
			name="<?php echo esc_attr( $botgate_option ); ?>[blocked][<?php echo esc_attr( $botgate_row['token'] ); ?>]"
			value="<?php echo $botgate_row['blocked'] ? '1' : '0'; ?>"
			data-bot="<?php echo esc_attr( $botgate_row['token'] ); ?>">
		<button type="button" class="botgate-switch" role="switch"
			data-bot="<?php echo esc_attr( $botgate_row['token'] ); ?>"
			data-purpose="<?php echo esc_attr( $botgate_row['purpose'] ); ?>"
			aria-checked="<?php echo $botgate_row['blocked'] ? 'false' : 'true'; ?>"
			aria-label="<?php echo esc_attr( $botgate_switch_label ); ?>">
			<span class="botgate-switch-label" aria-hidden="true"><?php echo $botgate_row['blocked'] ? esc_html__( 'Blocked', 'anilsuwal-botgate' ) : esc_html__( 'Allowed', 'anilsuwal-botgate' ); ?></span>
			<span class="botgate-switch-track" aria-hidden="true"><span class="botgate-switch-thumb"></span></span>
		</button>
	</td>
</tr>
