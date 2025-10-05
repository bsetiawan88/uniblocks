<?php
/**
 * Dynamic field: scoped to the public text or number meta of the current post.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

if (!function_exists('get_post_meta')) {
	function get_post_meta($id, $key, $single = false) {
		return $GLOBALS['uniblocks_meta'][$key] ?? '';
	}
}

// Core is_protected_meta(): a leading underscore, or a key a plugin protects through the `is_protected_meta` filter (here `plugin_locked`).
if (!function_exists('is_protected_meta')) {
	function is_protected_meta($key, $type = '') {
		return '_' === $key[0] || ('post' === $type && 'plugin_locked' === $key);
	}
}

if (!function_exists('post_password_required')) {
	function post_password_required($post = null) {
		return !empty($post->post_password);
	}
}

$def = Registry::load(UNIBLOCKS_PATH . 'components/dynamic-field/component.json');
check('dynamic-field: the definition has schemaVersion 1 and all three builders', is_array($def) && 1 === $def['schemaVersion'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && Registry::get('dynamic-field'));
check('dynamic-field defaults: an empty key and label', array('key' => '', 'label' => '') === without_entrance(Schema::normalize($def['properties'], array())));

$GLOBALS['post'] = new WP_Post();
$GLOBALS['post']->ID = 5;
$GLOBALS['uniblocks_meta'] = array('color' => 'a<b', 'count' => 3, 'list' => array('x'), 'flag' => true, 'empty' => '', '_secret' => 'hidden', 'plugin_locked' => 'hidden');
$render = static fn($raw) => Renderer::render('dynamic-field', $raw);

check('dynamic-field: a text meta is escaped and printed with its label', str_contains($render(array('key' => 'color', 'label' => 'Tone')), '>Tone</span> <span class="uniblocks-dynamic-field__value">a&lt;b</span>'));
check('dynamic-field: a number is printed', str_contains($render(array('key' => 'count')), '>3</span>'));
check('dynamic-field: no key, a missing meta or an empty value prints nothing', '' === $render(array()) && '' === $render(array('key' => 'none')) && '' === $render(array('key' => 'empty')));
check('dynamic-field: an array or a boolean is not printed', '' === $render(array('key' => 'list')) && '' === $render(array('key' => 'flag')));
check('dynamic-field: a key that starts with an underscore is not printed', '' === $render(array('key' => '_secret')));
check('dynamic-field: a key a plugin protects through the filter is not printed', '' === $render(array('key' => 'plugin_locked')));

unset($GLOBALS['post'], $GLOBALS['uniblocks_meta']);
check('dynamic-field front end: without a post it prints nothing', '' === $render(array('key' => 'color')));
