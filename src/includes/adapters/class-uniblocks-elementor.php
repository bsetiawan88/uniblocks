<?php
/**
 * Elementor adapter.
 *
 * Registers the Uniblocks widget category and one widget per component, all
 * served by the generic widget class, or by the nested one for a slot
 * component. Elementor classes are named only inside Elementor's own hooks,
 * so this file loads safely when Elementor is absent.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Brand;
use Uniblocks\Engine\Registry;

if (!defined('ABSPATH')) exit;

/**
 * Static Elementor adapter.
 */
class Elementor implements Adapter {

	/**
	 * Oldest supported Elementor version.
	 *
	 * @var string
	 */
	const MIN_VERSION = '3.24.0';

	/**
	 * Icon class of the category and every widget: the plugin's cube, drawn by icon_css().
	 *
	 * @var string
	 */
	const ICON = 'uniblocks-cube-icon';

	/**
	 * Builder slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'elementor';
	}

	/**
	 * Whether Elementor is loaded and at a supported version.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, self::MIN_VERSION, '>=');
	}

	/**
	 * Report an Elementor that is active but too old, or whose Container or Nested Elements feature is off while slot components exist.
	 *
	 * @return string
	 */
	public static function notice(): string {
		if (!defined('ELEMENTOR_VERSION')) return '';
		/* translators: %s: minimum Elementor version. */
		if (!self::is_available()) return sprintf(__('Uniblocks needs Elementor %s or newer. Its components are not available in Elementor until you update.', 'uniblocks'), self::MIN_VERSION);
		return self::slots() && !self::nested() ? __('Uniblocks: switch on the Container feature in Elementor > Settings > Features. Its components that hold other elements are not available in Elementor until you do.', 'uniblocks') : '';
	}

	/**
	 * Whether Elementor's Container and Nested Elements features are active (`Experiments_Manager::is_feature_active()`, 4.4.2), which slot components need.
	 *
	 * @return bool
	 */
	public static function nested(): bool {
		$experiments = \Elementor\Plugin::$instance?->experiments;
		return $experiments && $experiments->is_feature_active('container') && $experiments->is_feature_active('nested-elements');
	}

	/**
	 * Names of the slot components enabled for Elementor.
	 *
	 * @return string[]
	 */
	public static function slots(): array {
		return array_keys(array_filter(Registry::for_builder(self::slug()), static fn($definition) => !empty($definition['slot'])));
	}

	/**
	 * Whether Elementor is in its edit mode or renders its preview frame.
	 *
	 * @return bool
	 */
	public static function is_preview(): bool {
		$plugin = \Elementor\Plugin::$instance;
		return (bool) ($plugin?->editor?->is_edit_mode() || $plugin?->preview?->is_preview_mode());
	}

	/**
	 * Arguments of the Elementor category holding the components.
	 *
	 * @return array ['title' => brand name, 'icon' => Elementor icon].
	 */
	public static function category(): array {
		return array('title' => Brand::NAME, 'icon' => self::ICON);
	}

	/**
	 * Print the rule of ICON in the editor: the plugin's cube (Brand::icon()) as a mask painted in the panel's icon colour.
	 *
	 * @return void
	 */
	public static function icon_css(): void {
		$rules = array(self::ICON => Brand::icon('#000'));
		foreach (Registry::for_builder(self::slug()) as $name => $def) $rules['uniblocks-icon-' . $name] = \Uniblocks\Engine\Icons::component($def);
		$css = '';
		foreach ($rules as $class => $svg) {
			$url = 'url("data:image/svg+xml;base64,' . base64_encode($svg) . '") center/contain no-repeat';
			$css .= ".$class::before{content:'';display:inline-block;width:1em;height:1em;background:currentColor;-webkit-mask:$url;mask:$url}";
		}
		wp_register_style('uniblocks-elementor-icons', false, array(), UNIBLOCKS_VERSION);
		wp_enqueue_style('uniblocks-elementor-icons');
		wp_add_inline_style('uniblocks-elementor-icons', $css);
	}

	/**
	 * Enqueue the editor script registering the element type of each slot widget, after Elementor's own `nested-elements` script.
	 *
	 * @return void
	 */
	public static function nested_script(): void {
		if (!($slots = self::slots()) || !self::nested()) return;
		wp_enqueue_script('uniblocks-elementor-nested', UNIBLOCKS_URL . 'assets/js/elementor-nested.js', array('nested-elements'), UNIBLOCKS_VERSION, true);
		wp_add_inline_script('uniblocks-elementor-nested', 'window.uniblocksBlockNested=' . wp_json_encode(array_map(static fn($name) => 'uniblocks-' . $name, $slots)) . ';', 'before');
	}

	/**
	 * Enqueue the "Import template" panel (a top bar button opening a dialog, `assets/js/elementor-layouts.js`) in the editor of a
	 * post the user can edit. The script needs Elementor's top bar package (`elementor-v2-editor-app-bar`, 4.4.2) and
	 * wp-api-fetch for the REST nonce.
	 *
	 * @return void
	 */
	public static function layouts_script(): void {
		if (!current_user_can('edit_post', (int) \Elementor\Plugin::$instance?->editor?->get_post_id())) return;
		wp_enqueue_style('uniblocks-elementor-layouts', UNIBLOCKS_URL . 'assets/css/elementor-layouts.css', array(), UNIBLOCKS_VERSION);
		wp_enqueue_script('uniblocks-elementor-layouts', UNIBLOCKS_URL . 'assets/js/elementor-layouts.js', array('elementor-v2-editor-app-bar', 'wp-api-fetch', 'wp-element', 'wp-i18n'), UNIBLOCKS_VERSION, true);
		wp_set_script_translations('uniblocks-elementor-layouts', 'uniblocks', UNIBLOCKS_PATH . 'languages');
	}

	/**
	 * Register the adapter's hooks.
	 *
	 * The category and widget hooks fire on `init` or later, so the registry may
	 * translate labels; the editor CSS hook fires in the editor only. A new
	 * plugin version clears Elementor's generated CSS: the style properties of
	 * the components live in it. The editor CSS hides Elementor's passive pro
	 * Slot components register as nested widgets only while
	 * the Container and Nested Elements features are active; otherwise the
	 * admin notice names the feature to switch on, and the filter
	 * `uniblocks_layout_slots` keeps layouts with a slot item off Elementor.
	 * The editor also gets the "Import template" panel (layouts_script()).
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action('uniblocks_upgraded', static fn() => \Elementor\Plugin::$instance?->files_manager?->clear_cache());
		add_action('elementor/elements/categories_registered', static fn($manager) => $manager->add_category(Brand::SLUG, self::category()));
		add_action('elementor/widgets/register', static function ($manager) {
			$nested = self::nested();
			foreach (Registry::for_builder(self::slug()) as $name => $definition) if (empty($definition['slot'])) $manager->register(new Elementor_Widget(array(), array('component' => $name)));
			elseif ($nested) $manager->register(new Elementor_Nested(array(), array('component' => $name)));
		});
		add_action('elementor/editor/after_enqueue_styles', array(__CLASS__, 'icon_css'));
		add_action('elementor/editor/before_enqueue_scripts', array(__CLASS__, 'nested_script'));
		add_action('elementor/editor/after_enqueue_scripts', array(__CLASS__, 'layouts_script'));
		add_filter('uniblocks_layout_slots', static fn($slots, $slug) => self::slug() === $slug ? $slots && self::nested() : $slots, 10, 2);
		add_action('admin_notices', static function () {
			if (current_user_can('update_plugins') && ($notice = self::notice())) printf('<div class="notice notice-warning"><p>%s</p></div>', esc_html($notice));
		});
	}

	/**
	 * Whether the post is built with Elementor.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function owns(int $post_id): bool {
		return 'builder' === get_post_meta($post_id, '_elementor_edit_mode', true);
	}

	/**
	 * Read an Elementor document as page sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version', 'blocked', 'sections'], see Elementor_Layout::read().
	 */
	public static function read(int $post_id): array {
		return Elementor_Layout::read($post_id);
	}

	/**
	 * Write a page layout into an Elementor document.
	 *
	 * @param int    $post_id  Post to write.
	 * @param array  $sections Normalized sections from Layouts::sections().
	 * @param string $chrome   `none` saves the canvas page settings (Elementor_Layout::CANVAS), `theme` none.
	 * @return string Editor URL, or '' when it could not be written.
	 */
	public static function layout(int $post_id, array $sections, string $chrome = 'theme'): string {
		return Elementor_Layout::write($post_id, $sections, 'none' === $chrome);
	}

	/**
	 * Elementor elements of the sections, nothing saved.
	 *
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return array Elements, from Elementor_Layout::elements().
	 */
	public static function fragment(array $sections): array {
		return Elementor_Layout::elements($sections);
	}
}
