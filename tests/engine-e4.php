<?php
/**
 * Engine stage E4 tests: the `pick` type, the `"query"` merge and the limits of `Query::args()`.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Query;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Sources;

if (!class_exists('WP_Term')) {
	class WP_Term {
		public $term_id;
		public $taxonomy;
		public function __construct(int $id, string $taxonomy) {
			$this->term_id  = $id;
			$this->taxonomy = $taxonomy;
		}
	}
}
if (!function_exists('get_post_types')) {
	function get_post_types($args = array(), $output = 'names') {
		return array_map(static fn($name) => (object) array('label' => ucfirst($name), 'labels' => (object) array('singular_name' => ucfirst($name))), array('post' => 'post', 'page' => 'page', 'attachment' => 'attachment'));
	}
}
if (!function_exists('get_taxonomies')) {
	function get_taxonomies($args = array(), $output = 'names') {
		return array('category' => (object) array('label' => 'Categories'), 'post_tag' => (object) array('label' => 'Tags'));
	}
}
if (!function_exists('get_term')) {
	function get_term($id) {
		return array(5 => new WP_Term(5, 'category'), 6 => new WP_Term(6, 'post_tag'), 7 => new WP_Term(7, 'hidden_tax'))[$id] ?? null;
	}
}
if (!function_exists('get_queried_object_id')) {
	function get_queried_object_id() {
		return 42;
	}
}

$load = static function (array $definition) {
	$dir = UNIBLOCKS_PATH . 'components/zz-e4-scratch/';
	mkdir($dir);
	file_put_contents($dir . 'render.php', '<?php');
	file_put_contents($dir . 'component.json', json_encode($definition + array('name' => 'zz-e4-scratch')));
	$GLOBALS['uniblocks_calls'] = array();
	$loaded = Registry::load($dir . 'component.json');
	array_map('unlink', glob($dir . '*'));
	rmdir($dir);
	return $loaded ?? ($GLOBALS['uniblocks_calls']['_doing_it_wrong'][0][1] ?? '(skipped without a report)');
};

// Registry.
check('e4 registry: pick is a supported type', in_array('pick', Registry::TYPES, true));
check('e4 registry: a pick needs a known from and a boolean multiple', is_array($load(array('properties' => array('m' => array('type' => 'pick', 'from' => 'menus'))))) && str_contains($load(array('properties' => array('m' => array('type' => 'pick', 'from' => 'users')))), 'from that is not one of') && str_contains($load(array('properties' => array('m' => array('type' => 'pick')))), 'from that is not one of') && str_contains($load(array('properties' => array('m' => array('type' => 'pick', 'from' => 'terms', 'multiple' => 'yes')))), 'multiple'));
check('e4 registry: a pick has no default but empty', is_array($load(array('properties' => array('m' => array('type' => 'pick', 'from' => 'terms', 'multiple' => true, 'default' => array()))))) && str_contains($load(array('properties' => array('m' => array('type' => 'pick', 'from' => 'menus', 'default' => 3)))), 'default that is not empty'));
$merged = $load(array('query' => true, 'properties' => array('count' => array('type' => 'number', 'default' => 3), 'columns' => array('type' => 'number'))));
check('e4 registry: query true merges the query properties, own properties replace theirs', is_array($merged) && array_keys(Query::PROPERTIES) === array_slice(array_keys($merged['properties']), 0, count(Query::PROPERTIES)) && 3 === $merged['properties']['count']['default'] && isset($merged['properties']['columns']));
check('e4 registry: query must be a boolean, and false merges nothing', str_contains($load(array('query' => 'yes', 'properties' => array())), 'query is not true or false') && array() === without_entrance($load(array('query' => false, 'properties' => array()))['properties']));

// Schema.
$pick = static fn(string $from, $raw, bool $multiple = false) => Schema::normalize(array('p' => array('type' => 'pick', 'from' => $from, 'multiple' => $multiple)), array('p' => $raw))['p'];
check('e4 schema: an id source is a positive int, else 0', 12 === $pick('menus', '12') && 12 === $pick('terms', 12) && 0 === $pick('menus', -1) && 0 === $pick('menus', '<script>') && 0 === $pick('menus', array(3)) && 0 === $pick('menus', true) && 0 === $pick('menus', 1.5) && 0 === $pick('menus', null));
check('e4 schema: a key source is a plain key string, else empty', 'sidebar-1' === $pick('sidebars', 'sidebar-1') && 'post' === $pick('post-types', 'post') && '' === $pick('taxonomies', '<script>') && '' === $pick('sidebars', array('a')) && '' === $pick('post-types', 'a b') && '' === $pick('post-types', null));
check('e4 schema: a form is plugin:id', 'cf7:12' === $pick('forms', 'cf7:12') && '' === $pick('forms', 'cf7:0') && '' === $pick('forms', '12') && '' === $pick('forms', 'cf7:12"><'));
check('e4 schema: a multiple pick is a list of distinct valid values', array(3, 5) === $pick('terms', array('3', 5, 3, -1, '<script>', array(7), 'x'), true) && array() === $pick('terms', '', true) && array() === $pick('terms', null, true) && array(4) === $pick('terms', '4', true) && 100 === count($pick('terms', range(1, 150), true)));
check('e4 schema: the query post type defaults to post', 'post' === Schema::normalize(array('t' => Query::PROPERTIES['postType']), array())['t']);

// Query::args(): only published, public, password-free posts, whatever the props say.
$props = static fn(array $raw = array()) => Schema::normalize(Query::PROPERTIES, $raw);
$args  = Query::args($props());
check('e4 query: published posts without password, sticky ignored, no found rows without pagination', 'post' === $args['post_type'] && 'publish' === $args['post_status'] && false === $args['has_password'] && true === $args['ignore_sticky_posts'] && true === $args['no_found_rows'] && 6 === $args['posts_per_page'] && 0 === $args['offset'] && 'date' === $args['orderby'] && 'DESC' === $args['order'] && !isset($args['tax_query']) && !isset($args['post__in']));
check('e4 query: a hostile or non-public post type falls back to post', 'post' === Query::args($props(array('postType' => 'attachment')))['post_type'] && 'post' === Query::args($props(array('postType' => 'secret')))['post_type'] && 'page' === Query::args($props(array('postType' => 'page')))['post_type']);
check('e4 query: count, offset, order and order by stay in their bounds', 24 === Query::args($props(array('count' => 999, 'offset' => 999)))['posts_per_page'] && 50 === Query::args($props(array('offset' => 999)))['offset'] && 1 === Query::args($props(array('count' => -5)))['posts_per_page'] && 'date' === Query::args($props(array('orderBy' => 'post_password')))['orderby'] && 'DESC' === Query::args($props(array('order' => 'DESC; DROP')))['order']);
check('e4 query: the page moves the offset and paginated queries count rows', 2 + 2 * 6 === Query::args($props(array('offset' => 2, 'pagination' => 'numbers')), 3)['offset'] && false === Query::args($props(array('pagination' => 'numbers')))['no_found_rows']);
$tax = Query::args($props(array('terms' => array(5, 6, 7, 99))))['tax_query'] ?? array();
check('e4 query: terms of public taxonomies are grouped by taxonomy, others dropped', array(array('taxonomy' => 'category', 'field' => 'term_id', 'terms' => array(5)), array('taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => array(6))) === $tax);
check('e4 query: picked terms that no longer exist match no post', array(0) === Query::args($props(array('terms' => array(99))))['post__in']);
$GLOBALS['uniblocks_singular'] = true;
check('e4 query: the current singular post is excluded unless asked otherwise', array(42) === Query::args($props())['post__not_in'] && !isset(Query::args($props(array('excludeCurrent' => false)))['post__not_in']));
$GLOBALS['uniblocks_singular'] = false;
check('e4 sources: an unknown source has no options, post types leave attachment out', array() === Sources::options('users') && array('post' => 'Post', 'page' => 'Page') === Sources::options('post-types'));
