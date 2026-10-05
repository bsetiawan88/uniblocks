<?php
/**
 * Cross-sells template.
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

// The suggestions depend on the visitor's cart: a preview has none. WooCommerce skips checkout and prints nothing without suggestions.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The cross-sells of the visitor\'s cart show here.', 'uniblocks') . '</p>';
if (!isset(WC()->cart)) return;
ob_start();
woocommerce_cross_sell_display((int) $props['limit'], (int) $props['columns'], $props['orderBy'], $props['order']);
$html = trim(ob_get_clean());
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . $html . '</div>';
