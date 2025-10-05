<?php
/**
 * Product carousel template.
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

// Same [products] query as Product grid; for this one call WooCommerce's list start gets the carousel track class, so the list itself is the track.
$slugs = static fn($list) => implode(',', array_filter(array_map('sanitize_title', explode(',', $list))));
$atts  = array('limit' => $props['limit'], 'columns' => $props['perView'] ?? 4, 'orderby' => $props['orderBy'], 'order' => $props['order'], 'category' => $slugs($props['category']), 'tag' => $slugs($props['tag']));
if ('featured' === $props['preset']) $atts['visibility'] = 'featured';
elseif ('all' !== $props['preset']) $atts[$props['preset']] = 'true';
$track = static fn($start) => preg_replace('/<ul class="products/', '<ul tabindex="0" class="uniblocks-carousel__track products', $start, 1);
add_filter('woocommerce_product_loop_start', $track, 99);
$html = do_shortcode('[products ' . implode(' ', array_map(static fn($key, $value) => $key . '="' . esc_attr($value) . '"', array_keys($atts), $atts)) . ']');
remove_filter('woocommerce_product_loop_start', $track, 99);
if (!str_contains($html, '<li')) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No products match this selection.', 'uniblocks') . '</p>' : null;
$arrow = static fn($dir, $label, $char) => '<button class="uniblocks-product-carousel__arrow uniblocks-product-carousel__arrow--' . $dir . '" type="button" data-uniblocks-carousel="' . $dir . '" aria-label="' . esc_attr($label) . '">' . $char . '</button>';
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-carousel' . (Engine::preview() ? ' is-preview' : ''), 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Product carousel', 'uniblocks'))) . '>' . $html;
if ($props['arrows']) echo $arrow('prev', __('Previous', 'uniblocks'), '&lsaquo;') . $arrow('next', __('Next', 'uniblocks'), '&rsaquo;');
echo '</div>';
