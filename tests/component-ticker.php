<?php
/**
 * Ticker component tests: the definition, the default list and its hidden copy, the label, the links, the direction and
 * speed, the image mode, the edge fade, nothing to show, the assets (CSS only) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('ticker', $raw, $attrs);
$def    = Registry::get('ticker');
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/ticker/' . $file);
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('ticker: the definition loads with its properties in order', is_array($def) && array('label', 'items', 'media', 'speed', 'direction', 'pauseOnHover', 'fade', 'imageHeight', 'gap', 'itemPadding', 'textColor', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('text', 'image', 'link') === array_keys($def['properties']['items']['fields']) && 3 === count($def['properties']['items']['default']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && '1.2.0' === $def['version']);
check('ticker: text is the media mode, the fade is on and the style numbers carry their presets', 'text' === $def['properties']['media']['default'] && array('text', 'image') === array_keys($def['properties']['media']['options']) && true === $def['properties']['fade']['default'] && array(24, 32, 40, 50, 60) === $def['properties']['imageHeight']['presets'] && '--uniblocks-ticker-image-height' === $def['properties']['imageHeight']['cssVar'] && array(0, 16, 24, 32, 50) === $def['properties']['gap']['presets'] && '--uniblocks-ticker-gap' === $def['properties']['gap']['cssVar'] && array(0, 16, 30) === $def['properties']['itemPadding']['presets'] && '--uniblocks-ticker-item-padding' === $def['properties']['itemPadding']['cssVar']);
check('ticker defaults: the label, a list of the items and a copy of it hidden from assistive technology and made inert', false !== strpos($html, '__label">Latest</span>') && 2 === substr_count($html, '<ul ') && 1 === substr_count($html, 'aria-hidden="true" inert') && 6 === substr_count($html, 'uniblocks-ticker__item') && false !== strpos($html, '>New release is out</li>') && false !== strpos($html, 'uniblocks-ticker--left uniblocks-ticker--pause') && false !== strpos($html, '--uniblocks-ticker-duration:30s'));
check('ticker: a link wraps its item in both lists', 2 === substr_count($render(array('items' => array(array('text' => 'a', 'link' => array('url' => 'https://example.test/'))))), '<a href="https://example.test/">a</a>'));
check('ticker: the direction, the pause and the label are respected', false !== ($right = $render(array('direction' => 'right', 'pauseOnHover' => false, 'label' => ''))) && false !== strpos($right, 'ticker--right') && false === strpos($right, '--pause') && false === strpos($right, '__label') && false !== strpos($render(array('direction' => 'up')), 'ticker--left'));
check('ticker: the speed is clamped between 5 and 120 seconds', false !== strpos($render(array('speed' => 1)), 'duration:5s') && false !== strpos($render(array('speed' => 999)), 'duration:120s'));
check('ticker: the default output is the text mode, byte for byte', $html === $render(array('media' => 'text', 'fade' => true)) && false === strpos($html, '__image') && false === strpos($html, '--no-fade'));
check('ticker text mode: an item without text still prints its empty item, as before', 2 === substr_count($render(array('items' => array(array('text' => '')))), '<li class="uniblocks-ticker__item"></li>'));

// Image mode: an item prints its image, wrapped by its link, and an item without an image is left out.
$images = $render(array('media' => 'image', 'items' => array(
	array('text' => 'a', 'image' => array('url' => 'https://example.test/a.png', 'alt' => 'ignored'), 'link' => array('url' => 'https://example.test/')),
	array('text' => 'b', 'image' => array('url' => 'https://example.test/b.png')),
	array('text' => 'c'),
)));
check('ticker image mode: each image prints once per list, with an empty alt, wrapped by the item link', 4 === substr_count($images, '<img src="https://example.test/') && 2 === substr_count($images, '<a href="https://example.test/"><img src="https://example.test/a.png" alt="" class="uniblocks-ticker__image" loading="lazy"></a>') && 2 === substr_count($images, '<img src="https://example.test/b.png" alt="" class="uniblocks-ticker__image" loading="lazy">') && false === strpos($images, '>a</li>') && false === strpos($images, '>c</li>'));
check('ticker: an image mode without any image still prints its empty track', str_contains($render(array('media' => 'image')), 'uniblocks-ticker__track') && 2 === substr_count($render(array('media' => 'image', 'items' => array(array('text' => 'x')))), '<ul '));

// The edge fade can be switched off.
check('ticker: the faded edges are on unless they are switched off', str_contains($render(), '--pause') && false === strpos($render(), '--no-fade') && str_contains($render(array('fade' => false)), 'uniblocks-ticker--no-fade'));

check('ticker: no item renders nothing', '' === $render(array('items' => array())));
check('ticker: rendering enqueues the style and no script', array('wp_enqueue_style' => array(array('uniblocks-ticker'))) === $calls && array() === Assets::handles('ticker', 'script'));

// The stylesheet reads the new variables and drops the mask when the fade is off.
check('ticker styles: the gap, the item padding, the image height and the fade switch are their variables', str_contains($files('style.css'), 'gap: var(--uniblocks-ticker-gap, 2rem)') && str_contains($files('style.css'), 'padding: 0 var(--uniblocks-ticker-item-padding, 1rem)') && str_contains($files('style.css'), 'height: var(--uniblocks-ticker-image-height, 2rem)') && str_contains($files('style.css'), '.uniblocks-ticker__image') && str_contains($files('style.css'), '.uniblocks-ticker--no-fade .uniblocks-ticker__viewport') && str_contains($files('style.css'), 'mask-image: none;'));

$evil = $render(array('label' => $bad, 'items' => array(array('text' => $bad, 'link' => array('url' => 'javascript:alert(1)'))), 'speed' => $bad, 'direction' => $bad, 'accentColor' => $bad, 'media' => $bad, 'imageHeight' => $bad, 'gap' => $bad, 'itemPadding' => $bad));
check('ticker hostile: the texts are escaped and a javascript link is refused', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && false === strpos($evil, 'javascript:') && 0 === preg_match('/\son\w+="/', $evil));
