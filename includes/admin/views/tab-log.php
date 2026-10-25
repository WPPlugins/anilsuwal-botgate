<?php
/**
 * Screen 3 – Visit log. In the free version this explains the Pro feature.
 *
 * @package BotGate
 *
 * @var bool $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="botgate-card botgate-narrow botgate-pro-card" aria-labelledby="botgate-log-title">
	<h2 id="botgate-log-title"><?php esc_html_e( 'See which AI bots visit your site', 'anilsuwal-botgate' ); ?> <?php echo BotGate_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></h2>
	<p class="botgate-muted"><?php esc_html_e( 'robots.txt is a request, not a lock. The visit log shows which bots actually read your pages and whether they respected your rules.', 'anilsuwal-botgate' ); ?></p>
	<ul class="botgate-list">
		<li><?php esc_html_e( 'Log of AI bot requests with time, page and result, for 24 hours, 7 days or 30 days', 'anilsuwal-botgate' ); ?></li>
		<li><?php esc_html_e( 'Chart of requests per bot, blocked and allowed', 'anilsuwal-botgate' ); ?></li>
		<li><?php esc_html_e( 'Server-level blocking (HTTP 403) for bots that ignore robots.txt', 'anilsuwal-botgate' ); ?></li>
		<li><?php esc_html_e( 'Alerts for new bots that are not on the known list', 'anilsuwal-botgate' ); ?></li>
		<li><?php esc_html_e( 'CSV export, with IP addresses hashed for privacy', 'anilsuwal-botgate' ); ?></li>
	</ul>
	<?php if ( $show_upsell ) : ?>
		<a class="button button-primary" href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Upgrade to Pro', 'anilsuwal-botgate' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
		</a>
	<?php endif; ?>
</section>
