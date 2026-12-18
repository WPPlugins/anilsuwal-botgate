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

$botgate_bots      = BotGate_Bot_List::get_bots( $settings['custom_bots'] );
$botgate_presets   = BotGate_Bot_List::get_presets();
$botgate_blocked   = BotGate::get_blocked_map( $settings );
$botgate_preset    = array_key_exists( $settings['preset'], $botgate_presets ) ? $settings['preset'] : BotGate_Bot_List::PRESET_CUSTOM;
$botgate_conflicts = BotGate_Robots::get_conflicts( ! empty( $settings['warn_physical_robots'] ) );
$botgate_n_blocked = count( array_filter( $botgate_blocked ) );
$botgate_n_allowed = count( $botgate_blocked ) - $botgate_n_blocked;
$botgate_option    = BotGate::OPTION;
$botgate_signals   = $settings['signals'];
$botgate_tdmrep    = $settings['tdmrep'];
$botgate_noai      = $settings['noai'];
$botgate_aitxt     = $settings['aitxt'];
$botgate_new       = BotGate_New_Bots::get_new();
$botgate_quick     = BotGate_Robots::get_quick_paths();
$botgate_purposes  = array();
foreach ( BotGate_Bot_List::get_purposes() as $botgate_purpose ) {
	$botgate_purposes[ $botgate_purpose ] = BotGate_Bot_List::get_purpose_label( $botgate_purpose );
}
$botgate_companies = array_unique( array_filter( wp_list_pluck( BotGate_Bot_List::get_known_bots(), 'company' ) ) );
natcasesort( $botgate_companies );
$botgate_signal_labels = array(
	'search'   => __( 'Search results', 'anilsuwal-botgate' ),
	'ai_input' => __( 'AI answers', 'anilsuwal-botgate' ),
	'ai_train' => __( 'AI training', 'anilsuwal-botgate' ),
);
$botgate_signal_values = array(
	'yes' => __( 'Yes', 'anilsuwal-botgate' ),
	'no'  => __( 'No', 'anilsuwal-botgate' ),
	''    => __( 'Not set', 'anilsuwal-botgate' ),
);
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

	<div class="botgate-summary" id="botgate-summary" style="<?php echo esc_attr( '--botgate-blocked:' . $botgate_n_blocked . ';--botgate-total:' . count( $botgate_blocked ) ); ?>">
		<div class="botgate-stat botgate-stat-blocked">
			<span class="botgate-stat-label"><?php esc_html_e( 'AI bots blocked', 'anilsuwal-botgate' ); ?></span>
			<span class="botgate-stat-value" id="botgate-count-blocked"><?php echo esc_html( number_format_i18n( $botgate_n_blocked ) ); ?></span>
		</div>
		<div class="botgate-stat botgate-stat-allowed">
			<span class="botgate-stat-label"><?php esc_html_e( 'AI bots allowed', 'anilsuwal-botgate' ); ?></span>
			<span class="botgate-stat-value" id="botgate-count-allowed"><?php echo esc_html( number_format_i18n( $botgate_n_allowed ) ); ?></span>
		</div>
		<div class="botgate-stat botgate-stat-rules">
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
		<span class="botgate-ratio" aria-hidden="true"><span class="botgate-ratio-blocked"></span></span>
	</div>

	<div class="botgate-columns">
		<div class="botgate-main botgate-sheet botgate-sheet-numbered">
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

				<div class="botgate-filters">
					<div class="botgate-field">
						<label for="botgate-filter-search"><?php esc_html_e( 'Search', 'anilsuwal-botgate' ); ?></label>
						<input type="search" id="botgate-filter-search" autocomplete="off" spellcheck="false">
					</div>
					<div class="botgate-field">
						<label for="botgate-filter-company"><?php esc_html_e( 'Company', 'anilsuwal-botgate' ); ?></label>
						<select id="botgate-filter-company">
							<option value=""><?php esc_html_e( 'All companies', 'anilsuwal-botgate' ); ?></option>
							<?php foreach ( $botgate_companies as $botgate_company ) : ?>
								<option value="<?php echo esc_attr( $botgate_company ); ?>"><?php echo esc_html( $botgate_company ); ?></option>
							<?php endforeach; ?>
							<option value="__custom__"><?php esc_html_e( 'Added by you', 'anilsuwal-botgate' ); ?></option>
						</select>
					</div>
					<div class="botgate-field">
						<label for="botgate-filter-purpose"><?php esc_html_e( 'Purpose', 'anilsuwal-botgate' ); ?></label>
						<select id="botgate-filter-purpose">
							<option value=""><?php esc_html_e( 'All purposes', 'anilsuwal-botgate' ); ?></option>
							<?php foreach ( $botgate_purposes as $botgate_key => $botgate_label ) : ?>
								<option value="<?php echo esc_attr( $botgate_key ); ?>"><?php echo esc_html( $botgate_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="botgate-field">
						<label for="botgate-filter-access"><?php esc_html_e( 'Access', 'anilsuwal-botgate' ); ?></label>
						<select id="botgate-filter-access">
							<option value=""><?php esc_html_e( 'Any access', 'anilsuwal-botgate' ); ?></option>
							<option value="allowed"><?php esc_html_e( 'Allowed', 'anilsuwal-botgate' ); ?></option>
							<option value="blocked"><?php esc_html_e( 'Blocked', 'anilsuwal-botgate' ); ?></option>
						</select>
					</div>
				</div>
				<div class="botgate-bulk">
					<span class="botgate-help" id="botgate-filter-count" role="status"></span>
					<button type="button" class="button" id="botgate-bulk-block"><?php esc_html_e( 'Block all shown', 'anilsuwal-botgate' ); ?></button>
					<button type="button" class="button" id="botgate-bulk-allow"><?php esc_html_e( 'Allow all shown', 'anilsuwal-botgate' ); ?></button>
				</div>

				<div class="botgate-table-wrap">
					<table class="botgate-table botgate-bot-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Bot', 'anilsuwal-botgate' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Company', 'anilsuwal-botgate' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Purpose', 'anilsuwal-botgate' ); ?></th>
								<th scope="col" class="botgate-col-access"><?php esc_html_e( 'Access', 'anilsuwal-botgate' ); ?></th>
							</tr>
						</thead>
						<tbody id="botgate-bot-rows">
							<?php
							$botgate_index = 0;
							foreach ( $botgate_bots as $botgate_token => $botgate_bot ) {
								$botgate_row = array(
									'token'         => $botgate_token,
									'purpose'       => $botgate_bot['purpose'],
									'purpose_label' => $botgate_purposes[ $botgate_bot['purpose'] ],
									'company'       => $botgate_bot['company'],
									'custom'        => $botgate_bot['custom'],
									'blocked'       => ! empty( $botgate_blocked[ $botgate_token ] ),
									'index'         => $botgate_bot['custom'] ? (string) $botgate_index++ : '',
									'docs'          => $botgate_bot['docs'],
									'new'           => in_array( $botgate_token, $botgate_new, true ),
								);
								include __DIR__ . '/bot-row.php';
							}
							?>
						</tbody>
					</table>
				</div>
				<p class="botgate-help botgate-no-match" id="botgate-no-match" hidden><?php esc_html_e( 'No bots match these filters.', 'anilsuwal-botgate' ); ?></p>

				<template id="botgate-bot-row-template">
					<?php
					$botgate_row = array(
						'token'         => '__BOT__',
						'purpose'       => '__PURPOSE__',
						'purpose_label' => '__PURPOSE_LABEL__',
						'company'       => '',
						'custom'        => true,
						'blocked'       => false,
						'index'         => '__INDEX__',
					);
					include __DIR__ . '/bot-row.php';
					?>
				</template>

				<div class="botgate-add-bot" data-next-index="<?php echo esc_attr( $botgate_index ); ?>">
					<h3 class="botgate-subtitle"><?php esc_html_e( 'Add a bot', 'anilsuwal-botgate' ); ?></h3>
					<div class="botgate-add-bot-fields">
						<div class="botgate-field">
							<label for="botgate-new-bot"><?php esc_html_e( 'User agent', 'anilsuwal-botgate' ); ?></label>
							<input type="text" id="botgate-new-bot" class="regular-text" placeholder="ExampleBot" autocomplete="off" spellcheck="false" aria-describedby="botgate-new-bot-help">
						</div>
						<div class="botgate-field">
							<label for="botgate-new-purpose"><?php esc_html_e( 'Purpose', 'anilsuwal-botgate' ); ?></label>
							<select id="botgate-new-purpose">
								<?php foreach ( $botgate_purposes as $botgate_key => $botgate_label ) : ?>
									<option value="<?php echo esc_attr( $botgate_key ); ?>"><?php echo esc_html( $botgate_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button type="button" class="button" id="botgate-add-bot"><?php esc_html_e( 'Add bot', 'anilsuwal-botgate' ); ?></button>
					</div>
					<p class="botgate-help" id="botgate-new-bot-help"><?php esc_html_e( 'Bots you add follow the presets, based on their purpose.', 'anilsuwal-botgate' ); ?></p>
					<p class="botgate-help" id="botgate-add-bot-status" role="status"></p>
				</div>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-paths-title">
				<h2 id="botgate-paths-title"><?php esc_html_e( 'Folder rules', 'anilsuwal-botgate' ); ?></h2>
				<fieldset class="botgate-fieldset">
					<legend><?php esc_html_e( 'Keep the allowed AI bots out of', 'anilsuwal-botgate' ); ?></legend>
					<div class="botgate-quick">
						<?php foreach ( $botgate_quick as $botgate_key => $botgate_rule ) : ?>
							<label class="botgate-check">
								<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[quick_paths][]" value="<?php echo esc_attr( $botgate_key ); ?>" data-quick="<?php echo esc_attr( $botgate_key ); ?>" <?php checked( in_array( $botgate_key, (array) $settings['quick_paths'], true ) ); ?>>
								<span>
									<?php echo esc_html( $botgate_rule['label'] ); ?>
									<code class="botgate-quick-paths"><?php echo esc_html( implode( ' ', $botgate_rule['paths'] ) ); ?></code>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<div class="botgate-field">
					<label for="botgate-paths"><?php esc_html_e( 'Folders the allowed AI bots may not crawl', 'anilsuwal-botgate' ); ?></label>
					<textarea id="botgate-paths" rows="4" name="<?php echo esc_attr( $botgate_option ); ?>[paths]" placeholder="/members/" spellcheck="false" aria-describedby="botgate-paths-help"><?php echo esc_textarea( implode( "\n", $settings['paths'] ) ); ?></textarea>
					<p class="botgate-help" id="botgate-paths-help"><?php esc_html_e( 'One path per line, such as /members/. Blocked bots stay blocked everywhere.', 'anilsuwal-botgate' ); ?></p>
				</div>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-signals-title">
				<h2 id="botgate-signals-title"><?php esc_html_e( 'AI usage signals', 'anilsuwal-botgate' ); ?></h2>

				<label class="botgate-check">
					<input type="checkbox" id="botgate-signals-enabled" name="<?php echo esc_attr( $botgate_option ); ?>[signals][enabled]" value="1" <?php checked( ! empty( $botgate_signals['enabled'] ) ); ?> aria-describedby="botgate-signals-help">
					<span><?php esc_html_e( 'Add Content Signals to robots.txt', 'anilsuwal-botgate' ); ?></span>
				</label>
				<p class="botgate-help" id="botgate-signals-help"><?php esc_html_e( 'Tells every crawler how your content may be used. Crawlers are not required to follow them.', 'anilsuwal-botgate' ); ?></p>
				<div class="botgate-signals">
					<?php foreach ( $botgate_signal_labels as $botgate_key => $botgate_label ) : ?>
						<div class="botgate-field">
							<label for="botgate-signal-<?php echo esc_attr( $botgate_key ); ?>"><?php echo esc_html( $botgate_label ); ?></label>
							<select id="botgate-signal-<?php echo esc_attr( $botgate_key ); ?>" name="<?php echo esc_attr( $botgate_option ); ?>[signals][<?php echo esc_attr( $botgate_key ); ?>]" data-signal="<?php echo esc_attr( $botgate_key ); ?>">
								<?php foreach ( $botgate_signal_values as $botgate_value => $botgate_value_label ) : ?>
									<option value="<?php echo esc_attr( $botgate_value ); ?>" <?php selected( (string) $botgate_signals[ $botgate_key ], (string) $botgate_value ); ?>><?php echo esc_html( $botgate_value_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endforeach; ?>
				</div>

				<hr class="botgate-divider">

				<label class="botgate-check">
					<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[tdmrep][enabled]" value="1" <?php checked( ! empty( $botgate_tdmrep['enabled'] ) ); ?> aria-describedby="botgate-tdmrep-help">
					<span><?php esc_html_e( 'Reserve text and data mining rights (TDMRep)', 'anilsuwal-botgate' ); ?></span>
				</label>
				<p class="botgate-help" id="botgate-tdmrep-help"><?php esc_html_e( 'Publishes /.well-known/tdmrep.json and adds a tdm-reservation tag to every page, the opt-out format for text and data mining used in the EU.', 'anilsuwal-botgate' ); ?></p>
				<div class="botgate-field">
					<label for="botgate-tdmrep-policy"><?php esc_html_e( 'Policy URL (optional)', 'anilsuwal-botgate' ); ?></label>
					<input type="url" class="regular-text" id="botgate-tdmrep-policy" name="<?php echo esc_attr( $botgate_option ); ?>[tdmrep][policy]" value="<?php echo esc_attr( $botgate_tdmrep['policy'] ); ?>" placeholder="https://" aria-describedby="botgate-tdmrep-policy-help">
					<p class="botgate-help" id="botgate-tdmrep-policy-help"><?php esc_html_e( 'A page that explains how others can license your content.', 'anilsuwal-botgate' ); ?></p>
				</div>
				<?php if ( ! empty( $botgate_tdmrep['enabled'] ) ) : ?>
					<p class="botgate-small">
						<a href="<?php echo esc_url( BotGate_Tdmrep::get_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'View file', 'anilsuwal-botgate' ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
						</a>
					</p>
				<?php endif; ?>

				<hr class="botgate-divider">

				<fieldset class="botgate-fieldset">
					<legend><?php esc_html_e( 'noai and noimageai tags', 'anilsuwal-botgate' ); ?></legend>
					<label class="botgate-check">
						<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[noai][text]" value="1" <?php checked( ! empty( $botgate_noai['text'] ) ); ?> aria-describedby="botgate-noai-help">
						<span><?php esc_html_e( 'Ask AI tools not to use your pages (noai)', 'anilsuwal-botgate' ); ?></span>
					</label>
					<label class="botgate-check">
						<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[noai][images]" value="1" <?php checked( ! empty( $botgate_noai['images'] ) ); ?> aria-describedby="botgate-noai-help">
						<span><?php esc_html_e( 'Ask AI tools not to use your images (noimageai)', 'anilsuwal-botgate' ); ?></span>
					</label>
					<p class="botgate-help" id="botgate-noai-help"><?php esc_html_e( 'Adds a robots meta tag and an X-Robots-Tag header to every page. They are not an official standard and few crawlers follow them, so keep your robots.txt rules too.', 'anilsuwal-botgate' ); ?></p>
				</fieldset>

				<hr class="botgate-divider">

				<label class="botgate-check">
					<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[aitxt][enabled]" value="1" <?php checked( ! empty( $botgate_aitxt['enabled'] ) ); ?> aria-describedby="botgate-aitxt-help">
					<span><?php esc_html_e( 'Publish ai.txt', 'anilsuwal-botgate' ); ?></span>
				</label>
				<p class="botgate-help" id="botgate-aitxt-help"><?php esc_html_e( 'Publishes /ai.txt in the format of Spawning\'s ai.txt generator, which lists the types of files AI may not be trained on. Few AI companies read it.', 'anilsuwal-botgate' ); ?></p>
				<fieldset class="botgate-fieldset botgate-aitxt-types">
					<legend><?php esc_html_e( 'File types AI may not train on', 'anilsuwal-botgate' ); ?></legend>
					<div class="botgate-quick">
						<?php foreach ( BotGate_Aitxt::get_type_labels() as $botgate_key => $botgate_label ) : ?>
							<label class="botgate-check">
								<input type="checkbox" name="<?php echo esc_attr( $botgate_option ); ?>[aitxt][types][]" value="<?php echo esc_attr( $botgate_key ); ?>" <?php checked( in_array( $botgate_key, (array) $botgate_aitxt['types'], true ) ); ?>>
								<span><?php echo esc_html( $botgate_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<?php if ( BotGate_Robots::physical_file_exists( 'ai.txt' ) ) : ?>
					<p class="botgate-help is-warning"><?php esc_html_e( 'An ai.txt file exists in your site root and is served instead of this one. Delete or rename it to let BotGate serve ai.txt.', 'anilsuwal-botgate' ); ?></p>
				<?php elseif ( ! empty( $botgate_aitxt['enabled'] ) ) : ?>
					<p class="botgate-small">
						<a href="<?php echo esc_url( BotGate_Aitxt::get_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'View file', 'anilsuwal-botgate' ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
						</a>
					</p>
				<?php endif; ?>
			</section>

			<div class="botgate-actions botgate-savebar">
				<?php submit_button( __( 'Save changes', 'anilsuwal-botgate' ), 'primary botgate-save', 'submit', false ); ?>
				<span class="botgate-savebar-status" role="status"></span>
			</div>
		</div>

		<aside class="botgate-side botgate-sheet">
			<section class="botgate-card" aria-labelledby="botgate-robots-title">
				<h2 id="botgate-robots-title"><?php esc_html_e( 'robots.txt preview', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'These rules are added to your virtual robots.txt.', 'anilsuwal-botgate' ); ?></p>
				<pre class="botgate-code" id="botgate-robots-preview" tabindex="0" aria-live="polite"><?php echo BotGate_Admin::highlight( BotGate_Robots::build_block( $botgate_blocked, BotGate_Robots::get_block_options( $settings ) ), 'robots' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></pre>
				<div class="botgate-code-actions">
					<button type="button" class="button" id="botgate-copy-rules"><?php esc_html_e( 'Copy', 'anilsuwal-botgate' ); ?></button>
					<button type="button" class="button" id="botgate-download-rules"><?php esc_html_e( 'Download', 'anilsuwal-botgate' ); ?></button>
					<span class="botgate-help" id="botgate-copy-status" role="status"></span>
				</div>
				<p class="botgate-small">
					<a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'View live robots.txt', 'anilsuwal-botgate' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
					</a>
				</p>
			</section>

			<?php if ( $show_upsell ) : ?>
				<p class="botgate-small botgate-muted">
					<?php esc_html_e( 'Some bots ignore robots.txt.', 'anilsuwal-botgate' ); ?>
					<a href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pro adds server-level blocking.', 'anilsuwal-botgate' ); ?></a>
				</p>
			<?php endif; ?>

			<section class="botgate-card botgate-tester" aria-labelledby="botgate-test-title">
				<h2 id="botgate-test-title"><?php esc_html_e( 'Test a URL', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Checks your saved robots.txt, the file crawlers read.', 'anilsuwal-botgate' ); ?></p>
				<div class="botgate-field">
					<label for="botgate-test-bot"><?php esc_html_e( 'Bot', 'anilsuwal-botgate' ); ?></label>
					<select id="botgate-test-bot">
						<option value=""><?php esc_html_e( 'All bots', 'anilsuwal-botgate' ); ?></option>
						<?php foreach ( array_keys( $botgate_bots ) as $botgate_token ) : ?>
							<option value="<?php echo esc_attr( $botgate_token ); ?>"><?php echo esc_html( $botgate_token ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="botgate-field">
					<label for="botgate-test-url"><?php esc_html_e( 'Page URL', 'anilsuwal-botgate' ); ?></label>
					<input type="text" id="botgate-test-url" inputmode="url" spellcheck="false" value="<?php echo esc_attr( home_url( '/' ) ); ?>">
				</div>
				<button type="button" class="button" id="botgate-test-run"><?php esc_html_e( 'Test', 'anilsuwal-botgate' ); ?></button>
				<p class="botgate-test-result" id="botgate-test-result" role="status"></p>
				<div class="botgate-test-table" id="botgate-test-table"></div>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-live-title">
				<h2 id="botgate-live-title"><?php esc_html_e( 'Check your live robots.txt', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Downloads your public robots.txt the way a crawler does, to catch a CDN, host or cache that serves something else. The request goes to your own site only.', 'anilsuwal-botgate' ); ?></p>
				<button type="button" class="button" id="botgate-live-run"><?php esc_html_e( 'Check now', 'anilsuwal-botgate' ); ?></button>
				<div class="botgate-live-result" id="botgate-live-result" role="status"></div>
			</section>
		</aside>
	</div>
</form>
