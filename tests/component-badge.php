<?php
/**
 * Badge component tests: the definition, the rendered HTML for the defaults,
 * the icon, the linked and the unlinked body, the variant, the shape, the
 * size, the alignment, the style properties (background colour, text colour),
 * nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/go';
$root   = 'class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left"';
$star   = Icons::svg('star', 'uniblocks-badge__icon');
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('badge', $raw, $attrs);
$label  = static fn(string $html = 'New') => '<span class="uniblocks-badge__label">' . $html . '</span>';
$badge  = static fn(string $inner, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n\t<span class=\"uniblocks-badge__body\">" . $inner . "</span>\n</div>\n";
$linked = static fn(string $inner, string $href, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n\t<a class=\"uniblocks-badge__body\" " . $href . '>' . $inner . "</a>\n</div>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/badge/' . $file);

// Definition.
$def = Registry::get('badge');
check('badge: the definition loads with its properties in order', is_array($def) && array('label', 'icon', 'link', 'variant', 'shape', 'size', 'alignment', 'backgroundColor', 'textColor', 'entrance', 'entranceDelay', 'entranceDuration', 'tooltipText', 'tooltipPosition', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('badge: the style properties feed their variables', array('backgroundColor' => '--uniblocks-badge-bg', 'textColor' => '--uniblocks-badge-color') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('badge: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('gutenberg' => 'tag', 'elementor' => 'eicon-tags') === $def['icon']);

// Defaults.
$html = $render();
check('badge defaults: a block-level root holding a neutral, medium pill with the label, at the left', '<div class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left">' . "\n\t" . '<span class="uniblocks-badge__body"><span class="uniblocks-badge__label">New</span></span>' . "\n</div>\n" === $html && $badge($label()) === $html);
check('badge defaults: no icon, no link and no style attribute', false === strpos($html, '<svg') && false === strpos($html, '<a') && false === strpos($html, 'style='));
check('badge: the same input renders the same HTML', $html === $render());

// Label and icon.
check('badge: the label is printed as text', $badge($label('Sale')) === $render(array('label' => 'Sale')) && $badge($label('0')) === $render(array('label' => '0')));
check('badge: an icon comes before the label', $badge($star . $label()) === $render(array('icon' => 'star')) && '' !== $star && $badge(Icons::svg('brand-x', 'uniblocks-badge__icon') . $label()) === $render(array('icon' => 'brand-x')));
check('badge: an unknown icon name is no icon', array() === array_filter(array('no-such-icon', 'Star', '../icons', '<svg onload=alert(1)>', array('star'), 5), static fn($icon) => $badge($label()) !== $render(array('icon' => $icon))));

// Link.
check('badge: a link makes the body an <a> carrying the href, inside the same root', $linked($label(), 'href="' . $to . '"') === $render(array('link' => array('url' => $to))) && $linked($label(), 'href="' . $to . '"') === $render(array('link' => $to)));
check('badge: a linked badge keeps its icon', $linked($star . $label('Sale'), 'href="' . $to . '"') === $render(array('link' => $to, 'icon' => 'star', 'label' => 'Sale')));
check('badge: a link in a new tab gets target and rel', $linked($label(), 'href="' . $to . '" target="_blank" rel="noopener nofollow"') === $render(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'))) && $linked($label(), 'href="' . $to . '" rel="nofollow"') === $render(array('link' => array('url' => $to, 'nofollow' => true))));
check('badge: link flags without a URL leave the <span>', $badge($label()) === $render(array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))));
check('badge: a script link leaves the <span>', $badge($label()) === $render(array('link' => 'javascript:alert(1)')) && $badge($label()) === $render(array('link' => array('url' => 'javascript:alert(1)', 'newTab' => true))));
check('badge: the link URL is escaped', $linked($label(), 'href="' . $to . '?a=1&#038;b=2"') === $render(array('link' => $to . '?a=1&b=2')));

// Variant, shape, size and alignment.
check('badge: every variant has its class modifier', array() === array_filter(array('neutral', 'info', 'success', 'warning', 'danger'), static fn($variant) => $badge($label(), 'class="uniblocks-badge uniblocks-badge--' . $variant . ' uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left"') !== $render(array('variant' => $variant))));
check('badge: an unlisted variant falls back to neutral', array() === array_filter(array('primary', 'INFO', 'info" onclick="x', array('info')), static fn($variant) => $badge($label()) !== $render(array('variant' => $variant))));
check('badge: every shape has its class modifier', array() === array_filter(array('pill', 'rounded', 'square'), static fn($shape) => $badge($label(), 'class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--' . $shape . ' uniblocks-badge--medium uniblocks-badge--left"') !== $render(array('shape' => $shape))));
check('badge: an unlisted shape falls back to pill', array() === array_filter(array('circle', 'SQUARE', 'square" onclick="x', array('square')), static fn($shape) => $badge($label()) !== $render(array('shape' => $shape))));
check('badge: every size has its class modifier', array() === array_filter(array('small', 'medium', 'large'), static fn($size) => $badge($label(), 'class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--' . $size . ' uniblocks-badge--left"') !== $render(array('size' => $size))));
check('badge: an unlisted size falls back to medium', array() === array_filter(array('huge', 'LARGE', 'large" onclick="x', array('large'), 12), static fn($size) => $badge($label()) !== $render(array('size' => $size))));
check('badge: every alignment has its class modifier, on a linked badge too', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $badge($label(), 'class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--' . $side . '"') !== $render(array('alignment' => $side)) || $linked($label(), 'href="' . $to . '"', 'class="uniblocks-badge uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--' . $side . '"') !== $render(array('alignment' => $side, 'link' => $to))));
check('badge: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $badge($label()) !== $render(array('alignment' => $side))));
check('badge: the stylesheet has a rule for every variant, and for every shape, size and alignment but the base ones', array() === array_filter(array('--neutral', '--info', '--success', '--warning', '--danger', '--center', '--right', '--rounded .uniblocks-badge__body', '--square .uniblocks-badge__body', '--small .uniblocks-badge__body', '--large .uniblocks-badge__body'), static fn($selector) => false === strpos($files('style.css'), "\n.uniblocks-badge$selector {\n")));

// Style properties.
check('badge: the colours become their variables on the root', $badge($label(), $root . ' style="--uniblocks-badge-bg:#16a34a"') === $render(array('backgroundColor' => '#16a34a')) && $badge($label(), $root . ' style="--uniblocks-badge-color:#ABC"') === $render(array('textColor' => '#ABC')));
check('badge: both colours share one style attribute, in definition order', $badge($label(), 'class="uniblocks-badge uniblocks-badge--info uniblocks-badge--square uniblocks-badge--large uniblocks-badge--center" style="--uniblocks-badge-bg:#000;--uniblocks-badge-color:#fff"') === $render(array('textColor' => '#fff', 'backgroundColor' => '#000', 'alignment' => 'center', 'size' => 'large', 'shape' => 'square', 'variant' => 'info')));
check('badge: no colour, an emptied one and an invalid one add no style attribute', array() === array_filter(array(array('backgroundColor' => ''), array('backgroundColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('textColor' => '#fff" onmouseover="x'), array('textColor' => array('#fff')), array('textColor' => 5)), static fn($raw) => $badge($label()) !== $render($raw)));
check('badge: with native style the colours are left to the builder', $badge($label(), 'class="uniblocks-badge uniblocks-badge--danger uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left"') === Renderer::render('badge', array('variant' => 'danger', 'backgroundColor' => '#000', 'textColor' => '#fff'), '', true));
check('badge: the classes and the style join the root attributes already there, and the link stays on the body', $linked($label(), 'href="' . $to . '"', 'class="uniblocks-badge wp-block-test uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left" style="color:red;--uniblocks-badge-bg:#000" id="x"') === $render(array('link' => $to, 'backgroundColor' => '#000'), 'class="uniblocks-badge wp-block-test" style="color:red;" id="x"') && $badge($label(), 'class="uniblocks-badge wp-block-test uniblocks-badge--neutral uniblocks-badge--pill uniblocks-badge--medium uniblocks-badge--left" id="x"') === $render(array(), 'class="uniblocks-badge wp-block-test" id="x"'));
check('badge: the template prints no variable itself and the stylesheet reads both, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'background: var(--uniblocks-badge-bg, var(--uniblocks-badge-variant-bg));') && false !== strpos($files('style.css'), 'color: var(--uniblocks-badge-color, var(--uniblocks-badge-variant-color));') && false === strpos($files('style.css'), '!important'));
check('badge: the root is a row, the body an inline-level box, and every selector of the stylesheet starts with the root class', false !== strpos($files('style.css'), ".uniblocks-badge {\n\tdisplay: flex;\n}") && false !== strpos($files('style.css'), ".uniblocks-badge .uniblocks-badge__body {\n\tdisplay: inline-flex;\n") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-badge(?![a-z0-9]))\S/m', $files('style.css')));
check('badge: the body loses a link underline and shadow at rest (two classes) and on hover and focus (three), and keeps a focus ring', 1 === preg_match('/\n\.uniblocks-badge \.uniblocks-badge__body \{\n[^}]*\tbox-shadow: none;\n[^}]*\ttext-decoration: none;\n\}/', $files('style.css')) && false !== strpos($files('style.css'), ".uniblocks-badge:is(.uniblocks-badge--left, .uniblocks-badge--center, .uniblocks-badge--right) .uniblocks-badge__body:hover,\n.uniblocks-badge:is(.uniblocks-badge--left, .uniblocks-badge--center, .uniblocks-badge--right) .uniblocks-badge__body:focus {\n\tbox-shadow: none;\n\ttext-decoration: none;\n}") && false !== strpos($files('style.css'), ".uniblocks-badge:is(.uniblocks-badge--left, .uniblocks-badge--center, .uniblocks-badge--right) .uniblocks-badge__body:focus-visible {\n\toutline: 2px solid var(--uniblocks-accent, currentColor);\n"));

// Nothing to show.
check('badge: an empty or blank label renders nothing', '' === $render(array('label' => '')) && '' === $render(array('label' => "  \n ")));
check('badge: an icon, a link, the selects and the colours alone render nothing', '' === $render(array('label' => '', 'icon' => 'star', 'link' => $to, 'variant' => 'info', 'shape' => 'square', 'size' => 'large', 'alignment' => 'center', 'backgroundColor' => '#000', 'textColor' => '#fff')));

// Everything at once.
check('badge: label, icon, link in a new tab, variant, shape, size, alignment and both colours', $linked(Icons::svg('heart', 'uniblocks-badge__icon') . $label('Loved'), 'href="https://example.com/a" target="_blank" rel="noopener"', 'class="uniblocks-badge uniblocks-badge--success uniblocks-badge--rounded uniblocks-badge--small uniblocks-badge--right" style="--uniblocks-badge-bg:#16a34a;--uniblocks-badge-color:#fff"') === $render(array('label' => 'Loved', 'icon' => 'heart', 'link' => array('url' => 'https://example.com/a', 'newTab' => true), 'variant' => 'success', 'shape' => 'rounded', 'size' => 'small', 'alignment' => 'right', 'backgroundColor' => '#16a34a', 'textColor' => '#fff')));

// Hostile input.
$html = $render(array('label' => '<script>alert(1)</script><b>Bold</b> & "quoted"', 'icon' => '"><script>alert(2)</script>', 'link' => 'javascript:alert(3)', 'variant' => '"><script>', 'shape' => '"><script>', 'size' => '"><script>', 'alignment' => '"><script>', 'backgroundColor' => 'red;background:url(x)', 'textColor' => '#fff" onmouseover="x'));
check('badge hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onmouseover') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('badge hostile: markup in the label is dropped, the rest is escaped and the selects, the icon and the link fall back', $badge($label('Bold &amp; &quot;quoted&quot;')) === $html);
check('badge hostile: a label cannot add an element or an attribute', $badge($label('&quot;&gt;')) === $render(array('label' => '"><img src=x onerror=alert(1)>')) && $badge($label('&quot; onclick=&quot;alert(1)')) === $render(array('label' => '" onclick="alert(1)')));
check('badge hostile: a label that is only markup renders nothing', '' === $render(array('label' => '<script>alert(1)</script>')) && '' === $render(array('label' => '<b></b>')));
check('badge hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<div ' . $root . '>\n\t<a class="uniblocks-badge__body" href="[^" <>]+"><span class="uniblocks-badge__label">New</span></a>\n</div>\n$@', $render(array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@^<div ' . $root . '>\n\t<a class="uniblocks-badge__body" href="[^" <>]+"><span class="uniblocks-badge__label">New</span></a>\n</div>\n$@', $render(array('link' => $to . '" onclick="alert(1)'))));
check('badge hostile: wrong types everywhere render the defaults', $render() === $render(array('label' => array('x'), 'icon' => new stdClass(), 'link' => true, 'variant' => array('info'), 'shape' => array('square'), 'size' => array('large'), 'alignment' => array('right'), 'backgroundColor' => array('#000'), 'textColor' => new stdClass())));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('badge: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-badge'))) === $GLOBALS['uniblocks_calls']);
