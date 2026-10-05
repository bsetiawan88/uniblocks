<?php
/**
 * Product compare template.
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
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// One column per picked product (empty rows are skipped, 4 columns at most), each cell printed inside Product::render() so WooCommerce's own getters see the product; the button is the Add to cart button component.
$fields = array(
	'showImage'      => array('', static fn($p) => $p->get_image('woocommerce_thumbnail')),
	'showPrice'      => array(__('Price', 'uniblocks'), static fn($p) => $p->get_price_html()),
	'showRating'     => array(__('Rating', 'uniblocks'), static fn($p) => wc_get_rating_html($p->get_average_rating())),
	'showStock'      => array(__('Availability', 'uniblocks'), static fn($p) => wc_get_stock_html($p)),
	'showSku'        => array(__('SKU', 'uniblocks'), static fn($p) => esc_html($p->get_sku())),
	'showDimensions' => array(__('Dimensions', 'uniblocks'), static fn($p) => esc_html(wc_format_dimensions($p->get_dimensions(false)))),
	'showWeight'     => array(__('Weight', 'uniblocks'), static fn($p) => esc_html(wc_format_weight($p->get_weight()))),
	'showAttributes' => array(__('Attributes', 'uniblocks'), static fn($p) => implode('<br>', array_map(static fn($a) => esc_html(wc_attribute_label($a->get_name()) . ': ' . $p->get_attribute($a->get_name())), array_filter($p->get_attributes(), static fn($a) => $a->get_visible())))),
	'showButton'     => array('', static fn($p) => Renderer::render('add-to-cart-button', array('product' => $p->get_id()))),
);
$fields = array_filter($fields, static fn($key) => $props[$key], ARRAY_FILTER_USE_KEY);
$columns = array();
foreach (array_slice(array_filter($props['products'], static fn($row) => $row['product'] > 0), 0, 4) as $row) {
	// A picked id that does not resolve falls back to the current product in Product::resolve(): skip it instead.
	Product::render($row['product'], static function ($product) use ($fields, &$columns, $row) {
		if ($product->get_id() !== $row['product']) return;
		$columns[] = array('name' => '<a href="' . esc_url($product->get_permalink()) . '">' . esc_html($product->get_name()) . '</a>', 'cells' => array_map(static fn($field) => $field[1]($product), $fields));
	});
}
if (!$columns || !$fields) return print Engine::preview() ? '<p class="uniblocks-placeholder">' . esc_html__('Pick two to four products and the fields to compare.', 'uniblocks') . '</p>' : '';
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '><div class="uniblocks-product-compare__scroll"><table><thead><tr><td></td>';
foreach ($columns as $column) echo '<th scope="col">' . $column['name'] . '</th>';
echo '</tr></thead><tbody>';
foreach ($fields as $key => $field) {
	echo '<tr><th scope="row">' . esc_html($field[0]) . '</th>';
	foreach ($columns as $column) echo '<td>' . $column['cells'][$key] . '</td>';
	echo '</tr>';
}
echo '</tbody></table></div></div>';
