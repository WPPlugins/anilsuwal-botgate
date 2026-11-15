<?php
/**
 * One row of the llms.txt section order. Also rendered once with placeholders
 * as the template for sections that appear when content is picked (see assets/js/admin.js).
 *
 * @package BotGate
 *
 * @var array $botgate_section {
 *     @type string $key   Section key, e.g. category-5.
 *     @type string $name  Default heading.
 *     @type string $title Custom heading, or ''.
 *     @type string $index Position in the list.
 * }
 */

defined( 'ABSPATH' ) || exit;

$botgate_section_field = BotGate::OPTION . '[llms][sections][' . $botgate_section['index'] . ']';
$botgate_section_id    = 'botgate-section-' . $botgate_section['key'];
?>
<li class="botgate-section" data-key="<?php echo esc_attr( $botgate_section['key'] ); ?>">
	<input type="hidden" class="botgate-section-key" name="<?php echo esc_attr( $botgate_section_field ); ?>[key]" value="<?php echo esc_attr( $botgate_section['key'] ); ?>">
	<label class="botgate-section-name" for="<?php echo esc_attr( $botgate_section_id ); ?>"><?php echo esc_html( $botgate_section['name'] ); ?></label>
	<input type="text" class="botgate-section-title" id="<?php echo esc_attr( $botgate_section_id ); ?>" name="<?php echo esc_attr( $botgate_section_field ); ?>[title]" value="<?php echo esc_attr( $botgate_section['title'] ); ?>" placeholder="<?php echo esc_attr( $botgate_section['name'] ); ?>" maxlength="<?php echo esc_attr( BotGate_Llms::MAX_TITLE ); ?>">
	<span class="botgate-section-move">
		<button type="button" class="button botgate-section-up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: section heading, e.g. "Pages". */ __( 'Move %s up', 'anilsuwal-botgate' ), $botgate_section['name'] ) ); ?>"><span aria-hidden="true">&uarr;</span></button>
		<button type="button" class="button botgate-section-down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: section heading, e.g. "Pages". */ __( 'Move %s down', 'anilsuwal-botgate' ), $botgate_section['name'] ) ); ?>"><span aria-hidden="true">&darr;</span></button>
	</span>
</li>
