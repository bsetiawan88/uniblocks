<?php
/**
 * Remote page catalog of the pack: `catalog.json` under the catalog base (Layouts::catalog_base()) lists pages whose
 * documents are downloaded on demand, verified by their sha256 and validated like a shipped layout.
 *
 * Data only, used by Layouts: the shipped layouts (all(), for_builder()) never hold a catalog name.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Catalog methods of Layouts.
 */
trait Layout_Catalog {

	/**
	 * Catalog of the current request keyed by base, so one screen makes at most one request.
	 *
	 * @var array
	 */
	private static $catalogs = array();

	/**
	 * Names whose document failed in the current request, logged and not requested again.
	 *
	 * @var array
	 */
	private static $failed = array();

	/**
	 * The catalog of the pack: `catalog.json` under the base, cached in the option `uniblocks_catalog` for 12 hours and
	 * served from that copy, stale or not, when the pack cannot be reached. Empty without a base, when the filter
	 * `uniblocks_catalog_enabled` (true) is false, or when the pack cannot be reached and nothing is cached. A failed
	 * refresh keeps the stale copy for another hour, so a dead host is not asked on every screen.
	 *
	 * @return array ['base' => string, 'version' => int, 'layouts' => entries keyed by name (name, title, description?, category, chrome, fonts, components, sections, thumbnail, document, sha256)].
	 */
	public static function catalog(): array {
		$base = self::catalog_base();
		if ('' === $base || !apply_filters('uniblocks_catalog_enabled', true)) return array('base' => '', 'version' => 0, 'layouts' => array());
		if (isset(self::$catalogs[$base])) return self::$catalogs[$base];
		$cache = get_option('uniblocks_catalog', array());
		$same  = is_array($cache) && is_array($cache['data'] ?? null) && $base === ($cache['data']['base'] ?? '');
		if ($same && time() - (int) ($cache['fetched'] ?? 0) < 12 * HOUR_IN_SECONDS) return self::$catalogs[$base] = $cache['data'];
		$response = wp_safe_remote_get($base . 'catalog.json', array('timeout' => 10));
		$data     = 200 === (int) wp_remote_retrieve_response_code($response) ? self::index(json_decode((string) wp_remote_retrieve_body($response), true), $base) : null;
		if ($data) update_option('uniblocks_catalog', array('fetched' => time(), 'data' => $data), false);
		elseif ($same) update_option('uniblocks_catalog', array('fetched' => time() - 11 * HOUR_IN_SECONDS) + $cache, false);
		return self::$catalogs[$base] = $data ?? ($same ? $cache['data'] : array('base' => '', 'version' => 0, 'layouts' => array()));
	}

	/**
	 * Catalog entries a builder can write: every name in their `components` is in writable() (no document is fetched); a
	 * name of a shipped layout is left to the shipped one.
	 *
	 * @param string $slug Builder slug.
	 * @return array Entries keyed by name.
	 */
	public static function available(string $slug): array {
		$writable = self::writable($slug);
		return array_filter(array_diff_key(self::catalog()['layouts'], self::all()), static fn($entry) => $entry['components'] && !array_diff_key(array_flip($entry['components']), $writable));
	}

	/**
	 * A layout by name: a shipped one as all() has it, a catalog one downloaded from `base + document`, checked against its
	 * sha256, validated with error() and cached in the transient `uniblocks-doc-<sha256>` (immutable, so never stale).
	 * A failure logs _doing_it_wrong once per name and request and returns null.
	 *
	 * @param string $name Layout name.
	 * @return array|null The layout with its `components`, or null.
	 */
	public static function get(string $name): ?array {
		if (isset(self::all()[$name])) return self::all()[$name];
		if (isset(self::$failed[$name])) return null;
		$catalog = self::catalog();
		$entry   = $catalog['layouts'][$name] ?? null;
		$layout  = $entry ? get_transient('uniblocks-doc-' . $entry['sha256']) : null;
		$fetch   = $entry && !is_array($layout);
		if ($fetch) {
			$response = wp_safe_remote_get($catalog['base'] . $entry['document'], array('timeout' => 10));
			$body     = 200 === (int) wp_remote_retrieve_response_code($response) ? (string) wp_remote_retrieve_body($response) : '';
			$layout   = '' !== $body && hash_equals($entry['sha256'], hash('sha256', $body)) ? json_decode($body, true) : null;
		}
		$error = $entry ? ($layout ? self::error($layout, $name) : 'the document cannot be fetched or does not match its sha256') : 'not in the catalog';
		if ('' === $error && $fetch) set_transient('uniblocks-doc-' . $entry['sha256'], $layout, 30 * 24 * HOUR_IN_SECONDS);
		if ('' === $error) return $layout + array('components' => self::names($layout));
		self::$failed[$name] = true;
		_doing_it_wrong(__CLASS__ . '::get', sprintf('Layout "%s": %s.', $name, $error), UNIBLOCKS_VERSION);
		return null;
	}

	/**
	 * A layout a builder can write, by name: a shipped one of for_builder(), else a catalog one of available() downloaded
	 * with get(). The one resolution of the builders' template libraries.
	 *
	 * @param string $name    Layout name.
	 * @param string $builder Builder slug.
	 * @return array|\WP_Error The layout, or `uniblocks_layout_download` (503) when a catalog layout cannot be downloaded, `uniblocks_layout_unavailable` (400) when no list holds it.
	 */
	public static function resolve(string $name, string $builder) {
		$layout = self::for_builder($builder)[$name] ?? (isset(self::available($builder)[$name]) ? self::get($name) ?? new \WP_Error('uniblocks_layout_download', __('This layout cannot be downloaded from the template library right now. Try again later.', 'uniblocks'), array('status' => 503)) : null);
		return $layout ?? new \WP_Error('uniblocks_layout_unavailable', __('This layout is not available for that builder.', 'uniblocks'), array('status' => 400));
	}

	/**
	 * The layouts a builder can write as the in-editor template libraries list them (for_builder() and available()), no
	 * document fetched: a title, a category (a shipped layout: `starter`, a catalog entry without one: `other`), the
	 * thumbnail's URL under the catalog base ('' without one) and the chrome (`theme` without one).
	 *
	 * @param string $builder Builder slug.
	 * @return array ['title', 'category', 'thumbnail', 'chrome'] keyed by layout name.
	 */
	public static function library(string $builder): array {
		$base = self::catalog()['base'];
		return array_map(static fn($layout) => array('title' => $layout['title'], 'category' => ($layout['category'] ?? 'starter') ?: 'other', 'thumbnail' => empty($layout['thumbnail']) ? '' : $base . $layout['thumbnail'], 'chrome' => $layout['chrome'] ?? 'theme'), self::for_builder($builder) + self::available($builder));
	}

	/**
	 * Forget the cached catalog and the documents of its entries, and the catalog and failures of the request.
	 *
	 * @return void
	 */
	public static function flush(): void {
		foreach (((array) get_option('uniblocks_catalog', array()))['data']['layouts'] ?? array() as $entry) delete_transient('uniblocks-doc-' . $entry['sha256']);
		delete_option('uniblocks_catalog');
		self::$catalogs = array();
		self::$failed   = array();
	}

	/**
	 * The catalog of a decoded `catalog.json`: its entries keyed by name, each with a name of Registry::NAME, a relative
	 * `document` path ending in `.json`, a sha256 and a list of component names; any other entry is dropped.
	 *
	 * @param mixed  $json Decoded `catalog.json`.
	 * @param string $base Catalog base.
	 * @return array|null The catalog, or null when the file is not an index.
	 */
	private static function index($json, string $base): ?array {
		if (!is_array($json) || !is_array($json['layouts'] ?? null)) return null;
		$layouts = array();
		$path    = '#^[a-z0-9][a-z0-9/_-]*\.%s$#';
		foreach ($json['layouts'] as $entry) {
			if (!is_array($entry) || !is_string($entry['name'] ?? null) || !preg_match(Registry::NAME, $entry['name']) || isset($layouts[$entry['name']])) continue;
			if (!is_string($entry['document'] ?? null) || !preg_match(sprintf($path, 'json'), $entry['document']) || !is_string($entry['sha256'] ?? null) || !preg_match('/^[0-9a-f]{64}$/', $entry['sha256'])) continue;
			$components = is_array($entry['components'] ?? null) ? array_values(array_filter($entry['components'], 'is_string')) : array();
			$thumbnail  = is_string($entry['thumbnail'] ?? null) && preg_match(sprintf($path, '(?:svg|png|jpe?g|webp|gif)'), $entry['thumbnail']) ? $entry['thumbnail'] : '';
			$layouts[$entry['name']] = array(
				'name'       => $entry['name'],
				'title'      => is_string($entry['title'] ?? null) && '' !== $entry['title'] ? $entry['title'] : $entry['name'],
				'category'   => is_string($entry['category'] ?? null) ? $entry['category'] : '',
				'chrome'     => in_array($entry['chrome'] ?? null, self::CHROMES, true) ? $entry['chrome'] : 'theme',
				'fonts'      => is_array($entry['fonts'] ?? null) ? $entry['fonts'] : array(),
				'components' => $components,
				'sections'   => (int) ($entry['sections'] ?? 0),
				'thumbnail'  => $thumbnail,
				'document'   => $entry['document'],
				'sha256'     => $entry['sha256'],
			) + (is_string($entry['description'] ?? null) ? array('description' => $entry['description']) : array());
		}
		return array('base' => $base, 'version' => (int) ($json['version'] ?? 0), 'layouts' => $layouts);
	}
}
