<?php
/**
 * Share buttons component tests: the definition, the rendered HTML for the
 * defaults, the shared address and title, the networks, the names, the shape,
 * the alignment, the style properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$GLOBALS['uniblocks_permalink'] = 'https://example.test/hello-world/';
$GLOBALS['uniblocks_title']     = 'Hello world';

$page   = 'https%3A%2F%2Fexample.test%2Fhello-world%2F';
$root   = 'class="uniblocks-share-buttons uniblocks-share-buttons--rounded uniblocks-share-buttons--left"';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('share-buttons', $raw, $attrs);
$item   = static fn(string $slug, string $icon, string $label, string $href, string $name = '') => '<li class="uniblocks-share-buttons__item uniblocks-share-buttons__item--' . $slug . '"><a class="uniblocks-share-buttons__link" href="' . $href . '" target="_blank" rel="noopener noreferrer" aria-label="' . $label . '">' . Icons::svg($icon, 'uniblocks-share-buttons__icon') . ('' === $name ? '' : '<span class="uniblocks-share-buttons__label">' . $name . '</span>') . '</a></li>';
$list   = static fn(array $items, string $attrs = '') => '<ul ' . ($attrs ?: $root) . " role=\"list\">\n\t" . implode("\n\t", $items) . "\n</ul>\n";
$all    = static fn(string $url = '', string $title = 'Hello%20world', bool $names = false) => array(
	'showFacebook' => $item('facebook', 'brand-facebook', 'Share on Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . ($url ?: $page), $names ? 'Facebook' : ''),
	'showX'        => $item('x', 'brand-x', 'Share on X', 'https://x.com/intent/post?url=' . ($url ?: $page) . '&#038;text=' . $title, $names ? 'X' : ''),
	'showWhatsapp' => $item('whatsapp', 'brand-whatsapp', 'Share on WhatsApp', 'https://wa.me/?text=' . ('' === $title ? '' : $title . '%20') . ($url ?: $page), $names ? 'WhatsApp' : ''),
	'showEmail'    => $item('email', 'mail', 'Share by email', 'mailto:?subject=' . $title . '&#038;body=' . ($url ?: $page), $names ? 'Email' : ''),
);
$only   = static fn(string $key) => array('showFacebook' => false, 'showX' => false, 'showWhatsapp' => false, 'showEmail' => false, $key => true);
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/share-buttons/' . $file);

// Definition.
$def = Registry::get('share-buttons');
check('share buttons: the definition loads with its properties in order', is_array($def) && array('showFacebook', 'showX', 'showWhatsapp', 'showEmail', 'showLabels', 'shape', 'alignment', 'iconColor', 'backgroundColor', 'size', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('share buttons: the style properties feed their variables', array('iconColor' => '--uniblocks-share-buttons-color', 'backgroundColor' => '--uniblocks-share-buttons-bg', 'size' => '--uniblocks-share-buttons-size', 'gap' => '--uniblocks-share-buttons-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['size']['default'], $def['properties']['gap']['default']));
check('share buttons: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);

// Defaults.
$html = $render();
check('share buttons defaults: Facebook, X, WhatsApp and email links to the current page, in a left-aligned list', $list($all()) === $html);
check('share buttons defaults: every icon exists, and the root names its list role after its classes', array() === array_filter(array('brand-facebook', 'brand-x', 'brand-whatsapp', 'mail'), static fn($name) => !Icons::has($name)) && 0 === strpos($html, '<ul ' . $root . ' role="list">' . "\n") && 4 === substr_count($html, '<svg '));
check('share buttons defaults: every link opens in a new tab without opener and referrer and has a name; no visible name and no style attribute', 4 === substr_count($html, ' target="_blank" rel="noopener noreferrer" aria-label="Share ') && false === strpos($html, '__label') && false === strpos($html, 'style='));
check('share buttons: the same input renders the same HTML', $html === $render());
check('share buttons: a button is a plain link, the component has no script and calls no outside address itself', !is_file(UNIBLOCKS_PATH . 'components/share-buttons/script.js') && false === stripos($files('render.php'), '<script') && false === strpos($files('render.php'), 'wp_remote') && false === strpos($files('style.css'), 'url('));

// Shared address and title.
$GLOBALS['uniblocks_permalink'] = 'https://example.test/?p=5&preview=true';
$GLOBALS['uniblocks_title']     = 'Tom &#8217;n&#8217; <em>Jerry</em> &amp; friends: 100%';
check('share buttons: the address and the title are encoded for a query, the title as plain text', $list($all('https%3A%2F%2Fexample.test%2F%3Fp%3D5%26preview%3Dtrue', 'Tom%20%E2%80%99n%E2%80%99%20Jerry%20%26%20friends%3A%20100%25')) === $render());
$GLOBALS['uniblocks_title'] = '';
check('share buttons: without a title only the address is shared', $list($all('https%3A%2F%2Fexample.test%2F%3Fp%3D5%26preview%3Dtrue', '')) === $render() && false !== strpos($render(), 'href="https://wa.me/?text=https%3A'));
$GLOBALS['uniblocks_permalink'] = false;
$GLOBALS['uniblocks_title']     = 'Hello world';
$server = $_SERVER;
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/blog/?s=news';
check('share buttons: without a permalink the address of the request is shared', $list($all('http%3A%2F%2Fexample.test%2Fblog%2F%3Fs%3Dnews')) === $render());
$_SERVER['HTTP_HOST']   = 'example.test"><script>alert(1)</script>';
$_SERVER['REQUEST_URI'] = '/?s="><script>alert(2)</script>&x=\' onclick=alert(3)';
$html = $render();
check('share buttons hostile: a request address cannot add an element or an attribute', false === stripos($html, '<script') && 4 === substr_count($html, '<a ') && 1 === preg_match('@^<ul ' . $root . ' role="list">\n(\t<li class="[a-z_ -]+"><a class="uniblocks-share-buttons__link" href="[^" <>\']+" target="_blank" rel="noopener noreferrer" aria-label="[A-Za-z ]+"><svg [^\n]+</svg></a></li>\n){4}</ul>\n$@', $html));
unset($_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI']);
check('share buttons: a request without a host or a path raises no error', 4 === substr_count($render(), '<a '));
$_SERVER = $server;
$GLOBALS['uniblocks_permalink'] = 'https://example.test/hello-world/';
$GLOBALS['uniblocks_title']     = '"><script>alert(1)</script><img src=x onerror=alert(2)> \' onclick=alert(3)';
$html = $render();
check('share buttons hostile: a title cannot add an element or an attribute', false === stripos($html, '<script') && false === strpos($html, '<img') && 1 === preg_match('@^<ul ' . $root . ' role="list">\n(\t<li class="[a-z_ -]+"><a class="uniblocks-share-buttons__link" href="[^" <>\']+" target="_blank" rel="noopener noreferrer" aria-label="[A-Za-z ]+"><svg [^\n]+</svg></a></li>\n){4}</ul>\n$@', $html));
$GLOBALS['uniblocks_title'] = 'Hello world';

// Networks and names.
check('share buttons: each network can be shown on its own', array() === array_filter(array_keys($all()), static fn($key) => $list(array($all()[$key])) !== $render($only($key))));
check('share buttons: a network that is switched off is left out, the others keep their order', $list(array_values(array_diff_key($all(), array('showX' => 1)))) === $render(array('showX' => false)) && $list(array($all()['showFacebook'], $all()['showEmail'])) === $render(array('showX' => '', 'showWhatsapp' => 0)));
check('share buttons: without a network nothing is rendered', '' === $render(array('showFacebook' => false, 'showX' => false, 'showWhatsapp' => false, 'showEmail' => false)) && '' === $render(array('showFacebook' => false, 'showX' => false, 'showWhatsapp' => false, 'showEmail' => false, 'showLabels' => true, 'backgroundColor' => '#000')));
check('share buttons: the names follow the icons when they are shown', $list($all('', 'Hello%20world', true)) === $render(array('showLabels' => true)));
$GLOBALS['uniblocks_mark_i18n'] = true;
$html = $render(array('showLabels' => true));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('share buttons: the accessible names and the email name are translatable, the network names are not translated', false !== strpos($html, 'aria-label="[uniblocks]Share on Facebook"') && false !== strpos($html, 'aria-label="[uniblocks]Share by email"') && false !== strpos($html, '<span class="uniblocks-share-buttons__label">[uniblocks]Email</span>') && false !== strpos($html, '<span class="uniblocks-share-buttons__label">WhatsApp</span>'));

// Shape and alignment.
check('share buttons: every shape has its class modifier', array() === array_filter(array('none', 'circle', 'rounded', 'square'), static fn($shape) => $list($all(), 'class="uniblocks-share-buttons uniblocks-share-buttons--' . $shape . ' uniblocks-share-buttons--left"') !== $render(array('shape' => $shape))));
check('share buttons: an unlisted shape falls back to rounded', array() === array_filter(array('pill', 'CIRCLE', 'circle" onclick="x', array('circle')), static fn($shape) => $list($all()) !== $render(array('shape' => $shape))));
check('share buttons: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $list($all(), 'class="uniblocks-share-buttons uniblocks-share-buttons--rounded uniblocks-share-buttons--' . $side . '"') !== $render(array('alignment' => $side))));
check('share buttons: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $list($all()) !== $render(array('alignment' => $side))));

// Style properties.
check('share buttons: the colours and sizes become their variables on the root, in definition order, before the role', $list($all(), $root . ' style="--uniblocks-share-buttons-color:#fff;--uniblocks-share-buttons-bg:#000;--uniblocks-share-buttons-size:24px;--uniblocks-share-buttons-gap:8px"') === $render(array('gap' => 8, 'size' => 24, 'backgroundColor' => '#000', 'iconColor' => '#fff')));
check('share buttons: an invalid colour or size adds no style attribute', array() === array_filter(array(array('iconColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('size' => 'big'), array('gap' => array(4))), static fn($raw) => $list($all()) !== $render($raw)));
check('share buttons: with native style the variables are left to the builder', $list($all()) === Renderer::render('share-buttons', array('backgroundColor' => '#000', 'size' => 24), '', true));
check('share buttons: the classes, the style and the role join the root attributes already there', $list($all(), 'class="uniblocks-share-buttons wp-block-test uniblocks-share-buttons--rounded uniblocks-share-buttons--left" style="color:red;--uniblocks-share-buttons-bg:#000" id="x"') === $render(array('backgroundColor' => '#000'), 'class="uniblocks-share-buttons wp-block-test" style="color:red;" id="x"'));
check('share buttons: the template prints no variable itself and the stylesheet reads all four, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('color', 'bg', 'size', 'gap'), static fn($name) => false === strpos($files('style.css'), "var(--uniblocks-share-buttons-$name, ")) && false === strpos($files('style.css'), '!important'));
check('share buttons: the list markers of a theme are removed with two classes, pseudo-elements included, and every selector of the stylesheet starts with the root class', false !== strpos($files('style.css'), ".uniblocks-share-buttons .uniblocks-share-buttons__item::before {\n\tcontent: none;\n}") && 1 === preg_match('/\n\.uniblocks-share-buttons \.uniblocks-share-buttons__item \{\n[^}]*\tlist-style: none;\n\}/', $files('style.css')) && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-share-buttons(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
check('share buttons hostile: hostile selects, colours and sizes fall back to the defaults', $list($all()) === $render(array('shape' => '"><script>', 'alignment' => '"><script>', 'iconColor' => 'red;background:url(x)', 'backgroundColor' => '#fff" onmouseover="x', 'size' => '1;color:red', 'gap' => '<i>')));
check('share buttons hostile: wrong types everywhere render the defaults', $list($all()) === $render(array('showFacebook' => 'yes', 'showX' => 1, 'showWhatsapp' => 'true', 'showEmail' => 'on', 'showLabels' => array(), 'shape' => array('circle'), 'alignment' => array('right'), 'iconColor' => array('#000'), 'backgroundColor' => new stdClass(), 'size' => array(1), 'gap' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('share buttons: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-share-buttons'))) === $GLOBALS['uniblocks_calls']);

$GLOBALS['uniblocks_permalink'] = false;
$GLOBALS['uniblocks_title']     = '';
