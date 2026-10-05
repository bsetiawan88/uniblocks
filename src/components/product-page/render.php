<?php
/**
 * Product page template.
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

// A whole product page is WooCommerce's [product_page]; nothing prints for the product whose content is being filtered or the one the page already shows. A preview ignores clicks.
$outer = get_the_ID();
echo Product::render($props['product'], static function ($product) use ($attrs, $outer) {
	if ($product->get_id() === (doing_filter('the_content') ? $outer : (is_product() ? get_queried_object_id() : 0))) return;
	// On a block-theme product page WooCommerce unhooks its classic summary callbacks (SingleProductTemplateCompatibility::inject_hooks() -> remove_default_hooks()): hook back the missing ones for this shortcode only, and switch its compatibility layer off meanwhile, or a block rendered inside (do_blocks on the short description) unhooks them again.
	$hooks = array_filter(array(array('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10), array('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20), array('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5), array('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10), array('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10), array('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20), array('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30), array('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40), array('woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50), array('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10), array('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20)), static fn($hook) => is_product() && false === has_action($hook[0], $hook[1]));
	foreach ($hooks as $hook) add_action(...$hook);
	add_filter('woocommerce_disable_compatibility_layer', '__return_true', PHP_INT_MAX);
	// WooCommerce hooks its reviews template loader on the frontend only: in an admin request (the Elementor editor) comments_template() would fall back to the deprecated theme-compat file. Its related products also leave the global loop named "related" with a total of 0, which result count, sorting and pagination of a shop page then read: put the loop back.
	$reviews = static fn($template) => 'product' === get_post_type() ? wc_locate_template('single-product-reviews.php') : $template;
	if (is_admin()) add_filter('comments_template', $reviews);
	$loop = $GLOBALS['woocommerce_loop'] ?? null;
	try {
		$html = do_shortcode(sprintf('[product_page id="%d"]', $product->get_id()));
	} finally {
		remove_filter('woocommerce_disable_compatibility_layer', '__return_true', PHP_INT_MAX);
		foreach ($hooks as $hook) remove_action(...$hook);
		remove_filter('comments_template', $reviews);
		if (null === $loop) wc_reset_loop(); else $GLOBALS['woocommerce_loop'] = $loop;
	}
	if ('' === trim($html)) return;
	Product::photoswipe();
	echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce' . (Engine::preview() ? ' uniblocks-product-page--preview' : ''))) . '>' . $html . '</div>';
}, array('wc-single-product', 'flexslider', 'zoom', 'photoswipe', 'photoswipe-ui-default', 'wc-add-to-cart-variation'));
