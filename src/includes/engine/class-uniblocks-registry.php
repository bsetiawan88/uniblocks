<?php
/**
 * Component registry.
 *
 * Discovers `components/<name>/component.json`, validates each definition and
 * serves them for the request. Labels are translated on load, so the first
 * call must happen on `init` or later.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static component registry.
 */
class Registry {

	/**
	 * Supported property types.
	 *
	 * @var string[]
	 */
	const TYPES = array('text', 'richtext', 'code', 'boolean', 'select', 'color', 'repeater', 'number', 'link', 'image', 'icon', 'media', 'gallery', 'date-time', 'product', 'pick');

	/**
	 * Plugins a definition may require (`plugin`): plugin key => class that proves it is loaded.
	 *
	 * @var string[]
	 */
	const PLUGINS = array('woocommerce' => 'WooCommerce');

	/**
	 * Property names a builder keeps for its own element settings.
	 *
	 * @var string[]
	 */
	const RESERVED = array('className', 'style', 'anchor', 'align', 'lock', 'metadata');

	/**
	 * Well-formed component name.
	 *
	 * @var string
	 */
	const NAME = '/^[a-z][a-z0-9-]*$/D';

	/**
	 * Name of the CSS custom property a style property (`cssVar`) feeds.
	 *
	 * @var string
	 */
	const CSS_VAR = '/^--uniblocks-[a-z0-9-]+$/D';

	/**
	 * Unit of a number: it is printed after the value in inline styles and in the CSS of the builders.
	 *
	 * @var string
	 */
	const UNIT = '/^[a-z%]*$/D';

	/**
	 * Kinds of file a `media` property is limited to (`mime`): the first part of the MIME type.
	 *
	 * @var string[]
	 */
	const MIMES = array('video', 'audio');

	/**
	 * Request cache of valid definitions keyed by component name.
	 *
	 * @var array|null
	 */
	private static $definitions = null;

	/**
	 * Well-formed component names, once each.
	 *
	 * @param array $names Raw names.
	 * @return string[]
	 */
	public static function names(array $names): array {
		return array_values(array_unique(array_filter($names, static fn($name) => is_string($name) && preg_match(self::NAME, $name))));
	}

	/**
	 * Path of the components folder, or of one component's folder.
	 *
	 * @param string $name Component name.
	 * @return string Path with a trailing slash.
	 */
	public static function dir(string $name = ''): string {
		return UNIBLOCKS_PATH . 'components/' . ($name ? $name . '/' : '');
	}

	/**
	 * Retrieve every valid definition whose required plugin (`plugin`) is loaded.
	 *
	 * @return array Definitions keyed by component name.
	 */
	public static function all(): array {
		if (null !== self::$definitions) return self::$definitions;
		self::$definitions = array();
		foreach (glob(self::dir() . '*/component.json') ?: array() as $file) if (($definition = self::load($file)) && (!isset($definition['plugin']) || class_exists(self::PLUGINS[$definition['plugin']], false))) self::$definitions[$definition['name']] = $definition;
		return self::$definitions;
	}

	/**
	 * Load one definition file; an invalid definition is reported and skipped.
	 *
	 * @param string $file Path of a `component.json` inside its component folder.
	 * @return array|null Translated definition, or null when it is invalid.
	 */
	public static function load(string $file): ?array {
		$name       = basename(dirname($file));
		$definition = json_decode((string) file_get_contents($file), true);
		$error      = self::error($definition, $name, dirname($file) . '/');
		if ($error) _doing_it_wrong(__CLASS__ . '::all', sprintf('Component "%s": %s.', $name, $error), '0.2.0');
		// A query component gets the shared query properties (its own of the same name replace them); then the features add theirs.
		if (!$error && !empty($definition['query'])) $definition['properties'] = array_replace(Query::PROPERTIES, $definition['properties']);
		return $error ? null : self::translate(Features::merge($definition));
	}

	/**
	 * Retrieve one definition.
	 *
	 * @param string $name Component name.
	 * @return array|null
	 */
	public static function get(string $name): ?array {
		return self::all()[$name] ?? null;
	}

	/**
	 * Retrieve the definitions enabled for a builder.
	 *
	 * @param string $slug Builder slug.
	 * @return array Definitions keyed by component name.
	 */
	public static function for_builder(string $slug): array {
		return array_filter(self::all(), static fn($definition) => in_array($slug, (array) ($definition['builders'] ?? null), true));
	}

	/**
	 * Explain why a definition is invalid.
	 *
	 * @param mixed  $definition Decoded component.json.
	 * @param string $name       Component folder name.
	 * @param string $dir        Component folder path with a trailing slash.
	 * @return string Reason, or '' when the definition is valid.
	 */
	private static function error($definition, string $name, string $dir): string {
		if (!is_array($definition)) return 'component.json is not a JSON object';
		if (($definition['name'] ?? null) !== $name || !preg_match(self::NAME, $name)) return 'name must equal the folder name and match ' . self::NAME;
		if (!is_file($dir . 'render.php')) return 'render.php is missing';
		foreach (array('title', 'description') as $key) if (isset($definition[$key]) && !is_string($definition[$key])) return $key . ' is not a string';
		foreach ((array) ($definition['requires'] ?? array()) as $other) if (!is_string($other) || $other === $name || !preg_match(self::NAME, $other)) return 'requires is not a list of names of other components';
		if (!is_array($helpers = $definition['helpers'] ?? array()) || array_filter($helpers, static fn($helper) => !is_string($helper) || !isset(Assets::HELPERS[$helper]))) return 'helpers is not a list of helper names (' . implode(', ', array_keys(Assets::HELPERS)) . ')';
		if (isset($definition['plugin']) && !(is_string($definition['plugin']) && isset(self::PLUGINS[$definition['plugin']]))) return 'plugin is not one of: ' . implode(', ', array_keys(self::PLUGINS));
		if (isset($definition['query']) && !is_bool($definition['query'])) return 'query is not true or false';
		if (isset($definition['icon']) && !(is_string($definition['icon']) && Icons::has($definition['icon']))) return 'icon is not an icon of the library';
		if (isset($definition['slot']) && !(is_bool($definition['slot']) && !($definition['slot'] && !empty($definition['query'])))) return 'slot is not true or false, or is set together with query';
		if (!is_array($definition['properties'] ?? null)) return 'properties is missing';
		return self::properties_error($definition['properties'], false, $definition['plugin'] ?? '') ?: Features::error($definition);
	}

	/**
	 * Explain why a property map is invalid, recursing into repeater fields.
	 *
	 * A `cssVar` makes a top-level colour or number a style property; each
	 * custom property is fed by one property of the component.
	 *
	 * @param array $properties Property map.
	 * @param bool  $nested     Whether the map is the fields of a repeater.
	 * @param string $plugin    Plugin the definition requires, or ''.
	 * @return string Reason, or '' when every property is valid.
	 */
	private static function properties_error(array $properties, bool $nested = false, string $plugin = ''): string {
		$vars = array();
		foreach ($properties as $key => $prop) {
			if (in_array($key, self::RESERVED, true) || !preg_match('/^[a-z][A-Za-z0-9]*$/', (string) $key)) return sprintf('property "%s" has a name that is reserved (%s) or does not match /^[a-z][A-Za-z0-9]*$/', $key, implode(', ', self::RESERVED));
			$type = $prop['type'] ?? '';
			if (!in_array($type, self::TYPES, true)) return sprintf('property "%s" has an unknown type', $key);
			if ($nested && 'repeater' === $type) return sprintf('property "%s" is a repeater inside a repeater', $key);
			$need = array('select' => 'options', 'repeater' => 'fields')[$type] ?? '';
			if ($need && (empty($prop[$need]) || !is_array($prop[$need]))) return sprintf('property "%s" has no %s', $key, $need);
			foreach (array_merge(array($prop['label'] ?? ''), 'select' === $type ? $prop['options'] : array()) as $label) if (!is_string($label)) return sprintf('property "%s" has a label or option label that is not a string', $key);
			if (!is_string($prop['unit'] ?? '')) return sprintf('property "%s" has a unit that is not a string', $key);
			if ('number' === $type && !preg_match(self::UNIT, $prop['unit'] ?? '')) return sprintf('property "%s" has a unit that does not match %s', $key, self::UNIT);
			if ('number' === $type) foreach (array('min', 'max', 'step', 'default') as $option) if (isset($prop[$option]) && !is_int($prop[$option]) && !is_float($prop[$option])) return sprintf('property "%s" has a %s that is not a number', $key, $option);
			if ('number' === $type && isset($prop['min'], $prop['max']) && $prop['min'] > $prop['max']) return sprintf('property "%s" has a min that is greater than its max', $key);
			if (isset($prop['presets']) && !('number' === $type && is_array($prop['presets']) && $prop['presets'] && array_values($prop['presets']) === $prop['presets'] && count($prop['presets']) === count(array_unique($prop['presets'], SORT_REGULAR)) && !array_filter($prop['presets'], static fn($v) => !is_int($v) || (isset($prop['min']) && $v < $prop['min']) || (isset($prop['max']) && $v > $prop['max'])))) return sprintf('property "%s" has presets that are not a non-empty list of unique integers within min and max on a number', $key);
			if ('product' === $type && 'woocommerce' !== $plugin) return sprintf('property "%s" is a product but the definition does not require "woocommerce"', $key);
			if ('product' === $type && 0 !== ($prop['default'] ?? 0)) return sprintf('property "%s" has a default that is not 0 (a product id belongs to one site)', $key);
			if ('pick' === $type && !(is_string($prop['from'] ?? null) && isset(Sources::FROM[$prop['from']]) && is_bool($prop['multiple'] ?? false))) return sprintf('property "%s" has a from that is not one of: %s, or a multiple that is not true or false', $key, implode(', ', array_keys(Sources::FROM)));
			if ('pick' === $type && !in_array($prop['default'] ?? '', array(0, '', array()), true)) return sprintf('property "%s" has a default that is not empty (an id or a key belongs to one site)', $key);
			if ('media' === $type && !in_array($prop['mime'] ?? null, self::MIMES, true)) return sprintf('property "%s" has a mime that is not one of: %s', $key, implode(', ', self::MIMES));
			if (in_array($type, array('link', 'image', 'media'), true) && !is_array($prop['default'] ?? array())) return sprintf('property "%s" has a default that is not an object', $key);
			if (isset($prop['sanitize']) && !('code' === $type && in_array($prop['sanitize'], array('plain', 'svg'), true))) return sprintf('property "%s" has a sanitize that is not plain or svg, or is not on a code property', $key);
			if ('gallery' === $type && !is_array($prop['default'] ?? array())) return sprintf('property "%s" has a default that is not a list', $key);
			if ('date-time' === $type && '' !== ($moment = $prop['default'] ?? '') && !(is_string($moment) && Schema::date_time($moment) === $moment)) return sprintf('property "%s" has a default that is not empty or a date and time written Y-m-d H:i', $key);
			if ('icon' === $type && '' !== ($icon = $prop['default'] ?? '') && !(is_string($icon) && Icons::has($icon))) return sprintf('property "%s" has a default that is not an icon of the library', $key);
			if ('repeater' === $type && ($error = self::properties_error($prop['fields'], true, $plugin))) return $error;
			if (!array_key_exists('cssVar', $prop)) continue;
			$var = $prop['cssVar'];
			if (!is_string($var) || !preg_match(self::CSS_VAR, $var)) return sprintf('property "%s" has a cssVar that does not match %s', $key, self::CSS_VAR);
			if ($nested) return sprintf('property "%s" has a cssVar inside a repeater', $key);
			if (!in_array($type, array('color', 'number'), true)) return sprintf('property "%s" has a cssVar but is not a color or a number', $key);
			if (isset($vars[$var])) return sprintf('property "%s" has a cssVar that another property uses', $key);
			$vars[$var] = true;
		}
		return '';
	}

	/**
	 * Translate the title and description of a valid definition, and its labels.
	 *
	 * @param array $definition Valid definition.
	 * @return array
	 */
	private static function translate(array $definition): array {
		foreach (array('title', 'description') as $key) if (isset($definition[$key])) $definition[$key] = __($definition[$key], 'uniblocks');
		$definition['properties'] = self::translate_labels($definition['properties']);
		return $definition;
	}

	/**
	 * Translate every label of a valid property map, recursing into repeater fields.
	 *
	 * @param array $properties Property map.
	 * @return array
	 */
	private static function translate_labels(array $properties): array {
		foreach ($properties as $key => $prop) {
			foreach (array('label', 'help') as $text) if (isset($prop[$text])) $properties[$key][$text] = __($prop[$text], 'uniblocks');
			if ('select' === $prop['type']) $properties[$key]['options'] = array_map(static fn($label) => __($label, 'uniblocks'), $prop['options']);
			if ('repeater' === $prop['type']) $properties[$key]['fields'] = self::translate_labels($prop['fields']);
		}
		return $properties;
	}
}
