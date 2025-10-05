<?php
/**
* Post content template.
*
* @var array  $props     Normalized props.
* @var string $attrs     Escaped attribute string for the root element.
* @var array  $component Component definition.
*
* @package Uniblocks
*/

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Post;

if (!defined('ABSPATH')) exit;

// The post whose content is being filtered, or built in a builder preview, would print itself: nothing is printed for it (a placeholder in a preview). WordPress shows the password form of a protected post.
$outer = $GLOBALS['post']->ID ?? 0;
echo Post::render(static function ($post) use ($props, $attrs, $outer) {
	if ($post->ID === $outer && Engine::preview()) echo '<p class="uniblocks-placeholder">' . esc_html__('The content of this page shows here.', 'uniblocks') . '</p>';
	if ($post->ID === $outer && (doing_filter('the_content') || Engine::preview())) return;
	ob_start();
	the_content();
	$html = trim(ob_get_clean());
	if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-post-content--' . $props['alignment'])) . '>' . $html . '</div>';
});
