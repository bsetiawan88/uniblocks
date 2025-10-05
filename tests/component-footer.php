<?php
/**
 * Footer component tests: the definition, the defaults, the link columns, the newsletter block (visual only: no form, a
 * button of type button, nothing sent), the social icons and copyright, the columns variant, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('footer', $raw, $attrs);
$empty  = array('brand' => '', 'text' => '', 'firstTitle' => '', 'firstLinks' => array(), 'secondTitle' => '', 'secondLinks' => array(), 'newsletterTitle' => '', 'newsletterText' => '', 'buttonLabel' => '', 'social' => array(), 'copyright' => '');
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/footer/' . $file);

// Definition.
$def = Registry::get('footer');
check('footer: the definition loads with its properties in order, without engine features', is_array($def) && array('variant', 'logo', 'brand', 'text', 'firstTitle', 'firstLinks', 'secondTitle', 'secondLinks', 'newsletterTitle', 'newsletterText', 'placeholder', 'buttonLabel', 'newsletterVisibility', 'social', 'copyright', 'backgroundColor', 'textColor', 'buttonColor', 'buttonTextColor', 'gap', 'columnGap', 'linkGap', 'headingSize', 'headingWeight', 'newsletterGap', 'copyrightColor', 'textSize') === array_keys($def['properties']) && array() === $def['features']);
check('footer: a content component for the three builders that prints the Social icons component', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && '1.1.0' === $def['version'] && array('social-icons') === $def['requires']);
check('footer: the colours are style properties', array('backgroundColor' => '--uniblocks-footer-bg', 'textColor' => '--uniblocks-footer-color', 'buttonColor' => '--uniblocks-footer-button-bg', 'buttonTextColor' => '--uniblocks-footer-button-color', 'copyrightColor' => '--uniblocks-footer-copyright-color') === array_filter(array_map(static fn($prop) => 'color' === $prop['type'] ? $prop['cssVar'] ?? null : null, $def['properties'])));
check('footer: the variant and the style properties are there, with their presets', 'classic' === $def['properties']['variant']['default'] && array('classic', 'columns') === array_keys($def['properties']['variant']['options']) && array(16, 20, 36) === $def['properties']['gap']['presets'] && '--uniblocks-footer-gap' === $def['properties']['gap']['cssVar'] && array(16, 20, 40) === $def['properties']['columnGap']['presets'] && '--uniblocks-footer-column-gap' === $def['properties']['columnGap']['cssVar'] && array(12, 16) === $def['properties']['linkGap']['presets'] && '--uniblocks-footer-link-gap' === $def['properties']['linkGap']['cssVar'] && array(16, 18) === $def['properties']['headingSize']['presets'] && '--uniblocks-footer-heading-size' === $def['properties']['headingSize']['cssVar'] && 'inherit' === $def['properties']['headingWeight']['default'] && array('inherit', 500, 600, 700) === array_keys($def['properties']['headingWeight']['options']) && array(24, 36) === $def['properties']['newsletterGap']['presets'] && '--uniblocks-footer-newsletter-gap' === $def['properties']['newsletterGap']['cssVar'] && array(16, 18) === $def['properties']['textSize']['presets'] && '--uniblocks-footer-text-size' === $def['properties']['textSize']['cssVar']);
check('footer: the description says the newsletter block is visual only', str_contains($def['description'], 'visual only') && str_contains($def['description'], 'send nothing'));

// Defaults.
$html = $render();
check('footer defaults: a footer landmark with the brand, two link columns, the newsletter block, social icons and the copyright', 0 === strpos($html, '<footer class="uniblocks-footer">') && str_contains($html, '<span class="uniblocks-footer__name">Your brand</span>') && 3 === substr_count($html, '<h2 class="uniblocks-footer__heading">') && 7 === substr_count($html, '<a class="uniblocks-footer__link">') && str_contains($html, '<ul class="uniblocks-social-icons uniblocks-social-icons--none') && str_contains($html, '<p class="uniblocks-footer__copyright">© Your brand. All rights reserved.</p>') && false === strpos($html, 'style='));
check('footer: the same input renders the same HTML', $html === $render());

// The newsletter block sends nothing.
check('footer newsletter: an email field and a button of type button, outside any form, with no name or action', str_contains($html, '<input class="uniblocks-footer__input" type="email" placeholder="Email address" aria-label="Email address"><button class="uniblocks-footer__button" type="button">Subscribe</button>') && false === stripos($html, '<form') && false === strpos($html, 'action=') && false === strpos($html, 'name=') && false === strpos($html, 'type="submit"'));
check('footer newsletter: an empty placeholder still names the field, an empty button label drops the button', str_contains($render(array('placeholder' => '')), 'placeholder="" aria-label="Email address">') && false === strpos($render(array('buttonLabel' => '')), '<button'));
check('footer newsletter: without a title, a text and a button label the block is left out', false === strpos($render(array('newsletterTitle' => '', 'newsletterText' => '', 'buttonLabel' => '')), 'uniblocks-footer__newsletter'));

// Visibility of the newsletter block.
$shown = $def['properties']['newsletterVisibility'] ?? array();
check('footer newsletter: a visibility select of the four feature values, always by default, without a variable', 'select' === ($shown['type'] ?? '') && array_keys(\Uniblocks\Engine\Features::PROPERTIES['visibility']['visibility']['options'] ?? array('x')) === array_keys($shown['options'] ?? array()) && 'always' === ($shown['default'] ?? '') && !isset($shown['cssVar']));
check('footer newsletter: always renders the released markup in both variants', $html === $render(array('newsletterVisibility' => 'always')) && $html === $render(array('newsletterVisibility' => 'bogus')) && $render(array('variant' => 'columns')) === $render(array('variant' => 'columns', 'newsletterVisibility' => 'always')));
$GLOBALS['uniblocks_calls'] = array();
foreach (array('classic', 'columns') as $kind) {
	$hidden = $render(array('variant' => $kind, 'newsletterVisibility' => 'hide-tablet-mobile'));
	check("footer newsletter $kind: hide on tablet and mobile puts both classes on the newsletter block only", 2 === substr_count($hidden, 'uniblocks-hide-') && str_contains($hidden, '<div class="uniblocks-footer__newsletter uniblocks-hide-tablet uniblocks-hide-mobile">') && str_replace(' uniblocks-hide-tablet uniblocks-hide-mobile', '', $hidden) === $render(array('variant' => $kind)));
}
check('footer newsletter: a hidden block enqueues the visibility helper', in_array(array('uniblocks-helper-visibility'), $GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array(), true));

// Link columns.
$links = $render(array('firstLinks' => array(array('label' => 'Docs', 'link' => array('url' => 'https://example.test/docs')), array('label' => '', 'link' => 'https://example.test/gone')), 'secondTitle' => '', 'secondLinks' => array()));
check('footer links: a link with a URL gets its href, a link without a label is left out, an empty column is left out', str_contains($links, '<a class="uniblocks-footer__link" href="https://example.test/docs">Docs</a>') && false === strpos($links, 'gone') && 1 === substr_count($links, 'uniblocks-footer__column'));
check('footer links: a script link has no href', false === strpos($render(array('firstLinks' => array(array('label' => 'X', 'link' => 'javascript:alert(1)')))), 'href'));

// Colours and root attributes.
check('footer: the colours become their variables on the root', 0 === strpos($render(array('backgroundColor' => '#fafafa', 'textColor' => '#1d1d1d')), '<footer class="uniblocks-footer" style="--uniblocks-footer-bg:#fafafa;--uniblocks-footer-color:#1d1d1d">'));
check('footer: the template prints no variable itself and every selector of the stylesheet starts with the root class', false === strpos($files('render.php'), '--uniblocks-') && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-footer(?![a-z0-9-]))\S/m', $files('style.css')) && false === strpos($files('style.css'), '!important'));

// The columns variant: a three-column grid of brand, menu and newsletter, without the bottom bar.
$columns = $render(array('variant' => 'columns'));
preg_match('#__about">(.*?)\t\t<div class="uniblocks-footer__menu">#s', $columns, $about);
check('footer columns: a three-column footer with the brand, the menu and the newsletter columns and no bottom bar', str_contains($columns, '<footer class="uniblocks-footer uniblocks-footer--columns">') && 1 === substr_count($columns, 'uniblocks-footer__main') && 1 === substr_count($columns, 'class="uniblocks-footer__menu"') && 2 === substr_count($columns, 'class="uniblocks-footer__group"') && false === strpos($columns, 'uniblocks-footer__bottom') && false === strpos($columns, 'class="uniblocks-footer__column"'));
check('footer columns: the brand column holds the logo, the text and the social icons in that order', isset($about[1]) && str_contains($about[1], 'uniblocks-footer__brand') && str_contains($about[1], 'uniblocks-footer__text') && str_contains($about[1], 'uniblocks-footer__social') && strpos($about[1], '__brand') < strpos($about[1], '__text') && strpos($about[1], '__text') < strpos($about[1], '__social') && str_contains($columns, '<div class="uniblocks-footer__social"><ul class="uniblocks-social-icons'));
check('footer columns: the menu column pairs both groups, each with its heading and links', preg_match('#__menu">(.*?)\t\t<div class="uniblocks-footer__newsletter">#s', $columns, $menu) && 2 === substr_count($menu[1], '<h2 class="uniblocks-footer__heading">') && 2 === substr_count($menu[1], '<ul class="uniblocks-footer__links" role="list">'));
preg_match('#__newsletter">(.*?)\t\t</div>#s', $columns, $newsletter);
check('footer columns: the newsletter keeps its title, text and field; the copyright sits after it, outside the hideable block', isset($newsletter[1]) && str_contains($newsletter[1], '__heading') && str_contains($newsletter[1], '__text') && str_contains($newsletter[1], '__field') && !str_contains($newsletter[1], '__copyright') && str_contains($columns, '<p class="uniblocks-footer__copyright">') && strpos($columns, '__newsletter') < strpos($columns, '__copyright'));

// Classic is unchanged: the default output is the classic variant, byte for byte.
check('footer classic: the default output is the classic variant, byte for byte', $html === $render(array('variant' => 'classic')) && false === strpos($html, '--columns') && false === strpos($html, '__menu') && false === strpos($html, '__group') && false === strpos($html, '__social'));

// Nothing to show.
check('footer: nothing set renders nothing', '' === $render($empty) && '' === $render(array('variant' => 'columns') + $empty) && '' !== $render(array('copyright' => 'C') + $empty));

// Hostile input.
$html = $render(array('brand' => '<script>alert(1)</script>', 'text' => '" onclick="x', 'placeholder' => '"><img src=x onerror=alert(2)>', 'buttonLabel' => '<b>Go</b>', 'copyright' => '<script>', 'firstLinks' => array(array('label' => '<i>x</i>', 'link' => '" onmouseover="x'))));
check('footer hostile: no script tag, event handler attribute or markup from the values reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick="') && false === strpos($html, '<img') && false === strpos($html, 'onmouseover="') && false === strpos($html, '<b>') && false === strpos($html, '<i>'));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('footer: rendering enqueues the footer style and the social icons style, and no script', in_array(array('uniblocks-footer'), $GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array(), true) && in_array(array('uniblocks-social-icons'), $GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array(), true) && empty($GLOBALS['uniblocks_calls']['wp_enqueue_script']));
