<?php
/**
 * Product reviews template.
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

// Reviews need comments_template(), which WooCommerce routes to single-product-reviews.php only on a singular product request: a preview shows a placeholder, and only the queried product prints its reviews. The form is hidden with a class, because WooCommerce's template has no filter that drops it.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('Reviews of the product show here on its product page.', 'uniblocks') . '</p>';
if (!is_singular('product') || !wc_reviews_enabled()) return;
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	if ($product->get_id() !== get_queried_object_id() || !$product->get_reviews_allowed()) return;
	ob_start();
	comments_template();
	$html = trim(ob_get_clean());
	if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce' . ($props['showForm'] ? '' : ' uniblocks-product-reviews--no-form'))) . '><div class="product">' . $html . '</div></div>';
}, array('wc-single-product'));
