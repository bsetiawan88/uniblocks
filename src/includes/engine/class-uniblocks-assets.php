<?php
/**
 * Component assets.
 *
 * Registers one style and one script handle per component from the files
 * present in its folder, so each builder can load them its native way. The
 * shared helpers (`assets/helpers/<name>.{js,css}`) are registered the same
 * way and named by a component in `helpers`; they load as its dependencies.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static asset handler.
 */
class Assets {

	/**
	 * Asset file per kind.
	 *
	 * @var array
	 */
	private const FILES = array(
		'style'  => 'style.css',
		'script' => 'script.js',
	);

	/**
	 * Shared helpers and the helpers each one depends on.
	 *
	 * @var array
	 */
	const HELPERS = array(
		'in-view'    => array(),
		'carousel'   => array('in-view'),
		'lightbox'   => array(),
		'library'    => array(),
		'dialog'     => array(),
		'link'       => array(),
		'motion'     => array('in-view'),
		'tooltip'    => array(),
		'sticky'     => array(),
		'visibility' => array(),
	);

	/**
	 * Third-party libraries that load only after a click (`Html::library()`): name => file under `assets/vendor/`. None ships yet.
	 *
	 * @var array
	 */
	const LIBRARIES = array();

	/**
	 * Asset handle of a component (shared by its style and its script).
	 *
	 * @param string $name Component name.
	 * @return string
	 */
	public static function handle(string $name): string {
		return 'uniblocks-' . $name;
	}

	/**
	 * Handles of one kind that exist for a component.
	 *
	 * @param string $name Component name.
	 * @param string $kind 'style' or 'script'.
	 * @param string[] $seen Components already visited, so components requiring each other end the walk.
	 * @return string[] The component's own handle, else the handles it depends on (helpers and required components), else an empty list.
	 */
	public static function handles(string $name, string $kind, array $seen = array()): array {
		if (!isset(self::FILES[$kind]) || in_array($name, $seen, true)) return array();
		return is_file(Registry::dir($name) . self::FILES[$kind]) ? array(self::handle($name)) : self::deps($name, $kind, $seen);
	}

	/**
	 * URL of a registered third-party library file, or '' for an unknown library.
	 *
	 * @param string $name Library name, a key of `LIBRARIES`.
	 * @return string
	 */
	public static function library_url(string $name): string {
		$file = UNIBLOCKS_PATH . 'assets/vendor/' . (self::LIBRARIES[$name] ?? '');
		return isset(self::LIBRARIES[$name]) && is_file($file) ? UNIBLOCKS_URL . 'assets/vendor/' . self::LIBRARIES[$name] . '?ver=' . filemtime($file) : '';
	}

	/**
	 * Register the style and script of every helper and of every component.
	 *
	 * The assets of the components a component prints inside itself (`requires`)
	 * and of the helpers it names (`helpers`) are dependencies of its own, so
	 * they load wherever a builder loads these.
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach (self::HELPERS as $name => $needs) foreach (self::FILES as $kind => $file) self::add($kind, self::helper($name), self::helper_path($name, $kind), self::helpers($needs, $kind));
		foreach (Registry::all() as $name => $definition) foreach (self::FILES as $kind => $file) self::add($kind, self::handle($name), "components/$name/$file", self::deps($name, $kind));
		foreach (array('lightbox' => array('close' => __('Close', 'uniblocks'), 'previous' => __('Previous', 'uniblocks'), 'next' => __('Next', 'uniblocks')), 'dialog' => array('close' => __('Close', 'uniblocks'))) as $name => $labels) if (is_file(UNIBLOCKS_PATH . self::helper_path($name, 'script'))) wp_add_inline_script(self::helper($name), 'window.uniblocksBlock' . ucfirst($name) . '=' . wp_json_encode($labels) . ';', 'before');
	}

	/**
	 * Enqueue the assets that exist for a component.
	 *
	 * @param string $name Component name.
	 * @return void
	 */
	public static function enqueue(string $name): void {
		foreach (self::handles($name, 'style') as $handle) wp_enqueue_style($handle);
		foreach (self::handles($name, 'script') as $handle) wp_enqueue_script($handle);
	}

	/**
	 * Enqueue a helper's assets, for a feature printed at render time.
	 *
	 * @param string $name Helper name.
	 * @return void
	 */
	public static function enqueue_helper(string $name): void {
		foreach (self::FILES as $kind => $file) foreach (self::helpers(array($name), $kind) as $handle) 'style' === $kind ? wp_enqueue_style($handle) : wp_enqueue_script($handle);
	}

	/**
	 * Handle of a helper; the prefix keeps it clear of every component handle.
	 *
	 * @param string $name Helper name.
	 * @return string
	 */
	private static function helper(string $name): string {
		return 'uniblocks-helper-' . $name;
	}

	/**
	 * Path of a helper's file of one kind below the plugin folder.
	 *
	 * @param string $name Helper name.
	 * @param string $kind 'style' or 'script'.
	 * @return string
	 */
	private static function helper_path(string $name, string $kind): string {
		return 'assets/helpers/' . $name . strrchr(self::FILES[$kind], '.');
	}

	/**
	 * Handles of the helpers that have a file of the kind.
	 *
	 * @param string[] $names Helper names.
	 * @param string   $kind  'style' or 'script'.
	 * @return string[]
	 */
	public static function helpers(array $names, string $kind): array {
		return array_map(array(self::class, 'helper'), array_values(array_filter($names, static fn($name) => is_file(UNIBLOCKS_PATH . self::helper_path($name, $kind)))));
	}

	/**
	 * Style handles of the feature helpers, which builder editors load for every component.
	 *
	 * @return string[]
	 */
	public static function feature_styles(): array {
		return self::helpers(Features::HELPERS, 'style');
	}

	/**
	 * Script handles of the feature helpers, which builder editors load for every component.
	 *
	 * @return string[]
	 */
	public static function feature_scripts(): array {
		return self::helpers(Features::HELPERS, 'script');
	}

	/**
	 * Handles a component's own handle depends on: its helpers and the components it requires.
	 *
	 * @param string $name Component name.
	 * @param string $kind 'style' or 'script'.
	 * @param string[] $seen Components already visited.
	 * @return string[]
	 */
	private static function deps(string $name, string $kind, array $seen = array()): array {
		$seen[]     = $name;
		$definition = Registry::get($name) ?? array();
		return array_merge(self::helpers((array) ($definition['helpers'] ?? array()), $kind), ...array_map(static fn($dep) => self::handles($dep, $kind, $seen), array_values((array) ($definition['requires'] ?? array()))));
	}

	/**
	 * Register one handle when its file exists.
	 *
	 * @param string   $kind   'style' or 'script'.
	 * @param string   $handle Handle.
	 * @param string   $path   File path below the plugin folder.
	 * @param string[] $deps   Handles it depends on.
	 * @return void
	 */
	private static function add(string $kind, string $handle, string $path, array $deps): void {
		if (!is_file(UNIBLOCKS_PATH . $path)) return;
		$url     = UNIBLOCKS_URL . $path;
		$version = (string) filemtime(UNIBLOCKS_PATH . $path);
		if ('style' === $kind) wp_register_style($handle, $url, $deps, $version);
		else wp_register_script($handle, $url, $deps, $version, array('in_footer' => true, 'strategy' => 'defer'));
	}
}
