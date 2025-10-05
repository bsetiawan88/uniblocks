<?php
/**
 * Blockquote component tests: the definition, the rendered HTML for the
 * defaults, the quote, the footer (author, source title, source link), the
 * variant, the alignment, the style properties, nothing to show and hostile
 * input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/book';
$root   = 'class="uniblocks-blockquote uniblocks-blockquote--line uniblocks-blockquote--left"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('blockquote', $raw, $attrs);
$text   = static fn(string $html = "<p>A quote that deserves a place of its own on the page.</p>\n") => "\t<div class=\"uniblocks-blockquote__text\">$html</div>\n";
$author = static fn(string $html = 'Author name') => '<span class="uniblocks-blockquote__author">' . $html . '</span>';
$cite   = static fn(string $html) => '<cite class="uniblocks-blockquote__cite">' . $html . '</cite>';
$footer = static fn(string $inner) => "\t<footer class=\"uniblocks-blockquote__footer\">$inner</footer>\n";
$quote  = static fn(string $inner, string $attrs = '') => '<blockquote ' . ($attrs ?: $root) . ">\n" . $inner . "</blockquote>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/blockquote/' . $file);

// Definition.
$def = Registry::get('blockquote');
check('blockquote: the definition loads with its properties in order', is_array($def) && array('quote', 'author', 'citation', 'link', 'variant', 'alignment', 'accentColor', 'textColor', 'textSize', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('line', 'icon', 'plain') === array_keys($def['properties']['variant']['options']));
check('blockquote: the style properties feed their variables', array('accentColor' => '--uniblocks-blockquote-accent', 'textColor' => '--uniblocks-blockquote-color', 'textSize' => '--uniblocks-blockquote-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['textSize']['default']));
check('blockquote: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);

// Defaults.
$html = $render();
check('blockquote defaults: a real quote element with the text and the author in its footer', $quote($text() . $footer($author())) === $html && 0 === strpos($html, '<blockquote class="uniblocks-blockquote uniblocks-blockquote--line uniblocks-blockquote--left">' . "\n"));
check('blockquote defaults: no icon, no link, no citation and no style attribute', false === strpos($html, '<svg') && false === strpos($html, '<a') && false === strpos($html, 'cite') && false === strpos($html, 'style='));
check('blockquote: the same input renders the same HTML', $html === $render());

// Quote.
check('blockquote: the quote keeps its paragraphs and its inline markup', $quote($text("<p>One</p>\n<p>Two <em>more</em></p>\n") . $footer($author())) === $render(array('quote' => "One\n\nTwo <em>more</em>")));
check('blockquote: without a quote nothing is rendered', '' === $render(array('quote' => '')) && '' === $render(array('quote' => " \n ", 'author' => 'A', 'citation' => 'B', 'link' => $to, 'variant' => 'icon')));

// Footer.
check('blockquote: without an author and a source title there is no footer', $quote($text()) === $render(array('author' => '')) && $quote($text(), $root . ' cite="' . $to . '"') === $render(array('author' => '', 'link' => $to)));
check('blockquote: the source title follows the author in a <cite>', $quote($text() . $footer($author('A &amp; B') . ', ' . $cite('The Book'))) === $render(array('author' => 'A & B', 'citation' => 'The Book')) && $quote($text() . $footer($cite('The Book'))) === $render(array('author' => '', 'citation' => 'The Book')));
check('blockquote: the link goes on the source title and is the cite of the quote', $quote($text() . $footer($author() . ', ' . $cite('<a href="' . $to . '">The Book</a>')), $root . ' cite="' . $to . '"') === $render(array('citation' => 'The Book', 'link' => $to)));
check('blockquote: without a source title the link goes on the author', $quote($text() . $footer($author('<a href="' . $to . '">Author name</a>')), $root . ' cite="' . $to . '"') === $render(array('link' => array('url' => $to))));
check('blockquote: a link in a new tab gets target and rel', $quote($text() . $footer($author('<a href="' . $to . '" target="_blank" rel="noopener nofollow">Author name</a>')), $root . ' cite="' . $to . '"') === $render(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => true))));
check('blockquote: link flags without a URL and a script link add no link and no cite', $render() === $render(array('link' => array('url' => '', 'newTab' => true))) && $render() === $render(array('link' => 'javascript:alert(1)')));

// Variant and alignment.
check('blockquote: the quotation mark variant puts the quote icon before the text', $quote("\t" . Icons::svg('quote', 'uniblocks-blockquote__icon') . "\n" . $text() . $footer($author()), 'class="uniblocks-blockquote uniblocks-blockquote--icon uniblocks-blockquote--left"') === $render(array('variant' => 'icon')) && '' !== Icons::svg('quote'));
check('blockquote: the plain variant has its class modifier and no icon', $quote($text() . $footer($author()), 'class="uniblocks-blockquote uniblocks-blockquote--plain uniblocks-blockquote--left"') === $render(array('variant' => 'plain')));
check('blockquote: an unlisted variant falls back to the line', array() === array_filter(array('box', 'ICON', 'icon" onclick="x', array('icon')), static fn($variant) => $render() !== $render(array('variant' => $variant))));
check('blockquote: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $quote($text() . $footer($author()), 'class="uniblocks-blockquote uniblocks-blockquote--line uniblocks-blockquote--' . $side . '"') !== $render(array('alignment' => $side))));
check('blockquote: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $render() !== $render(array('alignment' => $side))));
check('blockquote: the stylesheet has a rule for the line and for every alignment, with two classes', array() === array_filter(array('line', 'left', 'center', 'right'), static fn($modifier) => false === strpos($files('style.css'), "\n.uniblocks-blockquote.uniblocks-blockquote--$modifier {\n")));

// Style properties.
check('blockquote: the colours and the text size become their variables on the root, in definition order', $quote($text() . $footer($author()), $root . ' style="--uniblocks-blockquote-accent:#f00;--uniblocks-blockquote-color:#111;--uniblocks-blockquote-size:24px"') === $render(array('textSize' => 24, 'textColor' => '#111', 'accentColor' => '#f00')));
check('blockquote: an invalid colour or size adds no style attribute', array() === array_filter(array(array('accentColor' => 'red'), array('textColor' => '#fff;color:red'), array('textSize' => 'big'), array('textSize' => array(20))), static fn($raw) => $render() !== $render($raw)));
check('blockquote: with native style the variables are left to the builder', $render() === Renderer::render('blockquote', array('accentColor' => '#f00', 'textSize' => 24), '', true));
check('blockquote: the classes, the style and the cite join the root attributes already there', $quote($text() . $footer($author('<a href="' . $to . '">Author name</a>')), 'class="uniblocks-blockquote wp-block-test uniblocks-blockquote--line uniblocks-blockquote--left" style="color:red;--uniblocks-blockquote-accent:#000" id="x" cite="' . $to . '"') === $render(array('accentColor' => '#000', 'link' => $to), 'class="uniblocks-blockquote wp-block-test" style="color:red;" id="x"'));
check('blockquote: the template prints no variable itself and the stylesheet reads all three, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('accent', 'color', 'size'), static fn($name) => false === strpos($files('style.css'), "var(--uniblocks-blockquote-$name, ")) && false === strpos($files('style.css'), '!important'));
check('blockquote: the box and the quotation marks of a theme are undone and every selector of the stylesheet starts with the root class', false !== strpos($files('style.css'), ".uniblocks-blockquote:is(.uniblocks-blockquote--left, .uniblocks-blockquote--center, .uniblocks-blockquote--right)::before,\n.uniblocks-blockquote:is(.uniblocks-blockquote--left, .uniblocks-blockquote--center, .uniblocks-blockquote--right)::after {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-blockquote(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('quote' => '<script>alert(1)</script>Fine <b onclick="alert(2)">text</b>', 'author' => '<script>alert(3)</script><b>Bold</b> & "quoted"', 'citation' => '"><img src=x onerror=alert(4)>', 'link' => 'javascript:alert(5)', 'variant' => '"><script>', 'alignment' => '"><script>', 'accentColor' => 'red;background:url(x)', 'textColor' => '#fff" onmouseover="x', 'textSize' => '1;color:red'));
check('blockquote hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onerror') && false === strpos($html, 'onmouseover') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('blockquote hostile: markup in the author and the source title is dropped, the rest is escaped, and the other values fall back', $quote($text("<p>Fine <b>text</b></p>\n") . $footer($author('Bold &amp; &quot;quoted&quot;') . ', ' . $cite('&quot;&gt;'))) === $html);
check('blockquote hostile: a link URL cannot break out of the cite attribute or of the link', 1 === preg_match('@^<blockquote ' . $root . ' cite="[^" <>]+">\n' . preg_quote($text(), '@') . '\t<footer class="uniblocks-blockquote__footer"><span class="uniblocks-blockquote__author"><a href="[^" <>]+">Author name</a></span></footer>\n</blockquote>\n$@', $render(array('link' => $to . '"><script>alert(1)</script>'))));
check('blockquote hostile: wrong types everywhere render the defaults', $render() === $render(array('quote' => array('x'), 'author' => new stdClass(), 'citation' => array('y'), 'link' => true, 'variant' => array('icon'), 'alignment' => array('right'), 'accentColor' => array('#000'), 'textColor' => new stdClass(), 'textSize' => array(1))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('blockquote: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-blockquote'))) === $GLOBALS['uniblocks_calls']);
