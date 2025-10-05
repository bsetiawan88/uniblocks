<?php
/**
 * Generic Beaver Builder module.
 *
 * One class serves every component: each component is registered as an object
 * that Beaver Builder clones per node (`clone_instance`), so the definition
 * travels with the instance. Only ever loaded from inside the adapter's `init`
 * callback.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Brand;
use Uniblocks\Engine\Features;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Product;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

/**
 * Beaver Builder module generated from a component definition.
 */
class Beaver_Module extends \FLBuilderModule {

	/**
	 * Prefix of the module's setting names, keeping property names clear of
	 * Beaver Builder's own node settings (`type`, `id`, `class`, `animation`, ...).
	 *
	 * @var string
	 */
	private const PREFIX = 'uniblocks_';

	/**
	 * Names of the product settings (filled when the fields are built).
	 *
	 * @var array
	 */
	private static array $products = array();

	/**
	 * Beaver Builder field type per property type.
	 *
	 * @var array
	 */
	private const FIELD_TYPES = array(
		'text'     => 'text',
		'richtext' => 'editor',
		'code'     => 'code',
		'boolean'  => 'select',
		'select'   => 'select',
		'color'    => 'color',
		'repeater' => 'form',
		'number'   => 'unit',
		'link'     => 'link',
		'image'    => 'photo',
		'icon'     => 'select',
		'media'    => 'video',
		// Beaver Builder Lite 2.11.2.2: `multiple-photos` stores a list of attachment ids (an array, or its JSON). Lite has a `date` and a `time` field but none for both, so a date and time is a text field the normalizer validates.
		'gallery'  => 'multiple-photos',
		'date-time' => 'text',
		// A product is a list of the newest products (no search in Lite); the value is a product id, 0 for the current product.
		'product'  => 'select',
		// Beaver Builder Lite 2.11.2.2: a `select` with `multi-select` is named `<name>[]` and stores an array of the chosen keys ('' when none); the normalizer reads both.
		'pick'     => 'select',
	);

	/**
	 * The only colours a style property may write into Beaver Builder's CSS: a hex colour, `rgb()` / `rgba()` with numeric arguments, or `var()` of a plain custom property.
	 *
	 * @var string
	 */
	private const COLOR = '/^(?:#(?:[\da-f]{3,4}|[\da-f]{6}|[\da-f]{8})|rgba?\(\s*[\d.]+%?(?:\s*,\s*[\d.]+%?){2,3}\s*\)|var\(\s*--[\w-]+\s*\))$/iD';

	/**
	 * Component definition.
	 *
	 * @var array
	 */
	private $definition;

	/**
	 * Render callable Beaver Builder calls instead of a frontend file; declared here because the base class does not declare it.
	 *
	 * @var callable
	 */
	public $render;

	/**
	 * CSS callable Beaver Builder calls for the instance CSS instead of a `frontend.css.php` file; declared for the versions whose base class does not declare it.
	 *
	 * @var callable
	 */
	public $css_callback;

	/**
	 * Describe the module from its component.
	 *
	 * The callables are static because bound ones would stay tied to the
	 * registered object after Beaver Builder clones it.
	 *
	 * @param array $definition Component definition.
	 */
	public function __construct(array $definition) {
		$this->definition = $definition;
		parent::__construct(array(
			'name'            => $definition['title'] ?? $definition['name'],
			'description'     => $definition['description'] ?? '',
			'category'        => Brand::NAME,
			'icon'            => Icons::component($definition),
			'slug'            => 'uniblocks-' . $definition['name'],
			'partial_refresh' => true,
			// Beaver Builder Lite 2.11.2.2: a module whose `accepts` is not empty is a container module taking any module as a child.
			'accepts'         => empty($definition['slot']) ? array() : 'all',
		));
		$this->clone_instance = true;
		$this->render         = array(self::class, 'render_component');
		$this->css_callback   = array(self::class, 'render_css');
	}

	/**
	 * Register a component's module and the settings form of each of its repeaters.
	 *
	 * The style properties (`cssVar`) get a Style tab of their own, as Beaver Builder's modules have, and those of the engine features (`feature`) an Effects tab.
	 * A tab is registered only when it has properties, so a component never shows an empty one.
	 *
	 * @param array $definition Component definition.
	 * @return void
	 */
	public static function register(array $definition): void {
		$definition['properties'] = Features::for_builder($definition['properties'], Beaver::slug());
		$module  = new self($definition);
		list($content, $style, $effects) = Features::groups($definition['properties']);
		$fields  = static fn(array $properties) => self::fields($properties, $module->slug, self::PREFIX, '.' . Renderer::root_class($definition['name']));
		\FLBuilder::register_module($module, ($content ? self::tabs($module->name, $fields($content)) : array()) + ($style ? self::tabs(__('Style', 'uniblocks'), $fields($style), 'style') : array()) + ($effects ? self::tabs(__('Effects', 'uniblocks'), $fields($effects), 'effects') : array()));
	}

	/**
	 * Put sticky and the hide classes of `visibility` on the `.fl-module` wrapper (filter `fl_builder_module_attributes`), the element that sits in the parent: sticky on the component root, which is as tall as the wrapper, would do nothing, and a hidden root would leave the wrapper's space.
	 *
	 * @param array $attrs  Attributes of the module wrapper.
	 * @param mixed $module Module instance.
	 * @return array
	 */
	public static function wrapper_attributes($attrs, $module) {
		if (!$module instanceof self) return $attrs;
		$extra = Features::wrapper(Beaver_Layout::values(array_intersect_key($module->definition['properties'], Features::WRAPPER), (array) $module->settings, self::PREFIX));
		if (isset($extra['class'])) $attrs['class'] = array_merge((array) ($attrs['class'] ?? array()), explode(' ', $extra['class']));
		if (!empty($extra['style'])) $attrs['style'] = trim(($attrs['style'] ?? '') . ';' . $extra['style'], ';');
		return $attrs;
	}

	/**
	 * Add the component's style and script to the layouts using the module, and in the builder the picker of the audio file field.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		// The builder preview cannot enqueue a feature's helper at render time, so it loads there for every module.
		foreach (array_merge(Assets::handles($this->definition['name'], 'style'), \FLBuilderModel::is_builder_active() ? Assets::feature_styles() : array()) as $handle) $this->add_css($handle);
		foreach (array_merge(Assets::handles($this->definition['name'], 'script'), \FLBuilderModel::is_builder_active() ? Assets::feature_scripts() : array()) as $handle) $this->add_js($handle);
		if (\FLBuilderModel::is_builder_active()) $this->add_js('uniblocks-beaver-audio-field', UNIBLOCKS_URL . 'assets/js/beaver-audio-field.js', array('jquery'), UNIBLOCKS_VERSION, true);
	}

	/**
	 * Render the component of a module instance, with its children for a slot component; its style properties arrive through `render_css()`.
	 *
	 * @param object $settings Node settings.
	 * @param self   $module   Module instance.
	 * @return string
	 */
	public static function render_component($settings, $module): string {
		return Renderer::render($module->definition['name'], Beaver_Layout::values($module->definition['properties'], (array) $settings, self::PREFIX), '', true, empty($module->definition['slot']) ? '' : self::children($module));
	}

	/**
	 * HTML of a slot module's children, as `$content` for its template.
	 *
	 * In the builder they sit in the wrapper Beaver Builder sorts and drops
	 * children into (`render_children_with_wrapper()`, marked
	 * `data-children-wrapper`); on the page they are printed without it.
	 * Slide rule: each child is one `.fl-module`, so each direct child of
	 * `$content` on the page is one child module.
	 *
	 * @param self $module Module instance.
	 * @return string
	 */
	private static function children($module): string {
		ob_start();
		try {
			\FLBuilderModel::is_builder_active() ? $module->render_children_with_wrapper('div', array('class' => 'uniblocks-slot')) : $module->render_children();
		} finally {
			$html = (string) ob_get_clean();
		}
		return $html;
	}

	/**
	 * Print the instance CSS of a module: the style properties (`cssVar`) that have a value, as CSS variables on the component root.
	 *
	 * One rule per Beaver Builder breakpoint that has a value, inside that
	 * breakpoint's media query. The CSS is written here and not through
	 * `FLBuilderCSS::rule()`, which reads a property name holding "image",
	 * "color" or "background" as that kind of value. A number is printed by
	 * the normalizer; a colour only when it matches the allow-list.
	 *
	 * @param self $module Module instance.
	 * @return void
	 */
	public static function render_css($module): void {
		$node = $module->node ?? '';
		if (!is_string($node) || !preg_match('/^[\w-]+$/D', $node)) return;
		$settings = (array) $module->settings;
		foreach (\FLBuilderCSS::get_breakpoints() as $breakpoint) {
			if ($breakpoint && !\FLBuilderModel::get_global_settings()->responsive_enabled) continue;
			$css = array();
			foreach ($module->definition['properties'] as $key => $prop) {
				if (!isset($prop['cssVar'])) continue;
				$value = $settings[self::PREFIX . $key . ($breakpoint ? '_' . $breakpoint : '')] ?? '';
				$color = is_string($value) ? (string) \FLBuilderColor::hex_or_rgb($value) : '';
				$css[] = 'number' === $prop['type'] ? (is_numeric($value) ? Schema::style(array($key => $prop), array($key => $value)) : '') : (preg_match(self::COLOR, $color) ? $prop['cssVar'] . ':' . $color : '');
			}
			if (!($css = array_filter($css))) continue;
			$rule  = '.fl-node-' . $node . ' .' . Renderer::root_class($module->definition['name']) . ' { ' . implode('; ', $css) . '; }';
			$media = \FLBuilderCSS::media_value($breakpoint);
			echo $media ? "@media($media) { $rule }\n" : "$rule\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a node id, a definition's names and allow-listed values.
		}
	}

	/**
	 * Wrap fields in one tab of a settings form.
	 *
	 * @param string $title  Tab title.
	 * @param array  $fields Field map.
	 * @param string $id     Tab id.
	 * @return array
	 */
	private static function tabs(string $title, array $fields, string $id = 'general'): array {
		return array($id => array('title' => $title, 'sections' => array('general' => array('title' => '', 'fields' => $fields))));
	}

	/**
	 * Build one field per property, registering the settings form of each repeater.
	 *
	 * A repeater keeps Beaver Builder's single empty row when it has no default
	 * rows: new rows are cloned from the last one, so a list cannot start empty.
	 * Repeater form ids append `_<property>` to the holding form's id, so they
	 * never equal a module slug (Beaver Builder would swap that module's form).
	 * A number gets a slider only when it has both bounds: Beaver Builder fills
	 * in a missing bound with its own (0 or 100), which the normalizer does not.
	 * A style property (`cssVar`) previews live as that CSS variable on the
	 * component root; a colour may be transparent and a number has a value per
	 * breakpoint. A number whose variable name holds "image" keeps the refresh
	 * preview: Beaver Builder's live preview would wrap its value in `url()`.
	 * A media file is Beaver Builder's video field or, for audio, this plugin's
	 * audio file field (`Beaver::AUDIO_FIELD`): Beaver Builder's only audio
	 * field is a playlist.
	 *
	 * @param array  $properties Property map.
	 * @param string $form       Id of the form holding the fields.
	 * @param string $prefix     Prefix of the field names.
	 * @param string $root       Selector of the component root, for the style properties.
	 * @return array
	 */
	private static function fields(array $properties, string $form, string $prefix = '', string $root = ''): array {
		$fields = array();
		foreach ($properties as $key => $prop) {
			$type    = $prop['type'];
			$label   = $prop['label'] ?? $key;
			$default = $prop['default'] ?? '';
			$nested  = $form . '_' . $key;
			$var     = $prop['cssVar'] ?? '';
			$live    = $var && !('number' === $type && str_contains($var, 'image')) ? array('preview' => array('type' => 'css', 'selector' => $root, 'property' => $var)) : array();
			if ('product' === $type) self::$products[$prefix . $key] = 1;
			if ('repeater' === $type) \FLBuilder::register_settings_form($nested, array('title' => $label, 'tabs' => self::tabs($label, self::fields($prop['fields'], $nested))));
			$fields[$prefix . $key] = match ($type) {
				'boolean'  => array('options' => array('yes' => __('Yes', 'uniblocks'), 'no' => __('No', 'uniblocks')), 'default' => $default ? 'yes' : 'no'),
				'select'   => array('options' => $prop['options']),
				'code'     => array('editor' => 'html'),
				'color'    => array('show_reset' => true) + ($var ? array('show_alpha' => true) : array()),
				'repeater' => array('form' => $nested, 'preview_text' => $prop['titleField'] ?? '', 'multiple' => true, 'default' => $default ?: ''),
				'number'   => array_filter(array('units' => (array) ($prop['unit'] ?? array()), 'slider' => isset($prop['min'], $prop['max']) ? array_intersect_key($prop, array('min' => 1, 'max' => 1, 'step' => 1)) : array(), 'responsive' => (bool) $var)),
				'link'     => array('show_target' => true, 'show_nofollow' => true, 'default' => $default['url'] ?? ''),
				'image'    => array('show_remove' => true, 'default' => $default['id'] ?? ''),
				'icon'     => array('options' => Icons::options()),
				'gallery'  => array('default' => ''),
				'product'  => array('options' => self::class . '::product_options'),
				'pick'     => empty($prop['multiple']) ? array('options' => array('' => '—', 'pick' => array('label' => $label, 'options' => Sources::options($prop['from'])))) : array('options' => Sources::options($prop['from']), 'multi-select' => true),
				'date-time' => array('placeholder' => 'YYYY-MM-DD HH:MM', 'help' => __('Local time of the site, written YYYY-MM-DD HH:MM. Anything else is ignored.', 'uniblocks')),
				'media'    => array('default' => '') + ('audio' === $prop['mime'] ? array('type' => Beaver::AUDIO_FIELD) : array('show_remove' => true)),
				default    => array(),
			} + array('type' => self::FIELD_TYPES[$type], 'label' => $label, 'default' => $default) + (isset($prop['help']) ? array('help' => $prop['help']) : array()) + $live;
		}
		return $fields;
	}

	/**
	 * Options of a product field: `Product::options()` plus every product id saved in the draft layout (also in a repeater row), so Beaver Builder's select never falls back to the first option and overwrites it on save. A saved product is named, or `#id (draft)` when it does not exist. Not covered: a product saved in a template or a global module, or in a module inserted this session before the builder was reloaded.
	 *
	 * @return array Name by id.
	 */
	public static function product_options(): array {
		$options = Product::options();
		if (!$options) return $options;
		$ids  = array();
		$walk = static function ($node) use (&$walk, &$ids) {
			foreach ((array) $node as $key => $value) is_scalar($value) || null === $value ? (isset(self::$products[$key]) && (int) $value > 0 && $ids[(int) $value] = 1) : $walk($value);
		};
		$walk(\FLBuilderModel::get_layout_data('draft'));
		foreach (array_diff_key($ids, $options) as $id => $_) $options[$id] = ($product = wc_get_product($id)) ? $product->get_name() : "#$id (draft)";
		return $options;
	}
}
