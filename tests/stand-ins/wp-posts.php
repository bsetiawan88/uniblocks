<?php
/**
 * Shared WordPress stand-ins for the post and error helpers that several engine and adapter tests call
 * (WP_Error, is_wp_error(), get_post_field(), get_post_type_object(), post_type_supports(), wp_check_post_lock()).
 * Each one is defined only when the runner has not defined it. Test-only.
 *
 * @package Uniblocks
 */

if (!class_exists('WP_Error')) {
	class WP_Error {
		public function __construct(private $code = '', private $message = '', private $data = '') {}
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}
if (!function_exists('is_wp_error')) {
	function is_wp_error($thing) {
		return $thing instanceof WP_Error;
	}
}
if (!function_exists('get_post_type_object')) {
	// Pages and products, with the capabilities WordPress maps for them.
	function get_post_type_object($type) {
		$caps = array('page' => 'pages', 'product' => 'products')[$type] ?? null;
		return $caps ? (object) array('name' => $type, 'cap' => (object) array('edit_posts' => "edit_$caps", 'create_posts' => "edit_$caps")) : null;
	}
}
if (!function_exists('post_type_supports')) {
	function post_type_supports($type, $feature) {
		return 'attachment' !== $type;
	}
}
if (!function_exists('wp_check_post_lock')) {
	// The id of the other user who holds the lock, or false.
	function wp_check_post_lock($post) {
		return $GLOBALS['uniblocks_post_lock'] ?? false;
	}
}
if (!function_exists('get_post_field')) {
	function get_post_field($field, $post = null, $context = 'display') {
		return $GLOBALS['uniblocks_post_content'] ?? '';
	}
}
