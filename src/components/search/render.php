<?php
/**
 * Search template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// The form is a plain GET to the site's search; the dialog is the lightbox helper showing a copy of the form (as Modal does).
$id    = wp_unique_id('uniblocks-search-');
$type  = isset(Sources::options('post-types')[$props['postType']]) ? '<input type="hidden" name="post_type" value="' . esc_attr($props['postType']) . '">' : '';
$icon  = Icons::svg($props['buttonIcon'], 'uniblocks-search__icon');
$label = esc_html__('Search', 'uniblocks');
$form  = '<form class="uniblocks-search__form" role="search" method="get" action="' . esc_url(home_url('/')) . '"><label class="screen-reader-text" for="' . esc_attr($id) . '-field">' . $label . '</label><input id="' . esc_attr($id) . '-field" class="uniblocks-search__field" type="search" name="s" value="" placeholder="' . esc_attr($props['placeholder']) . '" required>' . $type . '<button class="uniblocks-search__submit" type="submit" aria-label="' . esc_attr($label) . '">' . ($icon ?: $label) . '</button></form>';
$root  = Html::attrs($attrs, array('class' => 'uniblocks-search--' . $props['mode'] . (Engine::preview() ? ' is-preview' : '')));
if ('dialog' !== $props['mode']) return print '<div ' . $root . '>' . $form . '</div>';
// The dialog's form has its own field id: the template is cloned into the page when it opens.
echo '<div ' . $root . '><a class="uniblocks-search__trigger" href="#' . esc_attr($id) . '" role="button" aria-haspopup="dialog" aria-label="' . esc_attr($label) . '" data-uniblocks-lightbox="' . esc_attr($id) . '" data-uniblocks-lightbox-template="' . esc_attr("$id-content") . '">' . ($icon ?: $label) . '</a><template id="' . esc_attr("$id-content") . '"><div class="uniblocks-search__dialog">' . str_replace(' required>', ' required autofocus>', $form) . '</div></template></div>';
