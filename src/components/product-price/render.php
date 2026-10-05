<?php
/**
 * Product price template.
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

// The price HTML (sale, range, tax display) is WooCommerce's own getter output; nothing is computed here.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	$price = $product->get_price_html();
	if ('' === $price) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no price.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-product-price--' . $props['alignment'])) . '><p class="price">' . $price . '</p></div>';
});
