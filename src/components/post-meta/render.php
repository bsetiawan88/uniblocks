<?php
/**
* Post meta template.
*
* @var array  $props     Normalized props.
* @var string $attrs     Escaped attribute string for the root element.
* @var array  $component Component definition.
*
* @package Uniblocks
*/

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Post;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// The author comes from the post, never from the global author data; terms only from a public taxonomy.
echo Post::render(static function ($post) use ($props, $attrs) {
	$taxonomy = '' === $props['taxonomy'] ? 'category' : $props['taxonomy'];
	$time     = static fn($iso, $text) => '<time datetime="' . esc_attr($iso) . '">' . esc_html($text) . '</time>';
	$parts    = array();
	foreach ($props['items'] as $item) {
		$comments = (int) get_comments_number($post);
		$terms    = isset(Sources::options('taxonomies')[$taxonomy]) ? get_the_term_list($post->ID, $taxonomy, '', ', ') : '';
		list($icon, $html) = match ($item['type']) {
			'date'     => array('calendar', $time(get_the_date('c', $post), get_the_date('', $post))),
			'modified' => array('refresh-cw', $time(get_the_modified_date('c', $post), get_the_modified_date('', $post))),
			'author'   => array('user', esc_html(get_the_author_meta('display_name', (int) $post->post_author))),
			'terms'    => array('folder', is_string($terms) ? $terms : ''),
			'comments' => array('message-circle', comments_open($post) || $comments ? esc_html(sprintf(_n('%s comment', '%s comments', $comments, 'uniblocks'), number_format_i18n($comments))) : ''),
			default    => array('', ''),
		};
		if ('' !== trim(wp_strip_all_tags($html))) $parts[] = '<span class="uniblocks-post-meta__item">' . ($props['showIcons'] ? Icons::svg($icon, 'uniblocks-post-meta__icon') : '') . $html . '</span>';
	}
	if ($parts) echo '<div ' . Html::attrs($attrs, array()) . '>' . implode('' === $props['separator'] ? '' : '<span class="uniblocks-post-meta__separator" aria-hidden="true">' . esc_html($props['separator']) . '</span>', $parts) . '</div>';
});
