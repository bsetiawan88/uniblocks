<?php
/**
 * Stock Status template.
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

// wc_get_stock_html is empty for a product without stock management or with stock display turned off.
echo Product::render($props['product'], static function ($product) use ($attrs) {
	$html = trim((string) wc_get_stock_html($product));
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no stock status to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
});
