<?php
/**
 * Product gallery template.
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

// WooCommerce prints the PhotoSwipe markup in the footer only on a product page, so it is printed once per request in wp_footer (outside the constrained content of block themes); its scripts load through Product::render().
$scripts = array('wc-single-product', 'flexslider', 'zoom', 'photoswipe', 'photoswipe-ui-default');
echo Product::render($props['product'], static function () use ($attrs) {
	ob_start();
	woocommerce_show_product_images();
	$html = trim(ob_get_clean());
	if ('' === $html) return;
	Product::photoswipe();
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '><div class="product">' . $html . '</div></div>';
}, $scripts);
