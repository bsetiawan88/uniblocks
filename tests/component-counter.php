<?php
/**
 * Counter component tests: the definition, the default number printed by the server, the data the script counts with, the prefix, the suffix and the separator, the title, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('counter', $raw, $attrs);
$def    = Registry::get('counter');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('counter: the definition loads with its properties in order', is_array($def) && array('start', 'end', 'duration', 'prefix', 'suffix', 'separator', 'title', 'accentColor', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('in-view') === $def['helpers']);
check('counter defaults: the end value is printed with its separator and suffix, for no-script and search engines', false !== strpos($html, '<span class="uniblocks-counter__value">1,200</span>+</p>') && false !== strpos($html, '>Happy customers</p>'));
check('counter defaults: the script finds the start, the end, the duration and the separator in data attributes, and the in-view trigger', false !== strpos($html, 'data-uniblocks-start="0"') && false !== strpos($html, 'data-uniblocks-end="1200"') && false !== strpos($html, 'data-uniblocks-duration="2000"') && false !== strpos($html, 'data-uniblocks-separator="1"') && false !== strpos($html, 'data-uniblocks-in-view="0.5"'));
check('counter: without a separator the number is printed plain and the script gets no separator flag', false !== ($plain = $render(array('separator' => false))) && false !== strpos($plain, '>1200</span>') && false === strpos($plain, 'data-uniblocks-separator'));
check('counter: a prefix, a suffix, a start, an end and a duration are printed', false !== ($full = $render(array('prefix' => '$', 'suffix' => 'k', 'start' => 10, 'end' => 50, 'duration' => 500))) && false !== strpos($full, '$<span class="uniblocks-counter__value">50</span>k') && false !== strpos($full, 'start="10"') && false !== strpos($full, 'end="50"') && false !== strpos($full, 'duration="500"'));
check('counter: an out-of-range duration is clamped', false !== strpos($render(array('duration' => 99999)), 'duration="10000"') && false !== strpos($render(array('duration' => -5)), 'duration="0"'));
check('counter: an empty title prints no title', false === strpos($render(array('title' => '')), 'uniblocks-counter__title'));
check('counter: the accent colour becomes the shared variable', false !== strpos($render(array('accentColor' => '#abcdef')), '--uniblocks-accent:#abcdef'));
check('counter: rendering enqueues the style and the script of the component, and it names the in-view helper', array('wp_enqueue_style' => array(array('uniblocks-counter')), 'wp_enqueue_script' => array(array('uniblocks-counter'))) === $calls && array('uniblocks-counter') === Assets::handles('counter', 'script'));
$evil = $render(array('prefix' => $bad, 'suffix' => $bad, 'title' => $bad, 'start' => $bad, 'end' => $bad, 'duration' => $bad, 'accentColor' => $bad));
check('counter hostile: the texts are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
