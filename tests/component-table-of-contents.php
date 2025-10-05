<?php
/**
 * Table of contents component tests: the definition, the default empty list the script fills, the heading levels, the container, the list style, the collapsible form, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('table-of-contents', $raw, $attrs);
$def    = Registry::get('table-of-contents');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('table-of-contents: the definition loads with its properties in order', is_array($def) && array('title', 'minLevel', 'maxLevel', 'container', 'listStyle', 'collapsible', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('2', '3', '4', '5', '6') === array_map('strval', array_keys($def['properties']['minLevel']['options'])) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('table-of-contents defaults: a hidden named nav with the title and an empty list for the script, levels 2 to 4 of the main content', false !== strpos($html, '<nav ') && false !== strpos($html, 'aria-label="Table of contents" hidden') && false !== strpos($html, 'data-uniblocks-levels="2-4"') && false !== strpos($html, 'data-uniblocks-container="main"') && false !== strpos($html, '<p class="uniblocks-table-of-contents__title">Table of contents</p>') && false !== strpos($html, '<ol class="uniblocks-table-of-contents__list"></ol>') && false !== strpos($html, 'uniblocks-table-of-contents--numbers') && false === strpos($html, '<details'));
check('table-of-contents: the levels are put in order, whichever way they are chosen', false !== strpos($render(array('minLevel' => '4', 'maxLevel' => '2')), 'levels="2-4"') && false !== strpos($render(array('minLevel' => '3', 'maxLevel' => '5')), 'levels="3-5"'));
check('table-of-contents: the container selector and the list style are printed, an unlisted style falls back', false !== strpos($render(array('container' => '.post')), 'container=".post"') && false !== strpos($render(array('listStyle' => 'bullets')), '--bullets') && false !== strpos($render(array('listStyle' => 'zzz')), '--numbers'));
check('table-of-contents: collapsible wraps the list in an open details whose summary is the title', false !== ($fold = $render(array('collapsible' => true))) && false !== strpos($fold, '<details open>') && false !== strpos($fold, '<summary class="uniblocks-table-of-contents__title">Table of contents</summary>') && false !== strpos($fold, '</details>'));
check('table-of-contents: an empty title prints no title and names the nav by its default', false === strpos($render(array('title' => '')), '__title') && false !== strpos($render(array('title' => '')), 'aria-label="Table of contents"'));
check('table-of-contents: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-table-of-contents')), 'wp_enqueue_script' => array(array('uniblocks-table-of-contents'))) === $calls && array('uniblocks-table-of-contents') === Assets::handles('table-of-contents', 'script'));
$evil = $render(array('title' => $bad, 'minLevel' => $bad, 'maxLevel' => $bad, 'container' => $bad, 'listStyle' => $bad, 'collapsible' => true, 'accentColor' => $bad));
check('table-of-contents hostile: the title and the selector are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
