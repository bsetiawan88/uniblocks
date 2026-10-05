<?php
/**
 * Product description template.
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

// A description holding this component would print itself: nothing is printed for the product whose content is being filtered.
$outer = get_the_ID();
echo Product::render($props['product'], static function ($product) use ($props, $attrs, $outer) {
	if (doing_filter('the_content') && $product->get_id() === $outer) return;
	if (!$props['heading']) add_filter('woocommerce_product_description_heading', '__return_false');
	ob_start();
	woocommerce_product_description_tab();
	$html = trim(ob_get_clean());
	remove_filter('woocommerce_product_description_heading', '__return_false');
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no description.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
});
