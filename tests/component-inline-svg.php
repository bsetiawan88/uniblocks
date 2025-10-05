<?php
/**
 * Inline SVG component tests: the definition, the default drawing, the title and its accessible role, the alignment, the width and colour, the sanitised markup, the assets (CSS only) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('inline-svg', $raw, $attrs);
$def    = Registry::get('inline-svg');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('inline-svg: the definition loads with its properties in order', is_array($def) && array('svg', 'title', 'alignment', 'color', 'width', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'code' === $def['properties']['svg']['type'] && 'svg' === $def['properties']['svg']['sanitize'] && array('left', 'center', 'right') === array_keys($def['properties']['alignment']['options']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('inline-svg defaults: the drawing inside a left aligned box hidden from assistive technology', false !== strpos($html, 'uniblocks-inline-svg uniblocks-inline-svg--left') && false !== strpos($html, 'aria-hidden="true"') && false !== strpos($html, '<svg viewBox="0 0 24 24"') && false !== strpos($html, '<circle cx="12" cy="12" r="10" fill="currentColor">') && false === strpos($html, 'role="img"'));
check('inline-svg: a title makes it an image with a name instead of hidden', false !== ($titled = $render(array('title' => 'Dot'))) && false !== strpos($titled, 'role="img" aria-label="Dot"') && false === strpos($titled, 'aria-hidden'));
check('inline-svg: the alignment becomes a class modifier, an unlisted one falls back to the left', false !== strpos($render(array('alignment' => 'center')), '--center') && false !== strpos($render(array('alignment' => 'right')), '--right') && false !== strpos($render(array('alignment' => 'zzz')), '--left'));
check('inline-svg: the colour and the width become their variables, the width is clamped', false !== strpos($render(array('color' => '#ff0000', 'width' => 100)), '--uniblocks-inline-svg-color:#ff0000;--uniblocks-inline-svg-width:100px') && false !== strpos($render(array('width' => 1)), 'width:8px') && false !== strpos($render(array('width' => 99999)), 'width:2000px') && false === strpos($render(array('color' => 'x;y')), 'color'));
check('inline-svg: an empty or a non SVG markup renders nothing', '' === $render(array('svg' => '')) && '' === $render(array('svg' => '<div>not svg</div>')) && '' === $render(array('svg' => 'plain text')));
check('inline-svg: shapes with their presentation attributes are kept', false !== strpos($render(array('svg' => '<svg viewBox="0 0 1 1"><rect width="1" height="1" fill="red"/></svg>')), '<rect width="1" height="1" fill="red"></rect>'));
check('inline-svg: rendering enqueues the style and no script', array('wp_enqueue_style' => array(array('uniblocks-inline-svg'))) === $calls && array() === Assets::handles('inline-svg', 'script'));
$svgs = array('<svg viewBox="0 0 1 1" onload="alert(1)"><script>alert(1)</script><a href="javascript:alert(1)"><rect width="1" height="1" onclick="x" fill="red"/></a></svg>', '<svg viewBox="0 0 1 1"><foreignObject><div>x</div></foreignObject><rect width="1" height="1"/></svg>', '<svg viewBox="0 0 1 1"><use href="https://evil.example/x.svg#a"/><style>@import url(x)</style><rect style="fill:red" width="1" height="1"/></svg>', '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg><script>alert(1)</script>');
check('inline-svg hostile: scripts, event handlers, javascript links, foreign objects, outside references and styles are stripped', array() === array_filter(array_map($render, array_map(static fn($svg) => array('svg' => $svg), $svgs)), static fn($out) => 1 === preg_match('/<script|<style|foreignObject|<div>|onload|onclick|javascript:|evil\.example|@import|style=/i', $out)));
$evil = $render(array('svg' => '<svg viewBox="0 0 1 1"><rect width="1" height="1"/></svg>', 'title' => $bad, 'alignment' => $bad, 'color' => $bad, 'width' => $bad));
check('inline-svg hostile: the title is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
