<?php
/**
 * Image hotspots component tests: the definition, the default image and points with their popovers, the position clamp, the links, the icon, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('image-hotspots', $raw, $attrs);
$def    = Registry::get('image-hotspots');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('image-hotspots: the definition loads with its properties in order', is_array($def) && array('image', 'points', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('x', 'y', 'title', 'text', 'link', 'linkLabel', 'icon') === array_keys($def['properties']['points']['fields']) && 2 === count($def['properties']['points']['default']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion']);
check('image-hotspots defaults: the image and two points, each a named button that controls a hidden popover', 1 === substr_count($html, 'uniblocks-image-hotspots__image') && 2 === substr_count($html, '__button"') && 2 === substr_count($html, 'aria-expanded="false"') && 2 === substr_count($html, 'role="region"') && 2 === substr_count($html, ' hidden>') && 1 === preg_match('/aria-controls="(uniblocks-image-hotspots-\d+-0)" aria-label="First hotspot">\+<\/button>\s*<div class="uniblocks-image-hotspots__popover" id="\1"/', $html) && false !== strpos($html, 'style="left:30%;top:40%"') && false !== strpos($html, 'style="left:70%;top:60%"') && false !== strpos($html, '<p>Text of the first hotspot.</p>'));
check('image-hotspots: a position is clamped to the image', false !== ($edge = $render(array('points' => array(array('x' => 150, 'y' => -3))))) && false !== strpos($edge, 'left:100%;top:0%'));
check('image-hotspots: an icon replaces the plus sign, a link needs its address and its label', false !== strpos($render(array('points' => array(array('icon' => 'star')))), '<svg') && false !== strpos($render(array('points' => array(array('link' => array('url' => 'https://example.test/'), 'linkLabel' => 'Go')))), '<a href="https://example.test/">Go</a>') && false === strpos($render(array('points' => array(array('linkLabel' => 'Go')))), '<a '));
check('image-hotspots: without a point the image prints alone, without an image nothing', false === strpos($render(array('points' => array())), '__point') && false !== strpos($render(array('points' => array())), '<img') && '' === $render(array('image' => array('url' => ''))));
check('image-hotspots: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-image-hotspots')), 'wp_enqueue_script' => array(array('uniblocks-image-hotspots'))) === $calls && array('uniblocks-image-hotspots') === Assets::handles('image-hotspots', 'script'));
$evil = $render(array('image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'points' => array(array('x' => $bad, 'y' => $bad, 'title' => $bad, 'text' => $bad, 'icon' => $bad, 'link' => array('url' => 'javascript:alert(1)'), 'linkLabel' => $bad)), 'accentColor' => $bad));
check('image-hotspots hostile: the texts are escaped, no value breaks out of the style or an attribute and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2 && 1 === preg_match('/style="left:[\d.]+%;top:[\d.]+%"/', $evil));
