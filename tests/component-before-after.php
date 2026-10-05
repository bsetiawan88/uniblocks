<?php
/**
 * Before and after component tests: the definition, the default images, labels and range handle, the orientation, the start position, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('before-after', $raw, $attrs);
$def    = Registry::get('before-after');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('before-after: the definition loads with its properties in order', is_array($def) && array('before', 'after', 'beforeLabel', 'afterLabel', 'orientation', 'position', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && 50 === $def['properties']['position']['default']);
check('before-after defaults: two images, two labels and a named range input over them at 50', false !== strpos($html, 'class="uniblocks-before-after__before"') && false !== strpos($html, 'class="uniblocks-before-after__after"') && false !== strpos($html, 'label--before">Before</span>') && false !== strpos($html, 'label--after">After</span>') && false !== strpos($html, '<input class="uniblocks-before-after__range" type="range" min="0" max="100" step="1" value="50" aria-label="Before / After">') && false !== strpos($html, '--uniblocks-before-after-position:50%') && false !== strpos($html, 'uniblocks-before-after--horizontal'));
check('before-after: the vertical orientation, an unlisted one falls back to horizontal', false !== strpos($render(array('orientation' => 'vertical')), '--vertical') && false !== strpos($render(array('orientation' => 'diagonal')), '--horizontal'));
check('before-after: the start position is printed on the variable and the range, and clamped', false !== ($start = $render(array('position' => 30))) && false !== strpos($start, 'position:30%') && false !== strpos($start, 'value="30"') && false !== strpos($render(array('position' => 150)), 'value="100"') && false !== strpos($render(array('position' => -5)), 'value="0"'));
check('before-after: without labels none is printed and the range is named by the default text', false === strpos(($bare = $render(array('beforeLabel' => '', 'afterLabel' => ''))), '__label') && false !== strpos($bare, 'aria-label="Before / after"'));
check('before-after: a missing image renders nothing', '' === $render(array('before' => array('url' => ''))) && '' === $render(array('after' => array('url' => ''))));
check('before-after: the accent colour becomes the shared variable', false !== strpos($render(array('accentColor' => '#abcdef')), '--uniblocks-accent:#abcdef'));
check('before-after: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-before-after')), 'wp_enqueue_script' => array(array('uniblocks-before-after'))) === $calls && array('uniblocks-before-after') === Assets::handles('before-after', 'script'));
$evil = $render(array('before' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'after' => array('url' => 'https://example.test/b.jpg', 'alt' => $bad), 'beforeLabel' => $bad, 'afterLabel' => $bad, 'orientation' => $bad, 'position' => $bad, 'accentColor' => $bad));
check('before-after hostile: the labels and alt texts are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
