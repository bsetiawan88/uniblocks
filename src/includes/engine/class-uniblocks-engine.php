<?php
/**
 * Engine boot.
 *
 * Hooks asset registration, starts every available builder adapter and
 * announces a change of the plugin version.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static engine bootstrap.
 */
class Engine {

	/**
	 * Adapter classes in boot order.
	 *
	 * @var string[]
	 */
	const ADAPTERS = array(
		\Uniblocks\Adapters\Gutenberg::class,
		\Uniblocks\Adapters\Elementor::class,
		\Uniblocks\Adapters\Beaver::class,
	);

	/**
	 * Autoloaded option holding the plugin version the engine last ran as.
	 *
	 * @var string
	 */
	const VERSION_OPTION = 'uniblocks_version';

	/**
	 * Hook the engine into WordPress.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_action('plugins_loaded', array(__CLASS__, 'start'));
		add_action('init', array(Assets::class, 'register'), 5);
		add_action('init', array(__CLASS__, 'upgrade'));
		add_action('init', array(Canvas::class, 'register'));
		add_action('enqueue_block_assets', array(Fonts::class, 'enqueue'));
		add_filter('body_class', array(Fonts::class, 'body_class'));
		add_action('template_redirect', array(Product::class, 'track_views'), 19);
	}

	/**
	 * Fire `uniblocks_upgraded` once when the plugin version changed (a first run included).
	 *
	 * Adapters listen to drop what their builder generated from an older
	 * version, such as cached CSS. The version is stored before the action
	 * fires, so the next request only reads one autoloaded option.
	 *
	 * @return void
	 */
	public static function upgrade(): void {
		$old = (string) get_option(self::VERSION_OPTION, '');
		if (UNIBLOCKS_VERSION === $old) return;
		update_option(self::VERSION_OPTION, UNIBLOCKS_VERSION, true);
		do_action('uniblocks_upgraded', $old, UNIBLOCKS_VERSION);
	}

	/**
	 * Start each available adapter; report the others that have something to say.
	 *
	 * The notice text is read inside `admin_notices`, so an adapter may translate it.
	 *
	 * @return void
	 */
	public static function start(): void {
		foreach (self::ADAPTERS as $adapter) {
			if ($adapter::is_available()) $adapter::init();
			else add_action('admin_notices', static function () use ($adapter) {
				if (current_user_can('update_plugins') && ($notice = $adapter::notice())) printf('<div class="notice notice-warning"><p>%s</p></div>', esc_html($notice));
			});
		}
	}

	/**
	 * Slugs of the adapters whose builder is available.
	 *
	 * @return string[]
	 */
	public static function active_adapters(): array {
		return array_values(array_map(static fn($adapter) => $adapter::slug(), array_filter(self::ADAPTERS, static fn($adapter) => $adapter::is_available())));
	}

	/**
	 * Class of the adapter for a builder, when its builder is available.
	 *
	 * @param string $slug Builder slug.
	 * @return string Adapter class name, or '' when none is active for the slug.
	 */
	public static function adapter(string $slug): string {
		foreach (self::ADAPTERS as $adapter) if ($adapter::slug() === $slug && $adapter::is_available()) return $adapter;
		return '';
	}

	/**
	 * Whether the request renders a builder's editor preview, as an active adapter tells.
	 *
	 * @return bool
	 */
	public static function preview(): bool {
		return (bool) array_filter(self::ADAPTERS, static fn($adapter) => $adapter::is_available() && $adapter::is_preview());
	}
}
