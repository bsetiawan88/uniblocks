<?php
/**
 * Category grid template.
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

// WooCommerce prints the category tiles from [product_categories]; no categories print nothing, and a preview says so.
$html = do_shortcode(sprintf('[product_categories number="%d" columns="%d" %s hide_empty="%d" orderby="%s"]', $props['number'], $props['columns'], 'top' === $props['parent'] ? 'parent="0"' : '', $props['hideEmpty'] ? 1 : 0, esc_attr($props['orderBy'])));
if (!str_contains($html, '<li')) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('This store has no product categories to show.', 'uniblocks') . '</p>' : null;
echo '<div ' . Html::attrs($attrs, array()) . '>' . $html . '</div>';
