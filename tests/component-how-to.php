<?php
/**
 * How-to component tests: the definition, the rendered HTML for the defaults,
 * the title and its tag, the description, the supplies and the tools, the
 * steps with their number, name, text and image, the style properties, nothing to show and hostile
 * input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root    = 'class="uniblocks-how-to"';
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('how-to', $raw, $attrs);
$title   = static fn(string $text = 'How to brew pour-over coffee', string $tag = 'h3') => "\t<$tag class=\"uniblocks-how-to__title\">$text</$tag>\n";
$summary = static fn(string $html = "<p>A clean, bright cup in about four minutes.</p>\n") => "\t<div class=\"uniblocks-how-to__summary\">$html</div>\n";
$group   = static fn(string $label, array $items) => '<div class="uniblocks-how-to__group">' . ('' === $label ? '' : '<div class="uniblocks-how-to__label">' . $label . '</div>') . '<ul class="uniblocks-how-to__needs" role="list">' . implode('', array_map(static fn($item) => '<li class="uniblocks-how-to__need">' . Icons::svg('check', 'uniblocks-how-to__mark') . '<span>' . $item . '</span></li>', $items)) . '</ul></div>';
$groups  = static fn(?array $list = null) => "\t<div class=\"uniblocks-how-to__groups\">\n\t\t" . implode("\n\t\t", $list ?? array($group('Supplies', array('20 g ground coffee', '320 ml hot water', 'Paper filter')), $group('Tools', array('Dripper', 'Kettle', 'Scale')))) . "\n\t</div>\n";
$step    = static fn(int $number, string $name, string $text = '', string $image = '') => '<li class="uniblocks-how-to__step"><span class="uniblocks-how-to__number" aria-hidden="true">' . $number . '</span><div class="uniblocks-how-to__body">' . ('' === $name ? '' : '<div class="uniblocks-how-to__name">' . $name . '</div>') . ('' === $text ? '' : '<div class="uniblocks-how-to__text">' . $text . '</div>') . $image . '</div></li>';
$does    = array('Rinse the filter' => 'Set the filter in the dripper and rinse it with hot water.', 'Add the coffee' => 'Add the ground coffee and level it with a gentle shake.', 'Pour the water' => 'Pour in slow circles until the scale shows 320 g, then let it drip through.');
$steps   = static fn(?array $list = null) => "\t<ol class=\"uniblocks-how-to__steps\" role=\"list\">\n\t\t" . implode("\n\t\t", $list ?? array_map(static fn($number, $name, $text) => $step($number, $name, "<p>$text</p>\n"), range(1, 3), array_keys($does), $does)) . "\n\t</ol>\n";
$box     = static fn(string $inner, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n" . $inner . "</div>\n";
$img     = static fn(string $url, string $alt = '') => '<img src="' . $url . '" alt="' . $alt . '" class="uniblocks-how-to__image" loading="lazy">';
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/how-to/' . $file);
$none    = array('title' => '', 'summary' => '', 'supplies' => array(), 'tools' => array(), 'steps' => array());
$url     = 'https://example.test/step.jpg';

// Definition.
$def = Registry::get('how-to');
check('how-to: the definition loads with its properties in order', is_array($def) && array('title', 'titleTag', 'summary', 'suppliesLabel', 'supplies', 'toolsLabel', 'tools', 'steps', 'accentColor', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('how-to: the supplies, the tools and the steps are three repeaters of their own, none inside another', array('supplies' => array('text' => 'text'), 'tools' => array('text' => 'text'), 'steps' => array('title' => 'text', 'text' => 'richtext', 'image' => 'image')) === array_map(static fn($prop) => array_map(static fn($field) => $field['type'], $prop['fields']), array_filter($def['properties'], static fn($prop) => 'repeater' === $prop['type'])));
check('how-to: the style properties feed their variables, the number colour the shared accent', array('accentColor' => '--uniblocks-accent', 'gap' => '--uniblocks-how-to-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('how-to: the definition is a content component for the three builders, without a script', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !is_file(UNIBLOCKS_PATH . 'components/how-to/script.js'));

// Defaults.
$html = $render();
check('how-to defaults: the title in an h3, the description, the supplies and the tools, three numbered steps', $box($title() . $summary() . $groups() . $steps()) === $html);
check('how-to defaults: the steps are an ordered list and every list names its role; no image, no link and no style attribute', 1 === substr_count($html, '<ol class="uniblocks-how-to__steps" role="list">') && 2 === substr_count($html, '<ul class="uniblocks-how-to__needs" role="list">') && false === strpos($html, '<img') && false === strpos($html, 'href') && false === strpos($html, 'style='));
check('how-to: the same input renders the same HTML', $html === $render());

// Title and description.
check('how-to: the title takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $box($title('How to brew pour-over coffee', $tag) . $summary() . $groups() . $steps()) !== $render(array('titleTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('titleTag' => $tag))));
check('how-to: the title is text and the description keeps its paragraphs and its inline markup', $box($title('Cut &amp; paste') . $summary("<p>One</p>\n<p>Two <em>fast</em> &amp; easy</p>\n") . $groups() . $steps()) === $render(array('title' => 'Cut & paste', 'summary' => "One\n\nTwo <em>fast</em> &amp; easy")));
check('how-to: without a title or a description there is none', $box($groups() . $steps()) === $render(array('title' => '', 'summary' => '')));

// Supplies and tools.
$raw = array('supplies' => array(array('text' => 'Salt & pepper'), array('text' => ''), array('text' => '0')), 'tools' => array(array('text' => ' '), array()), 'suppliesLabel' => 'You need');
check('how-to: the supplies and the tools are lists of texts under their headings; a row without text is left out, and so is a list without rows', $box($title() . $summary() . $groups(array($group('You need', array('Salt &amp; pepper', '0')))) . $steps()) === $render($raw));
check('how-to: a heading is optional, and without supplies and tools there is no box', $box($title() . $summary() . $groups(array($group('', array('Glue')), $group('Tools', array('Brush')))) . $steps()) === $render(array('suppliesLabel' => '', 'supplies' => array(array('text' => 'Glue')), 'tools' => array(array('text' => 'Brush')))) && $box($title() . $summary() . $steps()) === $render(array('supplies' => array(), 'tools' => array())));

// Steps.
$rows = array(array('title' => 'Mix & stir', 'text' => "Line one\n\nLine <em>two</em>"), array('title' => 'Only a name'), array('title' => '', 'text' => 'Only a text'), array('title' => '', 'text' => " \n ", 'image' => $url), array('title' => 'Last'));
$html = $render(array('steps' => $rows));
check('how-to: a step is its number, its name and its text; a step without a name and a text is left out and the others are numbered on', $box($title() . $summary() . $groups() . $steps(array($step(1, 'Mix &amp; stir', "<p>Line one</p>\n<p>Line <em>two</em></p>\n"), $step(2, 'Only a name'), $step(3, '', "<p>Only a text</p>\n"), $step(4, 'Last')))) === $html);
check('how-to: the number of a step is decorative, as the ordered list counts the steps itself', 4 === substr_count($html, '<span class="uniblocks-how-to__number" aria-hidden="true">') && false !== strpos($files('style.css'), "\n.uniblocks-how-to .uniblocks-how-to__need::before,\n.uniblocks-how-to .uniblocks-how-to__step::before {\n\tcontent: none;\n}"));
check('how-to: an added step takes the default name', false !== strpos($render(array('steps' => array(array('text' => 'Do it'))) + $none), "\t\t" . $step(1, 'Step', "<p>Do it</p>\n") . "\n\t</ol>"));
check('how-to: the image of a step by URL comes after its text, with its own alt text', $box($title() . $summary() . $groups() . $steps(array($step(1, 'Cut', "<p>Along the line</p>\n", $img($url, 'A cut board')), $step(2, 'Glue', '', $img($url))))) === $render(array('steps' => array(array('title' => 'Cut', 'text' => 'Along the line', 'image' => array('url' => $url, 'alt' => 'A cut board')), array('title' => 'Glue', 'image' => $url)))));
check('how-to: an empty or broken image prints nothing', array() === array_filter(array(null, '', array(), array('id' => 0, 'url' => ''), 'javascript:alert(1)', array('url' => array('x')), 5, new stdClass()), static fn($image) => $render(array('steps' => array(array('title' => 'Cut')))) !== $render(array('steps' => array(array('title' => 'Cut', 'image' => $image))))));
$GLOBALS['uniblocks_calls']            = array();
$GLOBALS['uniblocks_attachment_image'] = '<img src="lib.jpg" alt="From the library" class="uniblocks-how-to__image">';
$html = $render(array('steps' => array(array('title' => 'Cut', 'image' => array('id' => 7, 'url' => $url, 'alt' => 'Mine')), array('title' => '', 'image' => array('id' => 8)))));
$GLOBALS['uniblocks_attachment_image'] = '';
check('how-to: a media library image is the large image of the library, and the image of a step that is left out is not asked for', false !== strpos($html, $step(1, 'Cut', '', '<img src="lib.jpg" alt="From the library" class="uniblocks-how-to__image">')) && array(array(7, 'large', false, array('class' => 'uniblocks-how-to__image', 'alt' => 'Mine'))) === $GLOBALS['uniblocks_calls']['wp_get_attachment_image']);

check('how-to: without steps the page shows the rest', $box($title() . $summary() . $groups()) === $render(array('steps' => array())) && false === strpos($render(array('steps' => array(array('title' => '', 'text' => '', 'image' => $url)))), '<script'));


// Style properties.
check('how-to: the colour and the gap become their variables on the root, in definition order', $box($title() . $summary() . $groups() . $steps(), $root . ' style="--uniblocks-accent:#f00;--uniblocks-how-to-gap:24px"') === $render(array('gap' => 24, 'accentColor' => '#f00')));
check('how-to: an invalid style value adds no style attribute', array() === array_filter(array(array('accentColor' => 'red'), array('accentColor' => '#fff;color:red'), array('gap' => 'wide'), array('gap' => array(4))), static fn($raw) => $render() !== $render($raw)));
check('how-to: with native style the variables are left to the builder', $render() === Renderer::render('how-to', array('accentColor' => '#f00', 'gap' => 24), '', true));
check('how-to: the style joins the root attributes already there', $box($title() . $summary() . $groups() . $steps(), 'class="uniblocks-how-to wp-block-test" style="color:red;--uniblocks-accent:#000" id="x"') === $render(array('accentColor' => '#000'), 'class="uniblocks-how-to wp-block-test" style="color:red;" id="x"'));
check('how-to: the template prints no variable itself and the stylesheet reads its own and the accent, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('accent', 'how-to-gap'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part, ")) && false === strpos($files('style.css'), '!important'));
check('how-to: the lists and their items lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', false !== strpos($files('style.css'), "\n.uniblocks-how-to .uniblocks-how-to__needs,\n.uniblocks-how-to .uniblocks-how-to__steps {\n\tdisplay: grid;\n\tgap: 0.375em;\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n") && 1 === preg_match('/\n\.uniblocks-how-to \.uniblocks-how-to__need,\n\.uniblocks-how-to \.uniblocks-how-to__step \{\n[^}]*\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n\}/', $files('style.css')) && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-how-to(?![a-z0-9]))\S/m', $files('style.css')));

// Nothing to show.
check('how-to: each part stands alone, and headings and colours alone are nothing to show', $box($title('Only')) === $render(array('title' => 'Only') + $none) && $box($groups(array($group('Tools', array('Saw'))))) === $render(array('tools' => array(array('text' => 'Saw'))) + $none) && $box($steps(array($step(1, 'Go')))) === $render(array('steps' => array(array('title' => 'Go'))) + $none) && '' === $render($none) && '' === $render(array('suppliesLabel' => 'Supplies', 'toolsLabel' => 'Tools', 'accentColor' => '#f00') + $none));

// Hostile input.
$html = $render(array('title' => '<script>alert(1)</script><b>Brew</b> & "more"', 'titleTag' => 'script', 'summary' => '<script>alert(2)</script><a href="javascript:alert(3)" onclick="alert(4)">Link</a>', 'suppliesLabel' => '<i onclick="alert(5)">Need</i>', 'supplies' => array('x', array('text' => '<script>alert(6)</script>Salt" onclick="alert(7)'), array('text' => array('y'))), 'toolsLabel' => array('z'), 'tools' => 'x', 'steps' => array('x', array('title' => '"><img src=x onerror=alert(8)>One', 'text' => '<img src="javascript:alert(9)" onerror="alert(10)">Do', 'image' => array('id' => '"><script>', 'url' => 'https://example.test/a.jpg" onerror="alert(11)', 'alt' => '"><script>alert(12)</script>Alt')), array('title' => new stdClass(), 'text' => array('t'), 'image' => 'javascript:alert(13)')), 'accentColor' => 'red;background:url(x)', 'gap' => '8px;color:red'));
check('how-to hostile: no script, no handler, script address or style attribute reaches the output, and a quote cannot open an attribute', 0 === substr_count(strtolower($html), '<script') && false === strpos($html, '<b>') && false === strpos($html, '<i ') && false === strpos($html, 'onclick="') && false === strpos($html, 'onerror="') && false === stripos($html, 'javascript:') && false === strpos($html, 'style=') && false !== strpos($html, '<span>Salt&quot; onclick=&quot;alert(7)</span>'));
check('how-to hostile: markup in the texts is dropped, the rest is escaped, and the other values fall back', false !== strpos($html, $title('Brew &amp; &quot;more&quot;') . $summary("<p><a href=\"alert(3)\">Link</a></p>\n") . $groups(array($group('Need', array('Salt&quot; onclick=&quot;alert(7)')), $group('Tools', array('Dripper', 'Kettle', 'Scale'))))) && false !== strpos($html, $step(1, '&quot;&gt;One', "<p><img src=\"alert(9)\">Do</p>\n", $img('https://example.test/a.jpgonerror=alert(11)', '&quot;&gt;Alt')) . "\n\t\t" . $step(2, 'Step')));
check('how-to hostile: wrong types everywhere render the defaults', $render() === $render(array('title' => array('x'), 'titleTag' => array('h2'), 'summary' => new stdClass(), 'suppliesLabel' => array('y'), 'supplies' => 'x', 'toolsLabel' => new stdClass(), 'tools' => 5, 'steps' => 'x', 'accentColor' => array('#000'), 'gap' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('how-to: rendering enqueues its style and no script', array('wp_enqueue_style' => array(array('uniblocks-how-to'))) === $GLOBALS['uniblocks_calls']);
