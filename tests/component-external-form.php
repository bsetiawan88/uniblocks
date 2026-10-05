<?php
/**
 * External form component tests (R43): the definition, and nothing printed for a value that is not one shortcode or whose
 * tag is not registered (no HTML, script or second shortcode ever reaches do_shortcode()).
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

if (!function_exists('shortcode_exists')) {
	function shortcode_exists($tag) {
		return isset($GLOBALS['shortcode_tags'][$tag]);
	}
}
$GLOBALS['shortcode_tags'] = array('contact-form-7' => '__return_empty_string');
$render = static fn(string $code) => Renderer::render('external-form', array('shortcode' => $code));
check('external form: the definition loads for the three builders with its text property', 'text' === (Registry::get('external-form')['properties']['shortcode']['type'] ?? '') && isset(Registry::for_builder('gutenberg')['external-form'], Registry::for_builder('elementor')['external-form'], Registry::for_builder('beaver')['external-form']));
check('external form: empty, no brackets, a script, two shortcodes, an enclosing one, a closing tag or an unregistered tag print nothing', array() === array_filter(array('', 'contact-form-7 id="1"', '[contact-form-7 id="1"><script>alert(1)</script>]', '[contact-form-7 id="1"][contact-form-7 id="2"]', '[contact-form-7]x[/contact-form-7]', '[/contact-form-7]', '[wpforms id="1"]'), static fn($code) => '' !== $render($code)));
unset($GLOBALS['shortcode_tags']);
