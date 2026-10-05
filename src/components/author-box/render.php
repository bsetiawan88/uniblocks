<?php
/**
* Author box template.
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

// The author comes from the post. WordPress's "Show avatars" setting still applies to the avatar.
echo Post::render(static function ($post) use ($props, $attrs) {
	$author = (int) $post->post_author;
	$name   = esc_html(get_the_author_meta('display_name', $author));
	if ('' === $name) return;
	$bio    = $props['showBio'] ? get_the_author_meta('description', $author) : '';
	$avatar = $props['showAvatar'] ? get_avatar($author, $props['avatarSize'], '', '', array('class' => 'uniblocks-author-box__avatar')) : '';
	echo '<div ' . Html::attrs($attrs, array()) . '>' . $avatar . '<div class="uniblocks-author-box__body"><p class="uniblocks-author-box__name">' . ($props['showLink'] ? '<a href="' . esc_url(get_author_posts_url($author)) . '">' . $name . '</a>' : $name) . '</p>' . ('' === $bio ? '' : '<p class="uniblocks-author-box__bio">' . esc_html($bio) . '</p>') . '</div></div>';
});
