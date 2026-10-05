<?php
/**
 * Tooltip component tests: the definition, the default trigger and tip with their ARIA wiring, position and trigger modes, the icon, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('tooltip', $raw, $attrs);
$def    = Registry::get('tooltip');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('tooltip: the definition loads with its properties in order', is_array($def) && array('text', 'icon', 'tip', 'position', 'trigger', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('tooltip: the position and trigger options and their defaults', array('top', 'right', 'bottom', 'left') === array_keys($def['properties']['position']['options']) && array('hover', 'click') === array_keys($def['properties']['trigger']['options']) && 'top' === $def['properties']['position']['default'] && 'hover' === $def['properties']['trigger']['default']);
check('tooltip defaults: a trigger button described by a tooltip element', 1 === preg_match('/aria-describedby="(uniblocks-tooltip-\d+)">Hover me<\/button>.*role="tooltip" id="\1">A short explanation\./s', $html) && false !== strpos($html, 'uniblocks-tooltip--top uniblocks-tooltip--hover'));
check('tooltip: the position and the trigger become class modifiers, unlisted values fall back', false !== strpos($render(array('position' => 'left', 'trigger' => 'click')), 'uniblocks-tooltip--left') && false !== strpos($render(array('position' => 'left', 'trigger' => 'click')), 'uniblocks-tooltip--click') && false !== strpos($render(array('position' => 'x', 'trigger' => 'y')), 'uniblocks-tooltip--top'));
check('tooltip: an icon is printed in the trigger, with or without a text', false !== strpos($render(array('icon' => 'star')), '<svg') && false !== strpos($render(array('icon' => 'star', 'text' => '')), '<svg') && false === strpos($html, '<svg'));
check('tooltip: no trigger or no tip renders nothing', '' === $render(array('text' => '', 'icon' => '')) && '' === $render(array('tip' => '')));
check('tooltip: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-tooltip')), 'wp_enqueue_script' => array(array('uniblocks-tooltip'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array('uniblocks-tooltip') === Assets::handles('tooltip', 'script'));
$evil = $render(array('text' => $bad, 'tip' => $bad, 'icon' => $bad, 'position' => $bad, 'trigger' => $bad, 'accentColor' => $bad));
check('tooltip hostile: the texts are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
