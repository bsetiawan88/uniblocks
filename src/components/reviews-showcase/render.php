<?php
/**
 * Reviews showcase template.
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

// WooCommerce's recent reviews widget queries approved reviews only; nothing when there are none.
ob_start();
the_widget('WC_Widget_Recent_Reviews', array('title' => '', 'number' => (int) $props['number']), array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => ''));
$html = trim(ob_get_clean());
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . $html . '</div>';
elseif (Engine::preview()) echo '<p class="uniblocks-placeholder">' . esc_html__('The latest product reviews show here.', 'uniblocks') . '</p>';
