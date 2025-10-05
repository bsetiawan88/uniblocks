<?php
/**
 * Testimonial carousel component tests: the definition, the default slides rendered by the Testimonial component, the arrows, dots and autoplay, the slides per view and gap, the variant and the order passed to every testimonial, the dot colour, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('testimonial-carousel', $raw, $attrs);
$def    = Registry::get('testimonial-carousel');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('testimonial-carousel: the definition loads with its properties in order', is_array($def) && array('items', 'arrows', 'dots', 'autoplay', 'perView', 'gap', 'variant', 'order', 'textColor', 'nameColor', 'roleColor', 'dotColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('quote', 'author', 'role', 'photo', 'rating') === array_keys($def['properties']['items']['fields']) && 3 === count($def['properties']['items']['default']) && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('carousel') === $def['helpers'] && array('testimonial') === $def['requires']);
check('testimonial-carousel: the sets per view and the gap have presets, the variant and the order default, the dot colour has its variable and no default', array(1, 2, 3, 4) === $def['properties']['perView']['presets'] && array(16, 20, 24, 30) === $def['properties']['gap']['presets'] && array('plain', 'card') === array_keys($def['properties']['variant']['options']) && 'plain' === $def['properties']['variant']['default'] && array('quote-first', 'author-first') === array_keys($def['properties']['order']['options']) && 'quote-first' === $def['properties']['order']['default'] && '--uniblocks-testimonial-carousel-dot' === $def['properties']['dotColor']['cssVar'] && '' === $def['properties']['dotColor']['default'] && '1.2.0' === $def['version']);
check('testimonial-carousel defaults: a labelled carousel whose three slides are Testimonial components', false !== strpos($html, 'role="region" aria-roledescription="carousel" aria-label="Testimonials"') && 3 === substr_count($html, '<figure class="uniblocks-testimonial ') && false !== strpos($html, 'uniblocks-testimonial--center') && false !== strpos($html, 'Clear, fast and easy to work with.') && false !== strpos($html, '>Jane Doe</span>') && false !== strpos($html, 'data-uniblocks-in-view="0.25"') && false !== strpos($html, '--uniblocks-testimonial-carousel-per-view:1'));
check('testimonial-carousel defaults: a previous and a next button and one dot per slide', 2 === substr_count($html, 'data-uniblocks-carousel="') && 3 === substr_count($html, 'data-uniblocks-carousel-dot=') && false === strpos($html, 'autoplay'));
check('testimonial-carousel: the arrows and the dots can be turned off, the autoplay is printed and clamped', false === strpos($render(array('arrows' => false, 'dots' => false)), '<button') && false !== strpos($render(array('autoplay' => 4000)), 'data-uniblocks-autoplay="4000"') && false !== strpos($render(array('autoplay' => 99999)), 'autoplay="20000"'));
check('testimonial-carousel: the slides per view and the gap become their variables and are clamped', false !== strpos($render(array('perView' => 2, 'gap' => 10)), 'per-view:2;--uniblocks-testimonial-carousel-gap:10px') && false !== strpos($render(array('perView' => 9)), 'per-view:4'));
check('testimonial-carousel: the default variant and order leave the testimonial markup as it is', $html === $render(array('variant' => 'plain', 'order' => 'quote-first')) && false === strpos($html, '--card') && strpos($html, 'uniblocks-star-rating') < strpos($html, 'uniblocks-testimonial__quote'));
check('testimonial-carousel: the card variant and the author-first order reach every testimonial', 3 === substr_count($render(array('variant' => 'card')), 'uniblocks-testimonial--card') && 3 === substr_count($render(array('order' => 'author-first')), 'uniblocks-testimonial__author') && 1 === preg_match('@<figure class="[^"]*uniblocks-testimonial--card[^"]*">\n\t<figcaption class="uniblocks-testimonial__author">@', $render(array('variant' => 'card', 'order' => 'author-first'))) && 0 === preg_match('@<figure class="[^"]*uniblocks-testimonial--card[^"]*">\n[^\n]*uniblocks-star-rating@', $render(array('variant' => 'card', 'order' => 'author-first'))));
check('testimonial-carousel: the dot colour becomes its variable on the root', false === strpos($html, '--uniblocks-testimonial-carousel-dot') && false !== strpos($render(array('dotColor' => '#123456')), '--uniblocks-testimonial-carousel-dot:#123456') && $html === $render(array('dotColor' => 'red')));
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'components/testimonial-carousel/style.css');
check('testimonial-carousel: the dots read the dot colour variable and are 10px across', false !== strpos($css, "\tbackground: var(--uniblocks-testimonial-carousel-dot, currentColor);\n") && false !== strpos($css, "\twidth: 0.625rem;\n\theight: 0.625rem;\n"));
check('testimonial-carousel: no item renders nothing', '' === $render(array('items' => array())));
check('testimonial-carousel: rendering enqueues the style, the style of the required testimonial and the carousel helper, without a script of its own', in_array(array('uniblocks-testimonial-carousel'), $calls['wp_enqueue_style'], true) && in_array(array('uniblocks-testimonial'), $calls['wp_enqueue_style'], true) && array(array('uniblocks-helper-carousel')) === $calls['wp_enqueue_script'] && array('uniblocks-helper-carousel') === Assets::handles('testimonial-carousel', 'script'));
$evil = $render(array('items' => array(array('quote' => $bad, 'author' => $bad, 'role' => $bad, 'rating' => $bad, 'variant' => $bad, 'order' => $bad)), 'autoplay' => $bad, 'perView' => $bad, 'gap' => $bad, 'variant' => $bad, 'order' => $bad, 'dotColor' => $bad));
check('testimonial-carousel hostile: the texts are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
