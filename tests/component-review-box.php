<?php
/**
 * Review box component tests: the definition, the rendered HTML for the
 * defaults, the name and its tag, the overall rating it takes from the Star
 * rating component, the criteria with their bars, the summary, the author,
 * the review structured data and its safe encoding, the style properties,
 * nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$verdict = 'A short verdict: what stands out, what could be better and who it is for.';
$root    = 'class="uniblocks-review-box"';
// The defaults carry no item and no rating, so most checks render a box that names and rates its item.
$filled  = array('itemName' => 'Product name', 'rating' => 4.5);
$bare    = static fn(array $raw = array()) => Renderer::render('review-box', $raw);
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('review-box', $raw + $filled, $attrs);
$stars   = static fn($rating = 4.5) => Renderer::render('star-rating', array('rating' => $rating, 'max' => 5, 'showLabel' => true));
$head    = static fn(string $name = 'Product name', ?string $rated = null, string $tag = 'h3') => "\t<div class=\"uniblocks-review-box__header\">\n" . ('' === $name ? '' : "\t\t<$tag class=\"uniblocks-review-box__title\">$name</$tag>\n") . ($rated ?? $stars()) . "\t</div>\n";
$row     = static fn(string $label, string $value, int $width) => '<li class="uniblocks-review-box__criterion"><span class="uniblocks-review-box__label">' . $label . '</span><span class="uniblocks-review-box__value">' . $value . '/5</span><svg class="uniblocks-review-box__bar" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true"><rect width="' . $width . '" height="1"/></svg></li>';
$list    = static fn(?array $rows = null) => "\t<ul class=\"uniblocks-review-box__criteria\" role=\"list\">\n\t\t" . implode("\n\t\t", $rows ?? array($row('Design', '4.5', 90), $row('Features', '4', 80), $row('Value', '5', 100))) . "\n\t</ul>\n";
$summary = static fn(string $html = '') => "\t<div class=\"uniblocks-review-box__summary\">" . ($html ?: "<p>$verdict</p>\n") . "</div>\n";
$author  = static fn(string $name) => "\t<div class=\"uniblocks-review-box__author\">Reviewed by $name</div>\n";
$review  = static fn(array $with = array(), string $item = 'Product name', string $type = 'Product', float $rating = 4.5) => array('@context' => 'https://schema.org', '@type' => 'Review', 'itemReviewed' => array('@type' => $type, 'name' => $item), 'reviewRating' => array('@type' => 'Rating', 'ratingValue' => $rating, 'bestRating' => 5, 'worstRating' => 0)) + $with + array('reviewBody' => $verdict);
$ld      = static fn(?array $data = null) => "\t<script type=\"application/ld+json\">" . json_encode($data ?? $review(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . "</script>\n";
$data    = static fn(string $html) => preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match) ? json_decode($match[1], true) : null;
$box     = static fn(string $inner, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n" . $inner . "</div>\n";
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/review-box/' . $file);
$none    = array('itemName' => '', 'rating' => 0, 'criteria' => array(), 'summary' => '');

// Definition.
$def = Registry::get('review-box');
check('review box: the definition loads with its properties in order, criteria of a label and a score', is_array($def) && array('itemName', 'itemType', 'titleTag', 'rating', 'criteria', 'summary', 'author', 'accentColor', 'starColor', 'backgroundColor', 'textColor', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('label' => 'text', 'score' => 'number') === array_map(static fn($field) => $field['type'], $def['properties']['criteria']['fields']));
check('review box: the rating and the scores run from 0 to 5 in halves, and neither is a style property', array() === array_filter(array($def['properties']['rating'], $def['properties']['criteria']['fields']['score']), static fn($prop) => array(0, 5, 0.5) !== array($prop['min'], $prop['max'], $prop['step']) || isset($prop['cssVar'])) && 'richtext' === $def['properties']['summary']['type'] && '' === $def['properties']['author']['default']);
check('review box: the style properties feed their variables, the star colour that of the Star rating component', array('accentColor' => '--uniblocks-accent', 'starColor' => '--uniblocks-star-rating-color', 'backgroundColor' => '--uniblocks-review-box-bg', 'textColor' => '--uniblocks-review-box-color') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('review box: the definition is a content component for the three builders that requires Star rating', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('star-rating') === $def['requires']);

// Defaults.
check('review box defaults: no item name and no rating, so placeholder data is never published as structured data', '' === $def['properties']['itemName']['default'] && 0 === $def['properties']['rating']['default'] && $box($list() . $summary()) === $bare() && false === strpos($bare(), '<script') && false === strpos($bare(), 'uniblocks-review-box__header'));
$html = $render();
check('review box filled: the name in an h3 beside the rating, three criteria, the summary and the structured data', $box($head() . $list() . $summary() . $ld()) === $html && false !== strpos($html, 'aria-label="Rated 4.5 out of 5"') && false !== strpos($html, '<span class="uniblocks-star-rating__label">4.5/5</span>'));
check('review box defaults: no author, no link and no style attribute, and the list names its role', false === strpos($html, 'uniblocks-review-box__author') && false === strpos($html, 'href') && false === strpos($html, 'style=') && 1 === substr_count($html, '<ul class="uniblocks-review-box__criteria" role="list">'));
check('review box: the same input renders the same HTML', $html === $render());

// Name, rating and author.
check('review box: the name takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $box($head('Product name', null, $tag) . $list() . $summary() . $ld()) !== $render(array('titleTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('titleTag' => $tag))));
check('review box: the rating is the markup of the Star rating component with its number, to one decimal and at most five', $box($head('Product name', $stars(3.5)) . $list() . $summary() . $ld($review(array(), 'Product name', 'Product', 3.5))) === $render(array('rating' => '3.5')) && $box($head('Product name', $stars(4.3)) . $list() . $summary() . $ld($review(array(), 'Product name', 'Product', 4.3))) === $render(array('rating' => 4.26)) && $render(array('rating' => 5)) === $render(array('rating' => 12)) && false !== strpos($stars(3.5), 'uniblocks-star-rating__half'));
check('review box: the author is named under the summary, in a translatable text', $box($head() . $list() . $summary() . $author('Jane &amp; John') . $ld($review(array('author' => array('@type' => 'Person', 'name' => 'Jane & John'))))) === $render(array('author' => 'Jane & John')));
$GLOBALS['uniblocks_mark_i18n'] = true;
$html = $render(array('author' => 'Jane'));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('review box: the text that names the author is translated', false !== strpos($html, '<div class="uniblocks-review-box__author">[uniblocks]Reviewed by Jane</div>'));

// Criteria.
$rows = array(array('label' => 'A & B', 'score' => 2.5), array('label' => 'None', 'score' => 0), array('label' => '', 'score' => 5), array('label' => 'Over', 'score' => 9), array('label' => 'Under', 'score' => -2), array('label' => 'Odd', 'score' => '3.26'), array('label' => 'Bad', 'score' => 'high'));
check('review box: a criterion is its label, its score out of five and a bar as wide as the score; a score is kept inside its range and one without a label is left out', $box($head() . $list(array($row('A &amp; B', '2.5', 50), $row('None', '0', 0), $row('Over', '5', 100), $row('Under', '0', 0), $row('Odd', '3.3', 66), $row('Bad', '4', 80))) . $summary() . $ld()) === $render(array('criteria' => $rows)));
check('review box: the bar is decorative and its fill is a shape, not a style', 3 === substr_count($render(), '<svg class="uniblocks-review-box__bar" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true"><rect width="') && false === strpos($render(), 'style=') && false !== strpos($files('style.css'), "\tfill: var(--uniblocks-accent, "));
check('review box: without criteria there is no list', $box($head() . $summary() . $ld()) === $render(array('criteria' => array())) && $box($head() . $summary() . $ld()) === $render(array('criteria' => array(array('label' => ' ', 'score' => 3)))));

// Summary.
check('review box: the summary keeps its paragraphs and its inline markup, and is plain text in the structured data', $box($head() . $list() . $summary("<p>Good</p>\n<p>Not <em>great</em> &amp; pricey</p>\n") . $ld(array_merge($review(), array('reviewBody' => "Good\n\nNot great & pricey")))) === $render(array('summary' => "Good\n\nNot <em>great</em> &amp; pricey")));
check('review box: without a summary there is none, on the page and in the structured data', $box($head() . $list() . $ld(array_diff_key($review(), array('reviewBody' => 1)))) === $render(array('summary' => '')));

// Structured data.
check('review box: the structured data is a schema.org Review of the item with its rating out of five', $review() === $data($render()) && array('@type' => 'Rating', 'ratingValue' => 4.5, 'bestRating' => 5, 'worstRating' => 0) === $data($render())['reviewRating']);
check('review box: the type of the item is every listed type, and an unlisted one falls back to Product', array() === array_filter(array_keys($def['properties']['itemType']['options']), static fn($type) => $type !== $data($render(array('itemType' => $type)))['itemReviewed']['@type']) && in_array('Thing', array_keys($def['properties']['itemType']['options']), true) && array() === array_filter(array('Person', 'product', '"><script>', array('Book')), static fn($type) => $render() !== $render(array('itemType' => $type))));
check('review box: without an item name or without a rating there is no structured data, and the box shows the rest', $box($head('', $stars()) . $list() . $summary()) === $render(array('itemName' => '')) && $box("\t<div class=\"uniblocks-review-box__header\">\n\t\t<h3 class=\"uniblocks-review-box__title\">Product name</h3>\n\t</div>\n" . $list() . $summary()) === $render(array('rating' => 0)) && array() === array_filter(array(array('itemName' => ' '), array('rating' => -1), array('itemName' => '', 'rating' => 0)), static fn($raw) => false !== strpos($render($raw), '<script')));
check('review box: the structured data is the last child of the root, so the component stays one element', 1 === preg_match('#</script>\n</div>\n$#', $render()) && 1 === substr_count($render(), '<script'));
check('review box: the template encodes the structured data so that no text can close the script element', false !== strpos($files('render.php'), 'JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES') && false !== strpos($render(), '"@context":"https://schema.org"'));

// Hostile text in the structured data. An escaped "<" survives the text sanitizer and is decoded for the structured data,
// so it is the encoding that keeps it from closing the script element.
$close = '&lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;';
$html  = $render(array('itemName' => '</script><script>alert(0)</script>Phone ' . $close . ' & <!-- more', 'author' => $close, 'summary' => 'Body ' . $close . ' </script><script>alert(2)</script>'));
$hex   = static fn(string $text) => trim(json_encode($text, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES), '"');
$block = (string) substr($html, (int) strpos($html, '<script type="application/ld+json">') + 35, -17);
check('review box hostile: the script element is opened once and closed once, at its end', 1 === substr_count(strtolower($html), '<script') && 1 === substr_count(strtolower($html), '</script') && 1 === preg_match('#</script>\n</div>\n$#', $html));
check('review box hostile: every "<", ">" and "&" of the structured data is a JSON escape', false === strpos($block, '<') && false === strpos($block, '>') && false === strpos($block, '&') && false !== strpos($block, $hex('</script><script>alert(1)</script>')) && false !== strpos($block, $hex(' & <!-- more')) && false !== strpos($hex('<&>'), '003C') && false === strpos($hex('<&>'), '<'));
check('review box hostile: the structured data still reads as the text that was written', 'Phone </script><script>alert(1)</script> & <!-- more' === $data($html)['itemReviewed']['name'] && '</script><script>alert(1)</script>' === $data($html)['author']['name'] && 0 === strpos($data($html)['reviewBody'], 'Body </script><script>alert(1)</script>'));

// Style properties.
check('review box: the colours become their variables on the root, in definition order', $box($head() . $list() . $summary() . $ld(), $root . ' style="--uniblocks-accent:#0a0;--uniblocks-star-rating-color:#f00;--uniblocks-review-box-bg:#fff;--uniblocks-review-box-color:#111"') === $render(array('textColor' => '#111', 'backgroundColor' => '#fff', 'starColor' => '#f00', 'accentColor' => '#0a0')));
check('review box: the stars carry no style of their own, and an invalid colour adds no style attribute', false === strpos($stars(), 'style=') && 1 === substr_count($render(array('starColor' => '#f00')), 'style=') && array() === array_filter(array(array('accentColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('textColor' => array('#000'))), static fn($raw) => $render() !== $render($raw)));
check('review box: with native style the variables are left to the builder', $render() === Renderer::render('review-box', array('accentColor' => '#f00', 'backgroundColor' => '#fff') + $filled, '', true) && $bare() === Renderer::render('review-box', array('accentColor' => '#f00'), '', true));
check('review box: the style joins the root attributes already there', $box($head() . $list() . $summary() . $ld(), 'class="uniblocks-review-box wp-block-test" style="color:red;--uniblocks-accent:#000" id="x"') === $render(array('accentColor' => '#000'), 'class="uniblocks-review-box wp-block-test" style="color:red;" id="x"'));
check('review box: the template prints no variable itself and the stylesheet reads its own two and the accent, without !important and without star rules', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('review-box-bg', 'review-box-color', 'accent'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part, ")) && false === strpos($files('style.css'), '!important') && false === strpos($files('style.css'), '.uniblocks-star-rating'));
check('review box: the list and its items lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', false !== strpos($files('style.css'), "\n.uniblocks-review-box .uniblocks-review-box__criteria {\n\tdisplay: grid;\n\tgap: 0.75em;\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n") && false !== strpos($files('style.css'), "\n.uniblocks-review-box .uniblocks-review-box__criterion::before {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-review-box(?![a-z0-9]))\S/m', $files('style.css')));

// Nothing to show.
check('review box: each part stands alone, and an author and colours alone are nothing to show', $box($list(array($row('X', '4', 80)))) === $render(array('criteria' => array(array('label' => 'X'))) + $none) && $box($summary("<p>Fine</p>\n")) === $render(array('summary' => 'Fine') + $none) && $box($head('', $stars(2))) === $render(array('rating' => 2) + $none) && '' === $render($none) && '' === $render(array('author' => 'Jane', 'accentColor' => '#f00') + $none));

// Hostile input.
$html = $render(array('itemName' => '<script>alert(1)</script><b>Phone</b> & "more"', 'itemType' => '"><script>', 'titleTag' => 'script', 'rating' => '4.5" onclick="alert(2)', 'criteria' => array('x', array('label' => '<script>alert(3)</script>Speed" onclick="alert(4)', 'score' => '100"/><script>alert(5)</script>'), array('label' => array('y'), 'score' => new stdClass())), 'summary' => '<script>alert(6)</script><a href="javascript:alert(7)" onclick="alert(8)">Link</a>', 'author' => '<i onclick="alert(9)">Jane</i>', 'accentColor' => 'red;background:url(x)', 'starColor' => '<i>', 'backgroundColor' => '#fff" onmouseover="x', 'textColor' => array('#000')));
check('review box hostile: no script (the invalid rating falls back to none, so there is no structured data), no handler, script address or style attribute reaches the output, and a quote cannot open an attribute', 0 === substr_count(strtolower($html), '<script') && false === strpos($html, '<b>') && false === strpos($html, '<i') && false === strpos($html, 'onclick="') && false === stripos($html, 'javascript:') && false === strpos($html, 'style=') && false !== strpos($html, '<span class="uniblocks-review-box__label">Speed&quot; onclick=&quot;alert(4)</span>'));
check('review box hostile: markup in the texts is dropped, the rest is escaped, and the other values fall back', $box($head('Phone &amp; &quot;more&quot;', '') . $list(array($row('Speed&quot; onclick=&quot;alert(4)', '4', 80), $row('Criterion', '4', 80))) . $summary("<p><a href=\"alert(7)\">Link</a></p>\n") . $author('Jane')) === $html);
check('review box hostile: wrong types everywhere render the defaults', $bare() === $bare(array('itemName' => array('x'), 'itemType' => array('Book'), 'titleTag' => array('h2'), 'rating' => array(5), 'criteria' => 'x', 'summary' => new stdClass(), 'author' => array('y'), 'accentColor' => array('#000'), 'starColor' => new stdClass(), 'backgroundColor' => 5, 'textColor' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('review box: rendering enqueues its style and that of the Star rating component, and no script', array('wp_enqueue_style' => array(array('uniblocks-review-box'), array('uniblocks-star-rating'))) === $GLOBALS['uniblocks_calls']);
