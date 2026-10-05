<?php
/**
 * TEST-ONLY stand-ins for the block template functions the canvas uses: `wp_is_block_theme()` answers
 * `uniblocks_block_theme` (default false, a classic theme) and `register_block_template()` records its calls.
 *
 * @package Uniblocks
 */

if (!function_exists('wp_is_block_theme')) { function wp_is_block_theme() { return !empty($GLOBALS['uniblocks_block_theme']); } }
if (!function_exists('register_block_template')) {
	function register_block_template($name, $args = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = array($name, $args);
		return true;
	}
}
