<?php
/**
 * Portfolio template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Query;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// Markup contract of Filterable Gallery (its script and style run the filter buttons): items carry the name of their first term of the taxonomy.
$query = Query::posts($props);
if (!$query->posts) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No posts match this query.', 'uniblocks') . '</p>' : null;
$taxonomy = '' === $props['filterTaxonomy'] ? 'category' : $props['filterTaxonomy'];
$taxonomy = isset(Sources::options('taxonomies')[$taxonomy]) ? $taxonomy : '';
$show     = array('image' => $props['showImage'], 'meta' => false, 'excerpt' => $props['showExcerpt'], 'excerptLength' => 20, 'readMore' => '');
$names    = array();
$items    = '';
foreach ($query->posts as $post) {
	$terms = $taxonomy ? get_the_terms($post, $taxonomy) : false;
	$name  = $terms && !is_wp_error($terms) ? reset($terms)->name : '';
	$names[$name] = $name;
	$items .= '<div class="uniblocks-portfolio__item" data-uniblocks-category="' . esc_attr($name) . '" data-uniblocks-group="">' . Query::card($post, $show) . '</div>';
}
$filters = '';
foreach (array_filter($names, 'strlen') as $name) $filters .= '<button class="uniblocks-filterable-gallery__filter" type="button" data-uniblocks-filter="' . esc_attr($name) . '" aria-pressed="false">' . esc_html($name) . '</button>';
if ($filters) $filters = '<div class="uniblocks-filterable-gallery__filters"><button class="uniblocks-filterable-gallery__filter" type="button" data-uniblocks-filter="" aria-pressed="true">' . esc_html($props['showAll']) . '</button>' . $filters . '</div>';
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-filterable-gallery' . (Engine::preview() ? ' is-preview' : ''))) . '>' . $filters . '<div class="uniblocks-post-grid__grid">' . $items . '</div>' . Query::pagination($query) . '</div>';
