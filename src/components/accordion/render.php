<?php
/**
 * Accordion template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
if (!$props['items']) return;

$tag = tag_escape($props['titleTag']);
// R50: the text colour needs its class, so an accordion without one keeps the released markup and the theme's title colour.
?>
<div <?php echo Html::attrs($attrs, array('class' => '' === $props['textColor'] ? '' : 'uniblocks-accordion--text', 'data-uniblocks-multiple' => $props['allowMultiple'])); ?>>
<?php foreach ($props['items'] as $index => $item) : ?>
	<details class="uniblocks-accordion__item"<?php if (!$index) echo ' open'; ?>>
		<summary class="uniblocks-accordion__summary"><<?php echo $tag; ?> class="uniblocks-accordion__title"><?php echo esc_html($item['title']); ?></<?php echo $tag; ?>></summary>
		<div class="uniblocks-accordion__content"><?php echo wp_kses_post(wpautop($item['content'])); ?></div>
	</details>
<?php endforeach; ?>
</div>
