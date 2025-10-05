<?php
/**
 * Controls shared by the Elementor widget classes.
 *
 * The definition, identity, assets and controls of a widget generated from a
 * component; its settings become raw values through `Elementor_Layout::values()`. Used by
 * `Elementor_Widget` and by `Elementor_Nested` (slot components); only ever
 * loaded from inside `elementor/widgets/register`.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Brand;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Features;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Product;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

/**
 * Elementor widget members generated from a component definition.
 */
trait Elementor_Controls {

	/**
	 * Component definition.
	 *
	 * @var array
	 */
	private $definition;

	/**
	 * Resolve the component before the parent constructor, which reads `get_name()`.
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Element args; `component` is the component name.
	 * @throws \Exception When the component is unknown; Elementor then skips the element.
	 */
	public function __construct($data = array(), $args = null) {
		$this->definition = Registry::get((string) ($args['component'] ?? ''));
		if (!$this->definition) throw new \Exception('Unknown Uniblocks component.');
		$this->definition['properties'] = Features::for_builder($this->definition['properties'], Elementor::slug());
		parent::__construct($data, $args);
	}

	/**
	 * The raw values of the settings for display: a colour picked from Global Colors (`__globals__`, its own value empty) becomes
	 * its hex through Elementor's own globals endpoint, as Elementor's CSS reads it; a hex with alpha keeps its #rrggbb.
	 *
	 * @param array $properties Property map.
	 * @return array
	 */
	private function values(array $properties): array {
		$settings = $this->get_settings_for_display();
		foreach ((array) ($settings['__globals__'] ?? array()) as $key => $global) if ('color' === ($properties[$key]['type'] ?? '') && $global) $settings[$key] = substr((string) (\Elementor\Plugin::instance()->data_manager_v2->run($global)['value'] ?? ''), 0, 7) ?: ($settings[$key] ?? '');
		return Elementor_Layout::values($properties, $settings);
	}

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'uniblocks-' . $this->definition['name'];
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return $this->definition['title'] ?? $this->definition['name'];
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'uniblocks-icon-' . $this->definition['name'];
	}

	/**
	 * Widget categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array(Brand::SLUG);
	}

	/**
	 * Style handles the widget depends on.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		// A preview cannot enqueue a feature's helper at render time, so it loads there for every widget.
		return array_merge(Assets::handles($this->definition['name'], 'style'), Engine::preview() ? Assets::feature_styles() : array());
	}

	/**
	 * Script handles the widget depends on.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		// A preview cannot enqueue a feature's helper script at render time, so it loads there for every widget.
		return array_merge(Assets::handles($this->definition['name'], 'script'), Engine::preview() ? Assets::feature_scripts() : array());
	}

	/**
	 * Put sticky and the hide classes of `visibility` on the widget wrapper (`_wrapper`), the element that sits in the parent: sticky on the component root, which is as tall as the wrapper, would do nothing, and a hidden root would leave the wrapper's space.
	 *
	 * @return void
	 */
	protected function add_render_attributes() {
		parent::add_render_attributes();
		foreach (Features::wrapper($this->values(array_intersect_key($this->definition['properties'], Features::WRAPPER))) as $name => $value) if ('' !== $value) $this->add_render_attribute('_wrapper', $name, $value);
	}

	/**
	 * Whether Elementor wraps the widget in its inner container, as built-in widgets decide it.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return !\Elementor\Plugin::$instance->experiments->is_feature_active('e_optimized_markup');
	}

	/**
	 * Register a content section holding a control per property, a section in the Style tab for the style properties (`cssVar`) and one in the Advanced tab for those of the engine features (`feature`).
	 * A section is registered only when it has properties, so a component never shows an empty one.
	 *
	 * @return void
	 */
	protected function register_controls() {
		list($content, $style, $effects) = Features::groups($this->definition['properties']);
		// The effects id is prefixed: Elementor's own `section_effects` is its Motion Effects section, whose label ours would replace.
		$sections = array(
			'section_content' => array($this->get_title(), Controls_Manager::TAB_CONTENT, $content),
			'section_style'   => array(__('Style', 'uniblocks'), Controls_Manager::TAB_STYLE, $style),
			'uniblocks_section_effects' => array(__('Uniblocks Effects', 'uniblocks'), Controls_Manager::TAB_ADVANCED, $effects),
		);
		foreach ($sections as $id => list($label, $tab, $properties)) {
			if (!$properties) continue;
			$this->start_controls_section($id, array('label' => $label, 'tab' => $tab));
			self::add_property_controls($this, $properties, '{{WRAPPER}} .' . Renderer::root_class($this->definition['name']));
			$this->end_controls_section();
		}
	}

	/**
	 * Add one control per property, recursing into repeater fields.
	 *
	 * A number shows its unit in the label, a link declares its default new-tab
	 * flag the way Elementor stores it, an icon is a searchable list of names
	 * whose empty first option stands for no icon, and a media file opens the
	 * media library on its kind of file (`media_types`). A style property (`cssVar`)
	 * carries `selectors`, so Elementor writes its value on the component root as
	 * that CSS variable: a colour keeps Global Colors and alpha, a number is
	 * responsive. An empty value writes no rule.
	 *
	 * @param \Elementor\Controls_Stack|Repeater $stack      Widget or repeater receiving the controls.
	 * @param array                              $properties Property map.
	 * @param string                             $root       Selector of the component root, for the style properties.
	 * @return \Elementor\Controls_Stack|Repeater The given stack.
	 */
	private static function add_property_controls($stack, array $properties, string $root = '') {
		foreach ($properties as $id => $prop) {
			$type    = $prop['type'];
			$label   = $prop['label'] ?? $id;
			$default = $prop['default'] ?? '';
			$var     = $prop['cssVar'] ?? '';
			$unit    = 'number' === $type ? $prop['unit'] ?? '' : '';
			$stack->{$var && 'number' === $type ? 'add_responsive_control' : 'add_control'}($id, match ($type) {
				'boolean'  => array('return_value' => 'yes', 'default' => $default ? 'yes' : ''),
				'select'   => array('options' => $prop['options']),
				'code'     => array('language' => 'html'),
				'color'    => $var ? array() : array('alpha' => false, 'global' => array('active' => false)),
				'repeater' => array('fields' => self::add_property_controls(new Repeater(), $prop['fields'])->get_controls(), 'title_field' => isset($prop['titleField']) ? '{{{ ' . $prop['titleField'] . ' }}}' : '', 'default' => $default ?: array()),
				'number'   => array_intersect_key($prop, array('min' => 1, 'max' => 1, 'step' => 1)) + ('' === $unit ? array() : array('label' => "$label ($unit)")),
				'link'     => array('default' => ($default ?: array()) + array('is_external' => empty($default['newTab']) ? '' : 'on')),
				'image'    => array('default' => $default ?: array()),
				'icon'     => array('options' => Icons::options()),
				'gallery'  => array('default' => $default ?: array()),
				'product'  => array('options' => Product::options()),
				'pick'     => empty($prop['multiple']) ? array('options' => array('' => '—') + Sources::options($prop['from'])) : array('options' => Sources::options($prop['from']), 'multiple' => true, 'default' => array()),
				'date-time' => array('picker_options' => array('enableTime' => true, 'time_24hr' => true, 'dateFormat' => 'Y-m-d H:i')),
				'media'    => array('media_types' => array($prop['mime']), 'default' => $default ?: array()),
				default    => array(),
			} + array('type' => Elementor_Widget::CONTROL_TYPES[$type], 'label' => $label, 'default' => $default) + (isset($prop['help']) ? array('description' => $prop['help']) : array()) + ($var ? array('selectors' => array($root => "$var: {{VALUE}}$unit;")) : array()));
		}
		return $stack;
	}
}
