<?php
/**
 * Wave 5 batches B2 to B5: the definitions, the normalized defaults and the registration of the 16 components.
 *
 * Query limits and the exclusion of non-public posts are covered by `engine-e4.php` (`Query::args()`).
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$all   = array('gutenberg', 'elementor', 'beaver');
$wave5 = array(
	'breadcrumbs'     => array('content', $all, false),
	'site-logo'       => array('content', $all, false),
	'site-title'      => array('content', $all, false),
	'term-list'       => array('content', $all, false),
	'post-grid'       => array('content', $all, true),
	'post-carousel'   => array('content', $all, true),
	'post-timeline'   => array('content', $all, true),
	'portfolio'       => array('content', $all, true),
	'posts-in-tabs'   => array('content', $all, true),
	'navigation-menu' => array('content', array('elementor', 'beaver'), false),
	'search'          => array('interactive', array('elementor', 'beaver'), false),
	'sitemap'         => array('content', $all, false),
	'login-form'      => array('interactive', $all, false),
	'widget-area'     => array('content', $all, false),
	'comments'        => array('content', array('elementor', 'beaver'), false),
	'form-embed'      => array('interactive', $all, false),
);

foreach ($wave5 as $name => list($category, $builders, $query)) {
	$def   = Registry::load(UNIBLOCKS_PATH . 'components/' . $name . '/component.json');
	$props = is_array($def) ? $def['properties'] : array();
	$norm  = Schema::normalize($props, array());

	check($name . ': the definition has schemaVersion 1, its category and its builders', is_array($def) && 1 === $def['schemaVersion'] && $category === $def['category'] && $builders === $def['builders'] && $query === !empty($def['query']));
	check($name . ' defaults: every property is normalized to its default', array() !== $props && array_keys($props) === array_keys($norm) && $norm === Schema::normalize($props, $norm) && array() === array_filter($props, static fn($prop, $key) => array_key_exists('default', $prop) && $prop['default'] !== $norm[$key], ARRAY_FILTER_USE_BOTH));
}

check('wave 5 gate: all 16 components are registered', array() === array_filter(array_keys($wave5), static fn($name) => !Registry::get($name)));
check('wave 5 front end: without data (no term, menu, area or form) the component prints nothing', array() === array_filter(array('posts-in-tabs', 'navigation-menu', 'widget-area', 'form-embed'), static fn($name) => '' !== Renderer::render($name)));
