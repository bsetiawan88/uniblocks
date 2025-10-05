<?php
/**
 * Checkout template.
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

// The checkout (also order-pay) prints only on the page set as Checkout in WooCommerce (is_checkout()): elsewhere no cache headers are sent and gateways do not load their scripts. A preview never runs it.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The checkout shows here on the page set as Checkout in the WooCommerce settings.', 'uniblocks') . '</p>';
if (is_checkout() && !('leave' === $props['orderReceived'] && is_wc_endpoint_url('order-received'))) echo '<div ' . Html::attrs($attrs, array()) . '>' . do_shortcode('[woocommerce_checkout]') . '</div>';
