<?php
/**
 * Product filters template.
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

// Each row is one of WooCommerce's filter widgets, which keep their own archive checks and filter through WooCommerce's query vars (min_price, filter_<attribute>, rating_filter); the title is ours and printed only when the widget printed something.
$preview = Engine::preview();
if (!$preview && !(is_shop() || is_product_taxonomy())) return;
$classes = array('price' => 'WC_Widget_Price_Filter', 'attribute' => 'WC_Widget_Layered_Nav', 'rating' => 'WC_Widget_Rating_Filter', 'active' => 'WC_Widget_Layered_Nav_Filters', 'category' => 'WC_Widget_Product_Categories');
$sections = array();
foreach ($props['filters'] as $row) {
	$class = $classes[$row['type']] ?? '';
	if ($preview) {
		$html = $row['title'] ?: ucfirst($row['type']);
		$sections[] = '<li>' . esc_html($html) . '</li>';
		continue;
	}
	if (!$class || !isset($GLOBALS['wp_widget_factory']->widgets[$class]) || ('attribute' === $row['type'] && '' === $row['attribute'])) continue;
	$instance = array('title' => '', 'attribute' => sanitize_title($row['attribute']), 'query_type' => $row['queryType'], 'display_type' => $row['display'], 'dropdown' => 0, 'count' => 1, 'hierarchical' => 1, 'hide_empty' => 1);
	ob_start();
	the_widget($class, $instance, array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => ''));
	$html = trim(ob_get_clean());
	if ('' !== $html) $sections[] = '<div class="uniblocks-product-filters__filter">' . ('' !== $row['title'] ? '<h3 class="uniblocks-product-filters__title">' . esc_html($row['title']) . '</h3>' : '') . $html . '</div>';
}
if (!$sections) return;
if ($preview) return print '<div ' . Html::attrs($attrs, array()) . '><p class="uniblocks-placeholder">' . esc_html__('Product filters show here on a product archive:', 'uniblocks') . '</p><ul>' . implode('', $sections) . '</ul></div>';
Product::scripts(array('wc-price-slider', 'selectWoo'));
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce widget_layered_nav')) . '>' . implode('', $sections) . '</div>';
