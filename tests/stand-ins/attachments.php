<?php
/**
 * TEST-ONLY stand-ins for the media library functions a plugin image import calls: an upload folder in the temp dir and
 * attachments kept in `uniblocks_attachments`, numbered from 1000. Each function is defined only when WordPress is absent.
 *
 * @package Uniblocks
 */

if (!function_exists('wp_upload_dir')) {
	function wp_upload_dir() {
		$path = sys_get_temp_dir() . '/uniblocks-tests-uploads';
		if (!is_dir($path)) mkdir($path, 0777, true);
		return array('path' => $path, 'url' => 'http://example.test/uploads', 'error' => false);
	}
}
if (!function_exists('wp_unique_filename')) {
	function wp_unique_filename($dir, $name) {
		return $name;
	}
}
if (!function_exists('wp_get_mime_types')) {
	// Like WordPress for the image types a layout may use.
	function wp_get_mime_types() {
		return array('jpg|jpeg|jpe' => 'image/jpeg', 'gif' => 'image/gif', 'png' => 'image/png', 'webp' => 'image/webp');
	}
}
if (!function_exists('wp_check_filetype')) {
	// Like WordPress: the extension and the first type whose list of extensions it ends, neither when the type is unknown.
	function wp_check_filetype($file, $mimes = null) {
		foreach ($mimes ?: wp_get_mime_types() as $exts => $type) if (preg_match('!\.(' . $exts . ')$!i', $file, $match)) return array('ext' => $match[1], 'type' => $type);
		return array('ext' => false, 'type' => false);
	}
}
if (!function_exists('wp_insert_attachment')) {
	function wp_insert_attachment($data, $file = false, $parent = 0, $wp_error = false) {
		$id = 1000 + count($GLOBALS['uniblocks_attachments'] ?? array()) + 1;
		$GLOBALS['uniblocks_attachments'][$id] = array('data' => $data, 'file' => $file);
		return $id;
	}
}
if (!function_exists('wp_delete_file')) {
	function wp_delete_file($file) {
		if (is_file($file)) unlink($file);
	}
}
if (!function_exists('wp_generate_attachment_metadata')) {
	function wp_generate_attachment_metadata($id, $file) {
		return array('file' => basename($file));
	}
}
if (!function_exists('wp_update_attachment_metadata')) {
	function wp_update_attachment_metadata($id, $meta) {
		return true;
	}
}
