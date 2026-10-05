<?php
/**
 * Logo grid component tests: the definition, the rendered HTML for the
 * defaults, the logos with their image, alt text and link, the name that
 * stands in for a missing image, the grayscale option, the columns and the
 * other style properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$bare   = 'class="uniblocks-logo-grid"';
$root   = $bare . ' style="--uniblocks-logo-grid-columns:4"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('logo-grid', $raw, $attrs);
$grid   = static fn(array $logos, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n\t<ul class=\"uniblocks-logo-grid__list\" role=\"list\">\n" . implode('', array_map(static fn($logo) => "\t\t<li class=\"uniblocks-logo-grid__item\">$logo</li>\n", $logos)) . "\t</ul>\n</div>\n";
$name   = static fn(string $text) => '<span class="uniblocks-logo-grid__name">' . $text . '</span>';
$img    = static fn(string $url, string $alt = '') => '<img src="' . $url . '" alt="' . $alt . '" class="uniblocks-logo-grid__image" loading="lazy">';
$four   = array_map($name, array('Client one', 'Client two', 'Client three', 'Client four'));
$url    = 'https://example.test/logo.svg';
$one    = static fn(array $logo) => array('logos' => array($logo));
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/logo-grid/' . $file);

// Definition.
$def = Registry::get('logo-grid');
check('logo grid: the definition loads with its properties in order, logos of an image, a name and a link', is_array($def) && array('logos', 'grayscale', 'columns', 'gap', 'logoHeight', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('image' => 'image', 'title' => 'text', 'link' => 'link') === array_map(static fn($field) => $field['type'], $def['properties']['logos']['fields']));
check('logo grid: the grayscale option is off by default and the columns are a style number from 1 to 6', false === $def['properties']['grayscale']['default'] && array('type' => 'number', 'min' => 1, 'max' => 6, 'step' => 1, 'default' => 4, 'cssVar' => '--uniblocks-logo-grid-columns') === array_diff_key($def['properties']['columns'], array('label' => 1)));
check('logo grid: the style properties feed their variables', array('columns' => '--uniblocks-logo-grid-columns', 'gap' => '--uniblocks-logo-grid-gap', 'logoHeight' => '--uniblocks-logo-grid-height') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('logo grid: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Defaults.
$html = $render();
check('logo grid defaults: four names in a list that names its role, on four columns', $grid($four) === $html && 1 === substr_count($html, 'role="list"'));
check('logo grid defaults: no image, no link and no grayscale', false === strpos($html, '<img') && false === strpos($html, 'href') && false === strpos($html, 'grayscale'));
check('logo grid: the same input renders the same HTML', $html === $render());

// Logos.
check('logo grid: a logo by URL is its image, and its name is the alt text', $grid(array($img($url, 'Acme &amp; Co.'))) === $render($one(array('image' => $url, 'title' => 'Acme & Co.'))) && $grid(array($img($url, 'Acme'))) === $render($one(array('image' => array('url' => $url, 'alt' => 'Ignored'), 'title' => 'Acme'))));
check('logo grid: without a name the image keeps its own alt text', $grid(array($img($url, 'Its own'))) === $render($one(array('image' => array('url' => $url, 'alt' => 'Its own'), 'title' => ''))) && $grid(array($img($url))) === $render($one(array('image' => $url, 'title' => ''))));
$GLOBALS['uniblocks_calls']            = array();
$GLOBALS['uniblocks_attachment_image'] = '<img src="lib.png" alt="From the library" class="uniblocks-logo-grid__image">';
$html = $render(array('logos' => array(array('image' => array('id' => 7, 'url' => $url), 'title' => 'Acme'), array('image' => array('id' => 8)))));
$GLOBALS['uniblocks_attachment_image'] = '';
check('logo grid: a media library logo is the medium image of the library, with the name as its alt text or else the alt text of the library', $grid(array_fill(0, 2, '<img src="lib.png" alt="From the library" class="uniblocks-logo-grid__image">')) === $html && array(array(7, 'medium', false, array('class' => 'uniblocks-logo-grid__image', 'alt' => 'Acme')), array(8, 'medium', false, array('class' => 'uniblocks-logo-grid__image'))) === $GLOBALS['uniblocks_calls']['wp_get_attachment_image']);
check('logo grid: while a logo has no image its name stands in as text; one without an image and a name is left out', $grid(array($name('A &amp; B'), $name('0'))) === $render(array('logos' => array(array('title' => 'A & B'), array('title' => ''), array('title' => ' ', 'link' => 'https://example.test/'), array('title' => '0'), array('image' => 'javascript:alert(1)')))));

// Link.
$to = array('url' => 'https://example.test/', 'newTab' => true, 'nofollow' => true);
check('logo grid: a link wraps the logo, with its target and rel', $grid(array('<a class="uniblocks-logo-grid__link" href="https://example.test/" target="_blank" rel="noopener nofollow">' . $img($url, 'Acme') . '</a>', '<a class="uniblocks-logo-grid__link" href="https://example.test/">' . $name('Text') . '</a>')) === $render(array('logos' => array(array('image' => $url, 'title' => 'Acme', 'link' => $to), array('title' => 'Text', 'link' => 'https://example.test/')))));
check('logo grid: a link without an allowed address is no link', array() === array_filter(array(null, '', 'javascript:alert(1)', array('url' => ''), array('newTab' => true), 5), static fn($link) => $grid(array($name('Acme'))) !== $render($one(array('title' => 'Acme', 'link' => $link)))));

// Grayscale.
check('logo grid: the grayscale option adds its class modifier and reads what each builder stores', array() === array_filter(array(true, 1, '1', 'yes', 'on', 'true'), static fn($on) => $grid($four, 'class="uniblocks-logo-grid uniblocks-logo-grid--grayscale" style="--uniblocks-logo-grid-columns:4"') !== $render(array('grayscale' => $on))) && array() === array_filter(array(false, 0, '', 'no', 'off', null, array('yes')), static fn($off) => $render() !== $render(array('grayscale' => $off))));
check('logo grid: grey logos get their colour back on hover and on keyboard focus, and the change is not animated for reduced motion', false !== strpos($files('style.css'), "\n.uniblocks-logo-grid--grayscale .uniblocks-logo-grid__image {\n\tfilter: grayscale(1);\n") && false !== strpos($files('style.css'), ".uniblocks-logo-grid--grayscale .uniblocks-logo-grid__item:hover .uniblocks-logo-grid__image,\n.uniblocks-logo-grid--grayscale .uniblocks-logo-grid__link:focus-visible .uniblocks-logo-grid__image {\n\tfilter: none;\n") && false !== strpos($files('style.css'), '@media (prefers-reduced-motion: reduce)'));

// Columns and the other style properties.
check('logo grid: every number of columns from 1 to 6 becomes the variable of the root', array() === array_filter(range(1, 6), static fn($count) => $grid($four, $bare . ' style="--uniblocks-logo-grid-columns:' . $count . '"') !== $render(array('columns' => $count))));
check('logo grid: a number of columns outside the range is clamped and one that is no number is four', $render(array('columns' => 1)) === $render(array('columns' => 0)) && $render(array('columns' => 6)) === $render(array('columns' => 99)) && array() === array_filter(array('many', array(3), null, '3;color:red'), static fn($count) => $render() !== $render(array('columns' => $count))));
check('logo grid: the gap and the logo height become their variables after the columns, in definition order', $grid($four, $bare . ' style="--uniblocks-logo-grid-columns:3;--uniblocks-logo-grid-gap:10px;--uniblocks-logo-grid-height:40px"') === $render(array('logoHeight' => 40, 'gap' => 10, 'columns' => '3')));
check('logo grid: with native style the variables are left to the builder', $grid($four, $bare) === Renderer::render('logo-grid', array('columns' => 3, 'gap' => 10), '', true));
check('logo grid: the style joins the root attributes already there', $grid($four, 'class="uniblocks-logo-grid wp-block-test" style="color:red;--uniblocks-logo-grid-columns:2" id="x"') === $render(array('columns' => 2), 'class="uniblocks-logo-grid wp-block-test" style="color:red;" id="x"'));
check('logo grid: the template prints no variable itself and the stylesheet reads its own three, the columns falling back to four, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('logo-grid-columns, 4', 'logo-grid-gap, 1.5rem', 'logo-grid-height, 4rem'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part)")) && false === strpos($files('style.css'), '!important'));
check('logo grid: the list and its items lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', 1 === preg_match('/\n\.uniblocks-logo-grid \.uniblocks-logo-grid__list \{\n\tdisplay: grid;\n[^}]*\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n\}/', $files('style.css')) && false !== strpos($files('style.css'), "\n.uniblocks-logo-grid .uniblocks-logo-grid__item::before {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-logo-grid(?![a-z0-9]))\S/m', $files('style.css')));

// Nothing to show.
check('logo grid: without logos nothing is rendered', '' === $render(array('logos' => array())) && '' === $render(array('logos' => array(array('title' => ''), array('link' => $to)), 'grayscale' => true, 'columns' => 3)));

// Hostile input.
$html = $render(array('logos' => array('x', array('image' => array('id' => '"><script>', 'url' => 'https://example.test/a.png" onerror="alert(1)', 'alt' => '"><script>alert(2)</script>'), 'title' => '<script>alert(3)</script>Acme" onload="alert(4)', 'link' => 'javascript:alert(5)'), array('image' => new stdClass(), 'title' => array('y'), 'link' => array('url' => 'https://example.test/?a=1&b="><script>alert(6)</script>', 'newTab' => '"><script>'))), 'grayscale' => '"><script>', 'columns' => '4;color:red', 'gap' => '<i>', 'logoHeight' => array(40)));
check('logo grid hostile: no script tag, script address or extra attribute reaches the output, and a quote cannot open an attribute', false === stripos($html, '<script') && false === stripos($html, 'javascript:') && false === strpos($html, '" onerror') && false === strpos($html, '" onload') && false === strpos($html, 'grayscale') && false === strpos($html, 'color:red'));
check('logo grid hostile: markup in the name is dropped, the rest is escaped, and the other values fall back', $grid(array($img('https://example.test/a.pngonerror=alert(1)', 'Acme&quot; onload=&quot;alert(4)'))) === $html);
check('logo grid hostile: wrong types everywhere render the defaults', $render() === $render(array('logos' => 'x', 'grayscale' => array('yes'), 'columns' => new stdClass(), 'gap' => 'wide', 'logoHeight' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('logo grid: rendering enqueues its style and no script', array('wp_enqueue_style' => array(array('uniblocks-logo-grid'))) === $GLOBALS['uniblocks_calls']);
