<?php
/**
 * Logo carousel component tests: the definition, the default names standing in for logos, the images and links, the greyscale class, the autoplay, the slides per view, gap and height, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('logo-carousel', $raw, $attrs);
$def    = Registry::get('logo-carousel');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('logo-carousel: the definition loads with its properties in order', is_array($def) && array('logos', 'grayscale', 'arrows', 'dots', 'autoplay', 'perView', 'gap', 'logoHeight', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('image', 'title', 'link') === array_keys($def['properties']['logos']['fields']) && 5 === count($def['properties']['logos']['default']) && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('carousel') === $def['helpers']);
check('logo-carousel defaults: a labelled carousel of five slides, the names standing in for missing images, greyscale, autoplay at 3000 and no arrows or dots', false !== strpos($html, 'role="region" aria-roledescription="carousel" aria-label="Logo carousel"') && 5 === substr_count($html, 'class="uniblocks-logo-carousel__slide"') && false !== strpos($html, '<span class="uniblocks-logo-carousel__name">Client one</span>') && false !== strpos($html, 'uniblocks-logo-carousel--grayscale') && false !== strpos($html, 'data-uniblocks-autoplay="3000"') && false === strpos($html, '<button') && false !== strpos($html, '--uniblocks-logo-carousel-per-view:4'));
check('logo-carousel: an image is named by its title and a link wraps it', false !== ($logo = $render(array('logos' => array(array('image' => array('url' => 'https://example.test/l.png'), 'title' => 'Acme', 'link' => array('url' => 'https://example.test/')))))) && false !== strpos($logo, '<a class="uniblocks-logo-carousel__link" href="https://example.test/"><img src="https://example.test/l.png" alt="Acme"'));
check('logo-carousel: a logo with neither an image nor a name is dropped, and none renders nothing', 1 === substr_count($render(array('logos' => array(array('title' => 'A'), array('title' => '')))), 'class="uniblocks-logo-carousel__slide"') && '' === $render(array('logos' => array())) && '' === $render(array('logos' => array(array('title' => '')))));
check('logo-carousel: the greyscale class, the arrows, the dots and the autoplay are options', false === strpos($render(array('grayscale' => false)), '--grayscale') && 2 === substr_count($render(array('arrows' => true)), 'data-uniblocks-carousel="') && 5 === substr_count($render(array('dots' => true)), 'carousel-dot=') && false === strpos($render(array('autoplay' => 0)), 'autoplay') && false !== strpos($render(array('autoplay' => 99999)), 'autoplay="20000"'));
check('logo-carousel: the slides per view, the gap and the logo height become their variables and are clamped', false !== strpos($render(array('perView' => 2, 'gap' => 8, 'logoHeight' => 60)), 'per-view:2;--uniblocks-logo-carousel-gap:8px;--uniblocks-logo-carousel-height:60px') && false !== strpos($render(array('perView' => 99)), 'per-view:8') && false !== strpos($render(array('logoHeight' => 1)), 'height:16px'));
check('logo-carousel: rendering enqueues the style and the carousel helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-logo-carousel')), 'wp_enqueue_script' => array(array('uniblocks-helper-carousel'))) === $calls && array('uniblocks-helper-carousel') === Assets::handles('logo-carousel', 'script'));
$evil = $render(array('logos' => array(array('image' => array('url' => 'https://example.test/l.png', 'alt' => $bad), 'title' => $bad, 'link' => array('url' => 'javascript:alert(1)')), array('title' => $bad)), 'autoplay' => $bad, 'perView' => $bad, 'gap' => $bad, 'logoHeight' => $bad));
check('logo-carousel hostile: the names are escaped and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
