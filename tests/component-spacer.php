<?php
/**
 * Spacer component tests: the definition, the rendered HTML for the defaults,
 * the height (a style property) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('spacer', $raw, $attrs);
$spacer = static fn(string $attrs = 'class="uniblocks-spacer"') => '<div ' . $attrs . " aria-hidden=\"true\"></div>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/spacer/' . $file);

// Definition.
$def = Registry::get('spacer');
check('spacer: the definition loads with its one property, a style property without a default', is_array($def) && array('height' => array('type' => 'number', 'label' => 'Height', 'unit' => 'px', 'min' => 0, 'max' => 1000, 'step' => 1, 'cssVar' => '--uniblocks-spacer-height')) === without_entrance($def['properties']));
check('spacer: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('gutenberg' => 'image-flip-vertical', 'elementor' => 'eicon-spacer') === $def['icon']);

// Defaults.
$html = $render();
check('spacer defaults: an empty element hidden from assistive technology, without a style attribute', '<div class="uniblocks-spacer" aria-hidden="true"></div>' . "\n" === $html && $spacer() === $html);
check('spacer: the same input renders the same HTML', $html === $render());
check('spacer: it is always rendered, whatever the input', array() === array_filter(array(array('height' => null), array('height' => ''), array('unknown' => 'x'), array('text' => 'x')), static fn($raw) => $spacer() !== $render($raw)));

// Height.
check('spacer: a height becomes the --uniblocks-spacer-height variable in pixels, before aria-hidden', $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:48px"') === $render(array('height' => 48)));
check('spacer: a numeric string and a float height work as well', $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:48px"') === $render(array('height' => '48')) && $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:12.5px"') === $render(array('height' => 12.5)));
check('spacer: a height of 0 is kept, so the spacer can be collapsed', $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:0px"') === $render(array('height' => 0)) && $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:0px"') === $render(array('height' => '0')));
check('spacer: an out-of-range height is clamped', $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:1000px"') === $render(array('height' => 99999)) && $spacer('class="uniblocks-spacer" style="--uniblocks-spacer-height:0px"') === $render(array('height' => -50)));
check('spacer: no height, an emptied one and one that is not a number add no style attribute', array() === array_filter(array(array(), array('height' => null), array('height' => ''), array('height' => 'tall'), array('height' => array(48)), array('height' => true), array('height' => '48px')), static fn($raw) => $spacer() !== $render($raw)));
check('spacer: with native style the height is left to the builder', $spacer() === Renderer::render('spacer', array('height' => 48), '', true));
check('spacer: the style and aria-hidden join the root attributes already there', $spacer('class="uniblocks-spacer wp-block-test" style="color:red;--uniblocks-spacer-height:48px" id="x"') === $render(array('height' => 48), 'class="uniblocks-spacer wp-block-test" style="color:red;" id="x"') && $spacer('class="uniblocks-spacer wp-block-test" id="x"') === $render(array(), 'class="uniblocks-spacer wp-block-test" id="x"'));
check('spacer: the template prints no variable itself and the stylesheet falls back to 2rem, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'height: var(--uniblocks-spacer-height, 2rem);') && false === strpos($files('style.css'), '!important'));
check('spacer: every selector of the stylesheet starts with the root class', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-spacer(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
check('spacer hostile: a height cannot add a declaration, an attribute or an element', array() === array_filter(array('48px;color:red', '48" onclick="alert(1)', '"><script>alert(1)</script>', 'javascript:alert(1)', 'expression(alert(1))', new stdClass()), static fn($height) => $spacer() !== $render(array('height' => $height))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('spacer: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-spacer'))) === $GLOBALS['uniblocks_calls']);
