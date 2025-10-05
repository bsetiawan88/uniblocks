<?php
/**
* Post excerpt template.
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

// WordPress prints a notice instead of the excerpt of a password-protected post; the trimmed text and the link are of the same post.
echo Post::render(static function ($post) use ($props, $attrs) {
	$text = get_the_excerpt($post);
	if ($props['length']) $text = wp_trim_words($text, $props['length']);
	if ('' === $text) return;
	echo '<div ' . Html::attrs($attrs, array()) . '><p class="uniblocks-post-excerpt__text">' . esc_html($text) . '</p>' . ('' === $props['readMore'] ? '' : '<a class="uniblocks-post-excerpt__more" href="' . esc_url(get_permalink($post)) . '">' . esc_html($props['readMore']) . '</a>') . '</div>';
});
