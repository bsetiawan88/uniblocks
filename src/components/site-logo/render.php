<?php
/**
 * Site logo template.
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

// The logo is the theme's custom logo image; the link is our own so that it can be switched off (and is inert in a builder preview).
$image = ($id = (int) get_theme_mod('custom_logo')) ? wp_get_attachment_image($id, 'full', false, array('class' => 'uniblocks-site-logo__image', 'alt' => get_bloginfo('name'), 'fetchpriority' => false)) : '';
if ('' === $image) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Set a site logo in the Customizer to show it here.', 'uniblocks') . '</p>' : null;
echo '<div ' . $attrs . '>' . ($props['linkHome'] && !Engine::preview() ? '<a href="' . esc_url(home_url('/')) . '" rel="home">' . $image . '</a>' : $image) . '</div>';
