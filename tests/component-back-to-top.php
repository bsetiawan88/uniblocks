<?php
/**
 * Back to top component tests: the definition, the default button, the position, the offset, the label, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('back-to-top', $raw, $attrs);
$def    = Registry::get('back-to-top');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('back-to-top: the definition loads with its properties in order', is_array($def) && array('icon', 'label', 'position', 'offset', 'accentColor') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('back-to-top defaults: one named button of the right side, shown after 300 pixels, with an icon', 1 === substr_count($html, '<button ') && false !== strpos($html, 'type="button"') && false !== strpos($html, 'aria-label="Back to top"') && false !== strpos($html, 'uniblocks-back-to-top--right') && false !== strpos($html, 'data-uniblocks-offset="300"') && false !== strpos($html, '<svg'));
check('back-to-top: the position, the offset and the label are printed, an unlisted position falls back', false !== ($left = $render(array('position' => 'left', 'offset' => 500, 'label' => 'Top'))) && false !== strpos($left, 'uniblocks-back-to-top--left') && false !== strpos($left, 'data-uniblocks-offset="500"') && false !== strpos($left, 'aria-label="Top"') && false !== strpos($render(array('position' => 'up')), '--right'));
check('back-to-top: the offset is clamped and an invalid one falls back to the default', false !== strpos($render(array('offset' => 99999)), 'offset="5000"') && false !== strpos($render(array('offset' => -5)), 'offset="0"') && false !== strpos($render(array('offset' => 'far')), 'offset="300"'));
check('back-to-top: the accent colour becomes the shared variable', false !== strpos($render(array('accentColor' => '#123456')), '--uniblocks-accent:#123456'));
check('back-to-top: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-back-to-top')), 'wp_enqueue_script' => array(array('uniblocks-back-to-top'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array('uniblocks-back-to-top') === Assets::handles('back-to-top', 'script'));
$evil = $render(array('label' => $bad, 'position' => $bad, 'icon' => $bad, 'offset' => $bad, 'accentColor' => $bad));
check('back-to-top hostile: the label is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
