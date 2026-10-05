<?php
/**
 * Image carousel component tests: the definition, the default track with its arrows and dots, the lightbox mode, the autoplay, the slides per view and gap, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('image-carousel', $raw, $attrs);
$def    = Registry::get('image-carousel');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('image-carousel: the definition loads with its properties in order', is_array($def) && array('images', 'imageSize', 'lightbox', 'arrows', 'dots', 'autoplay', 'perView', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 3 === count($def['properties']['images']['default']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && array('carousel', 'lightbox') === $def['helpers']);
check('image-carousel defaults: a labelled carousel region with a focusable track of three slides, the in-view trigger and no autoplay', false !== strpos($html, 'uniblocks-image-carousel uniblocks-carousel') && false !== strpos($html, 'role="region" aria-roledescription="carousel" aria-label="Image carousel"') && 1 === substr_count($html, 'uniblocks-carousel__track') && false !== strpos($html, 'tabindex="0"') && 3 === substr_count($html, 'class="uniblocks-image-carousel__slide"') && 3 === substr_count($html, '<img ') && false === strpos($html, '<a ') && false !== strpos($html, 'data-uniblocks-in-view="0.25"') && false === strpos($html, 'autoplay') && false !== strpos($html, '--uniblocks-image-carousel-per-view:3'));
check('image-carousel defaults: a previous and a next button and one dot per slide, all named', false !== strpos($html, 'data-uniblocks-carousel="prev" aria-label="Previous"') && false !== strpos($html, 'data-uniblocks-carousel="next" aria-label="Next"') && 3 === substr_count($html, 'data-uniblocks-carousel-dot=') && false !== strpos($html, 'data-uniblocks-carousel-dot="2" aria-label="Slide 3"'));
check('image-carousel: the arrows and the dots can be turned off', false === strpos(($bare = $render(array('arrows' => false, 'dots' => false))), '<button') && 3 === substr_count($bare, '<img '));
check('image-carousel: with the lightbox on the slides are links of one group', false !== ($box = $render(array('lightbox' => true))) && 3 === substr_count($box, '<a ') && 3 === substr_count($box, 'class="uniblocks-image-carousel__slide"') && 1 === (preg_match_all('/data-uniblocks-lightbox="([^"]+)"/', $box, $group) ? count(array_unique($group[1])) : 0));
check('image-carousel: the autoplay delay is printed and clamped, zero prints nothing', false !== strpos($render(array('autoplay' => 2000)), 'data-uniblocks-autoplay="2000"') && false !== strpos($render(array('autoplay' => 99999)), 'autoplay="20000"') && false === strpos($render(array('autoplay' => 0)), 'autoplay'));
check('image-carousel: the slides per view and the gap become their variables and are clamped', false !== strpos($render(array('perView' => 2, 'gap' => 16)), 'per-view:2;--uniblocks-image-carousel-gap:16px') && false !== strpos($render(array('perView' => 99)), 'per-view:6') && false !== strpos($render(array('perView' => 0)), 'per-view:1'));
check('image-carousel: no image renders nothing', '' === $render(array('images' => array())));
check('image-carousel: rendering enqueues the style and the carousel and lightbox helpers, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-image-carousel')), 'wp_enqueue_script' => array(array('uniblocks-helper-carousel'), array('uniblocks-helper-lightbox'))) === $calls && array('uniblocks-helper-carousel', 'uniblocks-helper-lightbox') === Assets::handles('image-carousel', 'script'));
$evil = $render(array('images' => array(array('url' => 'https://example.test/a.jpg' . $bad, 'alt' => $bad)), 'lightbox' => true, 'imageSize' => $bad, 'autoplay' => $bad, 'perView' => $bad, 'gap' => $bad));
check('image-carousel hostile: the alt text is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
