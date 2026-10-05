<?php
/**
 * Values of a layout item: what a shipped layout may set (fields_error()), and the layout images its values name, turned into
 * media library attachments (assets()). An `image` value, and each image of a `gallery` value, is a plugin image under
 * `assets/layouts/` or an asset of the remote pack (Layouts::asset_url()), the same check as a section background image.
 * A query component shows the site's own posts: its query values are checked strictly (query_error()).
 *
 * Data only, used by Layouts.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Value methods of Layouts.
 */
trait Layout_Values {

	/**
	 * Image values that name a layout image (no id, an `assets/layouts/` URL or a pack URL, asset_url()) as its media library attachment, their `alt` kept,
	 * and every such image of a gallery value. A repeater value is done the same way for every row, a row that is not an object left to the normalizer.
	 *
	 * @param array $props  Property map.
	 * @param array $values Raw values keyed by property name.
	 * @param bool  $import Import an image not in the media library yet (a pack asset is requested then).
	 * @return array
	 */
	private static function assets(array $props, array $values, bool $import): array {
		foreach ($values as $key => $value) {
			$type = $props[$key]['type'] ?? '';
			if ('repeater' === $type && is_array($value)) $values[$key] = array_map(static fn($row) => is_array($row) ? self::assets($props[$key]['fields'] ?? array(), $row, $import) : $row, $value);
			elseif ('gallery' === $type && is_array($value)) $values[$key] = array_map(static fn($image) => self::attachment($image, $import), $value);
			elseif ('image' === $type) $values[$key] = self::attachment($value, $import);
		}
		return $values;
	}

	/**
	 * One image value as its media library attachment when it names a layout image (no id, an `assets/layouts/` URL or a pack URL), its `alt` kept.
	 *
	 * @param mixed $image  Image value.
	 * @param bool  $import Import an image not in the media library yet.
	 * @return mixed The attachment `{id, url, alt?}`, or the value as given.
	 */
	private static function attachment($image, bool $import) {
		return is_array($image) && empty($image['id']) && is_string($image['url'] ?? null) && (preg_match(self::ASSET, $image['url']) || self::asset_url($image['url'])) ? Attachments::asset($image['url'], $import) + $image : $image;
	}

	/**
	 * Explain why a number value cannot be responsive: only a top-level style number takes `{"base"?, "tablet"?, "mobile"?}`
	 * (at least one of them), not one the component passes on to a child (`forwarded`: the child takes one value), and each
	 * value is an integer within min and max that, in a layout, is one of its presets.
	 *
	 * @param array  $prop  Property definition of the number.
	 * @param string $key   Property name, for the message.
	 * @param array  $value Responsive value.
	 * @param bool   $top   Whether the property is a top-level one of its component (not a repeater row).
	 * @param bool   $page  Whether the value is of a page.
	 * @param string $name  Component name, for the message.
	 * @return string Plain text, or '' when the value is valid.
	 */
	private static function responsive_error(array $prop, string $key, array $value, bool $top, bool $page, string $name): string {
		if (!$top || !isset($prop['cssVar'])) return sprintf('"%s" cannot set "%s" responsively: only a top-level style number may', $name, $key);
		if (!empty($prop['forwarded'])) return sprintf('"%s" cannot set "%s" responsively: the value cannot be responsive because the component passes it on to a child component', $name, $key);
		if (!$value || array_diff_key($value, self::STEPS)) return sprintf('"%s" needs "%s" as {"base"?, "tablet"?, "mobile"?} with at least one of base, tablet or mobile', $name, $key);
		foreach ($value as $one) if (!is_int($one) || (isset($prop['min']) && $one < $prop['min']) || (isset($prop['max']) && $one > $prop['max']) || (!$page && !in_array($one, $prop['presets'] ?? array(), true))) return sprintf('"%s" cannot set "%s" to %s: not a value of the number', $name, $key, json_encode($one));
		return '';
	}

	/**
	 * Explain why the values of an item, or of a row of one of its repeaters, cannot be written: every key is a property
	 * of the map; a shipped layout sets no BANNED type and no style (`cssVar`) number unless the property lists `presets`
	 * and the value is one of them; a component's own color property only as a hex color with six digits, or empty;
	 * an image value, and each image of a gallery value, only as a layout image, a plugin image under `assets/layouts/` or a pack URL (asset_url()). Only a number may be responsive: a select object, or an object of
	 * only base / tablet / mobile on any type whose value is not an object by nature (OBJECTS), is refused. A query value of a
	 * query component (a key of Query::PROPERTIES or a `pick`) is checked by query_error() instead. The rows of a repeater are checked the same way,
	 * a value that is not a list and rows that are not objects being dropped by the normalizer.
	 *
	 * @param array  $fields Property map of the item, or of the repeater.
	 * @param array  $values Values keyed by property name.
	 * @param bool   $page   Whether the values are of a page.
	 * @param string $name   Component name, for the message.
	 * @return string Plain text, or '' when the values are valid.
	 */
	private static function fields_error(array $fields, array $values, bool $page, string $name, bool $top = true): string {
		$query = !$page && $top && !empty(Registry::get($name)['query']);
		foreach ($values as $key => $value) {
			$prop = $fields[$key] ?? null;
			if (!$prop) return sprintf('"%s" has no property "%s"', $name, $key);
			if ($query && (isset(Query::PROPERTIES[$key]) || 'pick' === $prop['type'])) {
				if ($error = self::query_error($prop, $value)) return sprintf('"%s" cannot set "%s" in a layout: %s', $name, $key, $error);
				continue;
			}
			if ('number' === $prop['type'] && is_array($value)) {
				if ($error = self::responsive_error($prop, $key, $value, $top, $page, $name)) return $error;
				continue;
			}
			if (is_array($value) && ('select' === $prop['type'] || ($value && !array_diff_key($value, self::STEPS) && !in_array($prop['type'], self::OBJECTS, true)))) return sprintf('"%s" cannot set "%s" responsively: only a number may have breakpoints', $name, $key);
			$color  = !$page && 'color' === $prop['type'] && empty($prop['feature']);
			$preset = !$page && 'number' === $prop['type'] && isset($prop['presets']) && is_int($value) && in_array($value, $prop['presets'], true);
			if ($color && '' !== $value && !(is_string($value) && preg_match(self::COLOR, $value))) return sprintf('"%s" cannot set "%s" in a layout: %s is not a hex color such as "#1d1d1d"', $name, $key, json_encode($value));
			if (!$page && !$color && !$preset && (in_array($prop['type'], self::BANNED, true) || isset($prop['cssVar']))) return sprintf('"%s" cannot set "%s" in a layout', $name, $key);
			if (!$page && 'image' === $prop['type'] && ($error = self::image_error($value))) return sprintf('"%s" cannot set "%s" in a layout: %s', $name, $key, $error);
			if (!$page && 'gallery' === $prop['type'] && ($error = self::gallery_error($value))) return sprintf('"%s" cannot set "%s" in a layout: %s', $name, $key, $error);
			if ('repeater' === $prop['type']) foreach (is_array($value) ? $value : array() as $row) if (is_array($row) && ($error = self::fields_error($prop['fields'] ?? array(), $row, $page, $name, false))) return $error;
		}
		return '';
	}

	/**
	 * Explain why a query value of a query component in a shipped layout is invalid, so it shows the site's own posts: a select
	 * one of its options, a number a whole number from its min to its max, a switch true or false, a post type one of
	 * QUERY_POST_TYPES, a taxonomy '' or one of QUERY_TAXONOMIES, terms none (a site's terms are its own); no other site object.
	 *
	 * @param array $prop  Property definition.
	 * @param mixed $value Value.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function query_error(array $prop, $value): string {
		$one = static fn(array $allowed, string $why = ''): string => in_array($value, $allowed, true) ? '' : sprintf('%s is not one of "%s"%s', json_encode($value), implode('", "', $allowed), $why);
		return match ($prop['type'] . ':' . ($prop['from'] ?? '')) {
			'select:'         => $one(array_map('strval', array_keys($prop['options']))),
			'number:'         => is_int($value) && $value >= ($prop['min'] ?? 0) && $value <= ($prop['max'] ?? 0) ? '' : sprintf('%s is not a whole number from %d to %d', json_encode($value), $prop['min'] ?? 0, $prop['max'] ?? 0),
			'boolean:'        => is_bool($value) ? '' : sprintf('%s is not true or false', json_encode($value)),
			'pick:post-types' => $one(self::QUERY_POST_TYPES, ': a layout shows the site\'s own posts'),
			'pick:taxonomies' => $one(array('', ...self::QUERY_TAXONOMIES)),
			'pick:terms'      => array() === $value ? '' : 'the terms of a site are its own, a layout leaves them empty ([])',
			default           => 'a layout cannot pick a site object or set this value',
		};
	}

	/**
	 * Explain why the gallery value of a shipped layout is invalid: a list of 1 to MAX_GALLERY images, each one an image value
	 * image_error() accepts.
	 *
	 * @param mixed $gallery Gallery value.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function gallery_error($gallery): string {
		if (!is_array($gallery) || !$gallery || count($gallery) > self::MAX_GALLERY || array_values($gallery) !== $gallery) return sprintf('a gallery is a list of 1 to %d images', self::MAX_GALLERY);
		foreach ($gallery as $image) if ($error = self::image_error($image)) return $error;
		return '';
	}

	/**
	 * Explain why the image value of a shipped layout is invalid: `{"url": "assets/layouts/…", "alt"?: "…"}` or the same with a
	 * pack URL, no id and no other URL.
	 *
	 * @param mixed $image Image value.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function image_error($image): string {
		if (!is_array($image) || array_diff_key($image, array('url' => 0, 'alt' => 0)) || !is_string($image['alt'] ?? '')) return 'an image is {"url": "assets/layouts/…", "alt": "…"} or {"url": "<pack URL>", "alt": "…"}';
		return self::asset_error($image['url'] ?? null);
	}

	/**
	 * Explain why a layout image is invalid: a plugin image is an image file under `assets/layouts/` that exists, a pack asset a
	 * URL asset_url() accepts.
	 *
	 * @param mixed $path Plugin path or pack URL.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function asset_error($path): string {
		if (!is_string($path) || !(preg_match(self::ASSET, $path) || self::asset_url($path))) return sprintf('%s is not an image path under assets/layouts/ or a pack URL', json_encode($path));
		return !preg_match(self::ASSET, $path) || is_file(UNIBLOCKS_PATH . $path) ? '' : sprintf('the image "%s" does not exist', $path);
	}
}
