<?php
/**
 * Image accordion component tests: the definition, the default panels with their buttons, the trigger and direction, the links, the height, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('image-accordion', $raw, $attrs);
$def    = Registry::get('image-accordion');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('image-accordion: the definition loads with its properties in order', is_array($def) && array('items', 'trigger', 'direction', 'height', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('image', 'title', 'text', 'link', 'linkLabel') === array_keys($def['properties']['items']['fields']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion']);
check('image-accordion defaults: panels with an image and a button each, only the first open', 3 === substr_count($html, '__item') && 1 === substr_count($html, 'is-open') && 3 === substr_count($html, '<button ') && 1 === substr_count($html, 'aria-expanded="true"') && 2 === substr_count($html, 'aria-expanded="false"') && 3 === substr_count($html, '<img ') && false !== strpos($html, '>First panel</button>') && false !== strpos($html, '<p>Text of the first panel.</p>') && false !== strpos($html, 'accordion--horizontal uniblocks-image-accordion--hover') && false !== strpos($html, '--uniblocks-image-accordion-height:400px'));
check('image-accordion: the trigger and direction are class modifiers, unlisted ones fall back', false !== strpos($render(array('trigger' => 'click', 'direction' => 'vertical')), '--vertical uniblocks-image-accordion--click') && false !== strpos($render(array('trigger' => 'x', 'direction' => 'y')), '--horizontal uniblocks-image-accordion--hover'));
check('image-accordion: a link with its label is printed, a link without an address is not', false !== strpos($render(array('items' => array(array('title' => 'T', 'link' => array('url' => 'https://example.test/'))))), '<a class="uniblocks-image-accordion__link" href="https://example.test/">Learn more</a>') && false === strpos($render(array('items' => array(array('title' => 'T', 'linkLabel' => 'Go')))), '<a '));
check('image-accordion: the height is clamped between 150 and 900', false !== strpos($render(array('height' => 10)), 'height:150px') && false !== strpos($render(array('height' => 5000)), 'height:900px'));
check('image-accordion: no item renders nothing', '' === $render(array('items' => array())));
check('image-accordion: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-image-accordion')), 'wp_enqueue_script' => array(array('uniblocks-image-accordion'))) === $calls && array('uniblocks-image-accordion') === Assets::handles('image-accordion', 'script'));
$evil = $render(array('items' => array(array('image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'title' => $bad, 'text' => $bad, 'link' => array('url' => 'javascript:alert(1)'), 'linkLabel' => $bad)), 'trigger' => $bad, 'direction' => $bad, 'height' => $bad, 'accentColor' => $bad));
check('image-accordion hostile: the texts are escaped and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
