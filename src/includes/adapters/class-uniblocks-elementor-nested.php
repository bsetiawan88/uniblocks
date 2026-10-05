<?php
/**
 * Generic Elementor nested widget for slot components (`"slot": true`).
 *
 * Elementor's nested element API (4.4.2, undocumented): the widget holds one
 * locked Container, which holds any other elements; the component template
 * receives the Container's HTML as `$content`. Registered only while the
 * Container and Nested Elements features are active, and only ever loaded
 * from inside `elementor/widgets/register`.
 *
 * Slide rule: the slot holds this one Container (`.e-con`, full width so
 * without `.e-con-inner`), the element users drop children into; a component
 * that treats each child as an item gives that wrapper `display: contents` in
 * its own CSS, which keeps the Container editable.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

/**
 * Elementor nested widget generated from a slot component definition.
 */
class Elementor_Nested extends \Elementor\Modules\NestedElements\Base\Widget_Nested_Base {

	use Elementor_Controls;

	/**
	 * The one child: a Container the editor creates locked when the widget is added (NestedModelBase::getDefaultChildren).
	 *
	 * @return array[]
	 */
	protected function get_default_children_elements() {
		return array(array('elType' => 'container', 'settings' => Elementor_Layout::slot_settings($this->get_title())));
	}

	/**
	 * No repeater: the slot is the one Container.
	 *
	 * @return string
	 */
	protected function get_default_repeater_title_setting_key() {
		return '';
	}

	/**
	 * Element of `content_template()` the editor puts the Container's view into (NestedViewBase::getChildViewContainer).
	 *
	 * @return string
	 */
	protected function get_default_children_placeholder_selector() {
		return '.uniblocks-slot';
	}

	/**
	 * Print the component with the Container's HTML, printed by Elementor's own `print_child()`, as `$content`.
	 *
	 * @return void
	 */
	protected function render() {
		ob_start();
		try {
			$this->print_child(0);
		} finally {
			$content = (string) ob_get_clean();
		}
		echo Renderer::render($this->definition['name'], $this->values($this->definition['properties']), '', true, $content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the component template; the children by Elementor.
	}

	/**
	 * Editor view: the root class, the component title and the slot, open and inline (a nested widget is rendered by its JavaScript template).
	 *
	 * @return void
	 */
	protected function content_template() {
		printf('<div class="%s"><small>%s</small><div class="uniblocks-slot"></div></div>', esc_attr(Renderer::root_class($this->definition['name'])), esc_html($this->get_title()));
	}
}
