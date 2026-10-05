<?php
/**
* Featured image template.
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

// Nothing without a featured image and a fallback.
echo Post::render(static function ($post) use ($props, $attrs) {
	$id   = get_post_thumbnail_id($post);
	$html = Html::image($id ? array('id' => $id) : $props['fallback'], $props['size']);
	if ('' !== $html) echo '<div ' . Html::attrs($attrs, array()) . '>' . ($props['link'] ? '<a href="' . esc_url(get_permalink($post)) . '">' . $html . '</a>' : $html) . '</div>';
});
