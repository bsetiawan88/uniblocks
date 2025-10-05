<?php
/**
 * Divider component tests: the definition, the rendered HTML for the defaults
 * (a bare separator), an icon and a text on the line, the line style, the
 * alignment, the style properties (line colour, weight, width, spacing) and
 * hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root   = 'class="uniblocks-divider uniblocks-divider--solid uniblocks-divider--center"';
$star   = Icons::svg('star', 'uniblocks-divider__icon');
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('divider', $raw, $attrs);
$line   = static fn(string $attrs = '') => '<div ' . ($attrs ?: $root) . " role=\"separator\"></div>\n";
$with   = static fn(string $content, string $attrs = '') => '<div ' . ($attrs ?: $root) . '><span class="uniblocks-divider__content">' . $content . "</span></div>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/divider/' . $file);

// Definition.
$def = Registry::get('divider');
check('divider: the definition loads with its properties in order', is_array($def) && array('lineStyle', 'icon', 'text', 'alignment', 'lineColor', 'weight', 'width', 'spacing', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('divider: the style properties feed their variables, the width in percent', array('lineColor' => '--uniblocks-divider-color', 'weight' => '--uniblocks-divider-weight', 'width' => '--uniblocks-divider-width', 'spacing' => '--uniblocks-divider-spacing') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, without_entrance($def['properties']))) && array('weight' => 'px', 'width' => '%', 'spacing' => 'px') === array_filter(array_map(static fn($prop) => $prop['unit'] ?? null, without_entrance($def['properties']))) && !isset($def['properties']['weight']['default'], $def['properties']['width']['default'], $def['properties']['spacing']['default']));
check('divider: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('gutenberg' => 'minus', 'elementor' => 'eicon-divider') === $def['icon']);

// Defaults: a bare line.
$html = $render();
check('divider defaults: an empty solid, centred separator', '<div class="uniblocks-divider uniblocks-divider--solid uniblocks-divider--center" role="separator"></div>' . "\n" === $html && $line() === $html);
check('divider defaults: no icon, no content element and no style attribute', false === strpos($html, '<svg') && false === strpos($html, '<span') && false === strpos($html, 'style='));
check('divider: the same input renders the same HTML', $html === $render());
check('divider: it is always rendered, also with everything emptied', $line() === $render(array('icon' => '', 'text' => '')) && $line() === $render(array('text' => "  \n ")));

// Line style and alignment.
check('divider: every line style has its class modifier', array() === array_filter(array('solid', 'dashed', 'dotted', 'double'), static fn($style) => $line('class="uniblocks-divider uniblocks-divider--' . $style . ' uniblocks-divider--center"') !== $render(array('lineStyle' => $style))));
check('divider: an unlisted line style falls back to solid', array() === array_filter(array('wavy', 'DASHED', 'dashed" onclick="x', array('dashed')), static fn($style) => $line() !== $render(array('lineStyle' => $style))));
check('divider: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $line('class="uniblocks-divider uniblocks-divider--solid uniblocks-divider--' . $side . '"') !== $render(array('alignment' => $side))));
check('divider: an unlisted alignment falls back to center', array() === array_filter(array('justify', 'LEFT', 'left" onclick="x', array('left')), static fn($side) => $line() !== $render(array('alignment' => $side))));

// Icon and text on the line.
check('divider: a text sits on the line and the root is no separator', $with('Or') === $render(array('text' => 'Or')) && false === strpos($render(array('text' => 'Or')), 'role='));
check('divider: an icon sits on the line and the root is no separator', $with($star) === $render(array('icon' => 'star')) && '' !== $star && false === strpos($render(array('icon' => 'star')), 'role='));
check('divider: the icon comes before the text', $with($star . 'Featured') === $render(array('text' => 'Featured', 'icon' => 'star')));
check('divider: a text of 0 is printed', $with('0') === $render(array('text' => '0')));
check('divider: an unknown icon name is no icon', array() === array_filter(array('no-such-icon', 'Star', '../icons', '<svg onload=alert(1)>', array('star'), 5), static fn($icon) => $line() !== $render(array('icon' => $icon))) && $with('Or') === $render(array('icon' => 'no-such-icon', 'text' => 'Or')));
check('divider: the content keeps the line style and the alignment', $with($star . 'Or', 'class="uniblocks-divider uniblocks-divider--dotted uniblocks-divider--left"') === $render(array('icon' => 'star', 'text' => 'Or', 'lineStyle' => 'dotted', 'alignment' => 'left')) && $with('Or', 'class="uniblocks-divider uniblocks-divider--double uniblocks-divider--right"') === $render(array('text' => 'Or', 'lineStyle' => 'double', 'alignment' => 'right')));

// Style properties.
check('divider: a line colour becomes the --uniblocks-divider-color variable on the root, before the role', $line($root . ' style="--uniblocks-divider-color:#16a34a"') === $render(array('lineColor' => '#16a34a')) && $with('Or', $root . ' style="--uniblocks-divider-color:#ABC"') === $render(array('text' => 'Or', 'lineColor' => '#ABC')));
check('divider: a weight and a spacing become their variables in pixels, a width in percent', $line($root . ' style="--uniblocks-divider-weight:3px"') === $render(array('weight' => 3)) && $line($root . ' style="--uniblocks-divider-width:50%"') === $render(array('width' => 50)) && $line($root . ' style="--uniblocks-divider-width:33.3%"') === $render(array('width' => '33.3')) && $line($root . ' style="--uniblocks-divider-spacing:24px"') === $render(array('spacing' => 24)));
check('divider: out-of-range values are clamped, and a spacing of 0 is kept', $line($root . ' style="--uniblocks-divider-weight:1px;--uniblocks-divider-width:1%;--uniblocks-divider-spacing:0px"') === $render(array('weight' => 0, 'width' => 0, 'spacing' => 0)) && $line($root . ' style="--uniblocks-divider-weight:20px;--uniblocks-divider-width:100%;--uniblocks-divider-spacing:200px"') === $render(array('weight' => 999, 'width' => 999, 'spacing' => 999)) && $line($root . ' style="--uniblocks-divider-spacing:0px"') === $render(array('spacing' => -5)));
check('divider: no value, an emptied one and an invalid one add no style attribute', array() === array_filter(array(array('lineColor' => ''), array('lineColor' => 'red'), array('lineColor' => '#fff;color:red'), array('lineColor' => array('#fff')), array('weight' => null), array('weight' => ''), array('weight' => 'thick'), array('width' => '50%'), array('width' => array(50)), array('spacing' => '24px;color:red')), static fn($raw) => $line() !== $render($raw)));
check('divider: the four style properties share one style attribute, in definition order', $line('class="uniblocks-divider uniblocks-divider--dashed uniblocks-divider--left" style="--uniblocks-divider-color:#000;--uniblocks-divider-weight:2px;--uniblocks-divider-width:40%;--uniblocks-divider-spacing:8px"') === $render(array('spacing' => 8, 'width' => 40, 'weight' => 2, 'lineColor' => '#000', 'alignment' => 'left', 'lineStyle' => 'dashed')));
check('divider: with native style the colour, the weight, the width and the spacing are left to the builder', $line('class="uniblocks-divider uniblocks-divider--dashed uniblocks-divider--center"') === Renderer::render('divider', array('lineStyle' => 'dashed', 'lineColor' => '#000', 'weight' => 2, 'width' => 40, 'spacing' => 8), '', true) && $with('Or') === Renderer::render('divider', array('text' => 'Or', 'width' => 40), '', true));
check('divider: the classes, the style and the role join the root attributes already there', $line('class="uniblocks-divider wp-block-test uniblocks-divider--solid uniblocks-divider--center" style="color:red;--uniblocks-divider-width:50%" id="x"') === $render(array('width' => 50), 'class="uniblocks-divider wp-block-test" style="color:red;" id="x"') && $with('Or', 'class="uniblocks-divider wp-block-test uniblocks-divider--solid uniblocks-divider--center" id="x"') === $render(array('text' => 'Or'), 'class="uniblocks-divider wp-block-test" id="x"'));
check('divider: the template prints no variable itself and the stylesheet reads the four, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'border-top: var(--uniblocks-divider-weight, 1px) solid var(--uniblocks-divider-color, var(--uniblocks-border, rgba(128, 128, 128, 0.4)));') && false !== strpos($files('style.css'), 'calc(100% - var(--uniblocks-divider-width, 100%))') && false !== strpos($files('style.css'), 'padding: var(--uniblocks-divider-spacing, 1rem) 0;') && false === strpos($files('style.css'), '!important'));
check('divider: every selector of the stylesheet starts with the root class', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-divider(?![a-z0-9]))\S/m', $files('style.css')));

// Everything at once.
check('divider: icon, text, line style, alignment and the four style values', $with(Icons::svg('heart', 'uniblocks-divider__icon') . 'With love', 'class="uniblocks-divider uniblocks-divider--double uniblocks-divider--right" style="--uniblocks-divider-color:#16a34a;--uniblocks-divider-weight:4px;--uniblocks-divider-width:80%;--uniblocks-divider-spacing:32px"') === $render(array('lineStyle' => 'double', 'icon' => 'heart', 'text' => 'With love', 'alignment' => 'right', 'lineColor' => '#16a34a', 'weight' => 4, 'width' => 80, 'spacing' => 32)));

// Hostile input.
$html = $render(array('lineStyle' => '"><script>', 'icon' => '"><script>alert(1)</script>', 'text' => '<script>alert(2)</script><b>Bold</b> & "quoted"', 'alignment' => '"><script>', 'lineColor' => 'red;background:url(x)', 'weight' => '2px" onclick="x', 'width' => '<script>', 'spacing' => 'javascript:alert(3)'));
check('divider hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('divider hostile: markup in the text is dropped, the rest is escaped and the selects and the icon fall back', $with('Bold &amp; &quot;quoted&quot;') === $html);
check('divider hostile: a text cannot add an element or an attribute', $with('&quot;&gt;') === $render(array('text' => '"><img src=x onerror=alert(1)>')) && $with('&quot; onclick=&quot;alert(1)') === $render(array('text' => '" onclick="alert(1)')));
check('divider hostile: a text that is only markup leaves the bare separator', $line() === $render(array('text' => '<script>alert(1)</script>')) && $line() === $render(array('text' => '<b></b>')));
check('divider hostile: wrong types everywhere render the defaults', $render() === $render(array('lineStyle' => array('dashed'), 'icon' => new stdClass(), 'text' => array('x'), 'alignment' => array('left'), 'lineColor' => array('#fff'), 'weight' => array(2), 'width' => new stdClass(), 'spacing' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('divider: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-divider'))) === $GLOBALS['uniblocks_calls']);
