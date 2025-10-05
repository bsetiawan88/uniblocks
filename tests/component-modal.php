<?php
/**
 * Modal component tests: the definition, the default trigger and its template, the image and icon, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('modal', $raw, $attrs);
$def    = Registry::get('modal');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('modal: the definition loads with its properties in order', is_array($def) && array('triggerLabel', 'icon', 'title', 'content', 'image', 'backgroundColor', 'textColor') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('lightbox') === $def['helpers']);
check('modal defaults: a dialog trigger that points at an inert template holding the title and the content', 1 === preg_match('/<a class="uniblocks-modal__trigger" href="#(uniblocks-modal-\d+)" role="button" aria-haspopup="dialog" data-uniblocks-lightbox="\1" data-uniblocks-lightbox-template="\1-content">.*<span>Open<\/span><\/a>\s*<template id="\1-content">/s', $html) && false !== strpos($html, '<h2 class="uniblocks-modal__title">Modal title</h2>') && false !== strpos($html, '<p>Modal content goes here.</p>') && false === strpos($html, '<img') && false === strpos($html, '<svg'));
check('modal: the template sits after the trigger, so the content is not part of the page until it opens', strpos($html, '<template') > strpos($html, '</a>') && 1 === substr_count($html, '<template') && 1 === substr_count($html, '</template>'));
check('modal: two instances never share an id', 1 === preg_match('/href="#([^"]+)"/', $html, $a) && 1 === preg_match('/href="#([^"]+)"/', $render(), $b) && $a[1] !== $b[1]);
check('modal: an icon is printed in the trigger and an image in the content', false !== strpos($render(array('icon' => 'star')), '<svg class="uniblocks-icon uniblocks-modal__icon"') && false !== strpos($render(array('image' => array('url' => 'https://example.test/a.jpg'))), 'src="https://example.test/a.jpg" alt="" class="uniblocks-modal__image"'));
check('modal: an empty title is not printed, and a trigger without a label or a modal without content render nothing', false === strpos($render(array('title' => '')), '<h2') && '' === $render(array('triggerLabel' => '')) && '' === $render(array('title' => '', 'content' => '')) && false !== strpos($render(array('title' => '', 'content' => '', 'image' => array('url' => 'https://example.test/a.jpg'))), '<img'));
check('modal: the colours become their variables', false !== strpos($render(array('backgroundColor' => '#111111', 'textColor' => '#eeeeee')), '--uniblocks-modal-bg:#111111;--uniblocks-modal-color:#eeeeee') && false === strpos($render(array('backgroundColor' => 'x;y')), 'modal-bg'));
check('modal: rendering enqueues the style and the lightbox helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-modal')), 'wp_enqueue_script' => array(array('uniblocks-helper-lightbox'))) === $calls && array('uniblocks-helper-lightbox') === Assets::handles('modal', 'script'));
$evil = $render(array('triggerLabel' => $bad, 'title' => $bad, 'content' => $bad . '<img src=x onerror=alert(1)>', 'icon' => $bad, 'image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'backgroundColor' => $bad, 'textColor' => $bad));
check('modal hostile: the texts are escaped, a script and an event handler of the content are dropped', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+=/', $evil));
