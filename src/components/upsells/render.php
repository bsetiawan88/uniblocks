<?php
/**
 * Upsells template.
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

// The upsells are the products set on the product itself; WooCommerce prints its heading and list, and nothing when none is set.
echo Product::render($props['product'], static function ($product) use ($props, $attrs) {
	ob_start();
	woocommerce_upsell_display($props['count'], $props['columns'], $props['orderBy']);
	$html = trim(ob_get_clean());
	if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This product has no upsells to show.', 'uniblocks') . '</p>' : null;
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce' . (Engine::preview() ? ' is-preview' : ''))) . '>' . $html . '</div>';
});
