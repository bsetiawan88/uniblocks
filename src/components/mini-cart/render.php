<?php
/**
 * Mini cart template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Product;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The trigger is the Cart link component; the drawer is a native dialog around WooCommerce's mini cart, whose wc-add-to-cart script replaces the fragment on its own AJAX responses. WC()->cart is null in a preview (no session), which shows the empty-cart text.
Product::scripts(array('wc-add-to-cart'));
ob_start();
if (WC()->cart && !Engine::preview()) woocommerce_mini_cart();
else echo '<p class="woocommerce-mini-cart__empty-message">' . esc_html__('No products in the cart.', 'uniblocks') . '</p>';
$mini = ob_get_clean();
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce uniblocks-mini-cart--' . $props['side'])) . '>' . Renderer::render('cart-link', array_intersect_key($props, array_flip(array('icon', 'label', 'showCount', 'showSubtotal'))));
echo '<dialog class="uniblocks-mini-cart__drawer" aria-label="' . esc_attr($props['title']) . '"><div class="uniblocks-mini-cart__panel"><div class="uniblocks-mini-cart__head"><strong>' . esc_html($props['title']) . '</strong><button type="button" class="uniblocks-mini-cart__close" aria-label="' . esc_attr__('Close', 'uniblocks') . '">&times;</button></div>';
echo '<div class="widget_shopping_cart_content">' . $mini . '</div></div></dialog></div>';
