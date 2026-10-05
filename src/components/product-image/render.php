<?php
/**
 * Product image template.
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

// get_image() prints WooCommerce's own placeholder for a product without an image; the sale flash is WooCommerce's template function.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	$image = $product->get_image($props['size']);
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . ($props['link'] ? '<a href="' . esc_url($product->get_permalink()) . '">' . $image . '</a>' : $image);
	if ($props['badge']) woocommerce_show_product_sale_flash();
	echo '</div>';
});
