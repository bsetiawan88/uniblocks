<?php
/**
 * Cart link template.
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

// WC()->cart is null in REST and admin requests, so a preview shows 0; the subtotal is WooCommerce's formatted value.
$cart = WC()->cart;
echo '<div ' . Html::attrs($attrs, array()) . '><a class="uniblocks-cart-link__link" href="' . esc_url(wc_get_cart_url()) . '">' . Icons::svg($props['icon'], 'uniblocks-cart-link__icon');
if ('' !== $props['label']) echo '<span class="uniblocks-cart-link__label">' . esc_html($props['label']) . '</span>';
if ($props['showCount']) echo '<span class="uniblocks-cart-link__count" data-uniblocks-cart="count" aria-live="polite">' . (int) $cart?->get_cart_contents_count() . '<span class="screen-reader-text uniblocks-cart-link__sr">' . esc_html__('items in cart', 'uniblocks') . '</span></span>';
if ($props['showSubtotal']) echo '<span class="uniblocks-cart-link__subtotal" data-uniblocks-cart="subtotal">' . ($cart ? $cart->get_cart_subtotal() : wc_price(0)) . '</span>';
echo '</a></div>';
