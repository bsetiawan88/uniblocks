<?php
/**
 * Beaver Builder adapter.
 *
 * Registers one module per component, all served by the generic module class.
 * Beaver Builder classes are named only inside the `init` callback, so this
 * file loads safely when Beaver Builder is absent.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Brand;
use Uniblocks\Engine\Canvas;
use Uniblocks\Engine\Fonts;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;

if (!defined('ABSPATH')) exit;

/**
 * Static Beaver Builder adapter.
 */
class Beaver implements Adapter {

	/**
	 * Oldest supported Beaver Builder version: the first one that clones a registered module object per node.
	 *
	 * @var string
	 */
	const MIN_VERSION = '2.11';

	/**
	 * Type of this plugin's Beaver Builder field for an audio file (`media` with `"mime": "audio"`): one file, stored as its attachment id.
	 *
	 * @var string
	 */
	const AUDIO_FIELD = 'uniblocks_audio_file';

	/**
	 * Prefix of the id of a Uniblocks layout in Beaver Builder's layout templates: the id is this prefix and the layout name.
	 *
	 * @var string
	 */
	const TEMPLATE = 'uniblocks-';

	/**
	 * Nodes of the template picked in the current request, keyed by its template id (pick()).
	 *
	 * @var array
	 */
	private static $picked = array();

	/**
	 * CSS of the builder UI: the cube on the Modules panel
	 * heading of the Uniblocks category gets the cube (Brand::icon()) as a mask in the text colour: Beaver Builder escapes
	 * a category title, so no markup can go in it. The section id is Beaver's slug of the title (lowercase, spaces to dashes).
	 *
	 * @return string
	 */
	public static function css(): string {
		return '#fl-builder-blocks-' . sanitize_title(Brand::NAME) . ' .fl-builder-blocks-section-title::before { content: ""; flex: none; align-self: center; width: 1em; height: 1em; margin-right: .5em; background: currentColor; mask: url("data:image/svg+xml;base64,' . base64_encode(Brand::icon('#000')) . '") center / contain no-repeat; }';
	}

	/**
	 * Builder slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'beaver';
	}

	/**
	 * Whether Beaver Builder is loaded and at a supported version.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return defined('FL_BUILDER_VERSION') && version_compare(FL_BUILDER_VERSION, self::MIN_VERSION, '>=');
	}

	/**
	 * Report a Beaver Builder that is active but too old.
	 *
	 * @return string
	 */
	public static function notice(): string {
		if (!defined('FL_BUILDER_VERSION') || self::is_available()) return '';
		/* translators: %s: minimum Beaver Builder version. */
		return sprintf(__('Uniblocks needs Beaver Builder %s or newer. Its components are not available in Beaver Builder until you update.', 'uniblocks'), self::MIN_VERSION);
	}

	/**
	 * Whether the Beaver Builder editor is active, its partial-refresh AJAX render (an editor's `fl_action` request) included.
	 *
	 * @return bool
	 */
	public static function is_preview(): bool {
		return \FLBuilderModel::is_builder_active() || (wp_doing_ajax() && isset($_POST['fl_action']) && current_user_can('edit_posts')); // phpcs:ignore WordPress.Security.NonceVerification -- only tests the presence of the key.
	}

	/**
	 * Print the Uniblocks CSS into Beaver Builder's UI stylesheet.
	 *
	 * Fires on Beaver Builder's own UI assets action, which runs in the
	 * top-level document holding the bar and the panels; the CSS rides on the
	 * stylesheet Beaver Builder registered for its UI.
	 *
	 * @return void
	 */
	public static function style_ui(): void {
		wp_add_inline_style('fl-builder-system', self::css());
	}

	/**
	 * Reload the whole builder (its top window) after a whole-page Uniblocks template was applied to a page (pick() put it on the canvas, which the open
	 * preview cannot show): Beaver Builder already keeps the applied layout in its draft. The template id is read where every
	 * pick passes, FLBuilder._applyTemplate(): Beaver keeps `_selectedTemplateId` only when the layout already has content.
	 * The builder scripts load in the page Beaver edits (its content iframe with the iframe UI), so this runs on
	 * `wp_enqueue_scripts` there, after Beaver's own.
	 *
	 * @return void
	 */
	public static function reload(): void {
		if (!\FLBuilderModel::is_builder_active()) return;
		$canvas = 'page' === get_post_type((int) \FLBuilderModel::get_post_id()) ? array_keys(array_filter(Layouts::library(self::slug()), static fn($entry) => 'none' === $entry['chrome'])) : array();
		if ($canvas) wp_add_inline_script('fl-builder-system', sprintf('jQuery(() => { const canvas = %s, apply = FLBuilder._applyTemplate; let picked = false; FLBuilder._applyTemplate = (id, ...args) => { picked = canvas.includes(String(id)); return apply(id, ...args); }; FLBuilder.addHook("didApplyTemplateComplete", () => picked && window.top.location.reload()); });', wp_json_encode(array_map(static fn($name) => self::TEMPLATE . $name, $canvas))));
	}

	/**
	 * Print the Uniblocks UI CSS for a builder UI that is not the iframe one.
	 *
	 * With Beaver Builder's iframe UI switched off the bar and panels render in
	 * the builder page itself and `fl_builder_ui_enqueue_scripts` never fires,
	 * so the CSS goes in the footer; with the iframe UI the action already
	 * carried it.
	 *
	 * @return void
	 */
	public static function style_ui_legacy(): void {
		if (!class_exists('\FLBuilderModel') || !\FLBuilderModel::is_builder_active()) return;
		if (class_exists('\FLBuilderUIIFrame') && method_exists('\FLBuilderUIIFrame', 'is_enabled') && \FLBuilderUIIFrame::is_enabled()) return;
		echo '<style id="uniblocks-builder-ui">' . self::css() . "</style>\n";
	}

	/**
	 * Register the adapter's hooks.
	 *
	 * Modules register on `init` at the default priority: after Beaver Builder
	 * loaded its settings forms (priority 1) and its own modules (priority 2),
	 * and late enough for the registry to translate labels. A new plugin
	 * version drops Beaver Builder's cached layout CSS and JS of every post:
	 * the style properties of the components live in that CSS. The audio file
	 * field is a custom field type, its template given to Beaver Builder's
	 * `fl_builder_custom_fields` filter. Sticky goes on the module wrapper through `fl_builder_module_attributes`. A row's
	 * generated section CSS (an image overlay) prints before the rows render, through `fl_builder_before_render_rows`. The UI
	 * CSS adds the cube to the Modules panel heading, through the iframe action or, with the iframe UI off, in the footer.
	 * Beaver's medium and small breakpoints default to the engine's (Layouts::BREAKPOINTS, 1024/767 instead of 992/768) through
	 * `fl_builder_settings_form_defaults`: only defaults, so breakpoints a site saved in its global settings still win.
	 * The Uniblocks layouts join Beaver Builder's own template library (templates(), pick(), reload()).
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action('uniblocks_upgraded', static fn() => \FLBuilderModel::delete_asset_cache_for_all_posts());
		add_filter('fl_builder_custom_fields', static fn($fields) => array(self::AUDIO_FIELD => __DIR__ . '/beaver-audio-field.php') + (array) $fields);
		add_filter('fl_builder_module_attributes', array(Beaver_Module::class, 'wrapper_attributes'), 10, 2);
		add_action('fl_builder_before_render_rows', static fn($rows) => print Beaver_Layout::section_styles((array) $rows));
		add_action('fl_builder_ui_enqueue_scripts', array(__CLASS__, 'style_ui'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'reload'), 99);
		add_action('wp_footer', array(__CLASS__, 'style_ui_legacy'), 1);
		add_action('init', static function () {
			foreach (Registry::for_builder(self::slug()) as $definition) Beaver_Module::register($definition);
		});
		add_filter('fl_builder_get_templates', array(__CLASS__, 'templates'), 10, 2);
		add_filter('fl_builder_override_apply_template', array(__CLASS__, 'pick'), 10, 2);
		add_filter('fl_builder_settings_form_defaults', static fn($defaults, $form) => 'global' === $form ? (object) (array('medium_breakpoint' => Layouts::BREAKPOINTS['tablet'], 'responsive_breakpoint' => Layouts::BREAKPOINTS['mobile']) + (array) $defaults) : $defaults, 10, 2);
	}

	/**
	 * Whether the post is built with Beaver Builder.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function owns(int $post_id): bool {
		return (bool) get_post_meta($post_id, '_fl_builder_enabled', true);
	}

	/**
	 * Read a post's published layout as page sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version', 'blocked', 'sections'], from Beaver_Layout::read().
	 */
	public static function read(int $post_id): array {
		return Beaver_Layout::read($post_id);
	}

	/**
	 * Write a page layout into a Beaver Builder post; chrome `none` puts the post on the canvas template (Canvas::apply()):
	 * Beaver Builder Lite has no page setting without the theme's header and footer, and its layout prints in the content.
	 *
	 * @param int    $post_id  Post to write.
	 * @param array  $sections Normalized sections from Layouts::sections(); ids and raw references resolve against the stored layout.
	 * @param string $chrome   `none` or `theme`.
	 * @return string Builder URL of the post.
	 */
	public static function layout(int $post_id, array $sections, string $chrome = 'theme'): string {
		$url = Beaver_Layout::write($post_id, $sections);
		if ('' !== $url && 'none' === $chrome) Canvas::apply($post_id);
		return $url;
	}

	/**
	 * Beaver Builder nodes of the sections, nothing saved.
	 *
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return array Nodes keyed by node id, from Beaver_Layout::nodes().
	 */
	public static function fragment(array $sections): array {
		return Beaver_Layout::nodes($sections);
	}

	/**
	 * Add the layouts Beaver Builder can write (Layouts::library()) to its layout templates, the group "Import template" of the
	 * Templates tab: keyed by TEMPLATE + name, with the catalog thumbnail and category (a shipped layout: `Starter`) and no nodes, so no document is fetched. Only the template picked in this request (pick()) carries its nodes,
	 * which Beaver Builder's apply_core_template() then inserts (replace, append or prepend, as the user chose).
	 *
	 * @param array  $templates Templates of the type, keyed by id.
	 * @param string $type      Template type: layout, row, column or module.
	 * @return array
	 */
	public static function templates($templates, $type) {
		if ('layout' !== $type) return $templates;
		foreach (Layouts::library(self::slug()) as $name => $entry) $templates[self::TEMPLATE . $name] = (object) (array('name' => $entry['title'], 'image' => $entry['thumbnail'], 'category' => array(sanitize_key($entry['category']) => ucfirst($entry['category'])), 'group' => __('Import template', 'uniblocks')) + (isset(self::$picked[self::TEMPLATE . $name]) ? array('nodes' => self::$picked[self::TEMPLATE . $name]) : array()));
		return $templates;
	}

	/**
	 * Resolve a picked Uniblocks template (Layouts::resolve()) into its nodes (fragment()) for templates() and keep the layout's
	 * fonts on the page when it has none yet; a whole-page layout (`chrome` `none`) puts a page on the canvas template
	 * (Canvas::apply(), Beaver Builder Lite has no page setting of its own), which reload() shows. Beaver Builder applies it
	 * as a core template. A layout that cannot be resolved returns the layout unchanged, so a replace never wipes the page.
	 * Other templates pass through.
	 *
	 * @param mixed $override Override of another extension, false for none.
	 * @param array $args     ['index' => template id, 'append', 'type'].
	 * @return mixed False to let Beaver Builder apply the template, or the unchanged layout.
	 */
	public static function pick($override, $args) {
		$id = (string) ($args['index'] ?? '');
		if ($override || !str_starts_with($id, self::TEMPLATE)) return $override;
		$layout = Layouts::resolve(substr($id, strlen(self::TEMPLATE)), self::slug());
		if (is_wp_error($layout)) return array('layout' => \FLBuilderAJAXLayout::render(), 'config' => \FLBuilderUISettingsForms::get_node_js_config(), 'newNodes' => array());
		self::$picked = array($id => self::fragment(Layouts::sections($layout)));
		$post_id = (int) \FLBuilderModel::get_post_id();
		Fonts::apply($post_id, $layout['fonts'] ?? array());
		if ('none' === ($layout['chrome'] ?? 'theme') && 'page' === get_post_type($post_id)) Canvas::apply($post_id);
		return false;
	}
}
