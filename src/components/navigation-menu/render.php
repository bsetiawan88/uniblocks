<?php
/**
 * Navigation menu template.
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

if (!defined('ABSPATH')) exit;

// The list is WordPress's own (only items it may show); script.js adds the submenu buttons and the collapse below the breakpoint.
$menu = $props['menu'] ? wp_get_nav_menu_object($props['menu']) : false;
$list = $menu ? wp_nav_menu(array('menu' => $menu, 'echo' => false, 'container' => false, 'fallback_cb' => false, 'depth' => 3, 'menu_class' => 'uniblocks-navigation-menu__list', 'items_wrap' => '<ul class="%2$s">%3$s</ul>')) : '';
if (!$list) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Choose a menu that has items to preview this component.', 'uniblocks') . '</p>' : null;
$id = wp_unique_id('uniblocks-navigation-menu-');
?>
<nav <?php echo Html::attrs($attrs, array('class' => 'uniblocks-navigation-menu--' . $props['layout'] . (Engine::preview() ? ' is-preview' : ''), 'aria-label' => $menu->name, 'data-uniblocks-breakpoint' => (string) $props['breakpoint'], 'data-uniblocks-submenu-label' => __('Toggle submenu', 'uniblocks'))); ?>>
	<button class="uniblocks-navigation-menu__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($id); ?>"><?php echo esc_html($props['toggleLabel']); ?></button>
	<div class="uniblocks-navigation-menu__panel" id="<?php echo esc_attr($id); ?>"><?php echo $list; ?></div>
	<template class="uniblocks-navigation-menu__icon"><?php echo Icons::svg($props['submenuIcon']); ?></template>
</nav>
