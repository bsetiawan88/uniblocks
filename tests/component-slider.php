<?php
/**
 * Slider component tests: the definition, the default slides with their button component, the first image loaded eagerly, the arrows, dots and autoplay, the height and overlay, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('slider', $raw, $attrs);
$def    = Registry::get('slider');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('slider: the definition loads with its properties in order', is_array($def) && array('slides', 'arrows', 'dots', 'autoplay', 'height', 'overlayColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('image', 'heading', 'text', 'buttonLabel', 'link') === array_keys($def['properties']['slides']['fields']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('carousel') === $def['helpers'] && array('button') === $def['requires']);
check('slider defaults: a labelled carousel of two slides, each a group with a heading and a text', false !== strpos($html, 'role="region" aria-roledescription="carousel" aria-label="Slider"') && 2 === substr_count($html, 'role="group" aria-roledescription="slide"') && false !== strpos($html, '<h2 class="uniblocks-slider__heading">First slide</h2>') && false !== strpos($html, '<p class="uniblocks-slider__text">Text of the second slide.</p>') && 2 === substr_count($html, 'carousel-dot=') && 2 === substr_count($html, 'data-uniblocks-carousel="'));
check('slider: the button of a slide is the Button component, and none is printed without a label', 1 === substr_count($html, 'uniblocks-button__label') && false !== strpos($html, '>Learn more</span>'));
check('slider: a button link, the first image eager and the next ones lazy, with a decorative alt', false !== ($two = $render(array('slides' => array(array('image' => array('url' => 'https://example.test/a.jpg'), 'heading' => 'H', 'buttonLabel' => 'Go', 'link' => array('url' => 'https://example.test/')), array('image' => array('url' => 'https://example.test/b.jpg'), 'heading' => 'I'))))) && false !== strpos($two, 'href="https://example.test/"') && false !== strpos($two, 'src="https://example.test/a.jpg" alt="" class="uniblocks-slider__image" loading="eager"') && false !== strpos($two, 'src="https://example.test/b.jpg" alt="" class="uniblocks-slider__image" loading="lazy"'));
check('slider: an empty heading or text is not printed', false === strpos($render(array('slides' => array(array('heading' => '', 'text' => 't')))), '<h2') && false === strpos($render(array('slides' => array(array('heading' => 'h', 'text' => '')))), '<p class="uniblocks-slider__text"'));
check('slider: the arrows and the dots can be turned off, the autoplay is printed and clamped', false === strpos($render(array('arrows' => false, 'dots' => false)), '<button') && false !== strpos($render(array('autoplay' => 3000)), 'data-uniblocks-autoplay="3000"') && false !== strpos($render(array('autoplay' => 99999)), 'autoplay="20000"') && false === strpos($html, 'autoplay'));
check('slider: the height and the overlay colour become their variables, the height is clamped', false !== strpos($render(array('height' => 500, 'overlayColor' => '#000000')), '--uniblocks-slider-height:500px;--uniblocks-slider-overlay:#000000') && false !== strpos($render(array('height' => 5)), 'height:200px') && false !== strpos($render(array('height' => 9999)), 'height:1000px') && false === strpos($render(array('overlayColor' => 'x;y')), 'overlay'));
check('slider: no slide renders nothing', '' === $render(array('slides' => array())));
check('slider: rendering enqueues the style, the style of the required button and the carousel helper, without a script of its own', in_array(array('uniblocks-slider'), $calls['wp_enqueue_style'], true) && in_array(array('uniblocks-button'), $calls['wp_enqueue_style'], true) && array(array('uniblocks-helper-carousel')) === $calls['wp_enqueue_script'] && array('uniblocks-helper-carousel') === Assets::handles('slider', 'script'));
$evil = $render(array('slides' => array(array('image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'heading' => $bad, 'text' => $bad, 'buttonLabel' => $bad, 'link' => array('url' => 'javascript:alert(1)'))), 'height' => $bad, 'overlayColor' => $bad, 'autoplay' => $bad));
check('slider hostile: the texts are escaped and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
