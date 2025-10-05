<?php
/**
 * Component renderer.
 *
 * The single entry point every adapter and direct PHP caller uses to turn
 * raw values into a component's HTML.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static renderer.
 */
class Renderer {

	/**
	 * Root CSS class of a component.
	 *
	 * @param string $name Component name.
	 * @return string
	 */
	public static function root_class(string $name): string {
		return 'uniblocks-' . $name;
	}

	/**
	 * Render a component.
	 *
	 * @param string $name         Component name.
	 * @param array  $raw          Raw values keyed by property name.
	 * @param string $root_attrs   Escaped attribute string for the root element; defaults to the root class.
	 * @param bool   $native_style Whether the caller delivers the style properties itself (a builder's own CSS, with a wrapper of its own that carries sticky); otherwise they become an inline style of the root.
	 * @param string $content      HTML of the children of a slot component (`"slot": true`), printed unescaped by its template: the builder's own render of its own elements, or trusted HTML from a direct PHP caller.
	 * @return string HTML, or '' for an unknown component.
	 */
	public static function render(string $name, array $raw = array(), string $root_attrs = '', bool $native_style = false, string $content = ''): string {
		$component = Registry::get($name);
		if (!$component) return '';
		$props = Schema::normalize($component['properties'], $raw);
		Assets::enqueue($name);
		$attrs = $root_attrs ?: 'class="' . esc_attr(self::root_class($name)) . '"';
		if ($extra = Features::attrs($props, null, !$native_style)) $attrs = Html::attrs($attrs, $extra);
		if (!$native_style) $attrs = Html::attrs($attrs, array('style' => Schema::style($component['properties'], $props)));
		ob_start();
		(static function ($props, $attrs, $component, $content) {
			include Registry::dir($component['name']) . 'render.php';
		})($props, $attrs, $component, $content);
		return Features::wrap((string) ob_get_clean(), $props, null, !$native_style);
	}
}
