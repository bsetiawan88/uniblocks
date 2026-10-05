<?php
/**
 * Term list template.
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

// Only public taxonomies are listed; one that no longer exists prints nothing. WordPress's own list prints its "no categories" message for an empty list, so it is switched off.
$taxonomy = '' === $props['taxonomy'] ? 'category' : $props['taxonomy'];
if (!isset(Sources::options('taxonomies')[$taxonomy])) return;
$list = wp_list_categories(array('taxonomy' => $taxonomy, 'show_count' => $props['showCount'], 'hierarchical' => $props['hierarchical'], 'hide_empty' => $props['hideEmpty'], 'title_li' => '', 'echo' => false, 'show_option_none' => '', 'number' => 200));
if ('' === trim(wp_strip_all_tags((string) $list))) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No terms to list yet.', 'uniblocks') . '</p>' : null;
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-term-list--' . $props['layout'])) . '><ul class="uniblocks-term-list__list">' . $list . '</ul></div>';
