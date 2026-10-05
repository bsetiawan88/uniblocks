<?php
/**
* Post title template.
*
* @var array  $props     Normalized props.
* @var string $attrs     Escaped attribute string for the root element.
* @var array  $component Component definition.
*
* @package Uniblocks
*/

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Post;

if (!defined('ABSPATH')) exit;

// Only the current post the user may read; nothing without a post or a title.
echo Post::render(static function ($post) use ($props, $attrs) {
	$title = wp_kses_post(get_the_title($post));
	if ('' === $title) return;
	$tag = tag_escape($props['tag']);
	echo "<$tag " . Html::attrs($attrs, array()) . '>' . ($props['link'] ? '<a href="' . esc_url(get_permalink($post)) . '">' . $title . '</a>' : $title) . "</$tag>";
});
