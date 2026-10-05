<?php
/**
 * Cart template.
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

// The cart depends on the visitor's session and prints only on the page set as Cart in WooCommerce (is_cart()): elsewhere no cache headers are sent and a cache could serve one visitor's cart to another. A preview never runs it.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The cart shows here on the page set as Cart in the WooCommerce settings.', 'uniblocks') . '</p>';
if (is_cart()) echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-cart--' . $props['alignment'])) . '>' . do_shortcode('[woocommerce_cart]') . '</div>';
