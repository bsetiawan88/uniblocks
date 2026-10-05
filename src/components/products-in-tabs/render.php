<?php
/**
 * Products in tabs template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
if (!$props['items']) return;

// Tabs markup contract (the Tabs component's script and style run it); each panel is a [products] list, printed only if it has products.
$id     = wp_unique_id('uniblocks-tabs-');
$slugs  = static fn($list) => implode(',', array_filter(array_map('sanitize_title', explode(',', $list))));
$panels = array();
foreach ($props['items'] as $item) {
	$atts = array('limit' => $props['limit'], 'columns' => $props['columns'], 'orderby' => $props['orderBy'], 'category' => $slugs($item['category']));
	if ('featured' === $item['preset']) $atts['visibility'] = 'featured';
	elseif ('all' !== $item['preset']) $atts[$item['preset']] = 'true';
	$html = do_shortcode('[products ' . implode(' ', array_map(static fn($key, $value) => $key . '="' . esc_attr($value) . '"', array_keys($atts), $atts)) . ']');
	$panels[] = array($item['title'], str_contains($html, '<li') ? $html : (Engine::preview() ? '<p class="uniblocks-placeholder">' . esc_html__('No products match this tab.', 'uniblocks') . '</p>' : ''));
}
if (!Engine::preview() && !array_filter(array_column($panels, 1))) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-tabs uniblocks-tabs--horizontal' . (Engine::preview() ? ' is-preview' : ''))); ?>>
	<div class="uniblocks-tabs__list" role="tablist" aria-orientation="horizontal">
<?php foreach ($panels as $index => $panel) : ?>
		<button class="uniblocks-tabs__tab" type="button" role="tab" id="<?php echo esc_attr("$id-tab-$index"); ?>" aria-controls="<?php echo esc_attr("$id-panel-$index"); ?>" aria-selected="<?php echo $index ? 'false' : 'true'; ?>"<?php if ($index) echo ' tabindex="-1"'; ?>><?php echo esc_html($panel[0]); ?></button>
<?php endforeach; ?>
	</div>
<?php foreach ($panels as $index => $panel) : ?>
	<div class="uniblocks-tabs__panel" role="tabpanel" id="<?php echo esc_attr("$id-panel-$index"); ?>" aria-labelledby="<?php echo esc_attr("$id-tab-$index"); ?>" tabindex="0"<?php if ($index) echo ' hidden'; ?>><?php echo $panel[1]; ?></div>
<?php endforeach; ?>
</div>
