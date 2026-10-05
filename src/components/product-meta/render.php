<?php
/**
 * Product meta template.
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

// Which parts show (SKU only when enabled, categories, tags) stays WooCommerce's; it prints nothing when none applies.
echo Product::render($props['product'], static function () use ($props, $attrs) {
	ob_start();
	woocommerce_template_single_meta();
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no SKU, categories or tags to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-product-meta--' . $props['layout'])) . '>' . $html . '</div>';
});
