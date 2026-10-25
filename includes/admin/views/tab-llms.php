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
		<div class="botgate-main">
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
								<label class="botgate-check" style="<?php echo esc_attr( 'padding-inline-start:' . ( min( $botgate_depth, 4 ) * 16 ) . 'px' ); ?>">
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
					<?php else : ?>
						<p class="botgate-muted"><?php esc_html_e( 'No categories yet.', 'anilsuwal-botgate' ); ?></p>
					<?php endif; ?>
				</fieldset>

				<hr class="botgate-divider">

				<label class="botgate-check">
					<input type="checkbox" checked disabled aria-describedby="botgate-privacy-help">
					<span><?php esc_html_e( 'Never include password-protected or private content', 'anilsuwal-botgate' ); ?></span>
				</label>
				<p class="botgate-help" id="botgate-privacy-help"><?php esc_html_e( 'Always on. Drafts, private and password-protected content are never listed.', 'anilsuwal-botgate' ); ?></p>
			</section>

			<div class="botgate-actions">
				<?php submit_button( __( 'Save and regenerate', 'anilsuwal-botgate' ), 'primary', 'submit', false ); ?>
				<?php if ( $show_upsell ) : ?>
					<a class="botgate-small" href="<?php echo esc_url( BotGate::get_pro_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Need the full-content llms-full.txt? Available in Pro.', 'anilsuwal-botgate' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<aside class="botgate-side">
			<section class="botgate-card botgate-sticky" aria-labelledby="botgate-llms-preview-title">
				<h2 id="botgate-llms-preview-title"><?php esc_html_e( 'Preview', 'anilsuwal-botgate' ); ?></h2>
				<p class="botgate-muted"><?php esc_html_e( 'Exactly what AI tools will read', 'anilsuwal-botgate' ); ?></p>
				<pre class="botgate-code" id="botgate-llms-preview" tabindex="0" aria-live="polite"><?php echo BotGate_Admin::highlight( $botgate_preview_src, 'markdown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in method. ?></pre>
				<p class="botgate-help" id="botgate-llms-preview-status" role="status"></p>
			</section>
		</aside>
	</div>
</form>
