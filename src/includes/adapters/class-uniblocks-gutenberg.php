<?php
/**
 * Gutenberg adapter.
 *
 * Registers one dynamic block per component, generated from its definition,
 * and hands the definitions to the shared editor script.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Brand;
use Uniblocks\Engine\Canvas;
use Uniblocks\Engine\Fonts;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Responsive;
use Uniblocks\Engine\Section_Style;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

/**
 * Static Gutenberg adapter.
 */
class Gutenberg implements Adapter {

	/**
	 * Handle of the editor script shared by every component.
	 *
	 * @var string
	 */
	const EDITOR_HANDLE = 'uniblocks-editor';

	/**
	 * Handle of the inline stylesheet of the sections' gradient and overlay designs in the editor canvas.
	 *
	 * @var string
	 */
	const SECTION_HANDLE = 'uniblocks-section-bg';

	/**
	 * Block attribute type per property type; any other type is a string.
	 *
	 * @var array
	 */
	private const ATTRIBUTE_TYPES = array(
		'repeater' => 'array',
		'boolean'  => 'boolean',
		'number'   => 'number',
		'link'     => 'object',
		'image'    => 'object',
		'media'    => 'object',
		'gallery'  => 'array',
		'product'  => 'number',
	);

	/**
	 * Make the plugin-relative image addresses (`assets/...`) of a default absolute, so the editor can load them.
	 *
	 * @param mixed $value Default value.
	 * @return mixed
	 */
	private static function absolute($value) {
		if (is_array($value)) return array_map(array(self::class, 'absolute'), $value);
		return is_string($value) && str_starts_with($value, 'assets/') ? UNIBLOCKS_URL . $value : $value;
	}

	/**
	 * Builder slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'gutenberg';
	}

	/**
	 * Whether the block editor API is present.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return function_exists('register_block_type');
	}

	/**
	 * Nothing to report: the block API ships with every supported WordPress.
	 *
	 * @return string
	 */
	public static function notice(): string {
		return '';
	}

	/**
	 * Whether the request is the editor's server-side preview: a block-renderer REST request of a user who can edit posts.
	 *
	 * @return bool
	 */
	public static function is_preview(): bool {
		return defined('REST_REQUEST') && str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), 'block-renderer') && current_user_can('edit_posts'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only searched for a fixed word.
	}

	/**
	 * Register the adapter's hooks.
	 *
	 * Blocks register on `init` at the default priority: it must stay below 22,
	 * when WordPress attaches block-support attributes.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action('init', array(__CLASS__, 'register'));
		add_action('init', array(__CLASS__, 'register_patterns'));
		add_filter('block_categories_all', static fn($categories) => array_merge(array(array('slug' => Brand::SLUG, 'title' => Brand::NAME, 'icon' => null)), $categories));
		add_action('enqueue_block_assets', static function () {
			if (!is_admin()) return;
			foreach (array_keys(Registry::for_builder(self::slug())) as $name) foreach (Assets::handles($name, 'script') as $handle) wp_enqueue_script($handle);
			// The server-side preview cannot enqueue a feature's helper in the editor, so it loads there for every block.
			foreach (Assets::feature_styles() as $handle) wp_enqueue_style($handle);
			foreach (Assets::feature_scripts() as $handle) wp_enqueue_script($handle);
			// The canvas shows the sections' gradient and overlay designs as one stylesheet, whatever the block's class.
			if ($registry = Section_Style::registry()) {
				wp_register_style(self::SECTION_HANDLE, false, array(), UNIBLOCKS_VERSION);
				wp_add_inline_style(self::SECTION_HANDLE, implode('', $registry));
				wp_enqueue_style(self::SECTION_HANDLE);
			}
		});
		add_filter('render_block', array(__CLASS__, 'section_style'), 10, 2);
		add_filter('render_block', array(__CLASS__, 'responsive_style'), 10, 2);
		add_action('enqueue_block_editor_assets', array(__CLASS__, 'pick_data'));
	}

	/**
	 * A rendered block with the CSS of its section design as the last child of its root: Gutenberg stores neither a gradient
	 * nor an overlay, so the engine prints the rule of the class the group carries, once per design and request. Inside the
	 * root, as responsive_style() does, the section stays the first child of the flow, so no block gap opens above a first section.
	 *
	 * @param string $html  Rendered block.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public static function section_style(string $html, array $block): string {
		$tag = ($design = Section_Style::of_attrs((array) ($block['attrs'] ?? array()))) ? Section_Style::style_tag($design) : '';
		return '' === $tag || false === ($end = strrpos($html, '</')) ? $tag . $html : substr_replace($html, $tag, $end, 0);
	}

	/**
	 * A rendered block with its responsive rules as the last child of its root, once per map and request: a component's map in
	 * `metadata.uniblocksBlockResponsive`, a section's in `metadata.uniblocksBlockSection.responsive` (see Responsive). The `<style>`
	 * goes right before the root's closing tag (the last `</` of a single-root block), so core's `> * + *` flow rule of the
	 * parent never counts it as a child, and the block's first real child keeps its place. The editor's server-side preview
	 * goes through the same filter. A block without a map is returned untouched.
	 *
	 * @param string $html  Rendered block.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public static function responsive_style(string $html, array $block): string {
		$meta = $block['attrs']['metadata'] ?? array();
		$name = str_starts_with((string) ($block['blockName'] ?? ''), 'uniblocks/') ? substr($block['blockName'], strlen('uniblocks/')) : '';
		$tag  = Responsive::style_tag(Responsive::section_css((array) ($meta['uniblocksBlockSection']['responsive'] ?? array())) . ('' === $name ? '' : Responsive::component_css($name, (array) ($meta['uniblocksBlockResponsive'] ?? array()))));
		return '' === $tag || false === ($end = strrpos($html, '</')) ? $tag . $html : substr_replace($html, $tag, $end, 0);
	}

	/**
	 * Register the editor script (in wp-admin, when the compiled bundle exists) and one block per component.
	 *
	 * A block has no CSS of its own per instance, so the renderer prints the
	 * style properties (`cssVar`) as an inline style of the block wrapper; a block with a responsive map
	 * (`metadata.uniblocksBlockResponsive`) also carries its class, which responsive_style() prints the rules of.
	 *
	 * @return void
	 */
	public static function register(): void {
		$manifest = UNIBLOCKS_PATH . 'assets/editor/index.asset.php';
		$editor   = is_admin() && is_file($manifest) ? array(self::EDITOR_HANDLE) : array();
		if ($editor) {
			$asset = require $manifest;
			wp_register_script(self::EDITOR_HANDLE, UNIBLOCKS_URL . 'assets/editor/index.js', $asset['dependencies'], $asset['version'], array('in_footer' => true));
			wp_set_script_translations(self::EDITOR_HANDLE, 'uniblocks', UNIBLOCKS_PATH . 'languages');
			wp_add_inline_script(self::EDITOR_HANDLE, 'window.uniblocksBlock=' . wp_json_encode(self::inline_data(), JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before');
		}
		foreach (Registry::for_builder(self::slug()) as $name => $def) {
			register_block_type("uniblocks/$name", array(
				'api_version'           => 3,
				'title'                 => $def['title'] ?? $name,
				'description'           => $def['description'] ?? '',
				'category'              => Brand::SLUG,
				'attributes'            => array_map(static fn($prop) => array('type' => 'pick' === $prop['type'] ? (empty($prop['multiple']) ? (in_array($prop['from'], Sources::IDS, true) ? 'number' : 'string') : 'array') : self::ATTRIBUTE_TYPES[$prop['type']] ?? 'string') + (isset($prop['default']) ? array('default' => self::absolute($prop['default'])) : array()), $def['properties']),
				'uses_context'          => array('postId'),
				'supports'              => array('html' => false, 'anchor' => true),
				'editor_script_handles' => $editor,
				'style_handles'         => Assets::handles($name, 'style'),
				'view_script_handles'   => Assets::handles($name, 'script'),
				// WordPress 7.1 (WP_Block::render): the callback receives the saved inner blocks rendered as `$content`; only a slot block saves any.
				'render_callback'       => static fn($attributes, $content = '') => Renderer::render($name, $attributes, get_block_wrapper_attributes(array('class' => trim(Renderer::root_class($name) . ' ' . Responsive::class_name($name, (array) ($attributes['metadata']['uniblocksBlockResponsive'] ?? array()))))), false, (string) $content),
			));
		}
	}

	/**
	 * Register every layout as a block pattern: the inserter's Patterns tab and the pattern picker of a new page. No editor script needed.
	 *
	 * @return void
	 */
	public static function register_patterns(): void {
		register_block_pattern_category(Brand::SLUG, array('label' => Brand::NAME));
		foreach (Layouts::for_builder(self::slug()) as $name => $layout) register_block_pattern("uniblocks/$name", array(
			'title'       => $layout['title'],
			'description' => $layout['description'] ?? '',
			'categories'  => array(Brand::SLUG),
			'blockTypes'  => array('core/post-content'),
			'postTypes'   => array('page'),
			'content'     => serialize_blocks(self::classed(Gutenberg_Layout::blocks(Layouts::sections($layout, false)), isset($layout['fonts']) ? Fonts::pattern_class($name) : '')),
		));
	}

	/**
	 * Top-level blocks with a custom class added (attribute `className` and the class of their saved wrapper): the sections of a
	 * pattern whose layout has fonts carry Fonts::pattern_class(), which shows these fonts in the editor's pattern previews.
	 *
	 * @param array  $blocks Parsed blocks.
	 * @param string $class  Class to add; '' changes nothing.
	 * @return array
	 */
	public static function classed(array $blocks, string $class): array {
		$add = static fn(string $html) => preg_replace('/ class="([^"]*)"/', ' class="$1 ' . $class . '"', $html, 1);
		return '' === $class ? $blocks : array_map(static fn($block) => array_merge($block, array('attrs' => $block['attrs'] + array('className' => $class), 'innerHTML' => $add($block['innerHTML']), 'innerContent' => array_merge(array($add($block['innerContent'][0])), array_slice($block['innerContent'], 1)))), $blocks);
	}

	/**
	 * Every post can hold block content: Gutenberg is the fallback owner when no other builder claims the post.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function owns(int $post_id): bool {
		return true;
	}

	/**
	 * Read the post content as sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version', 'blocked', 'sections'].
	 */
	public static function read(int $post_id): array {
		return Gutenberg_Layout::read($post_id);
	}

	/**
	 * Write a layout as the post content; chrome `none` puts the post on the canvas template (Canvas::apply()).
	 *
	 * @param int    $post_id  Post to write.
	 * @param array  $sections Normalized sections from Layouts::sections(); ids resolve against the stored content.
	 * @param string $chrome   `none` or `theme`.
	 * @return string Edit URL of the post, or '' when it could not be written.
	 */
	public static function layout(int $post_id, array $sections, string $chrome = 'theme'): string {
		$url = Gutenberg_Layout::write($post_id, $sections);
		if ('' !== $url && 'none' === $chrome) Canvas::apply($post_id);
		return $url;
	}

	/**
	 * Parsed blocks of the sections, nothing saved.
	 *
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return array Parsed blocks, from Gutenberg_Layout::blocks().
	 */
	public static function fragment(array $sections): array {
		return Gutenberg_Layout::blocks($sections);
	}

	/**
	 * Data of the editor script, read from `window.uniblocksBlock`.
	 *
	 * The icon picker fetches the icon file from its URL; the file is too large to inline.
	 *
	 * @return array ['components' => editor_data(), 'iconsUrl' => URL of the icon file].
	 */
	public static function inline_data(): array {
		return array('components' => self::editor_data(), 'iconsUrl' => UNIBLOCKS_URL . 'assets/icons/icons.json?ver=' . UNIBLOCKS_VERSION);
	}

	/**
	 * Hand the editor script the options of the `pick` sources its components use, as `window.uniblocksBlock.pick`: `ids` (the sources valued by id) and `options` (source => [value, label] pairs). Built only for the block editor.
	 *
	 * @return void
	 */
	public static function pick_data(): void {
		$used = array();
		$defs = Registry::for_builder(self::slug());
		array_walk_recursive($defs, static function ($value, $key) use (&$used) {
			if ('from' === $key && is_string($value) && isset(Sources::FROM[$value])) $used[$value] = self::pairs(Sources::options($value));
		});
		if ($used && wp_script_is(self::EDITOR_HANDLE, 'registered')) wp_add_inline_script(self::EDITOR_HANDLE, 'window.uniblocksBlock.pick=' . wp_json_encode(array('ids' => Sources::IDS, 'options' => $used), JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before');
	}

	/**
	 * Options as an ordered list of [value, label] pairs, which keeps the order of numeric keys in JavaScript.
	 *
	 * @param array $options Label by value.
	 * @return array[]
	 */
	private static function pairs(array $options): array {
		return array_map(static fn($value, $label) => array('value' => $value, 'label' => $label), array_keys($options), $options);
	}

	/**
	 * Definitions as the editor script reads them, keyed by block name.
	 *
	 * @return array [block name => ['properties' => property list, 'slot' => true for a slot component]].
	 */
	public static function editor_data(): array {
		$data = array();
		foreach (Registry::for_builder(self::slug()) as $name => $def) $data["uniblocks/$name"] = array('properties' => self::property_list($def['properties']), 'icon' => \Uniblocks\Engine\Icons::component($def)) + (empty($def['slot']) ? array() : array('slot' => true));
		return $data;
	}

	/**
	 * Turn a property map into an ordered list, recursing into repeater fields.
	 *
	 * @param array $properties Property map.
	 * @return array[] Properties with `name` added and select options as [value, label] pairs.
	 */
	private static function property_list(array $properties): array {
		$list = array();
		foreach ($properties as $name => $prop) {
			if ('select' === $prop['type']) $prop['options'] = array_map(static fn($pair) => array('value' => (string) $pair['value']) + $pair, self::pairs($prop['options']));
			if ('repeater' === $prop['type']) $prop['fields'] = self::property_list($prop['fields']);
			$list[] = array('name' => $name) + $prop;
		}
		return $list;
	}
}
