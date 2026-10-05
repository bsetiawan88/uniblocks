<?php
/**
 * Timeline component tests: the definition, the rendered HTML for the
 * defaults, the items with their date, title, text and icon, the two
 * alignments, the title tag, the style properties, nothing to show and
 * hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root   = 'class="uniblocks-timeline uniblocks-timeline--side"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('timeline', $raw, $attrs);
$item   = static fn(string $date, string $title, string $text = '', string $icon = '', string $tag = 'h3') => '<li class="uniblocks-timeline__item"><span class="uniblocks-timeline__marker" aria-hidden="true">' . Icons::svg($icon) . '</span><div class="uniblocks-timeline__content">' . ('' === $date ? '' : '<div class="uniblocks-timeline__date">' . $date . '</div>') . ('' === $title ? '' : "<$tag class=\"uniblocks-timeline__title\">$title</$tag>") . ('' === $text ? '' : '<div class="uniblocks-timeline__text">' . $text . '</div>') . '</div></li>';
$line   = static fn(array $items, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n\t<ol class=\"uniblocks-timeline__list\" role=\"list\">\n\t\t" . implode("\n\t\t", $items) . "\n\t</ol>\n</div>\n";
$three  = static fn(string $tag = 'h3') => array($item('2022', 'The idea', "<p>Two friends sketch the first version on a napkin.</p>\n", '', $tag), $item('2024', 'The launch', "<p>The product opens to its first hundred customers.</p>\n", '', $tag), $item('2026', 'Today', "<p>A growing team serves customers in twelve countries.</p>\n", '', $tag));
$one    = static fn(array $row) => array('items' => array($row + array('date' => '', 'title' => '', 'text' => '')));
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/timeline/' . $file);

// Definition.
$def = Registry::get('timeline');
check('timeline: the definition loads with its properties in order, items of a date, a title, a text and an icon', is_array($def) && array('items', 'layout', 'titleTag', 'accentColor', 'lineColor', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('date' => 'text', 'title' => 'text', 'text' => 'richtext', 'icon' => 'icon') === array_map(static fn($field) => $field['type'], $def['properties']['items']['fields']) && '' === $def['properties']['items']['fields']['icon']['default']);
check('timeline: the alignment is one side or alternating, one side by default', array('side', 'alternating') === array_keys($def['properties']['layout']['options']) && 'side' === $def['properties']['layout']['default']);
check('timeline: the style properties feed their variables, the marker colour the shared accent', array('accentColor' => '--uniblocks-accent', 'lineColor' => '--uniblocks-timeline-line', 'gap' => '--uniblocks-timeline-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('timeline: the definition is a content component for the three builders, without a script', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !is_file(UNIBLOCKS_PATH . 'components/timeline/script.js'));

// Defaults.
$html = $render();
check('timeline defaults: three items on one side, each a plain marker, a date, a title in an h3 and a text', $line($three()) === $html && 3 === substr_count($html, '<span class="uniblocks-timeline__marker" aria-hidden="true"></span>'));
check('timeline defaults: an ordered list that names its role, without an icon, a link or a style attribute', 1 === substr_count($html, '<ol class="uniblocks-timeline__list" role="list">') && false === strpos($html, '<svg') && false === strpos($html, 'href') && false === strpos($html, 'style='));
check('timeline: the same input renders the same HTML', $html === $render());

// Items.
check('timeline: the date and the title are printed as text, and the text keeps its paragraphs and its inline markup', $line(array($item('Jan &amp; Feb', 'A &amp; B', "<p>Line one</p>\n<p>Line <em>two</em></p>\n"))) === $render($one(array('date' => 'Jan & Feb', 'title' => 'A & B', 'text' => "Line one\n\nLine <em>two</em>"))));
check('timeline: each part of an item stands alone, and an item without a date, a title and a text is left out', $line(array($item('2020', ''), $item('', 'Title'), $item('', '', "<p>Text</p>\n"), $item('0', '0'))) === $render(array('items' => array(array('date' => '2020', 'title' => ''), array('title' => 'Title'), array('title' => '', 'text' => 'Text'), array('title' => '', 'icon' => 'flag'), array('date' => ' ', 'title' => '', 'text' => " \n "), array('date' => '0', 'title' => '0')))));
check('timeline: an added item takes the default title', $line(array($item('2020', 'Milestone'))) === $render(array('items' => array(array('date' => '2020')))));
check('timeline: the marker holds the icon of the item, hidden from assistive technology, and an unknown icon is none', $line(array($item('', 'Launch', '', 'rocket'))) === $render($one(array('title' => 'Launch', 'icon' => 'rocket'))) && false !== strpos($render($one(array('title' => 'Launch', 'icon' => 'rocket'))), '<span class="uniblocks-timeline__marker" aria-hidden="true"><svg class="uniblocks-icon" ') && array() === array_filter(array('', 'no-such-icon', array('rocket'), 5, null), static fn($icon) => $line(array($item('', 'Launch'))) !== $render($one(array('title' => 'Launch', 'icon' => $icon)))));

// Alignment and title tag.
check('timeline: every alignment has its class modifier and an unlisted one falls back to one side', $line($three(), 'class="uniblocks-timeline uniblocks-timeline--alternating"') === $render(array('layout' => 'alternating')) && array() === array_filter(array('side', 'both', 'ALTERNATING', 'alternating" onclick="x', array('alternating')), static fn($layout) => $render() !== $render(array('layout' => $layout))));
check('timeline: alternating items take turns only where the screen is wide, and stay on one side on a narrow one', 1 === preg_match('/@media \(min-width: 48em\) \{\n(\t[^\n]*\n|\n)+\}\n$/', $files('style.css'), $wide) && 5 === substr_count($wide[0], '.uniblocks-timeline--alternating ') && 5 === substr_count($files('style.css'), '.uniblocks-timeline--alternating ') && false !== strpos($wide[0], '.uniblocks-timeline--alternating .uniblocks-timeline__item:nth-child(even) .uniblocks-timeline__content {'));
check('timeline: the title takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $line($three($tag)) !== $render(array('titleTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('titleTag' => $tag))));

// Style properties.
check('timeline: the colours and the gap become their variables on the root, in definition order', $line($three(), $root . ' style="--uniblocks-accent:#f00;--uniblocks-timeline-line:#ccc;--uniblocks-timeline-gap:24px"') === $render(array('gap' => 24, 'lineColor' => '#ccc', 'accentColor' => '#f00')));
check('timeline: an invalid style value adds no style attribute', array() === array_filter(array(array('accentColor' => 'red'), array('lineColor' => '#fff;color:red'), array('gap' => 'wide'), array('gap' => array(4))), static fn($raw) => $render() !== $render($raw)));
check('timeline: with native style the variables are left to the builder', $render() === Renderer::render('timeline', array('accentColor' => '#f00', 'gap' => 24), '', true));
check('timeline: the style joins the root attributes already there', $line($three(), 'class="uniblocks-timeline wp-block-test uniblocks-timeline--side" style="color:red;--uniblocks-accent:#000" id="x"') === $render(array('accentColor' => '#000'), 'class="uniblocks-timeline wp-block-test" style="color:red;" id="x"'));
check('timeline: the template prints no variable itself and the stylesheet reads its own two and the accent, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('accent', 'timeline-line', 'timeline-gap'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part, ")) && false === strpos($files('style.css'), '!important'));
check('timeline: the list and its items lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', 1 === preg_match('/\n\.uniblocks-timeline \.uniblocks-timeline__list \{\n[^}]*\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n\}/', $files('style.css')) && false !== strpos($files('style.css'), "\n.uniblocks-timeline .uniblocks-timeline__item::before {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-timeline(?![a-z0-9]))\S/m', $files('style.css')));

// Nothing to show.
check('timeline: without items nothing is rendered', '' === $render(array('items' => array())) && '' === $render(array('items' => array(array('title' => '', 'icon' => 'flag')), 'layout' => 'alternating', 'accentColor' => '#f00')));

// Hostile input.
$html = $render(array('items' => array('x', array('date' => '<script>alert(1)</script>2020" onclick="alert(2)', 'title' => '<b>Bold</b> & "quoted"', 'text' => '<script>alert(3)</script><a href="javascript:alert(4)" onclick="alert(5)">Link</a>', 'icon' => '"><script>alert(6)</script>'), array('date' => array('y'), 'title' => new stdClass(), 'text' => array('z'), 'icon' => new stdClass())), 'layout' => '"><script>', 'titleTag' => 'script', 'accentColor' => 'red;background:url(x)', 'lineColor' => '<i>', 'gap' => '8px;color:red'));
check('timeline hostile: no script tag, handler, script address or style attribute reaches the output, and a quote cannot open an attribute', false === stripos($html, '<script') && false === strpos($html, '<b>') && false === strpos($html, 'onclick="') && false === stripos($html, 'javascript:') && false === strpos($html, 'style=') && false !== strpos($html, '<div class="uniblocks-timeline__date">2020&quot; onclick=&quot;alert(2)</div>'));
check('timeline hostile: markup in the texts is dropped, the rest is escaped, and the other values fall back', $line(array($item('2020&quot; onclick=&quot;alert(2)', 'Bold &amp; &quot;quoted&quot;', "<p><a href=\"alert(4)\">Link</a></p>\n"), $item('', 'Milestone'))) === $html);
check('timeline hostile: wrong types everywhere render the defaults', $render() === $render(array('items' => 'x', 'layout' => array('alternating'), 'titleTag' => array('h2'), 'accentColor' => array('#000'), 'lineColor' => new stdClass(), 'gap' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('timeline: rendering enqueues its style and no script', array('wp_enqueue_style' => array(array('uniblocks-timeline'))) === $GLOBALS['uniblocks_calls']);
