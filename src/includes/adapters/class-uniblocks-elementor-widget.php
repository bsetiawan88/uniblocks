<?php
/**
 * Generic Elementor widget.
 *
 * One class serves every component without a slot: the component name arrives through the
 * constructor args Elementor stores at registration and hands back to every
 * instance. Only ever loaded from inside `elementor/widgets/register`.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Elementor\Controls_Manager;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

/**
 * Elementor widget generated from a component definition.
 */
class Elementor_Widget extends \Elementor\Widget_Base {

	use Elementor_Controls;

	/**
	 * Elementor control type per property type.
	 *
	 * @var array
	 */
	const CONTROL_TYPES = array(
		'text'     => Controls_Manager::TEXT,
		'richtext' => Controls_Manager::WYSIWYG,
		'code'     => Controls_Manager::CODE,
		'boolean'  => Controls_Manager::SWITCHER,
		'select'   => Controls_Manager::SELECT,
		'color'    => Controls_Manager::COLOR,
		'repeater' => Controls_Manager::REPEATER,
		'number'   => Controls_Manager::NUMBER,
		'link'     => Controls_Manager::URL,
		'image'    => Controls_Manager::MEDIA,
		'icon'     => Controls_Manager::SELECT2,
		'media'    => Controls_Manager::MEDIA,
		// Elementor 4.4.2: GALLERY stores a list of { id, url }; DATE_TIME stores the flatpickr text, `Y-m-d H:i` with the picker options of the control.
		'gallery'  => Controls_Manager::GALLERY,
		'date-time' => Controls_Manager::DATE_TIME,
		// A product has no search in free Elementor: a list of the newest products and the saved one; the value is a product id, 0 for the current product.
		'product'  => Controls_Manager::SELECT2,
		// Elementor 4.4.2: SELECT2 with `multiple` stores an array of the chosen keys, without it one key (a string).
		'pick'     => Controls_Manager::SELECT2,
	);

	/**
	 * Print the component; its style properties arrive through the CSS Elementor builds from the controls' `selectors`.
	 *
	 * @return void
	 */
	protected function render() {
		echo Renderer::render($this->definition['name'], $this->values($this->definition['properties']), '', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the component template.
	}
}
