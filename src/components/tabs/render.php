<?php
/**
 * Tabs template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;
if (!$props['items']) return;

$id = wp_unique_id('uniblocks-tabs-');
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-tabs--' . $props['orientation'])); ?>>
	<div class="uniblocks-tabs__list" role="tablist" aria-orientation="<?php echo esc_attr($props['orientation']); ?>">
<?php foreach ($props['items'] as $index => $item) : ?>
		<button class="uniblocks-tabs__tab" type="button" role="tab" id="<?php echo esc_attr("$id-tab-$index"); ?>" aria-controls="<?php echo esc_attr("$id-panel-$index"); ?>" aria-selected="<?php echo $index ? 'false' : 'true'; ?>"<?php if ($index) echo ' tabindex="-1"'; ?>><?php echo Icons::svg($item['icon']) . esc_html($item['title']); ?></button>
<?php endforeach; ?>
	</div>
<?php foreach ($props['items'] as $index => $item) : ?>
	<div class="uniblocks-tabs__panel" role="tabpanel" id="<?php echo esc_attr("$id-panel-$index"); ?>" aria-labelledby="<?php echo esc_attr("$id-tab-$index"); ?>" tabindex="0"<?php if ($index) echo ' hidden'; ?>><?php echo wp_kses_post(wpautop($item['content'])); ?></div>
<?php endforeach; ?>
</div>
