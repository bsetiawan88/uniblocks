<?php
/**
 * Countdown component tests: the definition, a fixed date in the past and in the future, the per visitor mode, the units shown, the expiry actions, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('countdown', $raw, $attrs);
$def    = Registry::get('countdown');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('countdown: the definition loads with its properties in order', is_array($def) && array('mode', 'date', 'days', 'hours', 'minutes', 'showDays', 'showHours', 'showMinutes', 'showSeconds', 'labelDays', 'labelHours', 'labelMinutes', 'labelSeconds', 'expiry', 'message', 'accentColor', 'numberSize', 'labelSize', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'date-time' === $def['properties']['date']['type'] && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && '2027-01-01 00:00' === $def['properties']['date']['default']);
$future = $render(array('date' => '2099-01-01 00:00'));
check('countdown fixed: a future date prints four units with their labels, the end for the script and a hidden message', 4 === substr_count($future, 'uniblocks-countdown__unit"') && false !== strpos($future, 'data-uniblocks-end="2099-01-01T00:00:00+00:00"') && false !== strpos($future, '>Days</span>') && false !== strpos($future, '>Seconds</span>') && false !== strpos($future, 'aria-live="off"') && false !== strpos($future, 'role="status" aria-live="polite"') && 1 === preg_match('/__message" hidden>The offer has ended\./', $future) && false === strpos($future, 'is-expired'));
check('countdown fixed: the server prints the remaining time, a far date more days than any unit holds', 1 === preg_match('/data-uniblocks-unit="86400"><span class="uniblocks-countdown__number">(\d{4,})</', $future) && 1 === preg_match('/unit="60"><span class="uniblocks-countdown__number">\d\d</', $future));
$past = $render(array('date' => '2000-01-01 00:00'));
check('countdown fixed: a past date prints zeros, the expired class and the visible message', 4 === substr_count($past, '__number">00<') && false !== strpos($past, 'is-expired') && false !== strpos($past, '<p class="uniblocks-countdown__message">The offer has ended.</p>') && false === strpos($past, ' hidden'));
check('countdown expiry: hide hides the expired timer and prints no message', false !== ($gone = $render(array('date' => '2000-01-01 00:00', 'expiry' => 'hide'))) && false !== strpos($gone, ' hidden data-uniblocks-expiry="hide"') && false === strpos($gone, '__message') && false === strpos($render(array('date' => '2099-01-01 00:00', 'expiry' => 'hide')), 'is-expired'));
check('countdown expiry: an empty message prints none', false === strpos($render(array('message' => '')), '__message'));
check('countdown visitor: the duration of days, hours and minutes is printed and split into its units, with no end date', false !== ($visitor = $render(array('mode' => 'visitor', 'days' => 1, 'hours' => 2, 'minutes' => 3))) && false !== strpos($visitor, 'data-uniblocks-duration="93780"') && false === strpos($visitor, 'data-uniblocks-end') && 1 === preg_match('/unit="86400"><span class="uniblocks-countdown__number">01</', $visitor) && 1 === preg_match('/unit="3600"><span class="uniblocks-countdown__number">02</', $visitor) && 1 === preg_match('/unit="60"><span class="uniblocks-countdown__number">03</', $visitor) && false === strpos($visitor, 'is-expired'));
check('countdown visitor: a duration of zero is expired', false !== strpos($render(array('mode' => 'visitor', 'days' => 0, 'hours' => 0, 'minutes' => 0)), 'is-expired'));
check('countdown units: a hidden unit leaves the markup and hands its time to the next smaller one', false !== ($noDays = $render(array('mode' => 'visitor', 'days' => 1, 'hours' => 2, 'minutes' => 3, 'showDays' => false))) && false === strpos($noDays, 'unit="86400"') && 1 === preg_match('/unit="3600"><span class="uniblocks-countdown__number">26</', $noDays));
check('countdown units: the labels are printed', false !== ($labels = $render(array('labelDays' => 'D', 'labelHours' => 'H', 'labelMinutes' => 'M', 'labelSeconds' => 'S'))) && false !== strpos($labels, '>D</span>') && false !== strpos($labels, '>S</span>'));
check('countdown: the accent colour becomes the shared variable', false !== strpos($render(array('accentColor' => '#abcdef')), '--uniblocks-accent:#abcdef'));
check('countdown: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-countdown')), 'wp_enqueue_script' => array(array('uniblocks-countdown'))) === $calls && array('uniblocks-countdown') === Assets::handles('countdown', 'script'));
$evil = $render(array('mode' => $bad, 'date' => $bad, 'days' => $bad, 'labelDays' => $bad, 'labelSeconds' => $bad, 'expiry' => $bad, 'message' => $bad, 'accentColor' => $bad));
check('countdown hostile: the texts are escaped and an invalid date or mode breaks nothing', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
