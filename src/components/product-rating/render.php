<?php
/**
 * Product Rating template.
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

// WooCommerce prints nothing for a product without reviews.
echo Product::render($props['product'], static function () use ($attrs) {
	ob_start();
	woocommerce_template_single_rating();
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no reviews yet.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
});
