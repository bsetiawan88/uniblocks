<?php
/**
* Dynamic field template.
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

// Only a meta key WordPress does not protect (is_protected_meta(), so also filtered keys) of the current post, never of a password-protected one, and only a text or number value; ACF fields are read through ACF.
echo Post::render(static function ($post) use ($props, $attrs) {
	$key = trim($props['key']);
	if ('' === $key || is_protected_meta($key, 'post') || post_password_required($post)) return;
	$value = function_exists('get_field') ? get_field($key, $post->ID) : get_post_meta($post->ID, $key, true);
	if ((!is_string($value) && !is_int($value) && !is_float($value)) || '' === (string) $value) return;
	echo '<div ' . Html::attrs($attrs, array()) . '>' . ('' === $props['label'] ? '' : '<span class="uniblocks-dynamic-field__label">' . esc_html($props['label']) . '</span> ') . '<span class="uniblocks-dynamic-field__value">' . esc_html((string) $value) . '</span></div>';
});
