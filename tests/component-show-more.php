<?php
/**
 * Show more component tests: the definition, the default content with its toggle button, the labels, the collapsed height, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('show-more', $raw, $attrs);
$def    = Registry::get('show-more');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('show-more: the definition loads with its properties in order', is_array($def) && array('content', 'height', 'moreLabel', 'lessLabel', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('show-more: the height is a style property of 120 pixels by default, between 40 and 1000', array('--uniblocks-show-more-height', 120, 40, 1000) === array($def['properties']['height']['cssVar'], $def['properties']['height']['default'], $def['properties']['height']['min'], $def['properties']['height']['max']));
check('show-more defaults: the content, a hidden collapsed button wired to it and the two labels', false !== strpos($html, '<p>Long text goes here.</p>') && false !== strpos($html, 'aria-expanded="false"') && 1 === preg_match('/id="(uniblocks-show-more-\d+)">.*aria-controls="\1" hidden>Show more</s', $html) && false !== strpos($html, 'data-uniblocks-more="Show more"') && false !== strpos($html, 'data-uniblocks-less="Show less"') && false !== strpos($html, '--uniblocks-show-more-height:120px'));
check('show-more: custom labels and height are printed', false !== ($custom = $render(array('moreLabel' => 'Read all', 'lessLabel' => 'Fold', 'height' => 200))) && false !== strpos($custom, '>Read all</button>') && false !== strpos($custom, 'data-uniblocks-less="Fold"') && false !== strpos($custom, '--uniblocks-show-more-height:200px'));
check('show-more: an out-of-range height is clamped', false !== strpos($render(array('height' => 5)), 'height:40px') && false !== strpos($render(array('height' => 99999)), 'height:1000px'));
check('show-more: a plain text content becomes paragraphs', false !== strpos($render(array('content' => 'Hello')), '<p>Hello</p>'));
check('show-more: an empty content renders nothing', '' === $render(array('content' => '')) && '' === $render(array('content' => '   ')));
check('show-more: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-show-more')), 'wp_enqueue_script' => array(array('uniblocks-show-more'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array('uniblocks-show-more') === Assets::handles('show-more', 'script'));
$evil = $render(array('content' => $bad . '<img src=x onerror=alert(1)>', 'moreLabel' => $bad, 'lessLabel' => $bad, 'accentColor' => $bad, 'height' => $bad));
check('show-more hostile: labels are escaped, scripts and event handlers of the content are dropped', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+=/', $evil) && false !== strpos($evil, $esc));
