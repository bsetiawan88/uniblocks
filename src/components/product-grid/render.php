<?php
/**
 * Product grid template.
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

// WooCommerce runs the query and prints the list from [products]; slugs are cleaned here and a preview keeps its add to cart buttons inert.
$slugs = static fn($list) => implode(',', array_filter(array_map('sanitize_title', explode(',', $list))));
$atts  = array('limit' => $props['limit'], 'columns' => $props['columns'], 'orderby' => $props['orderBy'], 'order' => $props['order'], 'category' => $slugs($props['category']), 'tag' => $slugs($props['tag']), 'paginate' => $props['paginate'] ? 'true' : 'false');
if ('featured' === $props['preset']) $atts['visibility'] = 'featured';
elseif ('all' !== $props['preset']) $atts[$props['preset']] = 'true';
$html = do_shortcode('[products ' . implode(' ', array_map(static fn($key, $value) => $key . '="' . esc_attr($value) . '"', array_keys($atts), $atts)) . ']');
if (!str_contains($html, '<li')) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No products match this selection.', 'uniblocks') . '</p>' : null;
echo '<div ' . Html::attrs($attrs, array('class' => Engine::preview() ? 'is-preview' : '')) . '>' . $html . '</div>';
