<?php
/**
 * Price list component tests: the definition, the rendered HTML for the
 * defaults, the section title and its tag, the items with their name, price,
 * description and optional thumbnail, the style properties, nothing to show
 * and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root   = 'class="uniblocks-price-list"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('price-list', $raw, $attrs);
$span   = static fn(string $part, string $text) => '' === $text ? '' : '<span class="uniblocks-price-list__' . $part . '">' . $text . '</span>';
$item   = static fn(string $name, string $price = '', string $summary = '', string $image = '') => '<li class="uniblocks-price-list__item">' . $image . '<div class="uniblocks-price-list__body">' . ('' === $name . $price ? '' : '<div class="uniblocks-price-list__head">' . $span('name', $name) . $span('price', $price) . '</div>') . ('' === $summary ? '' : '<div class="uniblocks-price-list__summary">' . $summary . '</div>') . '</div></li>';
$list   = static fn(array $items, string $title = 'Menu', string $tag = 'h3', string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n" . ('' === $title ? '' : "\t<$tag class=\"uniblocks-price-list__title\">$title</$tag>\n") . "\t<ul class=\"uniblocks-price-list__items\" role=\"list\">\n\t\t" . implode("\n\t\t", $items) . "\n\t</ul>\n</div>\n";
$three  = array($item('Espresso', '$3', 'A double shot of our house blend.'), $item('Cappuccino', '$4', 'Espresso with steamed milk and foam.'), $item('Croissant', '$3.50', 'Baked fresh every morning.'));
$thumb  = static fn(string $url) => '<img src="' . $url . '" alt="" class="uniblocks-price-list__thumb" loading="lazy">';
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/price-list/' . $file);

// Definition.
$def = Registry::get('price-list');
check('price list: the definition loads with its properties in order, items of a name, a price, a description and an image', is_array($def) && array('title', 'titleTag', 'items', 'priceColor', 'thumbSize', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('title' => 'text', 'price' => 'text', 'summary' => 'text', 'image' => 'image') === array_map(static fn($field) => $field['type'], $def['properties']['items']['fields']) && 'title' === $def['properties']['items']['titleField']);
check('price list: no default row has an image and the price is a text, so any currency fits', array() === array_filter($def['properties']['items']['default'], static fn($row) => isset($row['image'])) && 3 === count($def['properties']['items']['default']));
check('price list: the style properties feed their variables', array('priceColor' => '--uniblocks-price-list-price-color', 'thumbSize' => '--uniblocks-price-list-thumb-size', 'gap' => '--uniblocks-price-list-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('price list: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Defaults.
$html = $render();
check('price list defaults: the title in an h3 and three items with a name, a price and a description', $list($three) === $html);
check('price list defaults: no image, no link and no style attribute, and the list names its role', false === strpos($html, '<img') && false === strpos($html, 'href') && false === strpos($html, 'style=') && 1 === substr_count($html, '<ul class="uniblocks-price-list__items" role="list">'));
check('price list: the same input renders the same HTML', $html === $render());

// Title.
check('price list: the title takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $list($three, 'Menu', $tag) !== $render(array('titleTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('titleTag' => $tag))));
check('price list: the title is printed as text and is optional', $list($three, 'Food &amp; drinks') === $render(array('title' => 'Food & drinks')) && $list($three, '') === $render(array('title' => '')));

// Items.
$rows = array(array('title' => 'A & B', 'price' => 'Rp 45.000', 'summary' => 'C > D'), array('title' => 'Only a name'), array('title' => '', 'price' => '€7'), array('title' => '', 'summary' => 'Only a description'), array('title' => '', 'price' => '', 'summary' => ' '), array('title' => '0', 'price' => '0'));
check('price list: an item is its name and its price as text over its description, each part on its own; an item without any is left out', $list(array($item('A &amp; B', 'Rp 45.000', 'C &gt; D'), $item('Only a name'), $item('', '€7'), $item('', '', 'Only a description'), $item('0', '0'))) === $render(array('items' => $rows)));
check('price list: an added item takes the default name', $list(array($item('Item', '$1'))) === $render(array('items' => array(array('price' => '$1')))));

// Thumbnail.
$url = 'https://example.test/a.jpg';
check('price list: a thumbnail by URL comes before the text of its item, with an empty alt text', $list(array($item('Tea', '$2', '', $thumb($url)), $item('Milk'))) === $render(array('items' => array(array('title' => 'Tea', 'price' => '$2', 'image' => array('url' => $url, 'alt' => 'Ignored')), array('title' => 'Milk')))) && $list(array($item('Tea', '', '', $thumb($url)))) === $render(array('items' => array(array('title' => 'Tea', 'image' => $url)))));
check('price list: an empty or broken image prints nothing', array() === array_filter(array(null, '', array(), array('id' => 0, 'url' => ''), 'javascript:alert(1)', array('url' => array('x')), 5, new stdClass()), static fn($image) => $list(array($item('Tea'))) !== $render(array('items' => array(array('title' => 'Tea', 'image' => $image))))));
$GLOBALS['uniblocks_calls']            = array();
$GLOBALS['uniblocks_attachment_image'] = '<img src="lib.jpg" alt="From the library" class="uniblocks-price-list__thumb">';
$html = $render(array('items' => array(array('title' => 'Tea', 'image' => array('id' => 7, 'url' => $url)), array('title' => '', 'image' => array('id' => 8)))));
$GLOBALS['uniblocks_attachment_image'] = '';
check('price list: a media library thumbnail is the thumbnail of the library, and the image of an item that is left out is not asked for', $list(array($item('Tea', '', '', '<img src="lib.jpg" alt="From the library" class="uniblocks-price-list__thumb">'))) === $html && array(array(7, 'thumbnail', false, array('class' => 'uniblocks-price-list__thumb'))) === $GLOBALS['uniblocks_calls']['wp_get_attachment_image']);

// Nothing to show.
check('price list: without items nothing is rendered, whatever the title', '' === $render(array('items' => array())) && '' === $render(array('items' => array(array('title' => '', 'image' => $url)))) && '' === $render(array('title' => 'Menu', 'items' => array(array('title' => ' ')), 'priceColor' => '#f00')));

// Style properties.
check('price list: the colour and the sizes become their variables on the root, in definition order', $list($three, 'Menu', 'h3', $root . ' style="--uniblocks-price-list-price-color:#f00;--uniblocks-price-list-thumb-size:64px;--uniblocks-price-list-gap:8px"') === $render(array('gap' => 8, 'thumbSize' => 64, 'priceColor' => '#f00')));
check('price list: an invalid style value adds no style attribute, and a size outside its range is clamped', array() === array_filter(array(array('priceColor' => 'red'), array('priceColor' => '#fff;color:red'), array('thumbSize' => 'big'), array('gap' => array(4))), static fn($raw) => $render() !== $render($raw)) && false !== strpos($render(array('thumbSize' => 9999, 'gap' => -5)), 'style="--uniblocks-price-list-thumb-size:200px;--uniblocks-price-list-gap:0px"'));
check('price list: with native style the variables are left to the builder', $render() === Renderer::render('price-list', array('priceColor' => '#f00', 'gap' => 8), '', true));
check('price list: the style joins the root attributes already there', $list($three, 'Menu', 'h3', 'class="uniblocks-price-list wp-block-test" style="color:red;--uniblocks-price-list-gap:8px" id="x"') === $render(array('gap' => 8), 'class="uniblocks-price-list wp-block-test" style="color:red;" id="x"'));
check('price list: the template prints no variable itself and the stylesheet reads its own three, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('price-list-price-color', 'price-list-thumb-size', 'price-list-gap'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part, ")) && false === strpos($files('style.css'), '!important'));
check('price list: the list and its items lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', false !== strpos($files('style.css'), "\n.uniblocks-price-list .uniblocks-price-list__items {\n\tdisplay: grid;\n\tgap: var(--uniblocks-price-list-gap, 1.25rem);\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n") && false !== strpos($files('style.css'), "\n.uniblocks-price-list .uniblocks-price-list__item::before {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-price-list(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('title' => '<script>alert(1)</script><b>Menu</b> & "more"', 'titleTag' => 'script', 'items' => array('x', array('title' => '<script>alert(2)</script>One', 'price' => '"><img src=x onerror=alert(3)>', 'summary' => '" onmouseover="alert(4)', 'image' => array('id' => '"><script>', 'url' => 'javascript:alert(5)', 'alt' => '"><script>alert(6)</script>')), array('title' => array('y'), 'price' => new stdClass(), 'summary' => 5, 'image' => 'https://example.test/a.jpg" onerror="alert(7)')), 'priceColor' => 'red;background:url(x)', 'thumbSize' => '64px;color:red', 'gap' => '<i>'));
check('price list hostile: no script tag, element or style attribute reaches the output, and a quote cannot open an attribute', false === stripos($html, '<script') && false === strpos($html, '<b>') && false === strpos($html, '" onerror') && false === strpos($html, '<img src=x') && false === stripos($html, 'javascript:') && false === strpos($html, 'style=') && false !== strpos($html, '<div class="uniblocks-price-list__summary">&quot; onmouseover=&quot;alert(4)</div>'));
check('price list hostile: markup in the texts is dropped, the rest is escaped, and the other values fall back', $list(array($item('One', '&quot;&gt;', '&quot; onmouseover=&quot;alert(4)'), $item('Item', '', '5', $thumb('https://example.test/a.jpgonerror=alert(7)'))), 'Menu &amp; &quot;more&quot;') === $html);
check('price list hostile: wrong types everywhere render the defaults', $render() === $render(array('title' => array('x'), 'titleTag' => array('h2'), 'items' => 'x', 'priceColor' => array('#000'), 'thumbSize' => new stdClass(), 'gap' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('price list: rendering enqueues its style and no script', array('wp_enqueue_style' => array(array('uniblocks-price-list'))) === $GLOBALS['uniblocks_calls']);
