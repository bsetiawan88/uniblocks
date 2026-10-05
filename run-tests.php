<?php
/**
 * Test runner for Uniblocks.
 *
 * Covers the release metadata and
 * coding rules, then runs every
 * `tests/*.php` file (engine and adapters), without a full WordPress bootstrap.
 * The Elementor and Beaver Builder adapters run against the stand-ins of
 * `tests/stand-ins/builders.php`.
 *
 * Test state lives in globals: `uniblocks_calls` records the calls of the
 * registering, enqueueing and reporting stubs as [function => argument lists],
 * `uniblocks_hooks` records hooks as [hook => [priority => callbacks]],
 * `uniblocks_is_admin` and `uniblocks_user_can` answer `is_admin()` and
 * `current_user_can()` (a closure gets the capability and its arguments), `uniblocks_mark_i18n` makes `__()` return
 * "[domain]text" so a test can see what was translated, and
 * `uniblocks_attachment_image` is the markup `wp_get_attachment_image()`
 * returns and `uniblocks_attachment_url` the URL `wp_get_attachment_url()`
 * returns ('' stands for an attachment that does not exist), and
 * `uniblocks_permalink` and `uniblocks_title` are what `get_permalink()`
 * and `get_the_title()` return (false and '' stand for a request without a post).
 *
 * @package Uniblocks
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('ABSPATH', __DIR__ . '/');
define('UNIBLOCKS_VERSION', '0.1.0');
define('UNIBLOCKS_PATH', __DIR__ . '/src/');
define('UNIBLOCKS_URL', 'https://example.test/wp-content/plugins/uniblocks/');

$GLOBALS['uniblocks_options']   = array();
$GLOBALS['uniblocks_calls']     = array();
$GLOBALS['uniblocks_hooks']     = array();
$GLOBALS['uniblocks_is_admin']  = false;
$GLOBALS['uniblocks_user_can']  = true;
$GLOBALS['uniblocks_mark_i18n'] = false;
$GLOBALS['uniblocks_attachment_image'] = '';
$GLOBALS['uniblocks_attachment_url']   = '';
$GLOBALS['uniblocks_permalink'] = false;
$GLOBALS['uniblocks_title']     = '';
$GLOBALS['uniblocks_home_url']  = 'https://example.test';

if (!function_exists('get_option')) {
	function get_option($name, $default = false) {
		return array_key_exists($name, $GLOBALS['uniblocks_options']) ? $GLOBALS['uniblocks_options'][$name] : $default;
	}
}
if (!function_exists('update_option')) {
	function update_option($name, $value) {
		$GLOBALS['uniblocks_options'][$name] = $value;
		return true;
	}
}
if (!function_exists('delete_option')) {
	function delete_option($name) {
		unset($GLOBALS['uniblocks_options'][$name]);
		return true;
	}
}
if (!function_exists('add_menu_page')) {
	function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return false;
	}
}
if (!function_exists('add_action')) {
	function add_action($hook, $callback, $priority = 10, $args = 1) {
		return add_filter($hook, $callback, $priority, $args);
	}
}
if (!function_exists('add_filter')) {
	function add_filter($hook, $callback, $priority = 10, $args = 1) {
		$GLOBALS['uniblocks_hooks'][$hook][$priority][] = $callback;
		$GLOBALS['uniblocks_hook_args'][$hook][$priority][] = $args;
		return true;
	}
}
if (!function_exists('do_action')) {
	// Like WordPress: runs the callbacks hooked to the action in priority order; the call is recorded.
	function do_action($hook, ...$args) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		$hooks = $GLOBALS['uniblocks_hooks'][$hook] ?? array();
		ksort($hooks);
		foreach ($hooks as $callbacks) foreach ($callbacks as $callback) $callback(...$args);
	}
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') {
		return $GLOBALS['uniblocks_mark_i18n'] ? "[$domain]$text" : $text;
	}
}
if (!function_exists('esc_html__')) {
	function esc_html__($text, $domain = 'default') {
		return $text;
	}
}
if (!function_exists('esc_attr')) {
	function esc_attr($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}
if (!function_exists('esc_attr_e')) {
	function esc_attr_e($text, $domain = 'default') {
		echo esc_attr(__($text, $domain));
	}
}
if (!function_exists('esc_html')) {
	function esc_html($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}
if (!function_exists('wp_unslash')) {
	function wp_unslash($v) {
		return is_string($v) ? stripslashes($v) : $v;
	}
}
if (!function_exists('sanitize_key')) {
	function sanitize_key($key) {
		return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
	}
}
if (!function_exists('sanitize_title')) {
	function sanitize_title($title) {
		return trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $title)), '-');
	}
}
if (!function_exists('get_bloginfo')) {
	function get_bloginfo($show = '') {
		return '6.8';
	}
}
if (!function_exists('_doing_it_wrong')) {
	function _doing_it_wrong($function_name, $message, $version) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
	}
}
if (!function_exists('wp_register_style')) {
	function wp_register_style($handle, $src, $deps = array(), $ver = false, $media = 'all') {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('apply_filters')) {
	function apply_filters($hook, $value, ...$args) {
		foreach ($GLOBALS['uniblocks_hooks'][$hook] ?? array() as $callbacks) foreach ($callbacks as $callback) $value = $callback($value, ...$args);
		return $value;
	}
}
if (!class_exists('WP_Post', false)) {
	class WP_Post {
		public $ID = 0;
		public $post_type = 'product';
		public $post_status = 'publish';
		public $post_password = '';
	}
}
if (!function_exists('get_post')) {
	// Like WordPress: no id is the global post; an id is a product post of that id.
	function get_post($id = null) {
		if (null === $id) return $GLOBALS['post'] ?? null;
		$post     = new WP_Post();
		$post->ID = $id;
		return $post;
	}
}
// Post engine stand-ins: `uniblocks_singular`, `uniblocks_in_loop` and `uniblocks_posts` (what get_posts() returns); `get_post_types()` comes from tests/engine-e4.php, which runs first.
if (!function_exists('is_singular')) {
	function is_singular() {
		return !empty($GLOBALS['uniblocks_singular']);
	}
}
if (!function_exists('is_archive')) {
	function is_archive() {
		return false;
	}
}
if (!function_exists('in_the_loop')) {
	function in_the_loop() {
		return !empty($GLOBALS['uniblocks_in_loop']);
	}
}
if (!function_exists('is_post_publicly_viewable')) {
	function is_post_publicly_viewable($post) {
		return 'publish' === $post->post_status;
	}
}
if (!function_exists('get_posts')) {
	function get_posts($args = array()) {
		return $GLOBALS['uniblocks_posts'] ?? array();
	}
}
if (!function_exists('setup_postdata')) {
	function setup_postdata($post) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('wp_reset_postdata')) {
	function wp_reset_postdata() {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
	}
}
if (!function_exists('wp_script_is')) {
	function wp_script_is($handle, $status = 'enqueued') {
		return in_array($handle, $GLOBALS['uniblocks_registered_scripts'] ?? array(), true);
	}
}
if (!function_exists('wp_register_script')) {
	function wp_register_script($handle, $src, $deps = array(), $ver = false, $args = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('wp_enqueue_style')) {
	function wp_enqueue_style($handle) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
	}
}
if (!function_exists('wp_add_inline_style')) {
	function wp_add_inline_style($handle, $css) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('wp_enqueue_script')) {
	function wp_enqueue_script($handle) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
	}
}
if (!function_exists('wp_add_inline_script')) {
	function wp_add_inline_script($handle, $data, $position = 'after') {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('wp_set_script_translations')) {
	function wp_set_script_translations($handle, $domain = 'default', $path = '') {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('register_block_type')) {
	function register_block_type($block_type, $args = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}
if (!function_exists('get_block_wrapper_attributes')) {
	// Like WordPress: the extra class comes first, then the block's own class; every value is escaped.
	function get_block_wrapper_attributes($extra_attributes = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		$extra_attributes['class'] = trim(($extra_attributes['class'] ?? '') . ' wp-block-test');
		return implode(' ', array_map(static fn($name, $value) => $name . '="' . esc_attr($value) . '"', array_keys($extra_attributes), $extra_attributes));
	}
}
if (!function_exists('wp_json_encode')) {
	function wp_json_encode($value, $flags = 0, $depth = 512) {
		return json_encode($value, $flags, $depth);
	}
}
if (!function_exists('is_admin')) {
	function is_admin() {
		return $GLOBALS['uniblocks_is_admin'];
	}
}
if (!function_exists('current_user_can')) {
	// A closure in `uniblocks_user_can` answers per capability and arguments (such as a post id).
	function current_user_can($capability, ...$args) {
		return $GLOBALS['uniblocks_user_can'] instanceof Closure ? $GLOBALS['uniblocks_user_can']($capability, ...$args) : $GLOBALS['uniblocks_user_can'];
	}
}
if (!function_exists('sanitize_text_field')) {
	// Like WordPress: escape a stray "<", drop tags (and the content of script/style), collapse whitespace, drop percent-encoded octets.
	function sanitize_text_field($str) {
		$str = preg_replace_callback('%<[^>]*?((?=<)|>|$)%', static fn($match) => false === strpos($match[0], '>') ? esc_html($match[0]) : $match[0], (string) $str);
		$str = trim(preg_replace('/[\r\n\t ]+/', ' ', strip_tags(preg_replace('@<(script|style)[^>]*?>.*?</\1>@si', '', $str))));
		while (preg_match('/%[a-f0-9]{2}/i', $str, $match)) $str = trim(preg_replace('/ +/', ' ', str_replace($match[0], '', $str)));
		return $str;
	}
}
if (!function_exists('wp_kses_post')) {
	// Like WordPress: keep post markup, drop every other tag (its text stays), event handler attributes and script protocols.
	function wp_kses_post($html) {
		$html = strip_tags((string) $html, array('a', 'abbr', 'b', 'blockquote', 'br', 'cite', 'code', 'del', 'div', 'em', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'ins', 'li', 'ol', 'p', 'pre', 's', 'small', 'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'th', 'thead', 'tr', 'u', 'ul'));
		return preg_replace_callback('/<[a-z][^>]*>/i', static fn($tag) => preg_replace(array('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]*)/i', '/\b(href|src)(\s*=\s*["\']?)\s*(javascript|vbscript|data):/i'), array('', '$1$2'), $tag[0]), $html);
	}
}
if (!function_exists('force_balance_tags')) {
	// Like WordPress: a closing tag that closes nothing is dropped, one for an outer tag closes the inner ones first, tags still open at the end are closed; void tags stand alone.
	function force_balance_tags($text) {
		$stack = array();
		$html  = preg_replace_callback('#<(/?)([a-z][a-z0-9]*)\b[^>]*?(/?)>#i', static function ($tag) use (&$stack) {
			$name = strtolower($tag[2]);
			if ($tag[3] || in_array($name, array('area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'), true)) return $tag[1] ? '' : $tag[0];
			if (!$tag[1]) return ($stack[] = $name) ? $tag[0] : '';
			$at = array_keys($stack, $name, true);
			return $at ? implode('', array_map(static fn($open) => "</$open>", array_reverse(array_splice($stack, end($at))))) : '';
		}, (string) $text);
		return $html . implode('', array_map(static fn($open) => "</$open>", array_reverse($stack)));
	}
}
if (!function_exists('sanitize_hex_color')) {
	function sanitize_hex_color($color) {
		if ('' === $color) return '';
		return preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color) ? $color : null;
	}
}
if (!function_exists('esc_url_raw')) {
	// Like WordPress: drop illegal characters, default to http://, return '' for a protocol that is not allowed.
	function esc_url_raw($url, $protocols = null) {
		$url = preg_replace('|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', ltrim((string) $url));
		if ('' === $url) return '';
		if (false === strpos($url, ':') && !in_array($url[0], array('/', '#', '?'), true)) $url = 'http://' . $url;
		return preg_match('/^([^\/?#]*):/', $url, $scheme) && !in_array(strtolower($scheme[1]), $protocols ?: array('http', 'https', 'ftp', 'ftps', 'mailto', 'tel', 'sms'), true) ? '' : $url;
	}
}
if (!function_exists('esc_url')) {
	// Like WordPress: the raw URL with "&" and "'" as entities.
	function esc_url($url, $protocols = null) {
		return str_replace(array('&', "'"), array('&#038;', '&#039;'), esc_url_raw($url, $protocols));
	}
}
if (!function_exists('absint')) {
	function absint($maybeint) {
		return abs((int) $maybeint);
	}
}
if (!function_exists('wp_get_attachment_image')) {
	function wp_get_attachment_image($attachment_id, $size = 'thumbnail', $icon = false, $attr = '') {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return $GLOBALS['uniblocks_attachment_image'];
	}
}
if (!function_exists('wp_get_attachment_url')) {
	// Like WordPress: false for an attachment that does not exist.
	function wp_get_attachment_url($attachment_id = 0) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return $GLOBALS['uniblocks_attachment_url'] ?: false;
	}
}
if (!function_exists('wpautop')) {
	// Like WordPress: one <p> per blank-line separated chunk, <br /> for a single line break, block-level chunks left alone.
	function wpautop($text, $br = true) {
		if ('' === trim((string) $text)) return '';
		$html = '';
		foreach (preg_split('/\n\s*\n/', trim(str_replace(array("\r\n", "\r"), "\n", $text))) as $chunk) $html .= (preg_match('!^</?(address|blockquote|div|dl|figure|h[1-6]|hr|ol|p|pre|table|ul)[\s/>]!i', $chunk) ? $chunk : '<p>' . ($br ? str_replace("\n", "<br />\n", $chunk) : $chunk) . '</p>') . "\n";
		return $html;
	}
}
if (!function_exists('tag_escape')) {
	function tag_escape($tag_name) {
		return strtolower(preg_replace('/[^a-zA-Z0-9-_:]/', '', $tag_name));
	}
}
if (!function_exists('home_url')) {
	// Like WordPress: the site address plus the path; `uniblocks_home_url` sets the address of the test.
	function home_url($path = '') {
		return ($GLOBALS['uniblocks_home_url'] ?? 'https://example.test') . $path;
	}
}
if (!function_exists('get_permalink')) {
	function get_permalink() {
		return $GLOBALS['uniblocks_permalink'];
	}
}
if (!function_exists('get_the_title')) {
	function get_the_title() {
		return $GLOBALS['uniblocks_title'];
	}
}
if (!function_exists('set_url_scheme')) {
	// Like WordPress on a request that is not secure: the URL with the http scheme.
	function set_url_scheme($url, $scheme = null) {
		return preg_replace('#^\w+://#', 'http://', (string) $url);
	}
}
if (!function_exists('wp_strip_all_tags')) {
	// Like WordPress: drop script and style elements with their content, then every tag.
	function wp_strip_all_tags($text) {
		return trim(strip_tags(preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text)));
	}
}
if (!function_exists('number_format_i18n')) {
	// Like WordPress in English: thousands separated by a comma, decimals by a point.
	function number_format_i18n($number, $decimals = 0) {
		return number_format((float) $number, absint($decimals));
	}
}
if (!function_exists('wp_unique_id')) {
	// Like WordPress: the prefix and a counter that rises with every call.
	function wp_unique_id($prefix = '') {
		static $id = 0;
		return $prefix . ++$id;
	}
}
if (!function_exists('wp_timezone')) {
	// A site set to UTC.
	function wp_timezone() {
		return new DateTimeZone('UTC');
	}
}
if (!function_exists('is_email')) {
	function is_email($email) {
		return false !== filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
	}
}
if (!function_exists('_n')) {
	// Like WordPress in English: the singular for one, the plural for any other number.
	function _n($single, $plural, $number, $domain = 'default') {
		return __(1 === (int) $number ? $single : $plural, $domain);
	}
}

require __DIR__ . '/vendor/autoload.php';


$failures = array();

/**
 * Drop the entrance feature's properties from a property map or value list, for tests of a component's own properties.
 *
 * @param array $map Keyed by property name.
 * @return array
 */
function without_entrance(array $map) {
	return array_diff_key($map, array_flip(array('entrance', 'entranceDelay', 'entranceDuration', 'tooltipText', 'tooltipPosition', 'sticky', 'stickyOffset', 'visibility')));
}

/**
 * Record one assertion.
 *
 * @param string $label     Check label.
 * @param bool   $condition Result.
 * @return void
 */
function check($label, $condition) {
	global $failures;
	if ($condition) {
		echo "PASS  {$label}\n";
		return;
	}
	$failures[] = $label;
	echo "FAIL  {$label}\n";
}

// A PHP warning, notice or deprecation raised from here on fails the run.
set_error_handler(static function ($level, $message, $file, $line) {
	if (!(error_reporting() & $level)) return false;
	check("no PHP error ($message in $file:$line)", false);
	return true;
});


$sticky = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/sticky.css');
check('sticky top clears the admin bar (32px, 46px under 783px)', false !== strpos($sticky, 'var(--uniblocks-sticky-admin, 0px)') && false !== strpos($sticky, 'body.admin-bar { --uniblocks-sticky-admin: 32px; }') && false !== strpos($sticky, '--uniblocks-sticky-admin: 46px'));

// Release metadata and coding rules.
$main = (string) file_get_contents(__DIR__ . '/src/uniblocks.php');
$readme = (string) file_get_contents(__DIR__ . '/src/readme.txt');
$package = json_decode((string) file_get_contents(__DIR__ . '/package.json'), true);
check('header version matches constant', 1 === preg_match('/\* Version: 0\.1\.0/', $main) && false !== strpos($main, "define('UNIBLOCKS_VERSION', '0.1.0')"));
check('readme stable tag matches', false !== strpos($readme, 'Stable tag: 0.1.0'));
check('package.json version matches', '0.1.0' === ($package['version'] ?? ''));
check('text domain header', false !== strpos($main, 'Text Domain: uniblocks'));
$too_long = array();
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/src', FilesystemIterator::SKIP_DOTS));
foreach ($files as $item) if ($item->isFile() && count(file($item->getPathname())) > 700) $too_long[] = $item->getFilename();
check('no source file exceeds 700 lines', array() === $too_long);

// The plugin ships no layout image: a plugin image (Layouts::ASSET) exists only for the run, removed again at shutdown.
define('UNIBLOCKS_TEST_IMAGE', UNIBLOCKS_PATH . 'assets/layouts/zz-test/hero.svg');
if (!is_dir(dirname(UNIBLOCKS_TEST_IMAGE))) mkdir(dirname(UNIBLOCKS_TEST_IMAGE), 0777, true);
copy(__DIR__ . '/tests/fixtures/plugin-image.svg', UNIBLOCKS_TEST_IMAGE);
register_shutdown_function(static function () {
	@unlink(UNIBLOCKS_TEST_IMAGE);
	@rmdir(dirname(UNIBLOCKS_TEST_IMAGE));
	@rmdir(dirname(UNIBLOCKS_TEST_IMAGE, 2));
});

// Stand-ins for the Elementor and Beaver Builder symbols their adapters extend and call; test-only, the plugin never loads them.
require __DIR__ . '/tests/stand-ins/builders.php';
// Post meta and block parser stand-ins: loaded before the adapter tests, as the removed abilities tests loaded them.
require_once __DIR__ . '/tests/stand-ins/post-meta.php';
require_once __DIR__ . '/tests/stand-ins/blocks.php';
require_once __DIR__ . '/tests/stand-ins/wp-posts.php';

// Engine and adapters: every tests/*.php in name order (glob() sorts), each in its own scope.
foreach (glob(__DIR__ . '/tests/*.php') as $test) (static fn() => require $test)();

if (!empty($failures)) {
	echo "\n" . count($failures) . " check(s) failed.\n";
	exit(1);
}

echo "\nALL CHECKS PASSED\n";
