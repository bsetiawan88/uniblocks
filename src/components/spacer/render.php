<?php
/**
 * Spacer template.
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
<div <?php echo Html::attrs($attrs, array('aria-hidden' => 'true')); ?>></div>
