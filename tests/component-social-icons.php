<?php
/**
 * Social icons component tests: the definition, the rendered HTML for the
 * defaults, the rows (icon, accessible name, link), the shape, the alignment,
 * the style properties (icon colour, background colour, size, gap), nothing
 * to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/me';
$root   = 'class="uniblocks-social-icons uniblocks-social-icons--circle uniblocks-social-icons--left"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('social-icons', $raw, $attrs);
$item   = static fn(string $icon, string $label, string $link = '') => "\t<li class=\"uniblocks-social-icons__item\"><a class=\"uniblocks-social-icons__link\"" . ' ' . ($link ?: 'role="img"') . ' aria-label="' . $label . '">' . Icons::svg($icon, 'uniblocks-social-icons__icon') . "</a></li>\n";
$list   = static fn(string $inner, string $attrs = '') => '<ul ' . ($attrs ?: $root) . " role=\"list\">\n$inner</ul>\n";
$one    = static fn(array $row = array(), array $raw = array()) => $render(array('items' => array($row + array('icon' => 'brand-github'))) + $raw);
$github = $item('brand-github', 'Github');
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/social-icons/' . $file);

// Definition.
$def = Registry::get('social-icons');
check('social icons: the definition loads with its properties in order, rows titled by their icon', is_array($def) && array('items', 'shape', 'alignment', 'iconColor', 'backgroundColor', 'size', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('icon', 'link', 'label') === array_keys($def['properties']['items']['fields']) && 'icon' === $def['properties']['items']['titleField']);
check('social icons: the style properties feed their variables', array('iconColor' => '--uniblocks-social-icons-color', 'backgroundColor' => '--uniblocks-social-icons-bg', 'size' => '--uniblocks-social-icons-size', 'gap' => '--uniblocks-social-icons-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['size']['default'], $def['properties']['gap']['default']));
check('social icons: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('gutenberg' => 'share', 'elementor' => 'eicon-social-icons') === $def['icon']);

// Defaults.
$html = $render();
check('social icons defaults: four icons in circles, each named after its icon, in a left-aligned list', $list($item('brand-facebook', 'Facebook') . $item('brand-instagram', 'Instagram') . $item('brand-x', 'X') . $item('brand-youtube', 'Youtube')) === $html && '' !== Icons::svg('brand-x'));
check('social icons defaults: the root names its list role, after its classes', 0 === strpos($html, '<ul class="uniblocks-social-icons uniblocks-social-icons--circle uniblocks-social-icons--left" role="list">' . "\n") && 1 === substr_count($html, 'role="list"'));
check('social icons defaults: four inline svgs, each in a link without href that is an image with a name, and no style attribute', 4 === substr_count($html, '<svg class="uniblocks-icon uniblocks-social-icons__icon" ') && 4 === substr_count($html, '<a class="uniblocks-social-icons__link" role="img" aria-label="') && false === strpos($html, 'href') && false === strpos($html, 'style='));
check('social icons: the same input renders the same HTML', $html === $render());

// Rows: icon and accessible name.
check('social icons: a row is a link holding its icon', $list($github) === $one());
check('social icons: an empty label is read from the icon name', $list($item('brand-x', 'X')) === $one(array('icon' => 'brand-x')) && $list($item('heart', 'Heart')) === $one(array('icon' => 'heart')) && $list($item('circle-arrow-up', 'Circle arrow up')) === $one(array('icon' => 'circle-arrow-up', 'label' => "  \n ")));
check('social icons: a label is the accessible name', $list($item('brand-github', 'Our code on GitHub')) === $one(array('label' => 'Our code on GitHub')) && $list($item('brand-github', '0')) === $one(array('label' => '0')));
check('social icons: an unknown icon name falls back to the Facebook icon', array() === array_filter(array('no-such-icon', 'Brand-X', '../icons', '<svg onload=alert(1)>', array('heart'), 5), static fn($icon) => $list($item('brand-facebook', 'Facebook')) !== $one(array('icon' => $icon))));
check('social icons: a row with missing fields takes the field defaults', $list($item('brand-facebook', 'Facebook')) === $render(array('items' => array(array()))));
check('social icons: a row with an emptied icon is left out, the others keep their order', $list($item('brand-x', 'X') . $item('brand-github', 'Github')) === $render(array('items' => array(array('icon' => 'brand-x'), array('icon' => '', 'label' => 'Gone', 'link' => $to), array('icon' => 'brand-github')))));
check('social icons: a row that is not a list of fields is dropped', $list($github) === $render(array('items' => array('x', 5, null, array('icon' => 'brand-github')))));

// Rows: link.
check('social icons: a link adds the href before the accessible name and takes the place of the image role', $list($item('brand-github', 'Github', 'href="' . $to . '"')) === $one(array('link' => array('url' => $to))) && $list($item('brand-github', 'Github', 'href="' . $to . '"')) === $one(array('link' => $to)) && false === strpos($one(array('link' => $to)), 'role="img"') && 1 === substr_count($one(), 'role="img"'));
check('social icons: a link in a new tab gets target and rel', $list($item('brand-github', 'Github', 'href="' . $to . '" target="_blank" rel="noopener nofollow"')) === $one(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'))) && $list($item('brand-github', 'Github', 'href="' . $to . '" rel="nofollow"')) === $one(array('link' => array('url' => $to, 'nofollow' => true))));
check('social icons: a row without a URL stays, as a link without href that has the image role', $list($github) === $one(array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))) && $list($github) === $one(array('link' => '')));
check('social icons: a script link stays, without href', $list($github) === $one(array('link' => 'javascript:alert(1)')) && $list($github) === $one(array('link' => array('url' => 'javascript:alert(1)', 'newTab' => true))));
check('social icons: the link URL is escaped', false !== strpos($one(array('link' => $to . '?a=1&b=2')), '<a class="uniblocks-social-icons__link" href="' . $to . '?a=1&#038;b=2" aria-label="Github">'));
check('social icons: linked and unlinked rows mix', $list($item('brand-x', 'X', 'href="' . $to . '"') . $github) === $render(array('items' => array(array('icon' => 'brand-x', 'link' => $to), array('icon' => 'brand-github')))));

// Shape and alignment.
check('social icons: every shape has its class modifier', array() === array_filter(array('none', 'circle', 'rounded', 'square'), static fn($shape) => $list($github, 'class="uniblocks-social-icons uniblocks-social-icons--' . $shape . ' uniblocks-social-icons--left"') !== $one(array(), array('shape' => $shape))));
check('social icons: an unlisted shape falls back to circle', array() === array_filter(array('star', 'SQUARE', 'square" onclick="x', array('square')), static fn($shape) => $list($github) !== $one(array(), array('shape' => $shape))));
check('social icons: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $list($github, 'class="uniblocks-social-icons uniblocks-social-icons--circle uniblocks-social-icons--' . $side . '"') !== $one(array(), array('alignment' => $side))));
check('social icons: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $list($github) !== $one(array(), array('alignment' => $side))));

// Style properties.
check('social icons: the colours become their variables on the root', $list($github, $root . ' style="--uniblocks-social-icons-color:#16a34a"') === $one(array(), array('iconColor' => '#16a34a')) && $list($github, $root . ' style="--uniblocks-social-icons-bg:#ABC"') === $one(array(), array('backgroundColor' => '#ABC')));
check('social icons: a size and a gap become their variables in pixels', $list($github, $root . ' style="--uniblocks-social-icons-size:32px"') === $one(array(), array('size' => 32)) && $list($github, $root . ' style="--uniblocks-social-icons-gap:12.5px"') === $one(array(), array('gap' => '12.5')));
check('social icons: an out-of-range size and gap are clamped, and a gap of 0 is kept', $list($github, $root . ' style="--uniblocks-social-icons-size:8px;--uniblocks-social-icons-gap:0px"') === $one(array(), array('size' => 0, 'gap' => 0)) && $list($github, $root . ' style="--uniblocks-social-icons-size:200px;--uniblocks-social-icons-gap:100px"') === $one(array(), array('size' => 999, 'gap' => 999)));
check('social icons: no value, an emptied one and an invalid one add no style attribute', array() === array_filter(array(array('iconColor' => ''), array('iconColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('backgroundColor' => array('#fff')), array('size' => null), array('size' => ''), array('size' => 'big'), array('size' => '32px;color:red'), array('gap' => array(4)), array('gap' => 'wide')), static fn($raw) => $list($github) !== $one(array(), $raw)));
check('social icons: the four style properties share one style attribute, in definition order', $list($github, 'class="uniblocks-social-icons uniblocks-social-icons--square uniblocks-social-icons--center" style="--uniblocks-social-icons-color:#fff;--uniblocks-social-icons-bg:#000;--uniblocks-social-icons-size:32px;--uniblocks-social-icons-gap:16px"') === $one(array(), array('gap' => 16, 'size' => 32, 'backgroundColor' => '#000', 'iconColor' => '#fff', 'alignment' => 'center', 'shape' => 'square')));
check('social icons: with native style the colours, the size and the gap are left to the builder', $list($github, 'class="uniblocks-social-icons uniblocks-social-icons--none uniblocks-social-icons--right"') === Renderer::render('social-icons', array('items' => array(array('icon' => 'brand-github')), 'shape' => 'none', 'alignment' => 'right', 'iconColor' => '#fff', 'backgroundColor' => '#000', 'size' => 32, 'gap' => 16), '', true));
check('social icons: the classes and the style join the ones the root attributes already carry', $list($github, 'class="uniblocks-social-icons wp-block-test uniblocks-social-icons--circle uniblocks-social-icons--left" style="color:red;--uniblocks-social-icons-bg:#000" id="x"') === $render(array('items' => array(array('icon' => 'brand-github')), 'backgroundColor' => '#000'), 'class="uniblocks-social-icons wp-block-test" style="color:red;" id="x"'));
check('social icons: the template prints no variable itself and the stylesheet reads the four, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'color: var(--uniblocks-social-icons-color, #fff);') && false !== strpos($files('style.css'), 'background: var(--uniblocks-social-icons-bg, var(--uniblocks-accent, #334155));') && false !== strpos($files('style.css'), 'font-size: var(--uniblocks-social-icons-size, 1.5rem);') && false !== strpos($files('style.css'), 'gap: var(--uniblocks-social-icons-gap, var(--uniblocks-space, 0.5rem));') && false === strpos($files('style.css'), '!important'));
check('social icons: the stylesheet clears the top margin of the list with one class and the others with two', 1 === preg_match('/\n\.uniblocks-social-icons \{\n[^}]*\tmargin-top: 0;\n\}/', $files('style.css')) && false !== strpos($files('style.css'), ".uniblocks-social-icons.uniblocks-social-icons--right {\n\tmargin-right: 0;\n\tmargin-bottom: 0;\n\tmargin-left: 0;\n\tpadding: 0;\n\tlist-style: none;\n}") && 1 === substr_count($files('style.css'), 'margin-bottom'));
check('social icons: the stylesheet caps the item, the link and the icon at the width of the list', 1 === preg_match('/\n\.uniblocks-social-icons \.uniblocks-social-icons__item \{\n\tmax-width: 100%;\n/', $files('style.css')) && 1 === preg_match('/\n\.uniblocks-social-icons \.uniblocks-social-icons__link \{\n[^}]*\tbox-sizing: border-box;\n\tmax-width: 100%;\n/', $files('style.css')) && false !== strpos($files('style.css'), ".uniblocks-social-icons__icon {\n\tmax-width: 100%;\n\theight: auto;\n"));
check('social icons: every selector of the stylesheet starts with the root class', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-social-icons(?![a-z0-9]))\S/m', $files('style.css')));

// Nothing to show.
check('social icons: no rows render nothing', '' === $render(array('items' => array())));
check('social icons: rows without an icon render nothing, whatever else is set', '' === $render(array('items' => array(array('icon' => '', 'label' => 'Facebook', 'link' => $to), array('icon' => '')), 'shape' => 'square', 'alignment' => 'center', 'iconColor' => '#fff', 'backgroundColor' => '#000', 'size' => 32, 'gap' => 16)));
check('social icons: rows that are not lists of fields render nothing', '' === $render(array('items' => array('x', 5, null))));

// Everything at once.
check('social icons: linked and unlinked rows, rounded, centred, with the four style values', $list($item('brand-instagram', 'Photos', 'href="https://example.com/a" target="_blank" rel="noopener"') . $item('brand-x', 'X'), 'class="uniblocks-social-icons uniblocks-social-icons--rounded uniblocks-social-icons--center" style="--uniblocks-social-icons-color:#fff;--uniblocks-social-icons-bg:#16a34a;--uniblocks-social-icons-size:20px;--uniblocks-social-icons-gap:8px"') === $render(array('items' => array(array('icon' => 'brand-instagram', 'label' => 'Photos', 'link' => array('url' => 'https://example.com/a', 'newTab' => true)), array('icon' => 'brand-x')), 'shape' => 'rounded', 'alignment' => 'center', 'iconColor' => '#fff', 'backgroundColor' => '#16a34a', 'size' => 20, 'gap' => 8)));

// Hostile input.
$html = $render(array('items' => array(array('icon' => '"><script>alert(1)</script>', 'label' => '<script>alert(2)</script><b>Bold</b> & "quoted"', 'link' => 'javascript:alert(3)'), array('icon' => 'brand-x', 'label' => '" onclick="alert(4)', 'link' => $to)), 'shape' => '"><script>', 'alignment' => '"><script>', 'iconColor' => 'red;background:url(x)', 'backgroundColor' => '#fff" onmouseover="x', 'size' => '32px" onclick="x', 'gap' => '<script>'));
check('social icons hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick="') && false === strpos($html, 'onmouseover') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('social icons hostile: markup in the label is dropped, the rest is escaped and the icon, the shape and the alignment fall back', $list($item('brand-facebook', 'Bold &amp; &quot;quoted&quot;') . $item('brand-x', '&quot; onclick=&quot;alert(4)', 'href="' . $to . '"')) === $html);
check('social icons hostile: a label cannot break out of its attribute', $list($item('brand-github', '&quot;&gt;')) === $one(array('label' => '"><img src=x onerror=alert(1)>')) && $list($item('brand-github', '&quot; onfocus=&quot;alert(1)&quot; x=&quot;')) === $one(array('label' => '" onfocus="alert(1)" x="')));
check('social icons hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<ul ' . $root . ' role="list">\n\t<li class="uniblocks-social-icons__item"><a class="uniblocks-social-icons__link" href="[^" <>]+" aria-label="Github"><svg [^<>]+>.+</svg></a></li>\n</ul>\n$@', $one(array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@<a class="uniblocks-social-icons__link" href="[^" <>]+" aria-label="Github"><svg @', $one(array('link' => $to . '" onclick="alert(1)'))));
check('social icons hostile: wrong types everywhere render the defaults', $render() === $render(array('items' => 'x', 'shape' => array('square'), 'alignment' => array('right'), 'iconColor' => array('#fff'), 'backgroundColor' => 5, 'size' => array(32), 'gap' => new stdClass())) && $list($item('brand-facebook', 'Facebook')) === $render(array('items' => array(array('icon' => new stdClass(), 'label' => array('x'), 'link' => true)))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('social icons: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-social-icons'))) === $GLOBALS['uniblocks_calls']);
