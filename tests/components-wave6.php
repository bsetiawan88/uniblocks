<?php
/**
 * Wave 6 batches 1 and 2: the definitions, the normalized defaults, the registration and the slot front end of popup, off-canvas and content carousel.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$all   = array('gutenberg', 'elementor', 'beaver');
$wave6 = array('popup' => 'dialog', 'off-canvas' => 'dialog', 'content-carousel' => 'carousel');

foreach ($wave6 as $name => $helper) {
	$def   = Registry::load(UNIBLOCKS_PATH . 'components/' . $name . '/component.json');
	$props = is_array($def) ? $def['properties'] : array();
	$norm  = Schema::normalize($props, array());

	check($name . ': the definition has schemaVersion 1, a slot, its helper and all builders', is_array($def) && 1 === $def['schemaVersion'] && 'interactive' === $def['category'] && $all === $def['builders'] && true === $def['slot'] && array($helper) === $def['helpers'] && empty($def['query']));
	check($name . ' defaults: every property is normalized to its default', array() !== $props && array_keys($props) === array_keys($norm) && $norm === Schema::normalize($props, $norm) && array() === array_filter($props, static fn($prop, $key) => array_key_exists('default', $prop) && $prop['default'] !== $norm[$key], ARRAY_FILTER_USE_BOTH));
	check($name . ' front end: an empty slot prints nothing', '' === Renderer::render($name) && '' === Renderer::render($name, array(), '', false, "  \n"));
}

$popup = Schema::normalize(Registry::get('popup')['properties'], array());
check('popup defaults: the trigger is a button and the repeat is once per session', 'button' === $popup['trigger'] && 'session' === $popup['repeat']);
check('off-canvas defaults: the panel slides in from the right', 'right' === Schema::normalize(Registry::get('off-canvas')['properties'], array())['side']);
check('wave 6 gate: all 3 components are registered', array() === array_filter(array_keys($wave6), static fn($name) => !Registry::get($name)));
