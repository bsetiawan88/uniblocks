<?php
/**
 * Product attributes template.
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

// wc_display_product_attributes() prints the weight, dimensions and visible attributes, and nothing when there are none.
echo Product::render($props['product'], static function ($product) use ($attrs) {
	ob_start();
	wc_display_product_attributes($product);
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no attributes to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
});
