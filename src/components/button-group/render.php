<?php
/**
 * Button group template.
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

$buttons = array_values(array_filter($props['buttons'], static fn($button) => '' !== $button['label']));
if (!$buttons) return;

// The connector stands between two buttons of a row; a stack has none.
$connector = 'row' === $props['layout'] ? esc_html($props['connector']) : '';
// The default medium size needs no modifier: the base rule is medium, and the markup of a group without a size stays as before.
$size = 'medium' === $props['size'] ? '' : ' uniblocks-button-group__button--' . $props['size'];
// The weight and the state modifiers only carry values the base rules do not: without them the markup stays as before.
$class = 'uniblocks-button-group--' . $props['layout'] . ' uniblocks-button-group--' . $props['alignment'] . ('pill' === $props['shape'] ? ' uniblocks-button-group--pill' : '');
if ('inherit' !== $props['weight']) $class .= ' uniblocks-button-group--w-' . $props['weight'];
if (null !== $props['borderWidth']) $class .= ' uniblocks-button-group--border-custom';
if ('' !== $props['hoverBackgroundColor'] || '' !== $props['hoverTextColor'] || '' !== $props['hoverIconColor']) $class .= ' uniblocks-button-group--hover-custom';
?>
<div <?php echo Html::attrs($attrs, array('class' => $class)); ?>>
<?php foreach ($buttons as $index => $button) : ?>
<?php if ($index && '' !== $connector) : ?>
	<span class="uniblocks-button-group__connector"><?php echo $connector; ?></span>
<?php endif; ?>
<?php $icon = Icons::svg($button['icon'], 'uniblocks-button-group__icon'); ?>
<?php if ('bubble' === $props['iconStyle'] && '' !== $icon) $icon = '<span class="uniblocks-button-group__icon-wrap">' . $icon . '</span>'; ?>
<?php $after = 'after' === $button['iconPosition']; ?>
	<a class="<?php echo esc_attr('uniblocks-button-group__button uniblocks-button-group__button--' . $button['variant'] . $size); ?>"<?php echo Html::link($button['link']); ?>><?php echo $after ? '' : $icon; ?><span class="uniblocks-button-group__label"><?php echo esc_html($button['label']); ?></span><?php echo $after ? $icon : ''; ?></a>
<?php endforeach; ?>
</div>
