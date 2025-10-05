<?php
/**
* Archive description template.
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
$text = Engine::preview() ? '<p>' . esc_html__('The description of the current archive shows here.', 'uniblocks') . '</p>' : get_the_archive_description();
if ('' !== trim(wp_strip_all_tags($text))) echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-archive-description--' . $props['alignment'])) . '>' . wp_kses_post($text) . '</div>';
