<?php
/**
 * Add to cart form template.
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

// The form of each product type is WooCommerce's own; in a builder preview it is disabled so nothing can be added.
echo Product::render($props['product'], static function ($product) use ($attrs) {
	ob_start();
	woocommerce_template_single_add_to_cart();
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no add to cart form to show.', 'uniblocks') . '</p>' : null;
	if (Engine::preview()) $html = '<fieldset disabled>' . $html . '</fieldset>';
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '><div class="product">' . $html . '</div></div>';
}, array('wc-add-to-cart-variation'));
