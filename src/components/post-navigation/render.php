<?php
/**
* Post navigation template.
*
* @var array  $props     Normalized props.
* @var string $attrs     Escaped attribute string for the root element.
* @var array  $component Component definition.
*
* @package Uniblocks
*/

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Post;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// WordPress finds the neighbours (published posts, and private ones for a user who may read them) of the current post.
echo Post::render(static function ($post) use ($props, $attrs) {
	$taxonomy = '' === $props['taxonomy'] ? 'category' : $props['taxonomy'];
	$same     = $props['sameTerm'] && isset(Sources::options('taxonomies')[$taxonomy]);
	$taxonomy = $same ? $taxonomy : 'category'; // WordPress finds no neighbour at all for a taxonomy that does not exist, even when it is not used.
	$link     = static fn($label) => '<span class="uniblocks-post-navigation__label">' . esc_html($label) . '</span>' . ($props['showTitles'] ? '<span class="uniblocks-post-navigation__title">%title</span>' : '');
	$prev     = get_previous_post_link('%link', $link($props['prevLabel']), $same, '', $taxonomy);
	$next     = get_next_post_link('%link', $link($props['nextLabel']), $same, '', $taxonomy);
	if ('' !== $prev . $next) echo '<nav ' . Html::attrs($attrs, array('aria-label' => __('Post navigation', 'uniblocks'))) . '><div class="uniblocks-post-navigation__prev">' . $prev . '</div><div class="uniblocks-post-navigation__next">' . $next . '</div></nav>';
});
