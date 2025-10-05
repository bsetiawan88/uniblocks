<?php
/**
 * Reading progress template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-reading-progress--' . $props['position'], 'role' => 'progressbar', 'aria-label' => __('Reading progress', 'uniblocks'), 'aria-valuemin' => '0', 'aria-valuemax' => '100', 'aria-valuenow' => '0')); ?>><span class="uniblocks-reading-progress__bar"></span></div>
