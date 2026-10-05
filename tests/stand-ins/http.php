<?php
/**
 * TEST-ONLY stand-ins for the HTTP API and the transients, so no test ever reaches the network: `wp_safe_remote_get()` records
 * the request and lets the filter `pre_http_request` (false, args, url) answer it, as WordPress does; without an answer the
 * request fails like one on a site without a transport. Transients live in `uniblocks_transients`, and `set_transient()`
 * records its calls. Each function is defined only when WordPress is absent.
 *
 * @package Uniblocks
 */

if (!defined('HOUR_IN_SECONDS')) define('HOUR_IN_SECONDS', 3600);
if (!defined('MB_IN_BYTES')) define('MB_IN_BYTES', 1048576);
if (!class_exists('WP_Error')) {
	class WP_Error {
		public function __construct(private $code = '', private $message = '', private $data = '') {}
	}
}
if (!function_exists('is_wp_error')) {
	function is_wp_error($thing) {
		return $thing instanceof WP_Error;
	}
}
if (!function_exists('wp_safe_remote_get')) {
	function wp_safe_remote_get($url, $args = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		$preempt = apply_filters('pre_http_request', false, $args, $url);
		return false !== $preempt ? $preempt : new WP_Error('http_failure', 'No HTTP transport in the test harness.');
	}
}
if (!function_exists('wp_remote_retrieve_response_code')) {
	// Like WordPress: '' for an error or a response without a code.
	function wp_remote_retrieve_response_code($response) {
		return is_wp_error($response) || !is_array($response['response'] ?? null) ? '' : $response['response']['code'];
	}
}
if (!function_exists('wp_remote_retrieve_body')) {
	// Like WordPress: '' for an error or a response without a body.
	function wp_remote_retrieve_body($response) {
		return is_wp_error($response) || !isset($response['body']) ? '' : $response['body'];
	}
}
if (!function_exists('set_transient')) {
	function set_transient($name, $value, $expiration = 0) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		$GLOBALS['uniblocks_transients'][$name] = $value;
		return true;
	}
}
if (!function_exists('get_transient')) {
	function get_transient($name) {
		return $GLOBALS['uniblocks_transients'][$name] ?? false;
	}
}
if (!function_exists('delete_transient')) {
	function delete_transient($name) {
		unset($GLOBALS['uniblocks_transients'][$name]);
		return true;
	}
}
