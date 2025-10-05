<?php
/**
 * Flip box component tests: the definition, the default front and back, the title tag, the link, the image or icon, the style properties, the assets (CSS only) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('flip-box', $raw, $attrs);
$def    = Registry::get('flip-box');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('flip-box: the definition loads with its properties in order', is_array($def) && array('icon', 'image', 'frontTitle', 'frontText', 'backTitle', 'backText', 'link', 'linkLabel', 'titleTag', 'accentColor', 'height', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('flip-box defaults: a focusable box with a front (icon and title) and a back (title and text) side', false !== strpos($html, 'tabindex="0"') && 1 === substr_count($html, 'uniblocks-flip-box__front') && 1 === substr_count($html, 'uniblocks-flip-box__back') && false !== strpos($html, '>Front title</h3>') && false !== strpos($html, '>Back title</h3>') && false !== strpos($html, 'Say more on the back.') && false !== strpos($html, '<svg') && false !== strpos($html, '--uniblocks-flip-box-height:280px'));
check('flip-box: without a link the back has no link', false === strpos($html, '<a '));
check('flip-box: a link is printed on the back with its label, or its address when the label is empty', false !== strpos($render(array('link' => array('url' => 'https://example.test/x'))), '>Learn more</a>') && false !== strpos($render(array('link' => array('url' => 'https://example.test/x'), 'linkLabel' => '')), '>https://example.test/x</a>') && false !== strpos($render(array('link' => array('url' => 'https://example.test/x'))), 'href="https://example.test/x"'));
check('flip-box: the title tag is chosen from the list, an unlisted one falls back to h3', false !== strpos($render(array('titleTag' => 'h5')), '<h5 class="uniblocks-flip-box__title">') && false !== strpos($render(array('titleTag' => 'script')), '<h3 class') && false === strpos($render(array('titleTag' => 'script')), '<script'));
check('flip-box: an image replaces the icon', false !== ($img = $render(array('image' => array('url' => 'https://example.test/a.jpg')))) && false !== strpos($img, 'src="https://example.test/a.jpg"') && false === strpos($img, '<svg'));
check('flip-box: an out-of-range height is clamped, an invalid colour adds nothing', false !== strpos($render(array('height' => 5)), 'height:100px') && false !== strpos($render(array('height' => 99999)), 'height:800px') && false !== strpos($render(array('accentColor' => '#00ff00')), '--uniblocks-accent:#00ff00') && false === strpos($render(array('accentColor' => 'x;y')), 'accent'));
check('flip-box: rendering enqueues the style and no script', array('wp_enqueue_style' => array(array('uniblocks-flip-box'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array() === Assets::handles('flip-box', 'script'));
$evil = $render(array('frontTitle' => $bad, 'frontText' => $bad, 'backTitle' => $bad, 'backText' => $bad, 'linkLabel' => $bad, 'link' => array('url' => 'javascript:alert(1)'), 'icon' => $bad, 'accentColor' => $bad, 'height' => $bad));
check('flip-box hostile: text is escaped and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil));
