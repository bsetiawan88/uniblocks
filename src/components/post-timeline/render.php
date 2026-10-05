<?php
/**
 * Post timeline template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Query;

if (!defined('ABSPATH')) exit;

// Markup contract of the Timeline component (its style runs it): a dot marker, the date, the title as a link, the excerpt.
$query = Query::posts($props);
if (!$query->posts) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No posts match this query.', 'uniblocks') . '</p>' : null;
$rows = array_map(static function ($post) use ($props) {
	$image = $props['showImage'] && ($id = get_post_thumbnail_id($post)) ? Html::image(array('id' => $id, 'alt' => ''), 'medium', 'uniblocks-post-card__image') : '';
	$text  = $props['showExcerpt'] ? '<div class="uniblocks-timeline__text">' . esc_html(wp_trim_words(get_the_excerpt($post), $props['excerptLength'])) . '</div>' : '';
	return '<li class="uniblocks-timeline__item"><span class="uniblocks-timeline__marker" aria-hidden="true"></span><div class="uniblocks-timeline__content"><div class="uniblocks-timeline__date">' . esc_html(get_the_date('', $post)) . '</div><h3 class="uniblocks-timeline__title"><a href="' . esc_url(get_permalink($post)) . '">' . esc_html(get_the_title($post)) . '</a></h3>' . $image . $text . '</div></li>';
}, $query->posts);
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-timeline uniblocks-timeline--' . $props['layout'] . (Engine::preview() ? ' is-preview' : ''))) . '><ol class="uniblocks-timeline__list" role="list">' . implode('', $rows) . '</ol>' . Query::pagination($query) . '</div>';
