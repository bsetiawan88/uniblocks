<?php
/**
 * Product card template.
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

// The card is WooCommerce's [products] loop for one product (catalog visibility stays WooCommerce's); a preview must not add to the cart, so its buttons ignore clicks.
echo Product::render($props['product'], static function ($product) use ($attrs) {
	$html = do_shortcode(sprintf('[products ids="%d" limit="1" columns="1"]', $product->get_id()));
	if ('' !== trim($html)) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce' . (Engine::preview() ? ' uniblocks-product-card--preview' : ''))) . '>' . $html . '</div>';
}, array('wc-add-to-cart'));
