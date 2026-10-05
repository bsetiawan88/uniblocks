<?php
/**
 * Recently viewed template.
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

// The list is the visitor's own (cookie), so a preview never reads it. Product::track_views() makes WooCommerce record the views.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The products the visitor viewed last show here.', 'uniblocks') . '</p>';
ob_start();
the_widget('WC_Widget_Recently_Viewed', array('title' => '', 'number' => (int) $props['number']), array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => ''));
$html = trim(ob_get_clean());
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . $html . '</div>';
