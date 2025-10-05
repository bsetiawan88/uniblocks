<?php
/**
 * Brand showcase template.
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

// WooCommerce's own brand shortcodes (class-wc-brands.php): show_empty 'false' hides brands without products, show_empty_brands the same in the list.
$empty = $props['hideEmpty'] ? 'false' : 'true';
$code  = array(
	'logos'       => sprintf('[product_brand_thumbnails number="%d" columns="%d" orderby="%s" show_empty="%s"]', $props['number'], $props['columns'], $props['orderBy'], $empty),
	'description' => sprintf('[product_brand_thumbnails_description number="%d" columns="1" orderby="%s" show_empty="%s"]', $props['number'], $props['orderBy'], $empty),
	'list'        => sprintf('[product_brand_list show_top_links="%s" show_empty_brands="%s"]', $props['showTopLinks'] ? 'true' : 'false', $props['hideEmpty'] ? 'false' : 'true'),
);
$html = taxonomy_exists('product_brand') ? trim((string) do_shortcode($code[$props['layout']] ?? $code['logos'])) : '';
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce uniblocks-brand-showcase--' . $props['layout'])) . '>' . $html . '</div>';
elseif (Engine::preview()) echo '<p class="uniblocks-placeholder">' . esc_html__('The product brands of the store show here.', 'uniblocks') . '</p>';
