<?php
/**
 * Divider template.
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

// A bare line is a separator and stays an empty element, which is what the stylesheet reads; an icon or a text sits on the line and makes the root a plain container.
$content = Icons::svg($props['icon'], 'uniblocks-divider__icon') . esc_html($props['text']);
if ('' !== $content) $content = '<span class="uniblocks-divider__content">' . $content . '</span>';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-divider--' . $props['lineStyle'] . ' uniblocks-divider--' . $props['alignment'], 'role' => $content ? '' : 'separator')); ?>><?php echo $content; ?></div>
