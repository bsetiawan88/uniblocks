<?php
/**
 * Progress bar component tests: the definition, the default bars with their progressbar roles, the percent clamp, the percent label, the colours, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('progress-bar', $raw, $attrs);
$def    = Registry::get('progress-bar');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('progress-bar: the definition loads with its properties in order', is_array($def) && array('items', 'showPercent', 'accentColor', 'trackColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('label', 'percent') === array_keys($def['properties']['items']['fields']) && 3 === count($def['properties']['items']['default']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('in-view') === $def['helpers']);
check('progress-bar defaults: three named progressbars with their value and percent label, started by the in-view trigger', 3 === substr_count($html, 'role="progressbar"') && false !== strpos($html, 'aria-label="Design"') && false !== strpos($html, 'aria-valuenow="90"') && false !== strpos($html, '--uniblocks-percent: 75%') && false !== strpos($html, '<span>60%</span>') && false !== strpos($html, 'data-uniblocks-in-view="0.25"') && 3 === substr_count($html, 'aria-valuemin="0" aria-valuemax="100"'));
check('progress-bar: showPercent off hides the percent label only', false === strpos($render(array('showPercent' => false)), '<span>90%</span>') && 3 === substr_count($render(array('showPercent' => false)), 'role="progressbar"'));
check('progress-bar: a percent is clamped between 0 and 100, an invalid one falls back to 80', false !== ($bars = $render(array('items' => array(array('label' => 'a', 'percent' => 150), array('label' => 'b', 'percent' => -4), array('label' => 'c', 'percent' => 'x'))))) && false !== strpos($bars, 'aria-valuenow="100"') && false !== strpos($bars, 'aria-valuenow="0"') && false !== strpos($bars, 'aria-valuenow="80"'));
check('progress-bar: the colours become their variables on the root', false !== ($colors = $render(array('accentColor' => '#111111', 'trackColor' => '#222222'))) && false !== strpos($colors, '--uniblocks-accent:#111111') && false !== strpos($colors, '--uniblocks-track:#222222'));
check('progress-bar: no item renders nothing', '' === $render(array('items' => array())));
check('progress-bar: rendering enqueues the style and the in-view helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-progress-bar')), 'wp_enqueue_script' => array(array('uniblocks-helper-in-view'))) === $calls && array('uniblocks-helper-in-view') === Assets::handles('progress-bar', 'script'));
$evil = $render(array('items' => array(array('label' => $bad, 'percent' => $bad)), 'accentColor' => $bad, 'trackColor' => $bad));
check('progress-bar hostile: the label is escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && false !== strpos($evil, 'aria-valuenow="80"'));
