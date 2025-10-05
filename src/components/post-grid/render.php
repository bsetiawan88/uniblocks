<?php
/**
 * Post grid template.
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

// The card, its CSS and the pagination are the engine's (Query); a preview keeps its links inert.
$query = Query::posts($props);
if (!$query->posts) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('No posts match this query.', 'uniblocks') . '</p>' : null;
$show = array('image' => $props['showImage'], 'meta' => $props['showMeta'], 'excerpt' => $props['showExcerpt'], 'excerptLength' => $props['excerptLength'], 'readMore' => $props['readMore']);
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-post-grid--' . $props['layout'] . (Engine::preview() ? ' is-preview' : ''))) . '><div class="uniblocks-post-grid__grid">' . implode('', array_map(static fn($post) => Query::card($post, $show), $query->posts)) . '</div>' . Query::pagination($query) . '</div>';
