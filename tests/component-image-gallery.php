<?php
/**
 * Image gallery component tests: the definition, the default grid with its lightbox links, the layouts, the plain images when the lightbox is off, the columns and gap, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('image-gallery', $raw, $attrs);
$def    = Registry::get('image-gallery');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('image-gallery: the definition loads with its properties in order', is_array($def) && array('images', 'layout', 'imageSize', 'lightbox', 'columns', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('grid', 'masonry', 'justified') === array_keys($def['properties']['layout']['options']) && 3 === count($def['properties']['images']['default']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && array('lightbox') === $def['helpers']);
check('image-gallery defaults: a grid of three images, each a lightbox link of one group', false !== strpos($html, 'uniblocks-image-gallery--grid') && 3 === substr_count($html, '<a ') && 3 === substr_count($html, '<img ') && 1 === (preg_match_all('/data-uniblocks-lightbox="([^"]+)"/', $html, $group) ? count(array_unique($group[1])) : 0) && false !== strpos($html, 'data-uniblocks-caption="Placeholder image 1"') && false !== strpos($html, '--uniblocks-image-gallery-columns:3') && false === strpos($html, '-gap'));
check('image-gallery: with the lightbox off the images are plain, without links', false !== ($plain = $render(array('lightbox' => false))) && 3 === substr_count($plain, '<img ') && false === strpos($plain, '<a ') && false === strpos($plain, 'data-uniblocks-lightbox') && 3 === substr_count($plain, 'class="uniblocks-image-gallery__item"'));
check('image-gallery: the layout becomes a class modifier, an unlisted one falls back to the grid', false !== strpos($render(array('layout' => 'masonry')), '--masonry') && false !== strpos($render(array('layout' => 'justified')), '--justified') && false !== strpos($render(array('layout' => 'zigzag')), '--grid'));
check('image-gallery: the columns and the gap become their variables and are clamped', false !== ($style = $render(array('columns' => 5, 'gap' => 20))) && false !== strpos($style, 'columns:5;--uniblocks-image-gallery-gap:20px') && false !== strpos($render(array('columns' => 99)), 'columns:8') && false !== strpos($render(array('columns' => 0)), 'columns:1') && false !== strpos($render(array('gap' => 999)), 'gap:100px'));
check('image-gallery: an image given by URL is printed', false !== strpos($render(array('images' => array(array('url' => 'https://example.test/a.jpg', 'alt' => 'A cat')))), 'src="https://example.test/a.jpg"') && false !== strpos($render(array('images' => array(array('url' => 'https://example.test/a.jpg', 'alt' => 'A cat')))), 'alt="A cat"'));
check('image-gallery: no image renders nothing', '' === $render(array('images' => array())));
check('image-gallery: rendering enqueues the style and the lightbox helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-image-gallery')), 'wp_enqueue_script' => array(array('uniblocks-helper-lightbox'))) === $calls && array('uniblocks-helper-lightbox') === Assets::handles('image-gallery', 'script'));
$evil = $render(array('images' => array(array('url' => 'https://example.test/a.jpg' . $bad, 'alt' => $bad)), 'layout' => $bad, 'imageSize' => $bad, 'columns' => $bad, 'gap' => $bad));
check('image-gallery hostile: the alt text is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
