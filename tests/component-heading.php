<?php
/**
 * Heading component tests: the rendered HTML for the defaults, the title tag,
 * the link, the highlight, the eyebrow, the subheading, the separator, the
 * alignment, the weight, the style properties (text colour, highlight colour,
 * eyebrow colour, size, max width, gap), nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/go';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('heading', $raw, $attrs);
$box    = static fn(string $inner, string $attrs = 'class="uniblocks-heading uniblocks-heading--left"') => "<div $attrs>\n$inner</div>\n";
$title  = static fn(string $html = 'Your heading', string $tag = 'h2') => "\t<$tag class=\"uniblocks-heading__title\"><span class=\"uniblocks-heading__text\">$html</span></$tag>\n";
$linked = static fn(string $attrs, string $html = 'Your heading', string $tag = 'h2') => "\t<$tag class=\"uniblocks-heading__title\"><a class=\"uniblocks-heading__link\" $attrs>$html</a></$tag>\n";
$mark   = static fn(string $html) => '<span class="uniblocks-heading__highlight">' . $html . '</span>';
$eyebrow = static fn(string $html) => "\t<p class=\"uniblocks-heading__eyebrow\">$html</p>\n";
$sub    = static fn(string $html) => "\t<p class=\"uniblocks-heading__sub\">$html</p>\n";
$line   = "\t<span class=\"uniblocks-heading__separator\" aria-hidden=\"true\"></span>\n";
$file   = static fn(string $name) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/heading/' . $name);

// Definition.
$properties = without_entrance(Registry::get('heading')['properties'] ?? array());
check('heading: the definition loads with its properties in order', array('text', 'tag', 'link', 'highlight', 'subheading', 'eyebrow', 'eyebrowColor', 'weight', 'lineHeight', 'maxWidth', 'gap', 'marginBottom', 'separator', 'alignment', 'textColor', 'highlightColor', 'size', 'eyebrowStyle', 'tracking', 'highlightStyle') === array_keys($properties));
check('heading: the eyebrow, its colour and the weight', array('type' => 'text', 'label' => 'Eyebrow', 'default' => '') === $properties['eyebrow'] && array('inherit' => 'Inherit', '400' => 'Regular', '500' => 'Medium', '600' => 'Semibold', '700' => 'Bold') === $properties['weight']['options'] && 'inherit' === $properties['weight']['default']);
check('heading: the line height is a select of inherited presets without a variable', 'select' === $properties['lineHeight']['type'] && array('inherit', 1, '1.1', '1.2', '1.3') === array_keys($properties['lineHeight']['options']) && 'inherit' === $properties['lineHeight']['default'] && !isset($properties['lineHeight']['cssVar']));
check('heading: the bottom margin is a style number in pixels with its presets and no default', 'number' === $properties['marginBottom']['type'] && '--uniblocks-heading-margin' === $properties['marginBottom']['cssVar'] && array('unit' => 'px', 'min' => 0, 'max' => 100, 'step' => 1, 'presets' => array(0, 4, 8, 12, 16)) === array_intersect_key($properties['marginBottom'], array('unit' => 1, 'min' => 1, 'max' => 1, 'step' => 1, 'presets' => 1)) && !isset($properties['marginBottom']['default']));
check('heading: the style properties and their variables', array('eyebrowColor' => '--uniblocks-heading-eyebrow-color', 'maxWidth' => '--uniblocks-heading-max-width', 'gap' => '--uniblocks-heading-gap', 'marginBottom' => '--uniblocks-heading-margin', 'textColor' => '--uniblocks-heading-color', 'highlightColor' => '--uniblocks-accent', 'size' => '--uniblocks-heading-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $properties)) && array('unit' => 'px', 'min' => 10, 'max' => 200, 'step' => 1) === array_intersect_key($properties['size'], array('unit' => 1, 'min' => 1, 'max' => 1, 'step' => 1, 'default' => 1)));
check('heading: the max width and the gap are style numbers in pixels with their presets', array('unit' => 'px', 'min' => 0, 'max' => 1200, 'presets' => array(560, 586, 594, 667, 720, 950, 1000)) === array_intersect_key($properties['maxWidth'], array('unit' => 1, 'min' => 1, 'max' => 1, 'presets' => 1)) && array('unit' => 'px', 'min' => 0, 'max' => 100, 'presets' => array(0, 4, 8, 12, 16, 20)) === array_intersect_key($properties['gap'], array('unit' => 1, 'min' => 1, 'max' => 1, 'presets' => 1)) && array(16, 18, 20, 24, 28, 32, 35, 40, 44, 48, 52, 56, 57, 64, 80) === $properties['size']['presets']);
check('heading: the definition is enabled for the three builders', isset(Registry::for_builder('gutenberg')['heading'], Registry::for_builder('elementor')['heading'], Registry::for_builder('beaver')['heading']));

// Defaults.
$html = $render();
check('heading defaults: the title in <h2>, aligned left', "<div class=\"uniblocks-heading uniblocks-heading--left\">\n\t<h2 class=\"uniblocks-heading__title\"><span class=\"uniblocks-heading__text\">Your heading</span></h2>\n</div>\n" === $html && $box($title()) === $html);
check('heading defaults: no link, highlight, eyebrow, subheading, separator or style attribute', array() === array_filter(array('<a', '__highlight', '__eyebrow', '__sub', '__separator', 'style='), static fn($part) => false !== strpos($html, $part)));
check('heading: the default render still equals the render baseline', $html === (string) file_get_contents(__DIR__ . '/fixtures/render-baseline/heading-default.html'));
check('heading: the same input renders the same HTML', $html === $render());

// Title tag.
check('heading: every listed tag renders', array() === array_filter(array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p'), static fn($tag) => $box($title('A', $tag)) !== $render(array('text' => 'A', 'tag' => $tag))));
check('heading: an unlisted tag falls back to <h2>', array() === array_filter(array('script', 'H1', 'span', 'h1 onclick=alert(1)', 'h1><i onclick=x', array('h1')), static fn($tag) => $html !== $render(array('tag' => $tag))));

// Link.
check('heading: a link wraps the content of the title', $box($linked('href="' . $to . '"')) === $render(array('link' => array('url' => $to))) && $box($linked('href="' . $to . '"')) === $render(array('link' => $to)));
check('heading: the linked title keeps its tag', $box($linked('href="' . $to . '"', 'A', 'h4')) === $render(array('text' => 'A', 'tag' => 'h4', 'link' => $to)));
check('heading: the link carries target and rel', $box($linked('href="' . $to . '" target="_blank" rel="noopener nofollow"')) === $render(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'))) && $box($linked('href="' . $to . '" rel="nofollow"')) === $render(array('link' => array('url' => $to, 'nofollow' => true))));
check('heading: link flags without a URL and a script link add no link', $html === $render(array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))) && $html === $render(array('link' => 'javascript:alert(1)')) && $html === $render(array('link' => array('url' => 'javascript:alert(1)'))));
check('heading: the link URL is escaped', $box($linked('href="' . $to . '?a=1&#038;b=2"')) === $render(array('link' => $to . '?a=1&b=2')));

// Highlight.
check('heading: the first occurrence of the highlight is wrapped', $box($title('Build ' . $mark('fast') . ', ship fast')) === $render(array('text' => 'Build fast, ship fast', 'highlight' => 'fast')));
check('heading: a highlight at the start, at the end and of the whole text', $box($title($mark('Build') . ' fast')) === $render(array('text' => 'Build fast', 'highlight' => 'Build')) && $box($title('Build ' . $mark('fast'))) === $render(array('text' => 'Build fast', 'highlight' => 'fast')) && $box($title($mark('Build fast'))) === $render(array('text' => 'Build fast', 'highlight' => 'Build fast')));
check('heading: the highlight is case-sensitive', $box($title('Fast and ' . $mark('fast'))) === $render(array('text' => 'Fast and fast', 'highlight' => 'fast')) && $box($title('Build fast')) === $render(array('text' => 'Build fast', 'highlight' => 'FAST')));
check('heading: no match, an empty and a blank highlight add no span', array() === array_filter(array('slow', '', "  \n ", 'Your heading!'), static fn($word) => $html !== $render(array('highlight' => $word))));
check('heading: a highlight of 0 and one of several bytes per character', $box($title('1' . $mark('0') . ' of 10')) === $render(array('text' => '10 of 10', 'highlight' => '0')) && $box($title('Caf' . $mark('é') . ' crème')) === $render(array('text' => 'Café crème', 'highlight' => 'é')));
check('heading: the highlight is found in the text as typed, not in its escaped form', $box($title('Tom ' . $mark('&amp;') . ' Jerry')) === $render(array('text' => 'Tom & Jerry', 'highlight' => '&')) && $box($title('Tom &amp; Jerry')) === $render(array('text' => 'Tom & Jerry', 'highlight' => 'amp')));
check('heading: the highlight sits inside the link of a linked title', $box($linked('href="' . $to . '"', 'Build ' . $mark('fast'))) === $render(array('text' => 'Build fast', 'highlight' => 'fast', 'link' => $to)));

// Subheading and separator.
check('heading: a subheading follows the title in a <p>', $box($title() . $sub('More about it')) === $render(array('subheading' => 'More about it')) && $box($title() . $sub('0')) === $render(array('subheading' => '0')));
check('heading: an empty or blank subheading adds no <p>', $html === $render(array('subheading' => '')) && $html === $render(array('subheading' => "  \n ")));
check('heading: the separator follows the title', $box($title() . $line) === $render(array('separator' => true)) && array() === array_filter(array('yes', '1', 1, 'true', 'on'), static fn($on) => $box($title() . $line) !== $render(array('separator' => $on))));
check('heading: a separator that is off adds nothing', array() === array_filter(array(false, 'no', '', 0, 'false', 'maybe'), static fn($off) => $html !== $render(array('separator' => $off))));
check('heading: the separator sits between the title and the subheading', $box($title() . $line . $sub('Sub')) === $render(array('separator' => true, 'subheading' => 'Sub')));
check('heading: the highlight is not looked for in the subheading', $box($title() . $sub('Your sub')) === $render(array('subheading' => 'Your sub', 'highlight' => 'sub')));

// Eyebrow.
check('heading: an eyebrow prints before the title', $box($eyebrow('What we do') . $title()) === $render(array('eyebrow' => 'What we do')));
check('heading: the eyebrow leads the title, the separator and the subheading', $box($eyebrow('Eyebrow') . $title() . $line . $sub('Sub')) === $render(array('eyebrow' => 'Eyebrow', 'separator' => true, 'subheading' => 'Sub')));
check('heading: an empty or blank eyebrow adds no <p>', $html === $render(array('eyebrow' => '')) && $html === $render(array('eyebrow' => "  \n ")));
check('heading: the eyebrow is escaped text', $box($eyebrow('R&amp;D &quot;team&quot;') . $title()) === $render(array('eyebrow' => 'R&D "team"')));
check('heading: an eyebrow without a text renders nothing', '' === $render(array('text' => '', 'eyebrow' => 'Only eyebrow')));

// Alignment.
check('heading: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $box($title(), 'class="uniblocks-heading uniblocks-heading--' . $side . '"') !== $render(array('alignment' => $side))));
check('heading: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'CENTER', 'center" onclick="x', array('center')), static fn($side) => $html !== $render(array('alignment' => $side))));

// Weight.
check('heading: every weight adds its class modifier to the root', array() === array_filter(array('400', '500', '600', '700'), static fn($weight) => $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--w-' . $weight . '"') !== $render(array('weight' => $weight))));
check('heading: inherit, an unlisted weight and an emptied one add no class', array() === array_filter(array('inherit', '800', 'bold', '', 0), static fn($weight) => $html !== $render(array('weight' => $weight))));
check('heading: the weight follows the alignment class', $box($title(), 'class="uniblocks-heading uniblocks-heading--center uniblocks-heading--w-600"') === $render(array('alignment' => 'center', 'weight' => '600')));

// Line height and bottom margin.
check('heading: every line height has its class modifier after the weight', array() === array_filter(array('1', '1.1', '1.2', '1.3'), static fn($lh) => $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--lh-' . str_replace('.', '', (string) $lh) . '"') !== $render(array('lineHeight' => $lh))));
check('heading: inherit, an unlisted line height and an emptied one add no class', array() === array_filter(array('inherit', '1.4', '1.15', '', 1.1, array('1.2')), static fn($lh) => $html !== $render(array('lineHeight' => $lh))));
check('heading: the line height follows the weight class', $box($title(), 'class="uniblocks-heading uniblocks-heading--center uniblocks-heading--w-600 uniblocks-heading--lh-13"') === $render(array('alignment' => 'center', 'weight' => '600', 'lineHeight' => '1.3')));
check('heading: the bottom margin becomes the --uniblocks-heading-margin variable in pixels', $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:12px"') === $render(array('marginBottom' => 12)) && $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:0px"') === $render(array('marginBottom' => 0)) && $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:16px"') === $render(array('marginBottom' => '16')));
check('heading: an out-of-range bottom margin is clamped', $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:0px"') === $render(array('marginBottom' => -5)) && $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:100px"') === $render(array('marginBottom' => 999)));
check('heading: no bottom margin, an emptied one and one that is not a number add no class and no style attribute', array() === array_filter(array(array('marginBottom' => null), array('marginBottom' => ''), array('marginBottom' => 'big'), array('marginBottom' => array(8)), array('marginBottom' => '8px;color:red')), static fn($raw) => $html !== $render($raw)) && false === strpos($html, '--mb'));
check('heading: the bottom margin and the size share one style attribute in definition order', $box($title(), 'class="uniblocks-heading uniblocks-heading--left uniblocks-heading--mb" style="--uniblocks-heading-margin:8px;--uniblocks-heading-size:32px"') === $render(array('size' => 32, 'marginBottom' => 8)));

// Style properties.
check('heading: the text colour becomes the --uniblocks-heading-color variable on the root', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-color:#16a34a"') === $render(array('textColor' => '#16a34a')));
check('heading: the highlight colour becomes the --uniblocks-accent variable on the root', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-accent:#ABC"') === $render(array('highlightColor' => '#ABC')));
check('heading: the size becomes the --uniblocks-heading-size variable in pixels', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-size:48px"') === $render(array('size' => 48)) && $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-size:48.5px"') === $render(array('size' => '48.5')));
check('heading: an out-of-range size is clamped', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-size:10px"') === $render(array('size' => 0)) && $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-size:200px"') === $render(array('size' => 999)));
check('heading: the eyebrow colour, the max width, the gap and the size reach the inline style in definition order', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-eyebrow-color:#5EA977;--uniblocks-heading-max-width:950px;--uniblocks-heading-gap:12px;--uniblocks-heading-size:52px"') === $render(array('size' => 52, 'maxWidth' => 950, 'gap' => 12, 'eyebrowColor' => '#5EA977')));
check('heading: the max width and the gap are clamped', $box($title(), 'class="uniblocks-heading uniblocks-heading--left" style="--uniblocks-heading-max-width:1200px;--uniblocks-heading-gap:0px"') === $render(array('maxWidth' => 9999, 'gap' => -5)));
check('heading: the three style properties share one style attribute, in definition order', $box($title(), 'class="uniblocks-heading uniblocks-heading--center" style="--uniblocks-heading-color:#111111;--uniblocks-accent:#f00;--uniblocks-heading-size:40px"') === $render(array('size' => 40, 'highlightColor' => '#f00', 'alignment' => 'center', 'textColor' => '#111111')));
check('heading: no value, an emptied and an invalid one add no style attribute', array() === array_filter(array(array('textColor' => ''), array('textColor' => 'red'), array('highlightColor' => '#fff;color:red'), array('highlightColor' => '#fff" onmouseover="x'), array('textColor' => array('#fff')), array('eyebrowColor' => 'red'), array('eyebrowColor' => array('#fff')), array('maxWidth' => null), array('maxWidth' => ''), array('maxWidth' => 'big'), array('gap' => null), array('gap' => '12px;color:red'), array('size' => null), array('size' => ''), array('size' => 'big'), array('size' => array(40)), array('size' => '40px;color:red')), static fn($raw) => $html !== $render($raw)));
check('heading: with native style the colours and the size are left to the builder', $box($title(), 'class="uniblocks-heading uniblocks-heading--right"') === Renderer::render('heading', array('size' => 40, 'highlightColor' => '#f00', 'alignment' => 'right', 'textColor' => '#111111'), '', true));
check('heading: the class and the style join the ones the root attributes already carry', $box($title(), 'class="uniblocks-heading wp-block-test uniblocks-heading--right" style="color:red;--uniblocks-heading-size:40px" id="x"') === $render(array('alignment' => 'right', 'size' => 40), 'class="uniblocks-heading wp-block-test" style="color:red;" id="x"'));
check('heading: the template prints no variable itself and the stylesheet reads them, without !important', false === strpos($file('render.php'), '--uniblocks-') && array() === array_filter(array('color: var(--uniblocks-heading-color, inherit);', 'font-size: var(--uniblocks-heading-size, inherit);', 'color: var(--uniblocks-accent, inherit);', 'color: var(--uniblocks-heading-eyebrow-color, var(--uniblocks-accent, inherit));'), static fn($rule) => false === strpos($file('style.css'), $rule)) && false === strpos($file('style.css'), '!important'));
check('heading: the root gap has its own variable, falling back to the shared space', 1 === preg_match('/^\tgap: var\(--uniblocks-heading-gap, var\(--uniblocks-space, 0\.5rem\)\);$/m', $file('style.css')));
check('heading: the title takes the max width variable, falling back to the full width', 1 === preg_match('/^\.uniblocks-heading \.uniblocks-heading__title \{\n\tmax-width: var\(--uniblocks-heading-max-width, 100%\);\n\tmargin: 0;\n\}$/m', $file('style.css')));
check('heading: the eyebrow rule keeps two component classes, like the other text rules', 1 === preg_match('/^\.uniblocks-heading \.uniblocks-heading__eyebrow \{\n\tcolor: var\(--uniblocks-heading-eyebrow-color, var\(--uniblocks-accent, inherit\)\);\n\tfont-size: 1em;\n\tfont-weight: 500;\n\tline-height: 1\.4;\n\tmargin: 0;\n\}$/m', $file('style.css')));
check('heading: every weight sets the font weight of the text and the link with two component classes', array() === array_filter(array('400', '500', '600', '700'), static fn($weight) => 1 !== preg_match('/^\.uniblocks-heading--w-' . $weight . ' \.uniblocks-heading__text,\n\.uniblocks-heading--w-' . $weight . ' \.uniblocks-heading__link \{\n\tfont-weight: ' . $weight . ';\n\}$/m', $file('style.css'))));
check('heading: the highlight is underlined in the accent colour, so it shows without a highlight colour', 1 === preg_match('/^\.uniblocks-heading__highlight \{\n\tcolor: var\(--uniblocks-accent, inherit\);\n\ttext-decoration: underline;\n\ttext-decoration-color: var\(--uniblocks-accent, currentColor\);\n\ttext-decoration-thickness: 0\.12em;\n\ttext-underline-offset: 0\.15em;\n\}$/m', $file('style.css')));
check('heading: the sized element has a unitless line height of its own', 1 === preg_match('/\n\tfont-size: var\(--uniblocks-heading-size, inherit\);\n\tline-height: var\(--uniblocks-heading-line-height, 1\.2\);\n/', $file('style.css')));
check('heading: the line height modifiers set the variable the title rule reads', array() === array_filter(array('1', '1.1', '1.2', '1.3'), static fn($lh) => false === strpos($file('style.css'), "\n.uniblocks-heading--lh-" . str_replace('.', '', $lh) . " {\n\t--uniblocks-heading-line-height: $lh;\n}\n")));
check('heading: the root leaves the bottom margin to the theme, the modifier sets it when the component asks', false === strpos($file('style.css'), "\tgap: var(--uniblocks-heading-gap, var(--uniblocks-space, 0.5rem));\n\tmargin-bottom:") && 1 === preg_match('/^\tgap: var\(--uniblocks-heading-gap, var\(--uniblocks-space, 0\.5rem\)\);\n\toverflow-wrap: break-word;\n\}$/m', $file('style.css')) && false !== strpos($file('style.css'), "\n.uniblocks-heading.uniblocks-heading--mb {\n\tmargin-bottom: var(--uniblocks-heading-margin, 0);\n}\n"));

// Nothing to show.
check('heading: an empty or blank text renders nothing', '' === $render(array('text' => '')) && '' === $render(array('text' => "  \n ")));
check('heading: a link, a highlight, an eyebrow, a subheading, a separator and colours without a text render nothing', '' === $render(array('text' => '', 'link' => $to, 'highlight' => 'x', 'eyebrow' => 'Eyebrow', 'subheading' => 'Sub', 'separator' => true, 'alignment' => 'center', 'textColor' => '#111111', 'size' => 40)));
check('heading: a text that is only markup renders nothing, a text of 0 is printed', '' === $render(array('text' => '<script>alert(1)</script>')) && $box($title('0')) === $render(array('text' => '0')));

// Everything at once.
check('heading: tag, link in a new tab, highlight, separator, subheading, alignment and style', $box($linked('href="https://example.com/go" target="_blank" rel="noopener"', 'Build ' . $mark('fast') . ' sites', 'h1') . $line . $sub('Without the weight'), 'class="uniblocks-heading uniblocks-heading--center" style="--uniblocks-heading-color:#111111;--uniblocks-accent:#16a34a;--uniblocks-heading-size:56px"') === $render(array('text' => 'Build fast sites', 'tag' => 'h1', 'link' => array('url' => 'https://example.com/go', 'newTab' => true), 'highlight' => 'fast', 'subheading' => 'Without the weight', 'separator' => true, 'alignment' => 'center', 'textColor' => '#111111', 'highlightColor' => '#16a34a', 'size' => 56)));

// Hostile input.
$hostile = $render(array('text' => '<script>alert(1)</script><b>Bold</b> & "quoted"', 'tag' => 'script', 'link' => 'javascript:alert(2)', 'highlight' => '<img src=x onerror=alert(3)>', 'subheading' => '"><img src=x onerror=alert(4)> & \'more\'', 'separator' => '"><script>', 'alignment' => '"><script>', 'textColor' => 'red;background:url(x)', 'highlightColor' => 'javascript:alert(5)', 'size' => '40px" onclick="alert(6)'));
check('heading hostile: no script tag, event handler or script protocol reaches the output', false === stripos($hostile, '<script') && false === stripos($hostile, 'onerror') && false === stripos($hostile, 'onclick') && false === stripos($hostile, 'javascript:') && false === stripos($hostile, 'alert('));
check('heading hostile: markup in the text and the subheading is dropped, the rest is escaped, and every other value falls back', $box($title('Bold &amp; &quot;quoted&quot;') . $sub('&quot;&gt; &amp; &#039;more&#039;')) === $hostile);
check('heading hostile: a highlight of quotes and angle brackets is escaped inside its span', $box($title('a ' . $mark('&quot;&gt;') . ' b')) === $render(array('text' => 'a "> b', 'highlight' => '">')) && $box($title('a ' . $mark('&#039; onclick=&#039;x') . ' b')) === $render(array('text' => "a ' onclick='x b", 'highlight' => "' onclick='x")));
check('heading hostile: a highlight cannot match the markup the template adds', array() === array_filter(array('span', 'class', 'uniblocks-heading__text', '<span', '</span>', '"'), static fn($word) => $html !== $render(array('highlight' => $word))));
check('heading hostile: a hostile text cannot break out of the title link', $box($linked('href="' . $to . '"', '&quot;&gt;')) === $render(array('link' => $to, 'text' => '"><img src=x onerror=alert(1)>')));
check('heading hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<div class="uniblocks-heading uniblocks-heading--left">\n\t<h2 class="uniblocks-heading__title"><a class="uniblocks-heading__link" href="[^" <>]+">Your heading</a></h2>\n</div>\n$@', $render(array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@<a class="uniblocks-heading__link" href="[^" <>]+">Your heading</a>@', $render(array('link' => $to . '" onclick="alert(1)'))));
check('heading hostile: a hostile eyebrow cannot add an element or an event handler', $box($eyebrow('&quot;&gt;') . $title()) === $render(array('eyebrow' => '"><img src=x onerror=alert(1)>')) && false === stripos($render(array('eyebrow' => '"><img src=x onerror=alert(1)>', 'text' => 'A')), 'onerror'));
check('heading hostile: wrong types everywhere render the defaults', $html === $render(array('text' => array('x'), 'tag' => array('h1'), 'link' => true, 'highlight' => array('Your'), 'subheading' => new stdClass(), 'eyebrow' => array('x'), 'eyebrowColor' => array('#fff'), 'weight' => array('600'), 'lineHeight' => array('1.1'), 'maxWidth' => array(950), 'gap' => array(12), 'marginBottom' => array(8), 'separator' => array(1), 'alignment' => array('center'), 'textColor' => array('#fff'), 'highlightColor' => 5, 'size' => array(40))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('heading: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-heading'))) === $GLOBALS['uniblocks_calls']);
