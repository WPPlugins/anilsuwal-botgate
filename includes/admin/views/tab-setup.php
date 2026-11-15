<?php
/**
 * Setup wizard: three steps on a new install, and again from the Settings tab.
 *
 * Without JavaScript every step shows at once; admin.js shows them one at a time.
 *
 * @package BotGate
 *
 * @var array $settings Settings.
 * @var bool  $is_pro      Whether Pro is active.
 * @var bool  $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_option  = BotGate::OPTION;
$botgate_presets = BotGate_Bot_List::get_presets();
$botgate_preset  = array_key_exists( $settings['preset'], $botgate_presets ) ? $settings['preset'] : BotGate_Bot_List::PRESET_BALANCED;
$botgate_llms    = $settings['llms'];
$botgate_desc    = '' !== $botgate_llms['description'] ? $botgate_llms['description'] : get_bloginfo( 'description' );
$botgate_pages   = get_pages(
	array(
		'post_status' => 'publish',
		'sort_column' => 'menu_order,post_title',
	)
);
$botgate_first   = BotGate::needs_setup();
?>
<form method="post" action="options.php" id="botgate-setup-form" class="botgate-form botgate-narrow">
	<?php settings_fields( BotGate_Admin::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( $botgate_option ); ?>[_tab]" value="setup">
	<?php // Comes after the referer field settings_fields() prints, so options.php returns to the AI Bots tab. ?>
	<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( wp_make_link_relative( BotGate_Admin::tab_url( 'bots' ) ) ); ?>">

	<p class="botgate-step-count" id="botgate-step-count" aria-live="polite"></p>

	<section class="botgate-card botgate-step" data-step="1" aria-labelledby="botgate-step-1-title">
		<h2 id="botgate-step-1-title" tabindex="-1"><?php esc_html_e( 'How may AI bots use your site?', 'anilsuwal-botgate' ); ?></h2>
		<p class="botgate-muted"><?php esc_html_e( 'You can change any bot later on the AI Bots screen.', 'anilsuwal-botgate' ); ?></p>
		<fieldset class="botgate-presets">
			<legend class="screen-reader-text"><?php esc_html_e( 'Quick presets', 'anilsuwal-botgate' ); ?></legend>
			<?php foreach ( $botgate_presets as $botgate_key => $botgate_p ) : ?>
				<label class="botgate-preset botgate-preset-choice">
					<input type="radio" name="<?php echo esc_attr( $botgate_option ); ?>[preset]" value="<?php echo esc_attr( $botgate_key ); ?>" <?php checked( $botgate_key, $botgate_preset ); ?>>
					<span class="botgate-preset-title"><?php echo esc_html( $botgate_p['title'] ); ?></span>
					<span class="botgate-preset-desc"><?php echo esc_html( $botgate_p['description'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<div class="botgate-step-actions">
			<button type="button" class="button button-primary botgate-step-next"><?php esc_html_e( 'Next', 'anilsuwal-botgate' ); ?></button>
		</div>
	</section>

	<section class="botgate-card botgate-step" data-step="2" aria-labelledby="botgate-step-2-title">
		<h2 id="botgate-step-2-title" tabindex="-1"><?php esc_html_e( 'Tell crawlers how your content may be used', 'anilsuwal-botgate' ); ?></h2>
		<p class="botgate-muted"><?php esc_html_e( 'These signals state your terms to every crawler, not only the bots BotGate lists.', 'anilsuwal-botgate' ); ?></p>

		<label class="botgate-check">
			<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[signals][enabled]" value="1" <?php checked( $botgate_first || ! empty( $settings['signals']['enabled'] ) ); ?> aria-describedby="botgate-setup-signals-help">
			<span><?php esc_html_e( 'Add Content Signals to robots.txt', 'anilsuwal-botgate' ); ?></span>
		</label>
		<p class="botgate-help" id="botgate-setup-signals-help"><?php esc_html_e( 'Uses the values that match your choice in step 1. Crawlers are not required to follow them.', 'anilsuwal-botgate' ); ?></p>

		<label class="botgate-check">
			<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[tdmrep][enabled]" value="1" <?php checked( ! empty( $settings['tdmrep']['enabled'] ) ); ?> aria-describedby="botgate-setup-tdmrep-help">
			<span><?php esc_html_e( 'Reserve text and data mining rights (TDMRep)', 'anilsuwal-botgate' ); ?></span>
		</label>
		<p class="botgate-help" id="botgate-setup-tdmrep-help"><?php esc_html_e( 'Publishes /.well-known/tdmrep.json and adds a tdm-reservation tag to every page, the opt-out format for text and data mining used in the EU.', 'anilsuwal-botgate' ); ?></p>

		<label class="botgate-check">
			<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[noai]" value="1" <?php checked( ! empty( $settings['noai']['text'] ) || ! empty( $settings['noai']['images'] ) ); ?> aria-describedby="botgate-setup-noai-help">
			<span><?php esc_html_e( 'Add noai and noimageai tags to every page', 'anilsuwal-botgate' ); ?></span>
		</label>
		<p class="botgate-help" id="botgate-setup-noai-help"><?php esc_html_e( 'Adds a robots meta tag and an X-Robots-Tag header to every page. They are not an official standard and few crawlers follow them, so keep your robots.txt rules too.', 'anilsuwal-botgate' ); ?></p>

		<div class="botgate-step-actions">
			<button type="button" class="button botgate-step-back"><?php esc_html_e( 'Back', 'anilsuwal-botgate' ); ?></button>
			<button type="button" class="button button-primary botgate-step-next"><?php esc_html_e( 'Next', 'anilsuwal-botgate' ); ?></button>
		</div>
	</section>

	<section class="botgate-card botgate-step" data-step="3" aria-labelledby="botgate-step-3-title">
		<h2 id="botgate-step-3-title" tabindex="-1"><?php esc_html_e( 'Help AI tools understand your site', 'anilsuwal-botgate' ); ?></h2>
		<p class="botgate-muted"><?php esc_html_e( 'BotGate publishes llms.txt, a short guide to your site for AI tools. Describe your site and pick the pages it should list.', 'anilsuwal-botgate' ); ?></p>

		<div class="botgate-field">
			<label for="botgate-setup-desc"><?php esc_html_e( 'Short description for AI tools', 'anilsuwal-botgate' ); ?></label>
			<textarea id="botgate-setup-desc" rows="3" name="<?php echo esc_attr( $botgate_option ); ?>[llms][description]" aria-describedby="botgate-setup-desc-help"><?php echo esc_textarea( $botgate_desc ); ?></textarea>
			<p class="botgate-help" id="botgate-setup-desc-help"><?php esc_html_e( 'Keep it under 300 characters.', 'anilsuwal-botgate' ); ?></p>
		</div>

		<fieldset class="botgate-fieldset">
			<legend><?php esc_html_e( 'Pages', 'anilsuwal-botgate' ); ?></legend>
			<?php if ( $botgate_pages ) : ?>
				<div class="botgate-checklist">
					<?php
					foreach ( $botgate_pages as $botgate_page ) :
						if ( '' !== $botgate_page->post_password ) {
							continue;
						}
						$botgate_title = get_the_title( $botgate_page );
						?>
						<label class="botgate-check">
							<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[llms][pages][]" value="<?php echo esc_attr( $botgate_page->ID ); ?>" <?php checked( in_array( $botgate_page->ID, array_map( 'absint', (array) $botgate_llms['pages'] ), true ) ); ?>>
							<span><?php echo esc_html( '' === $botgate_title ? __( '(no title)', 'anilsuwal-botgate' ) : $botgate_title ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="botgate-muted"><?php esc_html_e( 'No published pages yet.', 'anilsuwal-botgate' ); ?></p>
			<?php endif; ?>
		</fieldset>

		<div class="botgate-step-actions">
			<button type="button" class="button botgate-step-back"><?php esc_html_e( 'Back', 'anilsuwal-botgate' ); ?></button>
			<?php submit_button( __( 'Finish setup', 'anilsuwal-botgate' ), 'primary', 'submit', false ); ?>
		</div>
	</section>

	<?php if ( $botgate_first ) : ?>
		<p class="botgate-small"><a href="<?php echo esc_url( BotGate_Admin::action_url( 'botgate_skip_setup' ) ); ?>"><?php esc_html_e( 'Skip setup', 'anilsuwal-botgate' ); ?></a></p>
	<?php else : ?>
		<p class="botgate-small"><a href="<?php echo esc_url( BotGate_Admin::tab_url( 'settings' ) ); ?>"><?php esc_html_e( 'Cancel', 'anilsuwal-botgate' ); ?></a></p>
	<?php endif; ?>
</form>
