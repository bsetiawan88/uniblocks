<?php
/**
 * Nav bar component tests: the definition, the default row of links, the brand
 * link, the call to action (shape, size, icon, link), the style properties, the
 * sticky feature, nothing to show, hostile input and the assets.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/security';
$GLOBALS['uniblocks_permalink'] = false;
$def    = Registry::get('nav-bar');
$props  = $def['properties'] ?? array();
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('nav-bar', $raw, $attrs);
$bar    = static fn(array $parts, string $attrs = 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill"') => "<div $attrs>\n" . implode('', array_map(static fn($part) => "\t$part\n", $parts)) . "</div>\n";
$nav    = static fn(string $items) => '<nav class="uniblocks-navbar__nav" aria-label="Primary"><ul class="uniblocks-navbar__list" role="list">' . $items . '</ul></nav>';
$item   = static fn(string $label, string $attrs = '') => '<li><a class="uniblocks-navbar__link"' . $attrs . '>' . $label . '</a></li>';
$label  = static fn(string $text) => '<span class="uniblocks-button__label">' . $text . '</span>';
$cta    = static function (string $inner, string $attrs = '', string $size = 'xlarge', bool $pill = true): string {
	$class = 'uniblocks-navbar__button uniblocks-button__link uniblocks-button__link--filled uniblocks-button__link--' . $size . ($pill ? ' uniblocks-button__link--pill' : '');
	return '<div class="uniblocks-button uniblocks-button--left"><a class="' . $class . '"' . $attrs . '>' . $inner . '</a></div>';
};
$defaults = $item('Home') . $item('Security') . $item('Company') . $item('Resources');

// Definition.
check('nav bar: the definition loads with its properties in order', is_array($def) && array('logo', 'logoWidth', 'links', 'buttonLabel', 'buttonLink', 'buttonIcon', 'buttonSize', 'buttonWeight', 'shape', 'collapse', 'toggleLabel', 'gap', 'linkSize', 'backgroundColor', 'stuckColor', 'textColor', 'buttonColor', 'buttonTextColor', 'linkHoverColor', 'linkActiveColor', 'linkPadding', 'flush', 'buttonFontSize', 'sticky', 'stickyOffset', 'visibility') === array_keys($props));
check('nav bar: flush is a boolean off by default, so a bar without it keeps the released markup', 'boolean' === $props['flush']['type'] && false === $props['flush']['default'] && !isset($props['flush']['cssVar']));
check('nav bar: a flush bar adds its modifier class to the root, after the shape', str_contains($render(array('flush' => true)), 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill uniblocks-navbar--flush"') && !str_contains($render(), 'navbar--flush'));
check('nav bar: the links are a repeater of labelled rows, four by default', 'repeater' === $props['links']['type'] && 'label' === $props['links']['titleField'] && array('label', 'link') === array_keys($props['links']['fields']) && 'Link' === $props['links']['fields']['label']['default'] && array('Home', 'Security', 'Company', 'Resources') === array_column($props['links']['default'], 'label'));
check('nav bar: the button and the shape hold their options and defaults', '' === $props['buttonLabel']['default'] && '' === $props['buttonIcon']['default'] && array('medium' => 'Medium', 'xlarge' => 'Extra large') === $props['buttonSize']['options'] && 'xlarge' === $props['buttonSize']['default'] && array('rounded' => 'Rounded', 'pill' => 'Pill') === $props['shape']['options'] && 'pill' === $props['shape']['default']);
check('nav bar: the button weight is an inherited select without a style variable', 'select' === $props['buttonWeight']['type'] && array('inherit' => 'Inherit', '400' => 'Regular', '500' => 'Medium', '600' => 'Semibold') === $props['buttonWeight']['options'] && 'inherit' === $props['buttonWeight']['default'] && !array_key_exists('cssVar', $props['buttonWeight']));
check('nav bar: the style numbers and colours feed their variables', array('logoWidth' => '--uniblocks-navbar-logo-width', 'gap' => '--uniblocks-navbar-gap', 'linkSize' => '--uniblocks-navbar-link-size', 'backgroundColor' => '--uniblocks-navbar-bg', 'stuckColor' => '--uniblocks-navbar-stuck-bg', 'textColor' => '--uniblocks-navbar-color', 'buttonColor' => '--uniblocks-button-bg', 'buttonTextColor' => '--uniblocks-button-color', 'linkHoverColor' => '--uniblocks-navbar-link-hover', 'linkActiveColor' => '--uniblocks-navbar-link-active', 'linkPadding' => '--uniblocks-navbar-link-padding', 'buttonFontSize' => '--uniblocks-button-font-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $props)) && array('unit' => 'px', 'min' => 0, 'max' => 400, 'step' => 1, 'presets' => array(120, 150, 180)) === array_intersect_key($props['logoWidth'], array('unit' => 1, 'min' => 1, 'max' => 1, 'step' => 1, 'presets' => 1)) && array(0, 16, 20, 24, 32) === $props['gap']['presets'] && array(14, 15, 16, 18) === $props['linkSize']['presets'] && array('unit' => 'px', 'presets' => array(0, 10, 15, 20)) === array_intersect_key($props['linkPadding'], array('unit' => 1, 'presets' => 1)) && !array_key_exists('default', $props['linkPadding']) && '' === $props['linkHoverColor']['default'] && '' === $props['linkActiveColor']['default'] && array(0, 100) === array($props['gap']['min'], $props['gap']['max']) && array(0, 100) === array($props['linkSize']['min'], $props['linkSize']['max']));
check('nav bar: a content component for the three builders that sticks and requires Button', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && array('sticky', 'visibility') === $def['features'] && array('button') === $def['requires'] && 1 === $def['schemaVersion'] && '1.5.0' === $def['version']);

// Defaults.
$html = $render();
check('nav bar defaults: the four default links in one primary navigation, no brand and no button', $bar(array($nav($defaults))) === $html);
check('nav bar defaults: no brand, no call to action and no style attribute', false === strpos($html, '__brand') && false === strpos($html, 'uniblocks-button') && false === strpos($html, 'style='));
check('nav bar: the same input renders the same HTML', $html === $render());

// Brand.
$logo  = array('url' => 'https://example.test/logo.png', 'alt' => 'Acme');
$image = '<img src="https://example.test/logo.png" alt="Acme" class="uniblocks-navbar__logo" loading="lazy">';
check('nav bar: a logo is a brand link to the home page, before the links', $bar(array('<a class="uniblocks-navbar__brand" href="https://example.test/">' . $image . '</a>', $nav($defaults))) === $render(array('logo' => $logo)));
check('nav bar: a logo with alt text names the brand link through its image and needs no aria-label', false === strpos($render(array('logo' => $logo)), 'aria-label="Home"'));
check('nav bar: a logo without alt text gives the brand link the accessible name Home', false !== strpos($render(array('logo' => array('url' => $logo['url']))), '<a class="uniblocks-navbar__brand" href="https://example.test/" aria-label="Home"><img src="https://example.test/logo.png" alt=""') && false !== strpos($render(array('logo' => array('url' => $logo['url'], 'alt' => '  '))), 'aria-label="Home"'));
check('nav bar: the links are a list with an explicit list role', false !== strpos($render(), 'class="uniblocks-navbar__list" role="list"'));
check('nav bar: the logo width is a style variable in pixels and is clamped', false !== strpos($render(array('logo' => $logo, 'logoWidth' => 180)), '--uniblocks-navbar-logo-width:180px') && false !== strpos($render(array('logo' => $logo, 'logoWidth' => 999)), '--uniblocks-navbar-logo-width:400px'));

// Links.
check('nav bar: a link row prints its href', $bar(array($nav($item('Security', ' href="' . $to . '"')))) === $render(array('links' => array(array('label' => 'Security', 'link' => $to)))));
check('nav bar: rows without a label are left out, the others keep their order', $bar(array($nav($item('Home') . $item('Company')))) === $render(array('links' => array(array('label' => 'Home'), array('label' => ''), array('label' => "  \n "), array('label' => 'Company')))));
check('nav bar: a link in a new tab gets target and rel', false !== strpos($render(array('links' => array(array('label' => 'Go', 'link' => array('url' => $to, 'newTab' => true, 'nofollow' => true))))), 'href="' . $to . '" target="_blank" rel="noopener nofollow"'));
check('nav bar: the link URL is escaped', false !== strpos($render(array('links' => array(array('label' => 'Go', 'link' => $to . '?a=1&b=2')))), 'href="' . $to . '?a=1&#038;b=2"'));
check('nav bar: a script link leaves the label without an href', false === strpos($render(array('links' => array(array('label' => 'Go', 'link' => 'javascript:alert(1)')))), 'href='));

// The current link.
$mark = static fn(string $label, string $attrs = '') => '<li><a class="uniblocks-navbar__link is-current"' . $attrs . ' aria-current="page">' . $label . '</a></li>';
$withActive = static fn(array $links) => array('links' => $links, 'linkActiveColor' => '#FFFFFF');
// The active colour is a style property, so it sits on the root next to the classes.
$active = static fn(array $parts) => $bar($parts, 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill" style="--uniblocks-navbar-link-active:#FFFFFF"');
$GLOBALS['uniblocks_singular']  = true;
$GLOBALS['uniblocks_permalink'] = 'https://example.test/security/';
$released = $render(array('links' => array(array('label' => 'Security', 'link' => 'https://example.test/security/'))));
check('nav bar: without an active colour the link of the page being viewed keeps the released markup', $bar(array($nav($item('Security', ' href="https://example.test/security/"')))) === $released && false === strpos($released, 'is-current') && false === strpos($released, 'aria-current'));
check('nav bar: with an active colour a link whose URL is the current page carries aria-current and the current class', $active(array($nav($mark('Security', ' href="https://example.test/security/"')))) === $render($withActive(array(array('label' => 'Security', 'link' => 'https://example.test/security/')))));
$same = $active(array($nav($mark('Security', ' href="http://example.test/security"'))));
$plain = $render($withActive(array(array('label' => 'Security', 'link' => 'http://example.test/security'))));
check('nav bar: the current link ignores the scheme and a trailing slash', $same === $plain && false !== strpos($plain, 'aria-current="page"'));
check('nav bar: a link to another page and a fragment-only link are never current', $active(array($nav($item('Company', ' href="https://example.test/company/"') . $item('Home', ' href="#"')))) === $render($withActive(array(array('label' => 'Company', 'link' => 'https://example.test/company/'), array('label' => 'Home', 'link' => '#')))) && false === strpos($render($withActive(array(array('label' => 'Home', 'link' => '#')))), 'aria-current') && false === strpos($render($withActive(array(array('label' => 'Home', 'link' => '#')))), 'is-current'));
check('nav bar: only the link of the current page is marked', $active(array($nav($item('Home', ' href="https://example.test/"') . $mark('Security', ' href="https://example.test/security/"') . $item('Company', ' href="https://example.test/company/"')))) === $render($withActive(array(array('label' => 'Home', 'link' => 'https://example.test/'), array('label' => 'Security', 'link' => 'https://example.test/security/'), array('label' => 'Company', 'link' => 'https://example.test/company/')))));
$GLOBALS['uniblocks_permalink'] = 'https://example.test/';
$root = $render($withActive(array(array('label' => 'Home', 'link' => 'https://example.test/'))));
check('nav bar: the site root is a current link, with or without its trailing slash', $active(array($nav($mark('Home', ' href="https://example.test/"')))) === $root && 1 === substr_count($root, 'aria-current="page"') && $active(array($nav($mark('Home', ' href="https://example.test"')))) === $render($withActive(array(array('label' => 'Home', 'link' => 'https://example.test')))));
$GLOBALS['uniblocks_permalink'] = false;
$server = $_SERVER;
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/security/?a=1';
$query = $active(array($nav($mark('Security', ' href="https://example.test/security/?a=1"') . $item('Other', ' href="https://example.test/security/"'))));
$other = $render($withActive(array(array('label' => 'Security', 'link' => 'https://example.test/security/?a=1'), array('label' => 'Other', 'link' => 'https://example.test/security/'))));
$rest  = $render($withActive(array(array('label' => 'Other', 'link' => 'https://example.test/security/'))));
check('nav bar: without a permalink the address of the request marks the current link', $query === $other && 1 === substr_count($other, 'aria-current="page"') && false === strpos($rest, 'aria-current') && false === strpos($rest, 'is-current'));
// An archive request has a permalink of its first post, which is no page being viewed.
$GLOBALS['uniblocks_singular']  = false;
$GLOBALS['uniblocks_permalink'] = 'https://example.test/security/';
$_SERVER['REQUEST_URI'] = '/news/';
$archive = $render($withActive(array(array('label' => 'Security', 'link' => 'https://example.test/security/'), array('label' => 'News', 'link' => 'https://example.test/news/'))));
check('nav bar: the permalink of an archive does not mark a post link', $active(array($nav($item('Security', ' href="https://example.test/security/"') . $mark('News', ' href="https://example.test/news/"')))) === $archive && 1 === substr_count($archive, 'aria-current="page"'));
$_SERVER = $server;
$GLOBALS['uniblocks_permalink'] = false;

// Call to action.
$shop = $label('Shop now');
check('nav bar: a button label prints the filled extra large pill of the Button component', $bar(array($nav($defaults), $cta($shop))) === $render(array('buttonLabel' => 'Shop now')));
check('nav bar: a button link becomes the href', $bar(array($nav($defaults), $cta($shop, ' href="' . $to . '"'))) === $render(array('buttonLabel' => 'Shop now', 'buttonLink' => $to)));
check('nav bar: the rounded shape drops the pill from the root and the button', $bar(array($nav($defaults), $cta($shop, '', 'xlarge', false)), 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--rounded"') === $render(array('buttonLabel' => 'Shop now', 'shape' => 'rounded')));
check('nav bar: the medium button size is its class', $bar(array($nav($defaults), $cta($shop, '', 'medium'))) === $render(array('buttonLabel' => 'Shop now', 'buttonSize' => 'medium')));
$arrow = Icons::svg('arrow-right', 'uniblocks-button__icon');
check('nav bar: the plain button icon follows the label, and an unknown one adds none', $bar(array($nav($defaults), $cta($shop . $arrow))) === $render(array('buttonLabel' => 'Shop now', 'buttonIcon' => 'arrow-right')) && $bar(array($nav($defaults), $cta($shop))) === $render(array('buttonLabel' => 'Shop now', 'buttonIcon' => 'no-such-icon')) && '' !== $arrow);
check('nav bar: the icon is the bare svg without the Button component bubble', 1 === substr_count($render(array('buttonLabel' => 'Shop now', 'buttonIcon' => 'arrow-right')), '<span class="uniblocks-button__label">Shop now</span><svg class="uniblocks-icon uniblocks-button__icon" ') && false === strpos($render(array('buttonLabel' => 'Shop now', 'buttonIcon' => 'arrow-right')), 'uniblocks-button__icon-wrap'));
check('nav bar: a chosen button weight prints its modifier on the root, while the default and the inherited one leave the markup as it is', false !== strpos($render(array('buttonLabel' => 'Shop now', 'buttonWeight' => '500')), 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill uniblocks-navbar--bw-500"') && false !== strpos($render(array('buttonLabel' => 'Shop now', 'buttonWeight' => 400)), 'uniblocks-navbar--bw-400') && false === strpos($render(array('buttonLabel' => 'Shop now', 'buttonWeight' => 'inherit')), '--bw-') && $render(array('buttonLabel' => 'Shop now')) === $render(array('buttonLabel' => 'Shop now', 'buttonWeight' => 'inherit')));

// Sticky.
$sticky = $render(array('sticky' => 'top', 'stickyOffset' => 20));
check('nav bar: the sticky feature marks the root and keeps its offset', false !== strpos($sticky, 'uniblocks-sticky--top') && false !== strpos($sticky, '--uniblocks-sticky-offset:20px') && false !== strpos($sticky, 'uniblocks-navbar--pill'));

// Style properties.
$styled = $render(array('logoWidth' => 180, 'gap' => 24, 'linkSize' => 18, 'backgroundColor' => '#111111', 'stuckColor' => '#555555', 'textColor' => '#222222', 'buttonColor' => '#333333', 'buttonTextColor' => '#444444'));
check('nav bar: the style properties share one style attribute in definition order', false !== strpos($styled, 'style="--uniblocks-navbar-logo-width:180px;--uniblocks-navbar-gap:24px;--uniblocks-navbar-link-size:18px;--uniblocks-navbar-bg:#111111;--uniblocks-navbar-stuck-bg:#555555;--uniblocks-navbar-color:#222222;--uniblocks-button-bg:#333333;--uniblocks-button-color:#444444"'));
check('nav bar: an invalid style value adds nothing', false === strpos($render(array('gap' => 'wide', 'textColor' => 'red', 'logoWidth' => array(180))), 'style='));
check('nav bar: the link hover colour, active colour and padding become their variables', false !== strpos($render(array('linkHoverColor' => '#5EA977', 'linkActiveColor' => '#FFFFFF', 'linkPadding' => 15)), 'style="--uniblocks-navbar-link-hover:#5EA977;--uniblocks-navbar-link-active:#FFFFFF;--uniblocks-navbar-link-padding:15px"') && false !== strpos($render(array('linkPadding' => 0)), '--uniblocks-navbar-link-padding:0px') && false !== strpos($render(array('linkPadding' => 999)), '--uniblocks-navbar-link-padding:100px'));
check('nav bar: a link padding prints its modifier on the root, an unset or unusable one prints none', false !== strpos($render(array('linkPadding' => 15)), 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill uniblocks-navbar--lpad"') && false !== strpos($render(array('linkPadding' => 0)), 'uniblocks-navbar--lpad') && false === strpos($render(), 'uniblocks-navbar--lpad') && false === strpos($render(array('linkPadding' => 'wide')), 'uniblocks-navbar--lpad'));
check('nav bar: an empty or invalid link colour and padding add nothing', false === strpos($render(array('linkHoverColor' => '', 'linkActiveColor' => 'red', 'linkPadding' => 'wide')), 'style='));
check('nav bar: the classes join the ones the root already carries', false !== strpos($render(array(), 'class="uniblocks-nav-bar wp-block-test" id="x"'), 'class="uniblocks-nav-bar wp-block-test uniblocks-navbar uniblocks-navbar--pill" id="x"'));

// Stuck colour.
check('nav-bar: a stuck colour is a component colour with its own variable', '--uniblocks-navbar-stuck-bg' === Registry::get('nav-bar')['properties']['stuckColor']['cssVar'] && '' === Registry::get('nav-bar')['properties']['stuckColor']['default']);
check('nav-bar: the stuck colour is printed as a style property and changes no markup otherwise', str_contains(Renderer::render('nav-bar', array('stuckColor' => '#FAFAFA')), '--uniblocks-navbar-stuck-bg:#FAFAFA') && Renderer::render('nav-bar', array()) === Renderer::render('nav-bar', array('stuckColor' => '')));
check('sticky: only a sticky component gets the sticky class', str_contains(Renderer::render('nav-bar', array('sticky' => 'top')), 'uniblocks-sticky--top') && !str_contains(Renderer::render('nav-bar', array()), 'uniblocks-sticky') && !str_contains(Renderer::render('divider', array()), 'uniblocks-sticky'));

// Nothing to show.
check('nav bar: no logo, no labelled link and no button label render nothing', '' === $render(array('links' => array())) && '' === $render(array('links' => array(array('label' => ''), array('label' => " \n ")))) && '' === $render(array('logo' => array('url' => ''), 'links' => array())));
check('nav bar: a button or a logo alone still renders', '' !== $render(array('links' => array(), 'buttonLabel' => 'Go')) && '' !== $render(array('links' => array(), 'logo' => $logo)));

// Hostile input.
$bad  = '"><script>alert(1)</script>';
$evil = $render(array(
	'logo'            => array('url' => 'javascript:alert(2)', 'alt' => $bad),
	'links'           => array(
		array('label' => '<script>alert(3)</script><b>Bold</b>', 'link' => 'javascript:alert(4)'),
		array('label' => $bad, 'link' => array('url' => $to . '?a=1&b=2', 'newTab' => true)),
	),
	'buttonLabel'     => '<script>alert(5)</script>Buy',
	'buttonLink'      => 'javascript:alert(6)',
	'buttonIcon'      => $bad,
	'buttonSize'      => $bad,
	'shape'           => $bad,
	'logoWidth'       => '180px" onclick="x',
	'gap'             => '<script>',
	'linkSize'        => array(18),
	'backgroundColor' => 'red;background:url(x)',
	'textColor'       => $bad,
	'buttonColor'     => 'javascript:alert(7)',
	'buttonTextColor' => 'url(javascript:alert(8))',
));
check('nav bar hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($evil, '<script') && false === stripos($evil, 'javascript:') && 0 === preg_match('/\son\w+=/', $evil) && false === strpos($evil, 'style='));
check('nav bar hostile: markup in a label is dropped and the rest is escaped', false !== strpos($evil, $item('Bold')) && false !== strpos($evil, '>&quot;&gt;</a>') && false !== strpos($evil, $label('Buy')));
check('nav bar hostile: the unlisted size and shape fall back to their defaults', false !== strpos($evil, 'uniblocks-navbar--pill') && false !== strpos($evil, 'uniblocks-button__link--xlarge') && 1 === substr_count($evil, 'uniblocks-navbar--'));
check('nav bar hostile: a hostile logo alt cannot break out of its attribute', false === stripos($render(array('logo' => array('url' => 'https://example.test/l.png', 'alt' => $bad))), '<script') && false !== strpos($render(array('logo' => array('url' => 'https://example.test/l.png', 'alt' => $bad))), 'alt="&quot;&gt;"'));

// Stylesheet.
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'components/nav-bar/style.css');
check('nav bar: the root is a flex bar with its gap, padding, background, colour and a transition for the stuck state', false !== strpos($css, ".uniblocks-navbar {\n\tdisplay: flex;\n\talign-items: center;\n\tjustify-content: space-between;\n\tgap: var(--uniblocks-navbar-gap, 20px);\n\tbox-sizing: border-box;\n\tpadding: 12px 20px;\n\tbackground: var(--uniblocks-navbar-bg, transparent);\n\tcolor: var(--uniblocks-navbar-color, inherit);\n\ttransition: background-color 250ms ease;\n}"));
check('nav bar: a flush bar at rest has no padding and paints its background around its content as two shadows as wide as the regular padding', false !== strpos($css, ".uniblocks-navbar--flush {\n\tpadding: 0;\n\tbox-shadow: -8px 0 0 12px var(--uniblocks-navbar-bg, transparent), 8px 0 0 12px var(--uniblocks-navbar-bg, transparent);\n}"));
check('nav bar: a stuck flush bar frames its content inside the column as Element Pack\'s stuck row does (sides as padding, the background 12px beyond the box, moved down 12px), so nothing changes size', false !== strpos($css, ".uniblocks-sticky.is-stuck .uniblocks-navbar--flush,\n.uniblocks-navbar--flush.uniblocks-sticky.is-stuck {\n\tpadding-inline: 20px;\n\ttranslate: 0 12px;\n\tbox-shadow: none;\n\tbackground: transparent;\n}") && false !== strpos($css, ".uniblocks-sticky.is-stuck .uniblocks-navbar--flush {\n\tposition: relative;\n}") && false !== strpos($css, ".uniblocks-sticky.is-stuck .uniblocks-navbar--flush::before,\n.uniblocks-navbar--flush.uniblocks-sticky.is-stuck::before {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset: -12px 0;\n\tz-index: -1;\n\tborder-radius: inherit;\n\tbackground: var(--uniblocks-navbar-stuck-bg, var(--uniblocks-navbar-bg, transparent));\n}"));
check('nav bar: the pill is fully rounded and the rounded shape follows the theme radius', false !== strpos($css, ".uniblocks-navbar--pill {\n\tborder-radius: 100px;\n}") && false !== strpos($css, ".uniblocks-navbar--rounded {\n\tborder-radius: var(--uniblocks-radius, 8px);\n}"));
check('nav bar: the logo takes its width variable and never overflows the bar', false !== strpos($css, "width: var(--uniblocks-navbar-logo-width, 150px);") && false !== strpos($css, "max-width: 100%;") && false !== strpos($css, "height: auto;"));
check('nav bar: the list is a wrapping flex row without markers', false !== strpos($css, ".uniblocks-navbar .uniblocks-navbar__list {\n\tdisplay: flex;\n\tflex-wrap: wrap;\n\talign-items: center;\n\tgap: var(--uniblocks-navbar-gap, 20px);\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n}"));
check('nav bar: the link takes the bar colour and font size, and its vertical padding only through the modifier that grows the line box', false !== strpos($css, ".uniblocks-navbar .uniblocks-navbar__link {\n\tcolor: var(--uniblocks-navbar-color, #464646);\n\tfont-size: var(--uniblocks-navbar-link-size, 16px);\n\tfont-weight: 500;\n\tline-height: 1.6;\n\ttext-decoration: none;\n}") && false !== strpos($css, "\n.uniblocks-navbar.uniblocks-navbar--lpad .uniblocks-navbar__link {\n\tdisplay: inline-flex;\n\talign-items: center;\n\tpadding-top: var(--uniblocks-navbar-link-padding, 0);\n\tpadding-bottom: var(--uniblocks-navbar-link-padding, 0);\n}\n") && false === strpos($css, "text-decoration: none;\n\tpadding-top:") && false !== strpos($css, ".uniblocks-navbar .uniblocks-navbar__link:is(:hover, :focus-visible) {\n\tcolor: var(--uniblocks-navbar-link-hover, #5EA977);\n}"));
check('nav bar: a chosen button weight replaces the theme weight through two of the component classes', false !== strpos($css, ".uniblocks-navbar--bw-500 .uniblocks-navbar__button {\n\tfont-weight: 500;\n}") && false !== strpos($css, ".uniblocks-navbar--bw-400 .uniblocks-navbar__button {\n\tfont-weight: 400;\n}") && false !== strpos($css, ".uniblocks-navbar--bw-600 .uniblocks-navbar__button {\n\tfont-weight: 600;\n}"));
check('nav bar: the current link takes the active colour, also on hover, and falls back to the bar colour', false !== strpos($css, ".uniblocks-navbar .uniblocks-navbar__link.is-current,\n.uniblocks-navbar .uniblocks-navbar__link.is-current:is(:hover, :focus-visible) {\n\tcolor: var(--uniblocks-navbar-link-active, var(--uniblocks-navbar-color, #464646));\n}"));
check('nav bar: the button icon gap beats the Button stylesheet and the bar wraps below a tablet', false !== strpos($css, ".uniblocks-navbar .uniblocks-navbar__button {\n\tgap: 12px;\n}") && false !== strpos($css, "@media (max-width: 900px)") && false !== strpos($css, "flex-basis: 100%;"));
check('nav bar: the stuck colour paints the bar only while the sticky element is stuck, on the root or on a builder wrapper', false !== strpos($css, "transition: background-color 250ms ease;") && false !== strpos($css, ".uniblocks-sticky.is-stuck .uniblocks-navbar,\n.uniblocks-navbar.uniblocks-sticky.is-stuck {"));
check('nav bar: without a stuck colour the stuck rule falls back through the bar own background', false !== strpos($css, "\tbackground: var(--uniblocks-navbar-stuck-bg, var(--uniblocks-navbar-bg, transparent));\n}"));
check('nav bar: every selector starts with the root class or the sticky element and nothing is important', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-(?:navbar|sticky)(?![a-z0-9]))\S/m', $css) && false === strpos($css, '!important'));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('nav bar: rendering enqueues the component style and, as its one script, the dialog helper', array('wp_enqueue_style' => array(array('uniblocks-nav-bar')), 'wp_enqueue_script' => array(array('uniblocks-helper-dialog'))) === $GLOBALS['uniblocks_calls']);
$GLOBALS['uniblocks_calls'] = array();
Assets::register();
$registered = array_values(array_filter($GLOBALS['uniblocks_calls']['wp_register_style'] ?? array(), static fn($call) => 'uniblocks-nav-bar' === $call[0]));
check('nav bar: the stylesheet depends on the dialog helper and the Button component', 1 === count($registered) && array('uniblocks-helper-dialog', 'uniblocks-button') === $registered[0][2] && array('uniblocks-nav-bar') === Assets::handles('nav-bar', 'style'));

// Collapse: below a breakpoint a toggle opens the same links and call to action in the dialog helper.
$uri_before = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = '/blog/hello/';
$def    = Registry::get('nav-bar');
$props  = $def['properties'];
$dialog = static fn(string $html): string => preg_match('@<dialog [^>]*>.*</dialog>@s', $html, $match) ? $match[0] : '';
check('nav bar collapse: a select of none, tablet and mobile, none by default, and a toggle label, Menu by default, both content properties', 'select' === ($props['collapse']['type'] ?? '') && array('none', 'tablet', 'mobile') === array_keys($props['collapse']['options'] ?? array()) && 'none' === ($props['collapse']['default'] ?? '') && 'text' === ($props['toggleLabel']['type'] ?? '') && 'Menu' === ($props['toggleLabel']['default'] ?? '') && !isset($props['collapse']['cssVar'], $props['toggleLabel']['cssVar']) && array('dialog') === ($def['helpers'] ?? null) && array('sticky', 'visibility') === $def['features'] && 'visibility' === ($props['visibility']['feature'] ?? ''));
$full = array('logo' => array('url' => 'https://example.test/logo.png', 'alt' => 'Acme'), 'buttonLabel' => 'Shop now', 'buttonLink' => array('url' => $to));
check('nav bar collapse: none, an unlisted value and a toggle label alone keep the released markup exactly', $render() === $render(array('collapse' => 'none', 'toggleLabel' => 'Open')) && $render($full) === $render($full + array('collapse' => 'none')) && $render($full) === $render($full + array('collapse' => 'desktop" onclick="x')) && !str_contains($render($full + array('toggleLabel' => 'Open')), 'dialog'));
$released  = $render($full);
$collapsed = $render($full + array('collapse' => 'tablet'));
preg_match('/data-uniblocks-dialog-open="([^"]+)"/', $collapsed, $opener);
$id        = $opener[1] ?? 'none';
$toggle    = '<button class="uniblocks-navbar__toggle" type="button" aria-haspopup="dialog" data-uniblocks-dialog-open="' . $id . '">' . Icons::svg('menu', 'uniblocks-navbar__toggle-icon') . '<span class="uniblocks-navbar__toggle-label">Menu</span></button>';
check('nav bar collapse: tablet keeps every released part, adds its root modifier, then the toggle and the dialog', 1 === preg_match('/^uniblocks-navbar-menu-\d+$/', $id) && str_replace(array('uniblocks-navbar--pill"', "</div>\n</div>\n"), array('uniblocks-navbar--pill uniblocks-navbar--collapse-tablet"', "</div>\n\t" . $toggle . "\n\t" . $dialog($collapsed) . "\n</div>\n"), $released) === $collapsed && Icons::has('menu') && Icons::has('x'));
check('nav bar collapse: the dialog is the helper dialog with the id of the toggle, a closer, the links and the call to action', str_starts_with($dialog($collapsed), '<dialog class="uniblocks-dialog uniblocks-dialog--side-right uniblocks-navbar__dialog" id="' . $id . '" aria-label="Menu"><button class="uniblocks-navbar__close" type="button" data-uniblocks-dialog-close aria-label="Close">' . Icons::svg('x', 'uniblocks-navbar__close-icon') . '</button><nav class="uniblocks-navbar__menu" aria-label="Primary"><ul class="uniblocks-navbar__list" role="list">' . $defaults . '</ul></nav>' . $cta($label('Shop now'), ' href="' . $to . '"') . '</dialog>'));
check('nav bar collapse: mobile prints its own modifier', str_contains($render(array('collapse' => 'mobile')), 'class="uniblocks-nav-bar uniblocks-navbar uniblocks-navbar--pill uniblocks-navbar--collapse-mobile"') && str_contains($render(array('collapse' => 'mobile')), '<dialog '));
$singular_before = $GLOBALS['uniblocks_singular'] ?? null;
$GLOBALS['uniblocks_singular']  = true;
$GLOBALS['uniblocks_permalink'] = 'https://example.test/security/';
$current = $render(array('collapse' => 'mobile', 'linkActiveColor' => '#111111', 'links' => array(array('label' => 'Home', 'link' => array('url' => 'https://example.test/')), array('label' => 'Security', 'link' => array('url' => $to)))));
$GLOBALS['uniblocks_permalink'] = false;
$GLOBALS['uniblocks_singular']  = $singular_before;
check('nav bar collapse: the dialog links keep their href and the current state of the inline links', 2 === substr_count($current, 'aria-current="page"') && 2 === substr_count($current, '<a class="uniblocks-navbar__link is-current" href="' . $to . '" aria-current="page">Security</a>') && str_contains($dialog($current), '<a class="uniblocks-navbar__link" href="https://example.test/">Home</a>'));
check('nav bar collapse: every bar gets its own dialog id', $id !== (preg_match('/data-uniblocks-dialog-open="([^"]+)"/', $render(array('collapse' => 'tablet')), $again) ? $again[1] : $id));
check('nav bar collapse: the toggle label is escaped, an empty one leaves the icon with the accessible name Menu', str_contains($render(array('collapse' => 'tablet', 'toggleLabel' => '<b>Go</b> "x"')), '<span class="uniblocks-navbar__toggle-label">Go &quot;x&quot;</span>') && str_contains($render(array('collapse' => 'tablet', 'toggleLabel' => '')), 'data-uniblocks-dialog-open="uniblocks-navbar-menu-') && 1 === preg_match('@<button class="uniblocks-navbar__toggle" type="button" aria-haspopup="dialog" aria-label="Menu" data-uniblocks-dialog-open="[^"]+">' . preg_quote(Icons::svg('menu', 'uniblocks-navbar__toggle-icon'), '@') . '</button>@', $render(array('collapse' => 'tablet', 'toggleLabel' => ''))));
check('nav bar collapse: a bar with only a logo has nothing to collapse and no toggle', !str_contains($render(array('collapse' => 'tablet', 'links' => array(), 'logo' => $full['logo'])), '<button'));
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/block-renderer/uniblocks/nav-bar';
check('nav bar collapse: a builder preview prints the same closed dialog and its opener', 1 === preg_match('@data-uniblocks-dialog-open="(uniblocks-navbar-menu-\d+)".*<dialog class="uniblocks-dialog [^"]*" id="\1" aria-label="Menu"><button@s', $render(array('collapse' => 'tablet'))) && !str_contains($render(array('collapse' => 'tablet')), ' open'));
$_SERVER['REQUEST_URI'] = '/blog/hello/';
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'components/nav-bar/style.css');
$collapse_css = static fn(string $at, int $px): bool => str_contains($css, "@media (max-width: {$px}px) {\n\t.uniblocks-navbar--collapse-$at > .uniblocks-navbar__nav,\n\t.uniblocks-navbar--collapse-$at > .uniblocks-button {\n\t\tdisplay: none;\n\t}\n\n\t.uniblocks-navbar--collapse-$at .uniblocks-navbar__toggle {\n\t\tdisplay: inline-flex;\n\t}\n}");
check('nav bar collapse: the toggle is hidden until the chosen engine breakpoint hides the inline list and the call to action', str_contains($css, ".uniblocks-navbar .uniblocks-navbar__toggle {\n\tdisplay: none;") && $collapse_css('tablet', \Uniblocks\Engine\Layouts::BREAKPOINTS['tablet']) && $collapse_css('mobile', \Uniblocks\Engine\Layouts::BREAKPOINTS['mobile']) && strpos($css, '.uniblocks-navbar .uniblocks-navbar__toggle {') < strpos($css, '.uniblocks-navbar--collapse-tablet .uniblocks-navbar__toggle {'));
check('nav bar collapse: the dialog stacks the links in a column', str_contains($css, ".uniblocks-navbar .uniblocks-navbar__menu .uniblocks-navbar__list {\n\tflex-direction: column;"));
check('nav bar collapse: the dialog helper is the one script of the bar, no new one', array('uniblocks-helper-dialog') === Assets::handles('nav-bar', 'script') && !is_file(UNIBLOCKS_PATH . 'components/nav-bar/script.js'));
// The helper is tested by reading its file: a tap on an in-page link inside an open dialog closes it, and the link still navigates (no preventDefault).
$dialog_js = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/dialog.js');
check('nav bar collapse: the dialog helper closes an open dialog when an in-page link inside it is tapped, the link still navigating', 1 === preg_match('/^.*closest\\(\'\\[data-uniblocks-dialog-close\\], a\\[href\\^="#"\\]\'\\).*shown\\.close\\(\\);$/m', $dialog_js, $close_line) && !str_contains($close_line[0], 'preventDefault'));
$_SERVER['REQUEST_URI'] = $uri_before;

// The collapsed menu's dialog includes its padding in its width, so it stays inside the viewport in every builder (Gutenberg's content-box default made it 48 px taller).
$nav_css = file_get_contents(UNIBLOCKS_PATH . 'components/nav-bar/style.css');
check('nav bar collapse: the menu dialog sizes its padding inside its width (border-box)', 1 === preg_match('/\.uniblocks-navbar \.uniblocks-navbar__dialog \{[^}]*box-sizing:\s*border-box/', $nav_css));
