<?php
/**
 * Featured product template.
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

// Image, name, price and excerpt are WooCommerce getters; the button is the Add to cart button component, so the preview rule and the shortcode stay in one place.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	$link = esc_url($product->get_permalink());
	echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-featured-product--' . $props['layout'] . ' woocommerce')) . '>';
	echo '<a class="uniblocks-featured-product__image" href="' . $link . '">' . $product->get_image($props['size']) . '</a>';
	echo '<div class="uniblocks-featured-product__body"><h3 class="uniblocks-featured-product__title"><a href="' . $link . '">' . esc_html($product->get_name()) . '</a></h3>';
	if ('' !== ($price = $product->get_price_html())) echo '<p class="price">' . $price . '</p>';
	if ($props['showDescription'] && '' !== ($excerpt = $product->get_short_description())) echo '<div class="uniblocks-featured-product__text">' . wpautop(wp_kses_post($excerpt)) . '</div>';
	if ($props['button']) echo Renderer::render('add-to-cart-button', array('product' => $product->get_id()));
	echo '</div></div>';
});
