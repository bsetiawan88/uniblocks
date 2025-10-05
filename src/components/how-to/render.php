<?php
/**
 * How-to template.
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

// The supplies and the tools are two lists of texts under their headings; a row without text is left out, and so is a list without rows.
$groups = array();
foreach (array('supplies', 'tools') as $key) {
	$items = array_values(array_filter(array_column($props[$key], 'text'), 'strlen'));
	if (!$items) continue;
	$label         = $props[$key . 'Label'];
	$groups[]      = '<div class="uniblocks-how-to__group">' . ('' === $label ? '' : '<div class="uniblocks-how-to__label">' . esc_html($label) . '</div>') . '<ul class="uniblocks-how-to__needs" role="list">' . implode('', array_map(static fn($item) => '<li class="uniblocks-how-to__need">' . Icons::svg('check', 'uniblocks-how-to__mark') . '<span>' . esc_html($item) . '</span></li>', $items)) . '</ul></div>';
}

// A step is its number, its name, its text and its image. The number is decorative: the list is ordered, so assistive
// technology counts the steps itself. A step without a name and a text is left out.
$steps = array();
foreach ($props['steps'] as $step) {
	$text = wp_kses_post(wpautop($step['text']));
	$body = ('' === $step['title'] ? '' : '<div class="uniblocks-how-to__name">' . esc_html($step['title']) . '</div>') . ('' === $text ? '' : '<div class="uniblocks-how-to__text">' . $text . '</div>');
	if ('' === $body) continue;
	$steps[]  = '<li class="uniblocks-how-to__step"><span class="uniblocks-how-to__number" aria-hidden="true">' . (count($steps) + 1) . '</span><div class="uniblocks-how-to__body">' . $body . Html::image($step['image'], 'large', 'uniblocks-how-to__image') . '</div></li>';
}

$title   = esc_html($props['title']);
$summary = wp_kses_post(wpautop($props['summary']));
if (!$steps && !$groups && '' === $title . $summary) return;

$tag  = tag_escape($props['titleTag']);
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
<?php if ('' !== $title) : ?>
	<<?php echo $tag; ?> class="uniblocks-how-to__title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $summary) : ?>
	<div class="uniblocks-how-to__summary"><?php echo $summary; ?></div>
<?php endif; ?>
<?php if ($groups) : ?>
	<div class="uniblocks-how-to__groups">
		<?php echo implode("\n\t\t", $groups), "\n"; ?>
	</div>
<?php endif; ?>
<?php if ($steps) : ?>
	<ol class="uniblocks-how-to__steps" role="list">
		<?php echo implode("\n\t\t", $steps), "\n"; ?>
	</ol>
<?php endif; ?>
</div>
