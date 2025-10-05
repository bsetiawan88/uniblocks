<?php
/**
 * Post carousel template.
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

// Carousel helper contract: the track holds the slides, here the cards of Query::card().
$query = Query::posts($props);
if (!$query->posts) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No posts match this query.', 'uniblocks') . '</p>' : null;
$show  = array('image' => $props['showImage'], 'meta' => $props['showMeta'], 'excerpt' => $props['showExcerpt'], 'excerptLength' => $props['excerptLength'], 'readMore' => $props['readMore']);
$arrow = static fn($dir, $label, $char) => '<button class="uniblocks-post-carousel__arrow uniblocks-post-carousel__arrow--' . $dir . '" type="button" data-uniblocks-carousel="' . $dir . '" aria-label="' . esc_attr($label) . '">' . $char . '</button>';
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-carousel' . (Engine::preview() ? ' is-preview' : ''), 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Post carousel', 'uniblocks'))) . '><div class="uniblocks-carousel__track" tabindex="0">' . implode('', array_map(static fn($post) => Query::card($post, $show), $query->posts)) . '</div>';
if ($props['arrows']) echo $arrow('prev', __('Previous', 'uniblocks'), '&lsaquo;') . $arrow('next', __('Next', 'uniblocks'), '&rsaquo;');
echo '</div>';
