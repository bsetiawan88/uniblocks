<?php
/**
 * Site title template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;

if (!defined('ABSPATH')) exit;

$tag   = tag_escape($props['tag']);
$name  = esc_html(get_bloginfo('name'));
$title = $props['linkHome'] && !Engine::preview() ? '<a href="' . esc_url(home_url('/')) . '" rel="home">' . $name . '</a>' : $name;
if ('' === $name) return;
echo '<div ' . $attrs . '><' . $tag . ' class="uniblocks-site-title__title">' . $title . '</' . $tag . '>' . ($props['showTagline'] && '' !== ($tagline = get_bloginfo('description')) ? '<p class="uniblocks-site-title__tagline">' . esc_html($tagline) . '</p>' : '') . '</div>';
