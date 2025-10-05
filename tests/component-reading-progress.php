<?php
/**
 * Reading progress component tests: the definition, the default progress bar, the position, the height, the colour, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('reading-progress', $raw, $attrs);
$def    = Registry::get('reading-progress');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('reading-progress: the definition loads with its properties in order', is_array($def) && array('position', 'height', 'accentColor') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('reading-progress defaults: a progressbar at 0 of 100 at the top, with a named bar and a height of 4 pixels', false !== strpos($html, 'role="progressbar"') && false !== strpos($html, 'aria-valuemin="0"') && false !== strpos($html, 'aria-valuemax="100"') && false !== strpos($html, 'aria-valuenow="0"') && false !== strpos($html, 'aria-label="Reading progress"') && false !== strpos($html, 'uniblocks-reading-progress--top') && false !== strpos($html, 'uniblocks-reading-progress__bar') && false !== strpos($html, '--uniblocks-reading-progress-height:4px'));
check('reading-progress: the bottom position is printed, an unlisted one falls back to the top', false !== strpos($render(array('position' => 'bottom')), '--bottom') && false !== strpos($render(array('position' => 'left')), '--top'));
check('reading-progress: the height is clamped between 1 and 20 pixels', false !== strpos($render(array('height' => 0)), 'height:1px') && false !== strpos($render(array('height' => 99)), 'height:20px') && false !== strpos($render(array('height' => 8)), 'height:8px'));
check('reading-progress: the colour becomes the shared accent variable, an invalid one adds nothing', false !== strpos($render(array('accentColor' => '#ff00ff')), '--uniblocks-accent:#ff00ff') && false === strpos($render(array('accentColor' => 'x;y')), 'accent'));
check('reading-progress: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-reading-progress')), 'wp_enqueue_script' => array(array('uniblocks-reading-progress'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array('uniblocks-reading-progress') === Assets::handles('reading-progress', 'script'));
$evil = $render(array('position' => $bad, 'height' => $bad, 'accentColor' => $bad));
check('reading-progress hostile: no value breaks out of its attribute', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+="/', $evil) && false !== strpos($evil, 'uniblocks-reading-progress--top') && false !== strpos($evil, 'reading-progress-height:4px'));
