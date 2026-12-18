<?php
/**
 * Screen 2 – llms.txt.
 *
 * @package BotGate
 *
 * @var array $settings Settings.
 * @var bool  $is_pro      Whether Pro is active.
 * @var bool  $show_upsell Whether to show Pro upgrade links.
 */

defined( 'ABSPATH' ) || exit;

$botgate_llms        = $settings['llms'];
$botgate_name        = '' !== $botgate_llms['site_name'] ? $botgate_llms['site_name'] : get_bloginfo( 'name' );
$botgate_desc        = '' !== $botgate_llms['description'] ? $botgate_llms['description'] : get_bloginfo( 'description' );
$botgate_sel_pages   = array_map( 'absint', (array) $botgate_llms['pages'] );
$botgate_sel_cats    = array_map( 'absint', (array) $botgate_llms['categories'] );
$botgate_sel_types   = array_map( 'sanitize_key', (array) $botgate_llms['post_types'] );
$botgate_types       = BotGate_Llms::get_post_types();
$botgate_per_cat     = absint( $botgate_llms['posts_per_category'] );
$botgate_llms_url    = BotGate_Llms::get_url();
$botgate_has_file    = BotGate_Robots::physical_file_exists( 'llms.txt' );
$botgate_field       = BotGate::OPTION . '[llms]';
$botgate_preview_src = BotGate_Llms::build( $botgate_llms );

$botgate_pages = get_pages(
	array(
		'post_status' => 'publish',
		'sort_column' => 'menu_order,post_title',
	)
);
$botgate_cats  = get_categories(
	array(
		'hide_empty' => false,
		'orderby'    => 'name',
	)
);

$botgate_ml_plugin = BotGate_Multilingual::get_plugin();
$botgate_languages = BotGate_Llms::get_languages( $botgate_llms );

// Sections in the order llms.txt lists them: the saved order first, then new ones in their default order.
$botgate_titles = BotGate_Llms::get_section_titles();
$botgate_active = $botgate_sel_pages ? array( 'pages' ) : array();
foreach ( $botgate_cats as $botgate_cat ) {
	if ( in_array( (int) $botgate_cat->term_id, $botgate_sel_cats, true ) ) {
		$botgate_active[] = 'category-' . $botgate_cat->term_id;
	}
}
if ( ! empty( $botgate_llms['category_archives'] ) && $botgate_sel_cats ) {
	$botgate_active[] = 'archives';
}
foreach ( array_keys( $botgate_types ) as $botgate_type ) {
	if ( in_array( $botgate_type, $botgate_sel_types, true ) ) {
		$botgate_active[] = 'type-' . $botgate_type;
	}
}
$botgate_sections = array();
foreach ( BotGate_Llms::sanitize_sections( $botgate_llms['sections'] ) as $botgate_item ) {
	if ( in_array( $botgate_item['key'], $botgate_active, true ) ) {
		$botgate_sections[ $botgate_item['key'] ] = $botgate_item['title'];
	}
}
foreach ( $botgate_active as $botgate_key ) {
	if ( ! isset( $botgate_sections[ $botgate_key ] ) ) {
		$botgate_sections[ $botgate_key ] = '';
	}
}
?>
<section class="botgate-card botgate-status" aria-labelledby="botgate-llms-status">
	<div>
		<?php if ( $botgate_has_file ) : ?>
			<h2 id="botgate-llms-status"><?php esc_html_e( 'A physical llms.txt file is being served instead', 'anilsuwal-botgate' ); ?></h2>
			<p class="botgate-muted"><?php esc_html_e( 'An llms.txt file exists in your site root and overrides the generated one. Delete or rename it to let BotGate serve llms.txt.', 'anilsuwal-botgate' ); ?></p>
		<?php else : ?>
			<h2 id="botgate-llms-status"><span class="botgate-dot" aria-hidden="true"></span><?php esc_html_e( 'Your llms.txt is live', 'anilsuwal-botgate' ); ?></h2>
			<p class="botgate-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: llms.txt URL without the scheme. */
						__( 'Served at %s · regenerates when you publish or update content', 'anilsuwal-botgate' ),
						preg_replace( '#^https?://#', '', $botgate_llms_url )
					)
				);
				?>
			</p>
		<?php endif; ?>
	</div>
	<a class="button" href="<?php echo esc_url( $botgate_llms_url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php esc_html_e( 'View file', 'anilsuwal-botgate' ); ?>
		<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
	</a>
</section>

<form method="post" action="options.php" id="botgate-llms-form" class="botgate-form">
	<?php settings_fields( BotGate_Admin::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( BotGate::OPTION ); ?>[_tab]" value="llms">
	<input type="hidden" name="<?php echo esc_attr( $botgate_field ); ?>[posts_per_category]" id="botgate-llms-per-cat" value="<?php echo esc_attr( $botgate_per_cat ); ?>">

	<div class="botgate-columns botgate-columns-even">
		<div class="botgate-main botgate-sheet botgate-sheet-numbered">
			<section class="botgate-card" aria-labelledby="botgate-summary-title">
				<h2 id="botgate-summary-title"><?php esc_html_e( 'Site summary', 'anilsuwal-botgate' ); ?></h2>

				<div class="botgate-field">
					<label for="botgate-llms-name"><?php esc_html_e( 'Site name', 'anilsuwal-botgate' ); ?></label>
					<input type="text" class="regular-text" id="botgate-llms-name" name="<?php echo esc_attr( $botgate_field ); ?>[site_name]" value="<?php echo esc_attr( $botgate_name ); ?>">
				</div>

				<div class="botgate-field">
					<label for="botgate-llms-desc"><?php esc_html_e( 'Short description for AI tools', 'anilsuwal-botgate' ); ?></label>
					<textarea id="botgate-llms-desc" rows="4" name="<?php echo esc_attr( $botgate_field ); ?>[description]" aria-describedby="botgate-llms-desc-help botgate-llms-desc-count"><?php echo esc_textarea( $botgate_desc ); ?></textarea>
					<p class="botgate-help">
						<span id="botgate-llms-desc-help"><?php esc_html_e( 'Keep it under 300 characters.', 'anilsuwal-botgate' ); ?></span>
						<span id="botgate-llms-desc-count" class="botgate-counter" aria-live="polite"></span>
					</p>
				</div>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-content-title">
				<h2 id="botgate-content-title"><?php esc_html_e( 'Content to include', 'anilsuwal-botgate' ); ?></h2>

				<fieldset class="botgate-fieldset">
					<legend><?php esc_html_e( 'Pages', 'anilsuwal-botgate' ); ?></legend>
					<?php if ( $botgate_pages ) : ?>
						<div class="botgate-checklist">
							<?php
							foreach ( $botgate_pages as $botgate_page ) :
								$botgate_locked = '' !== $botgate_page->post_password;
								$botgate_depth  = count( get_post_ancestors( $botgate_page ) );
								$botgate_title  = get_the_title( $botgate_page );
								if ( '' === $botgate_title ) {
									$botgate_title = __( '(no title)', 'anilsuwal-botgate' );
								}
								?>
								<label class="botgate-check" style="<?php echo esc_attr( 'margin-inline-start:' . ( min( $botgate_depth, 4 ) * 16 ) . 'px' ); ?>">
									<input type="checkbox" name="<?php echo esc_attr( $botgate_field ); ?>[pages][]" value="<?php echo esc_attr( $botgate_page->ID ); ?>"
										<?php checked( ! $botgate_locked && in_array( $botgate_page->ID, $botgate_sel_pages, true ) ); ?>
										<?php disabled( $botgate_locked ); ?>>
									<span>
										<?php echo esc_html( $botgate_title ); ?>
										<?php if ( $botgate_locked ) : ?>
											<em class="botgate-muted"><?php esc_html_e( '(password protected, never included)', 'anilsuwal-botgate' ); ?></em>
										<?php endif; ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="botgate-muted"><?php esc_html_e( 'No published pages yet.', 'anilsuwal-botgate' ); ?></p>
					<?php endif; ?>
				</fieldset>

				<fieldset class="botgate-fieldset">
					<legend><?php esc_html_e( 'Post categories', 'anilsuwal-botgate' ); ?></legend>
					<p class="botgate-help">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of posts listed per category. */
								_n( 'Lists the latest %d post from each selected category.', 'Lists the latest %d posts from each selected category.', $botgate_per_cat, 'anilsuwal-botgate' ),
								$botgate_per_cat
							)
						);
						?>
					</p>
					<?php if ( $botgate_cats ) : ?>
						<div class="botgate-checklist">
							<?php foreach ( $botgate_cats as $botgate_cat ) : ?>
								<label class="botgate-check">
									<input type="checkbox" name="<?php echo esc_attr( $botgate_field ); ?>[categories][]" value="<?php echo esc_attr( $botgate_cat->term_id ); ?>"
										<?php checked( in_array( (int) $botgate_cat->term_id, $botgate_sel_cats, true ) ); ?>>
									<span>
										<?php echo esc_html( $botgate_cat->name ); ?>
										<span class="botgate-muted">(<?php echo esc_html( number_format_i18n( $botgate_cat->count ) ); ?>)</span>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
						<label class="botgate-check">
							<input type="checkbox" id="botgate-llms-archives" name="<?php echo esc_attr( $botgate_field ); ?>[category_archives]" value="1" <?php checked( ! empty( $botgate_llms['category_archives'] ) ); ?>>
							<span><?php esc_html_e( 'Also list the selected categories themselves, with their descriptions, in a Categories section', 'anilsuwal-botgate' ); ?></span>
						</label>
					<?php else : ?>
						<p class="botgate-muted"><?php esc_html_e( 'No categories yet.', 'anilsuwal-botgate' ); ?></p>
					<?php endif; ?>
				</fieldset>

				<?php if ( $botgate_types ) : ?>
					<fieldset class="botgate-fieldset">
						<legend><?php esc_html_e( 'Other content types', 'anilsuwal-botgate' ); ?></legend>
						<p class="botgate-help">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of items listed per content type. */
									_n( 'Lists the latest %d item of each selected type.', 'Lists the latest %d items of each selected type.', $botgate_per_cat, 'anilsuwal-botgate' ),
									$botgate_per_cat
								)
							);
							?>
						</p>
						<div class="botgate-checklist">
							<?php foreach ( $botgate_types as $botgate_type => $botgate_type_object ) : ?>
								<label class="botgate-check">
									<input type="checkbox" name="<?php echo esc_attr( $botgate_field ); ?>[post_types][]" value="<?php echo esc_attr( $botgate_type ); ?>"
										<?php checked( in_array( $botgate_type, $botgate_sel_types, true ) ); ?>>
									<span><?php echo esc_html( $botgate_type_object->labels->name ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endif; ?>

				<p class="botgate-help"><?php esc_html_e( 'Each link shows the meta description from your SEO plugin, or the excerpt when there is none.', 'anilsuwal-botgate' ); ?></p>

				<hr class="botgate-divider">

				<label class="botgate-check">
					<input type="checkbox" checked disabled aria-describedby="botgate-privacy-help">
					<span><?php esc_html_e( 'Never include password-protected or private content', 'anilsuwal-botgate' ); ?></span>
				</label>
				<p class="botgate-help" id="botgate-privacy-help"><?php esc_html_e( 'Always on. Drafts, private and password-protected content are never listed.', 'anilsuwal-botgate' ); ?></p>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-sections-title">
				<h2 id="botgate-sections-title"><?php esc_html_e( 'Section order and headings', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Sections appear in llms.txt in this order. Type a heading to rename a section, or leave it empty to keep the default.', 'anilsuwal-botgate' ); ?></p>
				<ol class="botgate-sections" id="botgate-llms-sections">
					<?php
					$botgate_index = 0;
					foreach ( $botgate_sections as $botgate_key => $botgate_title ) {
						$botgate_section = array(
							'key'   => $botgate_key,
							'name'  => isset( $botgate_titles[ $botgate_key ] ) ? $botgate_titles[ $botgate_key ] : $botgate_key,
							'title' => $botgate_title,
							'index' => (string) $botgate_index++,
						);
						include __DIR__ . '/llms-section.php';
					}
					?>
				</ol>
				<p class="botgate-help" id="botgate-sections-empty" <?php echo $botgate_sections ? 'hidden' : ''; ?>><?php esc_html_e( 'Pick pages, categories or content types above to add sections.', 'anilsuwal-botgate' ); ?></p>
				<p class="botgate-help"><?php esc_html_e( 'Your extra links always come last, under "Optional".', 'anilsuwal-botgate' ); ?></p>
				<p class="botgate-help screen-reader-text" id="botgate-sections-status" role="status"></p>
				<template id="botgate-llms-section-template">
					<?php
					$botgate_section = array(
						'key'   => '__KEY__',
						'name'  => '__NAME__',
						'title' => '',
						'index' => '__INDEX__',
					);
					include __DIR__ . '/llms-section.php';
					?>
				</template>
			</section>

			<section class="botgate-card" aria-labelledby="botgate-exclude-title">
				<h2 id="botgate-exclude-title"><?php esc_html_e( 'Leave out', 'anilsuwal-botgate' ); ?></h2>
				<div class="botgate-field">
					<label for="botgate-llms-exclude"><?php esc_html_e( 'Posts and pages to leave out of llms.txt', 'anilsuwal-botgate' ); ?></label>
					<textarea id="botgate-llms-exclude" rows="3" name="<?php echo esc_attr( $botgate_field ); ?>[exclude]" placeholder="https://example.com/old-post/" spellcheck="false" aria-describedby="botgate-llms-exclude-help"><?php echo esc_textarea( BotGate_Llms::exclude_to_text( (array) $botgate_llms['exclude'] ) ); ?></textarea>
					<p class="botgate-help" id="botgate-llms-exclude-help"><?php esc_html_e( 'One URL or post ID per line. They are left out even when their page, category or content type is selected.', 'anilsuwal-botgate' ); ?></p>
				</div>
			</section>

			<?php if ( '' !== $botgate_ml_plugin ) : ?>
				<section class="botgate-card" aria-labelledby="botgate-languages-title">
					<h2 id="botgate-languages-title"><?php esc_html_e( 'Languages', 'anilsuwal-botgate' ); ?></h2>
					<label class="botgate-check">
						<input type="checkbox" id="botgate-llms-languages" name="<?php echo esc_attr( $botgate_field ); ?>[languages]" value="1" <?php checked( ! empty( $botgate_llms['languages'] ) ); ?> aria-describedby="botgate-languages-help">
						<span>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: multilingual plugin name, Polylang or WPML. */
									__( 'Publish an llms.txt for each language in %s', 'anilsuwal-botgate' ),
									'polylang' === $botgate_ml_plugin ? 'Polylang' : 'WPML'
								)
							);
							?>
						</span>
					</label>
					<p class="botgate-help" id="botgate-languages-help"><?php esc_html_e( '/llms.txt lists your default language and links to the others, such as /fr/llms.txt. Each file lists the translations of the content you pick here.', 'anilsuwal-botgate' ); ?></p>
					<?php if ( count( $botgate_languages ) > 1 ) : ?>
						<ul class="botgate-list botgate-small">
							<?php foreach ( array_slice( $botgate_languages, 1, null, true ) as $botgate_code => $botgate_language ) : ?>
								<li>
									<a href="<?php echo esc_url( BotGate_Llms::get_url( $botgate_code ) ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( $botgate_language['name'] ); ?>
										<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'anilsuwal-botgate' ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<section class="botgate-card" aria-labelledby="botgate-links-title">
				<h2 id="botgate-links-title"><?php esc_html_e( 'Extra links', 'anilsuwal-botgate' ); ?></h2>
				<div class="botgate-field">
					<label for="botgate-llms-links"><?php esc_html_e( 'One link per line: Title | URL | optional description', 'anilsuwal-botgate' ); ?></label>
					<textarea id="botgate-llms-links" rows="4" name="<?php echo esc_attr( $botgate_field ); ?>[links]" placeholder="https://example.com/docs/" spellcheck="false" aria-describedby="botgate-llms-links-help"><?php echo esc_textarea( BotGate_Llms::links_to_text( (array) $botgate_llms['links'] ) ); ?></textarea>
					<p class="botgate-help" id="botgate-llms-links-help"><?php esc_html_e( 'Listed under the "Optional" heading, which AI tools may skip when they need a shorter context.', 'anilsuwal-botgate' ); ?></p>
				</div>
			</section>

			<div class="botgate-actions botgate-savebar">
				<?php submit_button( __( 'Save and regenerate', 'anilsuwal-botgate' ), 'primary', 'submit', false ); ?>
				<span class="botgate-savebar-status" role="status"></span>
				<?php if ( $show_upsell ) : ?>
					<a class="botgate-small" href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Need the full-content llms-full.txt? Available in Pro.', 'anilsuwal-botgate' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<aside class="botgate-side botgate-side-sticky">
			<section class="botgate-card botgate-sticky" aria-labelledby="botgate-llms-preview-title">
				<h2 id="botgate-llms-preview-title"><?php esc_html_e( 'Preview', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Exactly what AI tools will read', 'anilsuwal-botgate' ); ?></p>
				<pre class="botgate-code" id="botgate-llms-preview" tabindex="0" aria-live="polite"><?php echo BotGate_Admin::highlight( $botgate_preview_src, 'markdown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></pre>
				<p class="botgate-help" id="botgate-llms-preview-status" role="status"></p>
			</section>
		</aside>
	</div>
</form>
