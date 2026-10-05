<?php
/**
 * Pricing table template: one plan.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// A feature is its text after a check, or after a cross when the plan leaves it out; the icons are decorative, so a
// feature that is left out says so in a text only assistive technology reads. A feature without text is left out.
$features = array();
foreach ($props['features'] as $feature) {
	if ('' === $feature['text']) continue;
	$off        = $feature['excluded'];
	$features[] = '<li class="uniblocks-pricing-table__feature' . ($off ? ' uniblocks-pricing-table__feature--excluded' : '') . '">' . Icons::svg($off ? 'x' : 'check', 'uniblocks-pricing-table__mark') . '<span class="uniblocks-pricing-table__text">' . ($off ? '<span class="uniblocks-pricing-table__hidden">' . esc_html(__('Not included:', 'uniblocks')) . ' </span>' : '') . esc_html($feature['text']) . '</span></li>';
}

// The currency and the period belong to the price: without a price neither is shown.
// The button is the Button component, which brings its own stylesheet; the accent colour of this root is its colour.
$span    = static fn(string $part, string $text) => '' === $text ? '' : '<span class="uniblocks-pricing-table__' . $part . '">' . esc_html($text) . '</span>';
$ribbon  = esc_html($props['ribbon']);
$title   = esc_html($props['title']);
$summary = esc_html($props['summary']);
$price   = '' === $props['price'] ? '' : $span('currency', $props['currency']) . $span('amount', $props['price']) . rtrim(' ' . $span('period', $props['period']));
$button  = Renderer::render('button', array('label' => $props['buttonLabel'], 'link' => $props['buttonLink'], 'alignment' => 'stretch'));
if (!$features && '' === $title . $summary . $price . $button) return;

$tag = tag_escape($props['titleTag']);
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
<?php if ('' !== $ribbon) : ?>
	<div class="uniblocks-pricing-table__ribbon"><?php echo $ribbon; ?></div>
<?php endif; ?>
<?php if ('' !== $title) : ?>
	<<?php echo $tag; ?> class="uniblocks-pricing-table__title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $summary) : ?>
	<div class="uniblocks-pricing-table__summary"><?php echo $summary; ?></div>
<?php endif; ?>
<?php if ('' !== $price) : ?>
	<div class="uniblocks-pricing-table__price"><?php echo $price; ?></div>
<?php endif; ?>
<?php if ($features) : ?>
	<ul class="uniblocks-pricing-table__features" role="list">
		<?php echo implode("\n\t\t", $features), "\n"; ?>
	</ul>
<?php endif; ?>
<?php echo $button; ?>
</div>
