<?php
/**
 * Button template.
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
if ('' === $props['label']) return;

// The icon is decorative next to the label. Without a URL the link has no href: a placeholder that cannot be followed or focused.
$icon  = Icons::svg($props['icon'], 'uniblocks-button__icon');
$after = 'after' === $props['iconPosition'];
if ('bubble' === $props['iconStyle'] && '' !== $icon) $icon = '<span class="uniblocks-button__icon-wrap">' . $icon . '</span>';
// The weight and the state modifiers only carry values the base rules do not: without them the markup stays as before.
$class = 'uniblocks-button--' . $props['alignment'];
if ('inherit' !== $props['weight']) $class .= ' uniblocks-button--w-' . $props['weight'];
if (null !== $props['borderWidth']) $class .= ' uniblocks-button--border-custom';
if ('' !== $props['hoverBackgroundColor'] || '' !== $props['hoverTextColor'] || '' !== $props['hoverIconColor']) $class .= ' uniblocks-button--hover-custom';
?>
<div <?php echo Html::attrs($attrs, array('class' => $class)); ?>>
	<a class="<?php echo esc_attr('uniblocks-button__link uniblocks-button__link--' . $props['variant'] . ' uniblocks-button__link--' . $props['size'] . ('pill' === $props['shape'] ? ' uniblocks-button__link--pill' : '')); ?>"<?php echo Html::link($props['link']); ?>><?php echo $after ? '' : $icon; ?><span class="uniblocks-button__label"><?php echo esc_html($props['label']); ?></span><?php echo $after ? $icon : ''; ?></a>
</div>
