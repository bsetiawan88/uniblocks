<?php
/**
 * Stand-ins for the theme functions the parent theme palette reads (`wp_get_theme()`, `get_theme_support()`, `wp_json_file_decode()`).
 *
 * @package Uniblocks
 */

if (!defined('WPINC')) define('WPINC', 'wp-includes');
if (!function_exists('wp_json_file_decode')) { function wp_json_file_decode($file) { return array('settings' => array('color' => array('palette' => array(array('name' => 'Color name of the theme'))))); } }
if (!function_exists('translate_settings_using_i18n_schema')) {
	function translate_settings_using_i18n_schema($schema, $settings, $domain) {
		foreach ($settings['settings']['color']['palette'] as &$entry) $entry['name'] = "[$domain]" . $entry['name'];
		return $settings;
	}
}
if (!function_exists('get_theme_support')) { function get_theme_support($feature) { return false; } }
if (!class_exists('uniblocks_Test_Theme')) {
	class uniblocks_Test_Theme {
		public function parent() { return $this; }
		public function get_file_path($file) { return $GLOBALS['uniblocks_parent_theme_file']; }
		public function get($key) { return 'parent-domain'; }
	}
	function wp_get_theme() { return new uniblocks_Test_Theme(); }
}
