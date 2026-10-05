<?php
/**
 * Add to cart button template.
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

if (!defined('ABSPATH')) exit;

// The button is WooCommerce's [add_to_cart] shortcode (style="" drops its inline border); in a builder preview it is a button that adds nothing.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	$html = Engine::preview()
		? '<span class="button add_to_cart_button">' . esc_html($product->add_to_cart_text()) . '</span>' . ($props['showPrice'] ? ' <span class="price">' . $product->get_price_html() . '</span>' : '')
		: do_shortcode(sprintf('[add_to_cart id="%d" show_price="%s" quantity="%d" style=""]', $product->get_id(), $props['showPrice'] ? 'true' : 'false', max(1, (int) $props['quantity'])));
	if ('' === trim($html)) return;
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . $html . '</div>';
}, array('wc-add-to-cart'));
