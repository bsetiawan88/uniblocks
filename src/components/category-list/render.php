<?php
/**
 * Category list template.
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

// WooCommerce's category widget prints the list: no wrappers, no title, no dropdown (it needs a select script).
if (!isset($GLOBALS['wp_widget_factory']->widgets['WC_Widget_Product_Categories'])) return;
ob_start();
the_widget('WC_Widget_Product_Categories', array('title' => '', 'count' => (int) $props['showCount'], 'hierarchical' => (int) $props['hierarchical'], 'hide_empty' => (int) $props['hideEmpty'], 'max_depth' => (int) $props['maxDepth'], 'orderby' => $props['orderBy'], 'dropdown' => 0), array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => ''));
$html = trim(ob_get_clean());
if ('' === $html) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This store has no product categories to show.', 'uniblocks') . '</p>' : null;
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce widget_product_categories')) . '>' . $html . '</div>';
