<?php
/**
 * Archive products template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// Only on product archives, where the main query is the product list: a preview shows a sample of the newest products. Block and builder templates never fire woocommerce_before_shop_loop, so the loop props are set here (wc_setup_loop keeps those already set).
$preview = Engine::preview();
if (!$preview && !(is_shop() || is_product_taxonomy())) return;
ob_start();
if ($preview) {
	echo '<p class="uniblocks-placeholder">' . esc_html__('Archive preview: the products of the shop or category page show here.', 'uniblocks') . '</p>' . do_shortcode(sprintf('[products limit="%d" columns="%d"]', $props['columns'] * 2, $props['columns']));
} else {
	wc_setup_loop();
	rewind_posts();
	wc_set_loop_prop('columns', (int) $props['columns']);
	if (woocommerce_product_loop()) {
		if ($props['showResultCount']) woocommerce_result_count();
		if ($props['showSorting']) woocommerce_catalog_ordering();
		woocommerce_product_loop_start();
		while (have_posts()) {
			the_post();
			wc_get_template_part('content', 'product');
		}
		woocommerce_product_loop_end();
		if ($props['showPagination']) woocommerce_pagination();
	} else {
		do_action('woocommerce_no_products_found');
	}
	wp_reset_postdata();
}
$html = trim(ob_get_clean());
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce')) . '>' . $html . '</div>';
