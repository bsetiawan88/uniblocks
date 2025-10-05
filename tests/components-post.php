<?php
/**
 * Post components (Post::render, B1 and B2): the definitions, the normalized defaults and the registration of the 9 components.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$post = array('post-title', 'post-excerpt', 'post-meta', 'archive-title', 'archive-description', 'post-content', 'featured-image', 'author-box', 'post-navigation');

foreach ($post as $name) {
	$def   = Registry::load(UNIBLOCKS_PATH . 'components/' . $name . '/component.json');
	$props = is_array($def) ? $def['properties'] : array();
	$norm  = Schema::normalize($props, array());

	check($name . ': the definition has schemaVersion 1, the content category and Elementor and Beaver Builder', is_array($def) && 1 === $def['schemaVersion'] && 'content' === $def['category'] && array('elementor', 'beaver') === $def['builders'] && empty($def['query']));
	check($name . ' defaults: every property is normalized to its default', array() !== $props && array_keys($props) === array_keys($norm) && $norm === Schema::normalize($props, $norm) && array() === array_filter($props, static fn($prop, $key) => array_key_exists('default', $prop) && $prop['default'] !== $norm[$key], ARRAY_FILTER_USE_BOTH));
	check($name . ' front end: without a post, or an archive, it prints nothing', '' === Renderer::render($name));
}

$defaults = static fn($name) => Schema::normalize(Registry::get($name)['properties'], array());
check('post-title defaults: an h1 without a link', 'h1' === $defaults('post-title')['tag'] && false === $defaults('post-title')['link']);
check('post-meta defaults: date and author, with icons', array(array('type' => 'date'), array('type' => 'author')) === $defaults('post-meta')['items'] && true === $defaults('post-meta')['showIcons']);
check('archive-title defaults: no prefix', false === $defaults('archive-title')['showPrefix']);
check('author-box defaults: no avatar, with the biography and the link (owner decisions)', false === $defaults('author-box')['showAvatar'] && true === $defaults('author-box')['showBio'] && true === $defaults('author-box')['showLink']);
check('post components gate: all 9 are registered', array() === array_filter($post, static fn($name) => !Registry::get($name)));
