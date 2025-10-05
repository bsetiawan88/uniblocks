<?php
/**
 * Shortcode / HTML component tests: the definition and the code type, the
 * builders it is listed for, nothing to show for an empty or blank content,
 * the sanitized HTML that is kept, the markup that is removed (scripts,
 * iframes, handlers, script protocols, stray and open tags), the shortcode
 * text left as written while the run switch is off, the run switch as a
 * boolean and the assets.
 *
 * Shortcodes that run are not tested: run-tests.php does not stub
 * do_shortcode(), so the switch on would call an undefined function.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$render = static fn(array $raw = array()) => Renderer::render('shortcode-html', $raw);
$wrap   = static fn(string $html) => '<div class="uniblocks-shortcode-html">' . $html . '</div>';

// Definition.
$def = Registry::get('shortcode-html');
check('shortcode-html: the definition loads with its content and its run switch, in order', is_array($def) && array('content', 'runShortcodes', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('shortcode-html: the content is a code property, empty by default, and the switch a boolean, off by default', 'code' === $def['properties']['content']['type'] && '' === $def['properties']['content']['default'] && 'boolean' === $def['properties']['runShortcodes']['type'] && false === $def['properties']['runShortcodes']['default']);
check('shortcode-html: code is one of the property types of the registry', in_array('code', Registry::TYPES, true));
check('shortcode-html: the definition is for Elementor and Beaver Builder, not Gutenberg, at schema version 1', array('elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset(Registry::for_builder('gutenberg')['shortcode-html']) && isset(Registry::for_builder('elementor')['shortcode-html'], Registry::for_builder('beaver')['shortcode-html']));

// Nothing to show.
check('shortcode-html: no content, or only blanks, renders nothing', '' === $render() && '' === $render(array('content' => '')) && '' === $render(array('content' => " \n\t ")));

// Sanitized HTML that is kept.
$allowed = '<p class="lead">Read <a href="https://example.test/" target="_blank" rel="noopener"><strong>more</strong></a></p>';
check('shortcode-html: allowed HTML is printed as written inside the root element', $wrap($allowed) === trim($render(array('content' => $allowed))));

// Markup that is removed.
$script = $render(array('content' => '<p>Hi</p><script>alert(1)</script>'));
check('shortcode-html: a script element is removed and the text before it stays', false === stripos($script, '<script') && false === stripos($script, '</script') && false !== strpos($script, '<p>Hi</p>'));
check('shortcode-html: an iframe is removed and the rest stays', $wrap('<p>Ok</p>') === trim($render(array('content' => '<iframe src="https://evil.example/"></iframe><p>Ok</p>'))));
check('shortcode-html: a stray closing tag is dropped and an open tag is closed, so the markup stays balanced', $wrap('<p>x</p>') === trim($render(array('content' => '</div><p>x</p>'))) && $wrap('<div><p>a</p></div>') === trim($render(array('content' => '<div><p>a</div>'))) && $wrap('<p>open</p>') === trim($render(array('content' => '<p>open'))));
check('shortcode-html: event handlers are removed from attributes and script protocols do not survive', $wrap('<a href="#">x</a>') === trim($render(array('content' => '<a href="#" onclick="alert(1)">x</a>'))) && false === stripos($render(array('content' => '<a href="javascript:alert(1)">x</a>')), 'javascript:'));

// Shortcodes stay text while the switch is off, whatever its raw form.
check('shortcode-html: shortcode text is printed as written while the run switch is off, boolean or string', $wrap('<p>[gallery ids="1,2"]</p>') === trim($render(array('content' => '<p>[gallery ids="1,2"]</p>'))) && $wrap('<p>[gallery]</p>') === trim($render(array('content' => '<p>[gallery]</p>', 'runShortcodes' => false))) && $wrap('<p>[gallery]</p>') === trim($render(array('content' => '<p>[gallery]</p>', 'runShortcodes' => 'false'))));
check('shortcode-html: the run switch reads its raw value as a boolean, false when absent', false === Schema::normalize($def['properties'], array('runShortcodes' => 'false'))['runShortcodes'] && false === Schema::normalize($def['properties'], array())['runShortcodes']);

// Assets: the component has no stylesheet or script, so rendering enqueues nothing.
$saved = $GLOBALS['uniblocks_calls'];
$GLOBALS['uniblocks_calls'] = array();
$render(array('content' => '<p>x</p>'));
$calls = $GLOBALS['uniblocks_calls'];
$GLOBALS['uniblocks_calls'] = $saved;
check('shortcode-html: rendering enqueues no style and no script', array() === $calls);
