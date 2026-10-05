<?php
/**
 * Layout fonts: a layout's `"fonts"` (`heading` and `body`, each a bundled family), kept in the post meta of the page created
 * from it, loaded only on that page (front end and block editor) from the plugin's own files. Against `tests/stand-ins/post-meta.php`
 * (one meta store for every post) and `is_singular()` / `get_queried_object_id()` (42) of `tests/engine-e4.php`.
 *
 * @package Uniblocks
 */

require_once __DIR__ . '/stand-ins/post-meta.php';
use Uniblocks\Engine\Fonts;
use Uniblocks\Engine\Layouts;

$meta  = $GLOBALS['uniblocks_meta'] ?? array();
$doc   = static fn(array $extra) => array('name' => 'zz-layout', 'title' => 'Z', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))))))) + $extra;
$both  = array('heading' => 'hanken-grotesk', 'body' => 'plus-jakarta-sans');
$calls = static function (callable $run): array {
	$GLOBALS['uniblocks_calls'] = array();
	$run();
	return $GLOBALS['uniblocks_calls'];
};

// Validation.
check('fonts: a heading and a body family, or either alone, pass', '' === Fonts::error($both) && '' === Fonts::error(array('body' => 'hanken-grotesk')) && '' === Fonts::error(array('heading' => 'plus-jakarta-sans')));
check('fonts: anything but an object of roles is rejected', array() === array_filter(array(null, '', 'hanken-grotesk', array(), array('hanken-grotesk'), 5, true), static fn($fonts) => '' === Fonts::error($fonts)));
check('fonts: an unknown role or family is rejected, with its reason', str_contains(Fonts::error(array('title' => 'hanken-grotesk')), 'no role "title"') && str_contains(Fonts::error(array('body' => 'Hanken Grotesk')), 'is not one of "hanken-grotesk", "plus-jakarta-sans", "georgia", "system-ui"') && '' !== Fonts::error(array('body' => array('hanken-grotesk'))) && '' !== Fonts::error(array('body' => null)));
check('fonts: a layout may set fonts; invalid ones make it invalid', '' === Layouts::error($doc(array('fonts' => $both)), 'zz-layout') && '' === Layouts::error($doc(array()), 'zz-layout') && str_contains(Layouts::error($doc(array('fonts' => array('body' => 'roboto'))), 'zz-layout'), 'the font "roboto"') && '' !== Layouts::error($doc(array('fonts' => 'hanken-grotesk')), 'zz-layout'));

// Files: each family but a system stack is bundled with its stylesheet, its woff2 files and the SIL Open Font License.
$files = array();
foreach (array_diff(array_keys(Fonts::FAMILIES), Fonts::SYSTEM) as $family) {
	$dir = UNIBLOCKS_PATH . "assets/fonts/{$family}/";
	$css = (string) @file_get_contents($dir . 'font.css');
	preg_match_all('/url\(([^)]+)\)/', $css, $urls);
	$files[$family] = $urls[1] && array() === array_filter($urls[1], static fn($url) => !preg_match('/^[a-z-]+\.woff2$/', $url) || !is_file($dir . $url)) && str_contains($css, 'font-family: "' . trim(explode(',', Fonts::FAMILIES[$family])[0], '"') . '"') && str_contains((string) @file_get_contents($dir . 'OFL.txt'), 'SIL OPEN FONT LICENSE Version 1.1');
}
check('fonts: every family has a font.css whose woff2 files exist next to it, under its own family name, and the OFL text', array_fill_keys(array_diff(array_keys(Fonts::FAMILIES), Fonts::SYSTEM), true) === $files);
check('fonts: DM Sans and Playfair Display are bundled, Playfair Display with its italic for a heading highlight (R49)', isset($files['dm-sans'], $files['playfair-display']) && str_contains((string) file_get_contents(UNIBLOCKS_PATH . 'assets/fonts/playfair-display/font.css'), 'font-style: italic;'));
check('fonts: a system family has no folder and is a stack of the visitor\'s fonts (R34)', array('georgia', 'system-ui') === Fonts::SYSTEM && array() === array_filter(Fonts::SYSTEM, static fn($family) => is_dir(UNIBLOCKS_PATH . "assets/fonts/$family") || !str_contains(Fonts::FAMILIES[$family], 'serif')));

// A page keeps its layout's fonts; only valid stored fonts count.
$GLOBALS['uniblocks_meta'] = array();
Fonts::apply(7, array());
check('fonts: a layout without fonts writes no meta', !isset($GLOBALS['uniblocks_meta'][Fonts::META]));
Fonts::apply(7, $both);
Fonts::apply(7, array('body' => 'hanken-grotesk'));
check('fonts: apply() keeps the fonts in the post meta, of() reads them back, a page that has fonts keeps them', $both === $GLOBALS['uniblocks_meta'][Fonts::META] && $both === Fonts::of(7) && array() === Fonts::of(0));
$GLOBALS['uniblocks_meta'][Fonts::META] = array('body' => 'comic-sans');
check('fonts: invalid stored fonts count as none', array() === Fonts::of(7));

// Loading: the front end of a single page with fonts, the block editor of a post with fonts, nothing elsewhere.
$GLOBALS['uniblocks_meta'][Fonts::META] = $both;
$GLOBALS['uniblocks_is_admin']  = false;
$GLOBALS['uniblocks_singular'] = false;
check('fonts: a view that is not a single post loads no font and adds no body class', array() === $calls(array(Fonts::class, 'enqueue')) && array('a') === Fonts::body_class(array('a')));
$GLOBALS['uniblocks_singular'] = true;
$front = $calls(array(Fonts::class, 'enqueue'));
$rules = 'body.uniblocks-fonts{font-family:"Plus Jakarta Sans", sans-serif}body.uniblocks-fonts :is(button,input,select,textarea){font-family:inherit}body.uniblocks-fonts :is(h1,h2,h3,h4,h5,h6){font-family:"Hanken Grotesk", sans-serif}';
check('fonts: a single page with fonts registers and enqueues the plugin stylesheet of each family', array(array('uniblocks-font-hanken-grotesk', UNIBLOCKS_URL . 'assets/fonts/hanken-grotesk/font.css', array(), UNIBLOCKS_VERSION), array('uniblocks-font-plus-jakarta-sans', UNIBLOCKS_URL . 'assets/fonts/plus-jakarta-sans/font.css', array(), UNIBLOCKS_VERSION)) === $front['wp_register_style'] && array(array('uniblocks-font-hanken-grotesk'), array('uniblocks-font-plus-jakarta-sans')) === $front['wp_enqueue_style']);
check('fonts: the rules set the body font on the body and the heading font on the headings, scoped by the body class', array(array('uniblocks-font-plus-jakarta-sans', $rules)) === $front['wp_add_inline_style'] && array('a', 'uniblocks-fonts') === Fonts::body_class(array('a')));
$GLOBALS['uniblocks_meta'][Fonts::META] = array('heading' => 'hanken-grotesk', 'body' => 'hanken-grotesk');
$one = $calls(array(Fonts::class, 'enqueue'));
check('fonts: one family for both roles is loaded once', array(array('uniblocks-font-hanken-grotesk')) === $one['wp_enqueue_style'] && 1 === count($one['wp_add_inline_style']));
$GLOBALS['uniblocks_meta'][Fonts::META] = array('heading' => 'georgia', 'body' => 'system-ui');
$system = $calls(array(Fonts::class, 'enqueue'));
check('fonts: a system family registers a handle without a file and its stack in the rules (R34)', array(array('uniblocks-font-georgia', false, array(), UNIBLOCKS_VERSION), array('uniblocks-font-system-ui', false, array(), UNIBLOCKS_VERSION)) === $system['wp_register_style'] && str_contains($system['wp_add_inline_style'][0][1], ':is(h1,h2,h3,h4,h5,h6){font-family:Georgia, "Times New Roman", serif}'));
$GLOBALS['uniblocks_meta'] = array();
check('fonts: a single page without fonts loads none', array() === $calls(array(Fonts::class, 'enqueue')) && array() === Fonts::body_class(array()));
$GLOBALS['uniblocks_meta'][Fonts::META] = array('heading' => 'hanken-grotesk');
require_once __DIR__ . '/stand-ins/layouts.php';
uniblocks_shipped(array('zz-a' => $doc(array('name' => 'zz-a', 'fonts' => $both)), 'zz-b' => $doc(array('name' => 'zz-b', 'fonts' => $both))));
$GLOBALS['uniblocks_is_admin'] = true;
$GLOBALS['post'] = get_post(9);
$editor = $calls(array(Fonts::class, 'enqueue'));
$preview_css = static function (string $layout): array {
	$scope = '.block-editor-block-preview__content-iframe .uniblocks-fonts--' . $layout;
	return array('uniblocks-font-plus-jakarta-sans', "{$scope}{font-family:\"Plus Jakarta Sans\", sans-serif}{$scope} :is(button,input,select,textarea){font-family:inherit}{$scope} :is(h1,h2,h3,h4,h5,h6){font-family:\"Hanken Grotesk\", sans-serif}");
};
$first = $preview_css('zz-a');
$preview = $preview_css('zz-b');
check('fonts: the block editor of a post with fonts loads them, scoped to the editor canvas, and the fonts of each layout scoped to the previews of its pattern', array(array('uniblocks-font-hanken-grotesk'), array('uniblocks-font-hanken-grotesk'), array('uniblocks-font-plus-jakarta-sans'), array('uniblocks-font-hanken-grotesk'), array('uniblocks-font-plus-jakarta-sans')) === $editor['wp_enqueue_style'] && array(array('uniblocks-font-hanken-grotesk', '.editor-styles-wrapper :is(h1,h2,h3,h4,h5,h6){font-family:"Hanken Grotesk", sans-serif}'), $first, $preview) === $editor['wp_add_inline_style']);
$GLOBALS['post'] = null;
$bare = $calls(array(Fonts::class, 'enqueue'));
check('fonts: an editor without a post loads only the pattern previews\' fonts', array($first, $preview) === $bare['wp_add_inline_style'] && 'uniblocks-fonts--zz-b' === Fonts::pattern_class('zz-b'));
uniblocks_shipped(null);
$GLOBALS['uniblocks_is_admin'] = false;
$GLOBALS['uniblocks_meta']      = array();
$GLOBALS['uniblocks_singular'] = true;
check('fonts: the front end never loads the pattern previews\' fonts', array() === $calls(array(Fonts::class, 'enqueue')));

// Block patterns: the sections of a layout with fonts carry its pattern class, in the attributes and the saved wrapper.
$section = array('width' => 'wide', 'background' => array('color' => '#ffffff'), 'columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A')))));
$blocks  = \Uniblocks\Adapters\Gutenberg_Layout::blocks(Layouts::sections(array('sections' => array($section)), false));
$marked = serialize_blocks(\Uniblocks\Adapters\Gutenberg::classed($blocks, 'uniblocks-fonts--zz'));
check('fonts: a pattern section gets the class as className and on its wrapper; no class changes nothing', '<!-- wp:group {"align":"full","style":{"color":{"background":"#ffffff"},"spacing":{"padding":{"right":"20px","left":"20px"}}},"layout":{"type":"constrained","contentSize":"1220px"},"className":"uniblocks-fonts\u002d\u002dzz"} --><div class="wp-block-group alignfull has-background uniblocks-fonts--zz" style="background-color:#ffffff;padding-right:20px;padding-left:20px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $marked && $blocks === \Uniblocks\Adapters\Gutenberg::classed($blocks, ''));
$GLOBALS['uniblocks_is_admin']  = false;
$GLOBALS['uniblocks_singular'] = false;
$GLOBALS['uniblocks_calls']    = array();
$GLOBALS['uniblocks_meta']     = $meta;
unset($GLOBALS['post']);
