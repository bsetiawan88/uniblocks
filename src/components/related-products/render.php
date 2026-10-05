<?php
/**
 * Related products template.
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

// WooCommerce picks the related products (categories, tags) and prints its heading and list; an empty result prints nothing.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	ob_start();
	woocommerce_related_products(array('posts_per_page' => $props['count'], 'columns' => $props['columns'], 'orderby' => $props['orderBy']));
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no related products to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce' . (Engine::preview() ? ' is-preview' : ''))) . '>' . $html . '</div>';
});
