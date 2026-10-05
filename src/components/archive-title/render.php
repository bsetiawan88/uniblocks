<?php
/**
* Archive title template.
*
* @var array  $props     Normalized props.
* @var string $attrs     Escaped attribute string for the root element.
* @var array  $component Component definition.
*
* @package Uniblocks
*/

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// The main query only: nothing outside an archive; a builder preview shows a sample.
if (!Engine::preview() && !is_archive()) return;
if (!$props['showPrefix']) add_filter('get_the_archive_title_prefix', '__return_empty_string');
$title = Engine::preview() ? __('Archive title', 'uniblocks') : get_the_archive_title();
remove_filter('get_the_archive_title_prefix', '__return_empty_string');
$tag = tag_escape($props['tag']);
if ('' !== $title) echo "<$tag " . Html::attrs($attrs, array()) . '>' . wp_kses_post($title) . "</$tag>";
