<?php
/**
 * Sitemap template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// Posts are published, public and without a password (as every query of this plugin); terms come from public taxonomies. A section that lists nothing is left out.
$tag      = tag_escape($props['titleTag']);
$sections = array();
foreach ($props['sections'] as $section) {
	$limit = max(1, min(200, (int) $section['limit']));
	if ('' !== $section['taxonomy']) $items = isset(Sources::options('taxonomies')[$section['taxonomy']]) ? array_map(static fn($term) => '<li><a href="' . esc_url(get_term_link($term)) . '">' . esc_html($term->name) . '</a></li>', array_filter((array) get_terms(array('taxonomy' => $section['taxonomy'], 'number' => $limit, 'orderby' => 'name', 'hide_empty' => true)), static fn($term) => $term instanceof WP_Term)) : array();
	else $items = isset(Sources::options('post-types')[$section['postType']]) ? array_map(static fn($post) => '<li><a href="' . esc_url(get_permalink($post)) . '">' . esc_html('' !== ($title = get_the_title($post)) ? $title : __('(no title)', 'uniblocks')) . '</a></li>', get_posts(array('post_type' => $section['postType'], 'post_status' => 'publish', 'has_password' => false, 'numberposts' => $limit, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => false))) : array();
	if ($items) $sections[] = ('' === $section['title'] ? '' : '<' . $tag . ' class="uniblocks-sitemap__title">' . esc_html($section['title']) . '</' . $tag . '>') . '<ul class="uniblocks-sitemap__list">' . implode('', $items) . '</ul>';
}
if (!$sections) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Add a section that has published content to preview the sitemap.', 'uniblocks') . '</p>' : null;
echo '<div ' . Html::attrs($attrs, array('class' => Engine::preview() ? 'is-preview' : '')) . '>' . implode('', $sections) . '</div>';
