<?php
/**
 * TEST-ONLY stand-ins for the post meta functions: one meta store, `uniblocks_meta`, keyed by meta key for every post,
 * as in `tests/stand-ins/elementor-documents.php` and `tests/post-dynamic-field.php`. Like WordPress, which unserializes
 * the stored value, a read gives a fresh copy: objects in it are not the stored ones. `get_post_type()` answers
 * `uniblocks_post_type` (default `page`) for every post.
 *
 * @package Uniblocks
 */

if (!function_exists('get_post_meta')) {
	function get_post_meta($id, $key, $single = false) {
		return unserialize(serialize($GLOBALS['uniblocks_meta'][$key] ?? ''));
	}
}
if (!function_exists('update_post_meta')) {
	function update_post_meta($id, $key, $value) {
		$GLOBALS['uniblocks_meta'][$key] = $value;
		return true;
	}
}
if (!function_exists('get_post_type')) { function get_post_type($post = null) { return $GLOBALS['uniblocks_post_type'] ?? 'page'; } }
