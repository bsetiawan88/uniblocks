<?php
/**
 * Product title template.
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

// WooCommerce prints its own h1 (woocommerce_template_single_title); another tag or a link prints the name from the getter.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	$tag = tag_escape($props['tag']);
	echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-product-title--' . $props['alignment'])) . '>';
	if ('h1' === $tag && !$props['link']) woocommerce_template_single_title();
	else echo "<$tag class=\"product_title entry-title\">" . ($props['link'] ? '<a href="' . esc_url($product->get_permalink()) . '">' . esc_html($product->get_name()) . '</a>' : esc_html($product->get_name())) . "</$tag>";
	echo '</div>';
});
