<?php
/**
 * Featured category template.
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

// The term comes from the slug (the first of a comma list); a preview with no slug takes the first top-level category, a visitor gets nothing.
$slug = sanitize_title(strtok($props['category'], ','));
$term = '' !== $slug ? get_term_by('slug', $slug, 'product_cat') : (Engine::preview() ? (get_terms(array('taxonomy' => 'product_cat', 'parent' => 0, 'number' => 1, 'hide_empty' => false))[0] ?? null) : null);
if (!$term instanceof WP_Term || is_wp_error($link = get_term_link($term))) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Choose a product category, or add one to the store, to preview this component.', 'uniblocks') . '</p>' : null;

$image = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
echo '<div ' . Html::attrs($attrs, array()) . '>';
echo $image ? wp_get_attachment_image($image, $props['size'], false, array('class' => 'uniblocks-featured-category__image')) : '<img class="uniblocks-featured-category__image" src="' . esc_url(UNIBLOCKS_URL . 'assets/placeholder.svg') . '" alt="">';
echo '<div class="uniblocks-featured-category__body"><h3 class="uniblocks-featured-category__title"><a href="' . esc_url($link) . '">' . esc_html($term->name) . '</a></h3>';
if ($props['showDescription'] && '' !== $term->description) echo '<div class="uniblocks-featured-category__text">' . wpautop(wp_kses_post($term->description)) . '</div>';
if ('' !== $props['button']) echo '<a class="uniblocks-featured-category__button" href="' . esc_url($link) . '">' . esc_html($props['button']) . '</a>';
echo '</div></div>';
