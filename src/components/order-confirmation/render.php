<?php
/**
 * Order confirmation template.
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

// WooCommerce's own thank-you ([woocommerce_checkout] on the order-received endpoint) does the order key, owner and guest email checks; no order is read here and a preview shows sample text. Use it with the Checkout component set to leave the order received page, or the thank-you prints twice.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('Thank you. Your order has been received. WooCommerce shows the order here on the order-received page.', 'uniblocks') . '</p>';
if (!is_wc_endpoint_url('order-received')) return;
$removed = !$props['showDetails'] && remove_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
$html = do_shortcode('[woocommerce_checkout]');
if ($removed) add_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
