<?php
/**
 * Layout REST routes: the list a builder can write, and one layout as its fragment, with fonts kept and section CSS.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Api\Layout_Rest;
use Uniblocks\Engine\Fonts;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Section_Style;

require_once __DIR__ . '/stand-ins/http.php';
require_once __DIR__ . '/stand-ins/blocks.php';
require_once __DIR__ . '/stand-ins/post-meta.php';
require_once __DIR__ . '/stand-ins/layouts.php';
$section = array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi'))))));
uniblocks_shipped(array('zz-plain' => array('name' => 'zz-plain', 'title' => 'Plain', 'sections' => $section), 'zz-whole' => array('name' => 'zz-whole', 'title' => 'Whole', 'chrome' => 'none', 'sections' => $section)));
if (!function_exists('register_rest_route')) {
	function register_rest_route($namespace, $route, $args = array()) {
		$GLOBALS['uniblocks_calls'][__FUNCTION__][] = func_get_args();
		return true;
	}
}

$hooks   = $GLOBALS['uniblocks_hooks'];
$options = $GLOBALS['uniblocks_options'];
$can     = $GLOBALS['uniblocks_user_can'];
$base    = 'https://pack.test/rest/';
$doc     = json_encode(array('name' => 'p0002', 'title' => 'Page 0002', 'fonts' => array('body' => 'hanken-grotesk'), 'sections' => array(array('background' => array('gradient' => array('from' => '#ffffff', 'to' => '#000000')), 'columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi'))))))));
$served  = array($base . 'catalog.json' => json_encode(array('layouts' => array(array('name' => 'p0002', 'title' => 'Page 0002', 'category' => 'services', 'components' => array('heading'), 'thumbnail' => 'thumbs/p0002.webp', 'document' => 'layouts/p0002.json', 'sha256' => hash('sha256', $doc)), array('name' => 'p0003', 'title' => 'Page 0003', 'components' => array('heading'), 'document' => 'layouts/p0003.json', 'sha256' => str_repeat('0', 64))))), $base . 'layouts/p0002.json' => $doc);
$GLOBALS['uniblocks_hooks']['pre_http_request']          = array(10 => array(static fn($preempt, $args, $url) => isset($served[$url]) ? array('response' => array('code' => 200), 'body' => $served[$url]) : array('response' => array('code' => 404), 'body' => '')));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => $base));
$GLOBALS['uniblocks_calls']                              = array();
Layouts::flush();

Layout_Rest::routes();
$routes = array_column($GLOBALS['uniblocks_calls']['register_rest_route'], 2, 1);
$asked  = array();
$GLOBALS['uniblocks_user_can'] = static function ($cap, ...$args) use (&$asked) { $asked[] = array($cap, ...$args); return true; };
$routes['/layouts']['permission_callback']();
$routes['/layouts/(?P<name>[\w-]+)']['permission_callback'](array('post' => '12'));
check('layout rest: two GET routes in uniblocks/v1, the builder one of the active adapters, the name sanitized, a post required, edit_posts for the list and edit_post for a fragment', array('uniblocks/v1') === array_unique(array_column($GLOBALS['uniblocks_calls']['register_rest_route'], 0)) && 'GET' === $routes['/layouts']['methods'] && in_array('gutenberg', $routes['/layouts']['args']['builder']['enum'], true) && true === $routes['/layouts']['args']['builder']['required'] && 'sanitize_key' === $routes['/layouts/(?P<name>[\w-]+)']['args']['name']['sanitize_callback'] && true === $routes['/layouts/(?P<name>[\w-]+)']['args']['post']['required'] && array(array('edit_posts'), array('edit_post', 12)) === $asked);

$list = Layout_Rest::index(array('builder' => 'gutenberg'));
$row  = array_column($list, null, 'name');
check('layout rest: the list holds shipped and catalog layouts with title, category and thumbnail URL (Layouts::library())', array_is_list($list) && isset($row['zz-plain']) && 'starter' === $row['zz-plain']['category'] && array('name' => 'p0002', 'title' => 'Page 0002', 'category' => 'services', 'thumbnail' => $base . 'thumbs/p0002.webp', 'chrome' => 'theme') === $row['p0002'] && 'none' === $row['zz-whole']['chrome']);

$GLOBALS['uniblocks_calls'] = array();
$out    = Layout_Rest::show(array('name' => 'p0002', 'builder' => 'gutenberg', 'post' => 31));
$blocks = Gutenberg::fragment(Layouts::sections(json_decode($doc, true)));
check('layout rest: a fragment is the serialized blocks with the CSS of their section design, saved nowhere, the fonts kept on the post', 'Page 0002' === $out['title'] && serialize_blocks($blocks) === $out['fragment'] && str_contains($out['css'], 'linear-gradient(180deg,#ffffff,#000000)') && implode('', Section_Style::blocks_css($blocks)) === $out['css'] && array('body' => 'hanken-grotesk') === Fonts::of(31) && !isset($GLOBALS['uniblocks_calls']['wp_update_post']));
check('layout rest: a layout with the theme chrome sets no page settings, and a page no other builder owns has no owners', (object) array() == $out['page'] && array() === $out['owners']);
$GLOBALS['uniblocks_meta']['_fl_builder_enabled'] = 1;
$whole = Layout_Rest::show(array('name' => 'zz-whole', 'builder' => 'gutenberg', 'post' => 31));
unset($GLOBALS['uniblocks_meta']['_fl_builder_enabled']);
check('layout rest: a whole-page layout (chrome none) brings the canvas template for Gutenberg to set, and the other builders that own the page', array('template' => 'uniblocks-canvas') === $whole['page'] && (in_array('beaver', \Uniblocks\Engine\Engine::active_adapters(), true) ? array('beaver') : array()) === $whole['owners']);
check('layout rest: an unknown layout is the WP_Error of Layouts::resolve()', is_wp_error(Layout_Rest::show(array('name' => 'nope', 'builder' => 'gutenberg', 'post' => 31))));
$status = static fn($layout) => is_wp_error($layout) ? $layout->get_error_data()['status'] : 0;
check('layouts: resolve() returns a shipped layout, a downloaded catalog layout, 503 when its document cannot be fetched and 400 when no list holds it', Layouts::all()['zz-plain'] === Layouts::resolve('zz-plain', 'gutenberg') && 'p0002' === (Layouts::resolve('p0002', 'gutenberg')['name'] ?? '') && 503 === $status(Layouts::resolve('p0003', 'gutenberg')) && 400 === $status(Layouts::resolve('zz-none', 'gutenberg')));

$GLOBALS['uniblocks_hooks']    = $hooks;
$GLOBALS['uniblocks_options']  = $options;
$GLOBALS['uniblocks_user_can'] = $can;
Layouts::flush();
uniblocks_shipped(null);
