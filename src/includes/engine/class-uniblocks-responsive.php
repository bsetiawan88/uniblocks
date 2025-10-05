<?php
/**
 * Responsive rules: the media queries of a component's or a section's responsive map.
 *
 * Elementor and Beaver Builder hold breakpoints natively; Gutenberg holds none, so the engine derives a class from the
 * map and prints the rules itself, at Layouts::BREAKPOINTS. Pure data: core WordPress only.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static responsive rule generator.
 */
class Responsive {

	/**
	 * Flex alignment of a section's `verticalAlign` other than the default `top`.
	 *
	 * @var string[]
	 */
	const ALIGN = array('center' => 'center', 'bottom' => 'flex-end');

	/**
	 * Rule sets already printed in this request, keyed by the md5 of their CSS.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Hash of a responsive map: 8 hex chars, stable for the same map whatever the key order.
	 *
	 * @param array $map Responsive map.
	 * @return string
	 */
	public static function hash(array $map): string {
		return substr(md5((string) wp_json_encode(self::sorted($map))), 0, 8);
	}

	/**
	 * Class of a map: `uniblocks-<name>--r<hash>` (`section` for a section), or '' without a map.
	 *
	 * @param string $name Component name, or `section`.
	 * @param array  $map  Responsive map.
	 * @return string
	 */
	public static function class_name(string $name, array $map): string {
		return $map ? Renderer::root_class($name) . '--r' . self::hash($map) : '';
	}

	/**
	 * Rules of a component's map: each top-level style number's variable per breakpoint, scoped by class_name().
	 *
	 * @param string $name Component name.
	 * @param array  $map  ['prop' => ['tablet'?, 'mobile'?]], from Layouts::item().
	 * @return string
	 */
	public static function component_css(string $name, array $map): string {
		$properties = Registry::get($name)['properties'] ?? array();
		$selector   = '.' . self::class_name($name, $map);
		$rules      = array();
		foreach ($map as $key => $steps) foreach (array_keys(Layouts::BREAKPOINTS) as $breakpoint) {
			$prop = $properties[$key] ?? array();
			if ('number' === ($prop['type'] ?? '') && isset($prop['cssVar'], $steps[$breakpoint]) && is_numeric($steps[$breakpoint])) $rules[$breakpoint][$selector][] = Schema::style(array($key => $prop), array($key => $steps[$breakpoint]));
		}
		return self::media($rules);
	}

	/**
	 * Rules of a section's map, scoped by class_name('section'): `padding` as the top and bottom padding, `side` as the
	 * left and right one, `gap.row` as core's flow block gap (`> * + *` margin) of a single-column group, and `gap` as the
	 * row and column gap of a multi-column group's `core/columns` child. Each rule fits only its kind, so both are printed.
	 * `stack` sets that child's flex direction: `column` where the columns stack, `row` where they go back side by side (its
	 * `base`, from section_map(), without a media query). Below 782 px core stacks the columns itself, whatever the direction.
	 * `min` is the min height; `align` (`base` only) lays the group out as a column of full-width children centred or pushed to
	 * the bottom of that height, and aligns the `core/columns` child's columns beside each other the same way.
	 *
	 * @param array $map ['padding'? => [bp => ['top'?, 'bottom'?]], 'gap'? => [bp => ['row'?, 'column'?]], 'side'? => [bp => px], 'stack'? => ['base'? | bp => 'row|stack'], 'min'? => [bp => px], 'align'? => ['base' => 'center|bottom']].
	 * @return string
	 */
	public static function section_css(array $map): string {
		$selector = '.' . self::class_name('section', $map);
		$rules    = array();
		foreach (array('base', ...array_keys(Layouts::BREAKPOINTS)) as $breakpoint) {
			$sides = (array) ($map['padding'][$breakpoint] ?? array()) + (isset($map['side'][$breakpoint]) ? array('right' => $map['side'][$breakpoint], 'left' => $map['side'][$breakpoint]) : array());
			$gap   = (array) ($map['gap'][$breakpoint] ?? array());
			foreach (array('top', 'right', 'bottom', 'left') as $side) if (isset($sides[$side])) $rules[$breakpoint][$selector][] = "padding-$side:" . (int) $sides[$side] . 'px';
			if (isset($gap['row'])) $rules[$breakpoint]["$selector>*+*"][] = 'margin-block-start:' . (int) $gap['row'] . 'px';
			foreach (array('row', 'column') as $axis) if (isset($gap[$axis])) $rules[$breakpoint]["$selector>.wp-block-columns"][] = "$axis-gap:" . (int) $gap[$axis] . 'px';
			if (isset($map['stack'][$breakpoint])) $rules[$breakpoint]["$selector>.wp-block-columns"][] = 'flex-direction:' . ('stack' === $map['stack'][$breakpoint] ? 'column' : 'row');
			if (isset($map['min'][$breakpoint])) $rules[$breakpoint][$selector][] = 'min-height:' . (int) $map['min'][$breakpoint] . 'px';
			if (!$align = self::ALIGN[$map['align'][$breakpoint] ?? ''] ?? '') continue;
			$rules[$breakpoint][$selector] = array_merge($rules[$breakpoint][$selector] ?? array(), array('display:flex', 'flex-direction:column', "justify-content:$align"));
			$rules[$breakpoint]["$selector>*"][] = 'width:100%';
			$rules[$breakpoint]["$selector>.wp-block-columns"][] = "align-items:$align";
		}
		return self::media($rules);
	}

	/**
	 * A section's map as Gutenberg stores it: its responsive map, and a stacked base as `stack.base` (core has no attribute
	 * for columns stacked at every width, so section_css() prints it as a rule without a media query). A row base adds nothing.
	 *
	 * @param array $section Section from Layouts::sections().
	 * @return array
	 */
	public static function section_map(array $section): array {
		$map = $section['responsive'] ?? array();
		if ('stack' === ($section['stack'] ?? 'row')) $map['stack'] = array('base' => 'stack') + ($map['stack'] ?? array());
		if (isset(self::ALIGN[$section['verticalAlign'] ?? ''])) $map['align'] = array('base' => $section['verticalAlign']);
		return $map;
	}

	/**
	 * Rules as a `<style>` element, printed once per request. Empty for no CSS or CSS already printed.
	 *
	 * @param string $css Rules.
	 * @return string
	 */
	public static function style_tag(string $css): string {
		if ('' === $css || isset(self::$printed[$key = md5($css)])) return '';
		self::$printed[$key] = true;
		return '<style>' . $css . '</style>';
	}

	/**
	 * A section as it stands at one breakpoint: its `padding`, `gap`, `width.side`, `stack` and `minHeight` with the map's values down to that
	 * breakpoint laid over the base (a missing breakpoint inherits the one above), for the builders that write their own.
	 *
	 * @param array  $section    Section from Layouts::sections(), with its `responsive` map.
	 * @param string $breakpoint A key of Layouts::BREAKPOINTS.
	 * @return array
	 */
	public static function section_at(array $section, string $breakpoint): array {
		$map = $section['responsive'] ?? array();
		foreach (array_keys(Layouts::BREAKPOINTS) as $step) {
			foreach (array('padding', 'gap') as $key) if (isset($map[$key][$step])) $section[$key] = $map[$key][$step] + ($section[$key] ?? array());
			if (isset($map['side'][$step])) $section['width']['side'] = $map['side'][$step];
			if (isset($map['stack'][$step])) $section['stack'] = $map['stack'][$step];
			if (isset($map['min'][$step])) $section['minHeight'] = $map['min'][$step];
			if ($step === $breakpoint) break;
		}
		return $section;
	}

	/**
	 * Properties a builder holds breakpoints of: the top-level style numbers, but not one a component passes on to a child
	 * (`forwarded`), which takes one value (Layouts refuses a responsive value on it).
	 *
	 * @param array $props Property map.
	 * @return string[]
	 */
	public static function keys(array $props): array {
		return array_keys(array_filter($props, static fn($prop) => 'number' === ($prop['type'] ?? '') && isset($prop['cssVar']) && empty($prop['forwarded'])));
	}

	/**
	 * Values of a stored builder element with its numeric breakpoint settings read back as `{"base"?, "tablet"?, "mobile"?}`,
	 * the form a page writes, so a read page written back keeps them.
	 *
	 * @param array    $values   Normalized values keyed by property.
	 * @param array    $settings Stored settings of the element.
	 * @param array    $props    Property map.
	 * @param callable $field    (property, breakpoint) => name of the setting of that breakpoint.
	 * @return array
	 */
	public static function read(array $values, array $settings, array $props, callable $field): array {
		foreach (self::keys($props) as $key) {
			$steps = array();
			foreach (array_keys(Layouts::BREAKPOINTS) as $breakpoint) if (is_numeric($one = $settings[$field($key, $breakpoint)] ?? null)) $steps[$breakpoint] = 0 + $one;
			if ($steps) $values[$key] = (isset($values[$key]) ? array('base' => $values[$key]) : array()) + $steps;
		}
		return $values;
	}

	/**
	 * Settings of a builder element with the breakpoint settings of its responsive properties replaced by an item's map: a
	 * breakpoint the map sets is written (a stored setting of the same number kept exactly), any other one removed, so no
	 * stale breakpoint outlives the write; a scalar write (no map) removes them all. An empty stored setting is left alone.
	 *
	 * @param array    $settings Settings of the element, [] for a new one.
	 * @param array    $props    Property map of the element ([] for a new one: only the map is written).
	 * @param array    $map      Item's responsive map, from Layouts::item().
	 * @param callable $field    (property, breakpoint) => name of the setting of that breakpoint.
	 * @return array
	 */
	public static function replace(array $settings, array $props, array $map, callable $field): array {
		foreach (array_unique(array_merge(self::keys($props), array_keys($map))) as $key) foreach (array_keys(Layouts::BREAKPOINTS) as $breakpoint) {
			$name = $field($key, $breakpoint);
			$new  = $map[$key][$breakpoint] ?? null;
			if (null === $new && '' !== ($settings[$name] ?? '')) unset($settings[$name]);
			elseif (null !== $new && !(is_numeric($settings[$name] ?? null) && $new == $settings[$name])) $settings[$name] = $new;
		}
		return $settings;
	}

	/**
	 * Media queries of rules, tablet then mobile so mobile wins, after the `base` rules (no media query) they override.
	 *
	 * Every declaration is `!important`: the base value is inline (Renderer prints the variables as the root's style,
	 * core prints a group's padding and gap inline), and an inline declaration beats any class rule that is not. The cost:
	 * a site's own CSS can override a responsive value only with `!important` as well.
	 *
	 * @param array $rules ['base'? | breakpoint => [selector => declarations]].
	 * @return string
	 */
	private static function media(array $rules): string {
		$css = '';
		foreach (array('base' => 0) + Layouts::BREAKPOINTS as $breakpoint => $px) {
			$block = '';
			foreach ($rules[$breakpoint] ?? array() as $selector => $declarations) $block .= $selector . '{' . implode(';', array_map(static fn($declaration) => $declaration . '!important', $declarations)) . '}';
			if ('' !== $block) $css .= $px ? "@media (max-width:{$px}px){" . $block . '}' : $block;
		}
		return $css;
	}

	/**
	 * A map with its keys sorted at every level.
	 *
	 * @param array $map Map.
	 * @return array
	 */
	private static function sorted(array $map): array {
		ksort($map);
		return array_map(static fn($value) => is_array($value) ? self::sorted($value) : $value, $map);
	}
}
