<?php
/**
 * Announcement bar component tests: the definition, the default bar with its Button component and close button, the position and sticky class, the dismissal key, the colours, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('announcement-bar', $raw, $attrs);
$def    = Registry::get('announcement-bar');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('announcement-bar: the definition loads with its properties in order', is_array($def) && array('text', 'buttonLabel', 'buttonLink', 'position', 'sticky', 'dismissible', 'dismissLabel', 'backgroundColor', 'textColor', 'buttonColor', 'buttonTextColor') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('button') === $def['requires']);
check('announcement-bar defaults: a top bar with the text, the small Button component and a named close button', false !== strpos($html, 'uniblocks-announcement-bar uniblocks-announcement-bar--top') && false !== strpos($html, '__text">Free shipping on every order this week.</div>') && false !== strpos($html, 'uniblocks-button__link--small') && false !== strpos($html, '>Shop now</span>') && false !== strpos($html, '<button class="uniblocks-announcement-bar__close" type="button" aria-label="Close">') && false === strpos($html, 'is-sticky'));
check('announcement-bar defaults: the dismissal key is twelve hexadecimal digits of the text, the same for the same text and another for another', 1 === preg_match('/data-uniblocks-key="([0-9a-f]{12})"/', $html, $a) && 1 === preg_match('/data-uniblocks-key="([0-9a-f]{12})"/', $render(), $b) && $a[1] === $b[1] && 1 === preg_match('/data-uniblocks-key="([0-9a-f]{12})"/', $render(array('text' => 'Another')), $c) && $a[1] !== $c[1]);
check('announcement-bar: not dismissible prints no close button and no key', false === strpos(($fixed = $render(array('dismissible' => false))), '__close') && false === strpos($fixed, 'data-uniblocks-key'));
check('announcement-bar: the bottom position, the sticky class and the close label are printed, an unlisted position falls back', false !== ($bottom = $render(array('position' => 'bottom', 'sticky' => true, 'dismissLabel' => 'Dismiss'))) && false !== strpos($bottom, '--bottom is-sticky') && false !== strpos($bottom, 'aria-label="Dismiss"') && false !== strpos($render(array('position' => 'middle')), '--top'));
check('announcement-bar: the button link and label are printed, and no label means no button', false !== strpos($render(array('buttonLink' => array('url' => 'https://example.test/'))), 'href="https://example.test/"') && false === strpos($render(array('buttonLabel' => '')), 'uniblocks-button'));
check('announcement-bar: the four colours become their variables', false !== ($style = $render(array('backgroundColor' => '#111111', 'textColor' => '#222222', 'buttonColor' => '#333333', 'buttonTextColor' => '#444444'))) && false !== strpos($style, '--uniblocks-announcement-bar-bg:#111111') && false !== strpos($style, '--uniblocks-announcement-bar-color:#222222') && false !== strpos($style, '--uniblocks-button-bg:#333333') && false !== strpos($style, '--uniblocks-button-color:#444444'));
check('announcement-bar: an empty text or a text of empty tags renders nothing', '' === $render(array('text' => '')) && '' === $render(array('text' => '<p> </p>')));
check('announcement-bar: rendering enqueues the style, the style of the required button and the script of the component', in_array(array('uniblocks-announcement-bar'), $calls['wp_enqueue_style'], true) && in_array(array('uniblocks-button'), $calls['wp_enqueue_style'], true) && array(array('uniblocks-announcement-bar')) === $calls['wp_enqueue_script'] && array('uniblocks-announcement-bar') === Assets::handles('announcement-bar', 'script'));
$evil = $render(array('text' => $bad . '<img src=x onerror=alert(1)>', 'buttonLabel' => $bad, 'buttonLink' => array('url' => 'javascript:alert(1)'), 'position' => $bad, 'dismissLabel' => $bad, 'backgroundColor' => $bad, 'textColor' => $bad, 'buttonColor' => $bad, 'buttonTextColor' => $bad));
check('announcement-bar hostile: the labels are escaped, a script, an event handler and a javascript link are dropped', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+=/', $evil));
