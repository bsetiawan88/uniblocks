<?php
/**
 * Circle progress component tests: the definition, the default ring and text, the percent clamp, the inner text, the size and stroke, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('circle-progress', $raw, $attrs);
$def    = Registry::get('circle-progress');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('circle-progress: the definition loads with its properties in order', is_array($def) && array('percent', 'text', 'size', 'stroke', 'accentColor', 'trackColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('in-view') === $def['helpers']);
check('circle-progress defaults: a progressbar at 75 with two circles in an SVG hidden from assistive technology and the percent as text', false !== strpos($html, 'role="progressbar"') && false !== strpos($html, 'aria-valuenow="75"') && false !== strpos($html, 'aria-label="75%"') && 2 === substr_count($html, '<circle ') && false !== strpos($html, 'viewBox="0 0 100 100" aria-hidden="true"') && false !== strpos($html, '--uniblocks-percent: 75"') && false !== strpos($html, '>75%</span>') && false !== strpos($html, 'data-uniblocks-in-view="0.25"'));
check('circle-progress: an inner text replaces the percent in the text and the name', false !== ($custom = $render(array('text' => 'Done'))) && false !== strpos($custom, '>Done</span>') && false !== strpos($custom, 'aria-label="Done"') && false !== strpos($custom, 'aria-valuenow="75"'));
check('circle-progress: the percent is clamped between 0 and 100', false !== strpos($render(array('percent' => 200)), 'aria-valuenow="100"') && false !== strpos($render(array('percent' => -5)), 'aria-valuenow="0"') && false !== strpos($render(array('percent' => 33.4)), 'aria-valuenow="33"'));
check('circle-progress: the size and stroke become their variables and are clamped', false !== ($sized = $render(array('size' => 200, 'stroke' => 4))) && false !== strpos($sized, '--uniblocks-circle-size:200px') && false !== strpos($sized, '--uniblocks-circle-stroke:4px') && false !== strpos($render(array('size' => 5000, 'stroke' => 99)), 'size:400px;--uniblocks-circle-stroke:20px') && false !== strpos($render(array('size' => 1)), 'size:60px'));
check('circle-progress: the colours become their variables', false !== ($colors = $render(array('accentColor' => '#111111', 'trackColor' => '#222222'))) && false !== strpos($colors, '--uniblocks-accent:#111111') && false !== strpos($colors, '--uniblocks-track:#222222'));
check('circle-progress: rendering enqueues the style and the in-view helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-circle-progress')), 'wp_enqueue_script' => array(array('uniblocks-helper-in-view'))) === $calls && array('uniblocks-helper-in-view') === Assets::handles('circle-progress', 'script'));
$evil = $render(array('percent' => $bad, 'text' => $bad, 'size' => $bad, 'stroke' => $bad, 'accentColor' => $bad, 'trackColor' => $bad));
check('circle-progress hostile: the text is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && false !== strpos($evil, 'aria-valuenow="75"'));
