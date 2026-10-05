<?php
/**
 * Widget area template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// Only a registered area with widgets prints; the widgets and their wrappers are the theme's.
$active = isset(Sources::options('sidebars')[$props['sidebar']]) && is_active_sidebar($props['sidebar']);
if (!$active) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Choose a widget area that has widgets to preview this component.', 'uniblocks') . '</p>' : null;
ob_start();
dynamic_sidebar($props['sidebar']);
echo '<div ' . $attrs . '>' . ob_get_clean() . '</div>';
