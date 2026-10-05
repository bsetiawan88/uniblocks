<?php
/**
 * Property normalizer.
 *
 * The only place component input is validated: merges defaults, casts and
 * sanitizes each property by type and drops unknown keys. It also writes the
 * CSS declarations of the style properties from the normalized values.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static schema normalizer.
 */
class Schema {

	/**
	 * Normalize raw values against a property map.
	 *
	 * @param array $properties Property map of a definition or of a repeater.
	 * @param array $raw        Raw values keyed by property name.
	 * @return array Normalized values, one per property.
	 */
	public static function normalize(array $properties, array $raw): array {
		$props = array();
		foreach ($properties as $key => $prop) $props[$key] = self::value($prop, $raw[$key] ?? null);
		return $props;
	}

	/**
	 * CSS declarations of the style properties (`cssVar`) that have a value.
	 *
	 * Each value is normalized again, so nothing but a hex colour or a number
	 * followed by the property's unit is printed, whatever the caller passes.
	 *
	 * @param array $properties Property map of a definition.
	 * @param array $props      Normalized values keyed by property name.
	 * @return string Declarations in definition order joined by `;`, or '' when no style property has a value.
	 */
	public static function style(array $properties, array $props): string {
		$css = array();
		foreach ($properties as $key => $prop) if (isset($prop['cssVar']) && !in_array($value = self::value($prop, $props[$key] ?? null), array('', null), true)) $css[] = $prop['cssVar'] . ':' . $value . ('number' === $prop['type'] ? $prop['unit'] ?? '' : '');
		return implode(';', $css);
	}

	/**
	 * Breakpoints of a responsive value that differ from the value above them: `tablet` against the base, `mobile` against the
	 * tablet value when it is set, else the base. A missing breakpoint inherits the one above, and one equal to it is not kept,
	 * because the cascade already gives that value.
	 *
	 * @param array    $value     Responsive value: `base`, `tablet`, `mobile`, each optional.
	 * @param callable $normalize Normalizes one value, the base included (null when absent).
	 * @return array ['tablet'?, 'mobile'?] of the normalized values that differ, in breakpoint order.
	 */
	public static function breakpoints(array $value, callable $normalize): array {
		$above = $normalize($value['base'] ?? null);
		$map   = array();
		foreach (array('tablet', 'mobile') as $breakpoint) {
			if (!array_key_exists($breakpoint, $value)) continue;
			if (($one = $normalize($value[$breakpoint])) !== $above) $map[$breakpoint] = $above = $one;
		}
		return $map;
	}

	/**
	 * Breakpoints of a style number's responsive value, each normalized like the base.
	 *
	 * @param array $prop  Property definition of the number.
	 * @param mixed $value Scalar (null is returned) or `{"base"?, "tablet"?, "mobile"?}`.
	 * @return array|null ['tablet'?, 'mobile'?] (see breakpoints()), or null for a scalar.
	 */
	public static function responsive(array $prop, $value): ?array {
		return is_array($value) ? self::breakpoints($value, static fn($one) => self::value($prop, $one)) : null;
	}

	/**
	 * Normalize one value by its property type.
	 *
	 * @param array $prop Property definition.
	 * @param mixed $raw  Raw value, null when absent.
	 * @return mixed
	 */
	private static function value(array $prop, $raw) {
		$type    = $prop['type'];
		$default = $prop['default'] ?? null;
		$value   = $raw ?? $default;
		if ('boolean' === $type) return filter_var($value, FILTER_VALIDATE_BOOLEAN);
		if ('color' === $type) return is_scalar($value) ? (sanitize_hex_color((string) $value) ?: '') : '';
		if ('select' === $type) {
			foreach (array($value, $default) as $option) if ((is_string($option) || is_int($option)) && array_key_exists($option, $prop['options'])) return (string) $option;
			return (string) array_key_first($prop['options']);
		}
		if ('repeater' === $type) {
			$rows = array();
			foreach ((is_array($value) ? $value : (array) $default) as $row) if (is_array($row) || is_object($row)) $rows[] = self::normalize($prop['fields'], (array) $row);
			return $rows;
		}
		if ('number' === $type) {
			// The first finite number among the value, the default and 0, as an int or a float; a style number has no 0 to fall back on and stays unset.
			foreach (array($value, $default, isset($prop['cssVar']) ? null : 0) as $number) if (is_numeric($number) && is_finite($number += 0)) break;
			if (null === $number) return null;
			if (isset($prop['min'])) $number = max($prop['min'], $number);
			return isset($prop['max']) ? min($prop['max'], $number) : $number;
		}
		// A product is a whole positive id of the store, or 0 for the current product.
		if ('product' === $type) return is_bool($value) ? 0 : (int) filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
		if ('pick' === $type) {
			// Shape only (the template checks that the object exists): an id as an int, a key or `plugin:id` as a string; anything else is empty. A multiple pick is a list of at most 100 distinct values.
			$ids = in_array($prop['from'], Sources::IDS, true);
			$one = static fn($item) => (is_string($item) || is_int($item)) && preg_match(Sources::FROM[$prop['from']], (string) $item) ? ($ids ? (int) $item : (string) $item) : null;
			return empty($prop['multiple']) ? $one($value) ?? ($ids ? 0 : '') : array_slice(array_values(array_unique(array_filter(array_map($one, is_array($value) ? $value : (array) $value), static fn($item) => null !== $item))), 0, 100);
		}
		if (in_array($type, array('link', 'image', 'media'), true)) {
			// An array or object carries the keys; any other value stands for the URL.
			$value = is_array($value) || is_object($value) ? (array) $value : array('url' => $value);
			$given = is_string($value['url'] ?? null) ? $value['url'] : '';
			// A default image address starting with `assets/` is a file of the plugin.
			if ('image' === $type && str_starts_with($given, 'assets/')) $given = UNIBLOCKS_URL . $given;
			$url   = esc_url_raw($given);
			// A media file is a whole positive id and a URL written with http:// or https://; anything else is 0 and ''.
			if ('media' === $type) return array('id' => is_bool($value['id'] ?? null) ? 0 : (int) filter_var($value['id'] ?? 0, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))), 'url' => preg_match('#^\s*https?://#i', $given) ? $url : '');
			if ('image' === $type) return array('id' => is_numeric($value['id'] ?? null) ? absint($value['id']) : 0, 'url' => $url, 'alt' => is_scalar($value['alt'] ?? null) ? sanitize_text_field((string) $value['alt']) : '');
			return array('url' => $url, 'newTab' => filter_var($value['newTab'] ?? false, FILTER_VALIDATE_BOOLEAN), 'nofollow' => filter_var($value['nofollow'] ?? false, FILTER_VALIDATE_BOOLEAN));
		}
		if ('gallery' === $type) {
			// A list of images whose items go through the image branch; an item with neither id nor URL is dropped.
			$items = array();
			foreach (is_array($value) ? $value : (array) $default as $item) if (($image = self::value(array('type' => 'image'), $item))['id'] || $image['url']) $items[] = $image;
			return $items;
		}
		if ('date-time' === $type) {
			// An emptied value stays empty; any other value that is not a date and time becomes the default.
			foreach (array($value, $default) as $moment) if (is_string($moment) && ('' === $moment || self::date_time($moment))) return self::date_time($moment);
			return '';
		}
		if ('icon' === $type) {
			// An emptied value stays empty; any other value that is not an icon of the library becomes the default.
			foreach (array($value, $default) as $icon) if ('' === $icon || (is_string($icon) && Icons::has($icon))) return $icon;
			return '';
		}
		if (!is_scalar($value)) $value = is_scalar($default) ? $default : '';
		// A code property with `sanitize`: `plain` is text printed through esc_html() (no tag runs), `svg` goes through the SVG allowlist.
		if ('code' === $type && 'plain' === ($prop['sanitize'] ?? '')) return str_replace(array("\r\n", "\r", "\0"), array("\n", "\n", ''), (string) $value);
		if ('code' === $type && 'svg' === ($prop['sanitize'] ?? '')) return self::svg((string) $value);
		// Rich text and code are post markup with balanced tags, so a stray closing tag cannot close an element of the component.
		// Script and style elements go with their content: wp_kses_post keeps the text of a stripped tag, which would print code.
		return 'text' === $type ? sanitize_text_field((string) $value) : force_balance_tags(wp_kses_post(preg_replace('#<(script|style)\b.*?(<\/\s*\1\s*>|$)#is', '', (string) $value)));
	}

	/**
	 * Canonical form of a local date and time.
	 *
	 * Accepts `Y-m-d H:i`, `Y-m-d\TH:i` and `Y-m-d H:i:s` (seconds are dropped) and only a real calendar date.
	 *
	 * @param string $value Date and time written without a zone.
	 * @return string `Y-m-d H:i`, or '' when the value is not a date and time.
	 */
	public static function date_time(string $value): string {
		$date = preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})(?::\d{2})?$/D', trim($value), $part) ? \DateTime::createFromFormat('!Y-m-d H:i', "$part[1] $part[2]") : false;
		return $date && $date->format('Y-m-d H:i') === "$part[1] $part[2]" ? $date->format('Y-m-d H:i') : '';
	}

	/** SVG elements and attributes kept by the `svg` sanitize mode; anything else is dropped one by one (lowercase names). */
	const SVG_ELEMENTS   = array('svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect', 'text', 'tspan', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'symbol', 'use', 'title', 'desc');
	const SVG_ATTRIBUTES = array('id', 'class', 'role', 'aria-label', 'aria-hidden', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'd', 'points', 'transform', 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'clip-path', 'mask', 'opacity', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-miterlimit', 'vector-effect', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'clippathunits', 'maskunits', 'href', 'dx', 'dy', 'font-size', 'font-family', 'font-weight', 'text-anchor', 'dominant-baseline');

	/**
	 * Rebuild an SVG from an allowlist of elements and attributes.
	 *
	 * The source is parsed as XML (no DTD, no network) and printed again node by node, so script, foreignObject, style,
	 * event attributes, script URLs and anything not listed never reach the output.
	 *
	 * @param string $source SVG source.
	 * @return string Safe markup, or '' when the source is not an SVG document or nothing is left.
	 */
	private static function svg(string $source): string {
		$dom = new \DOMDocument();
		if ('' === trim($source) || preg_match('/<!(DOCTYPE|ENTITY)/i', $source) || !$dom->loadXML(trim($source), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || 'svg' !== strtolower($dom->documentElement->localName)) return '';
		$walk = static function (\DOMElement $node) use (&$walk): string {
			$name = $node->localName;
			$out  = '';
			foreach ($node->attributes as $attr) {
				$value = trim($attr->value);
				$bad   = preg_match('/javascript|vbscript|data:|expression|[<>]|url\(\s*[\'"]?\s*[^#\s\'"]/i', $value) || ('href' === strtolower($attr->localName) && '#' !== ($value[0] ?? ''));
				if (!$bad && in_array(strtolower($attr->localName), self::SVG_ATTRIBUTES, true)) $out .= ' ' . $attr->localName . '="' . esc_attr($value) . '"';
			}
			$out = "<$name$out>";
			foreach ($node->childNodes as $child) {
				if ($child instanceof \DOMText && !$child instanceof \DOMCdataSection && in_array(strtolower($name), array('text', 'tspan', 'title', 'desc'), true)) $out .= esc_html($child->data);
				elseif ($child instanceof \DOMElement && in_array(strtolower($child->localName), self::SVG_ELEMENTS, true)) $out .= $walk($child);
			}
			return "$out</$name>";
		};
		return $walk($dom->documentElement);
	}
}
