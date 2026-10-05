<?php
/**
 * Back to top template.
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
?>
<button <?php echo Html::attrs($attrs, array('type' => 'button', 'class' => 'uniblocks-back-to-top--' . $props['position'], 'data-uniblocks-offset' => (int) $props['offset'], 'aria-label' => $props['label'])); ?>><?php echo Icons::svg($props['icon']); ?></button>
