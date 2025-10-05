<?php
/**
 * Product tabs template.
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

// Same recursion guard as Product description. Reviews need comments_template(), which prints nothing off a product page, so that tab is dropped there.
$outer = get_the_ID();
echo Product::render($props['product'], static function ($product) use ($attrs, $outer) {
	if (doing_filter('the_content') && $product->get_id() === $outer) return;
	$drop = static function ($tabs) {
		unset($tabs['reviews']);
		return $tabs;
	};
	if (!is_product()) add_filter('woocommerce_product_tabs', $drop, 99);
	ob_start();
	woocommerce_output_product_data_tabs();
	$html = trim(ob_get_clean());
	remove_filter('woocommerce_product_tabs', $drop, 99);
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no tabs to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '><div class="product">' . $html . '</div></div>';
}, array('wc-single-product'));
