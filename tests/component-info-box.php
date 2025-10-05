<?php
/**
 * Info box component tests: the rendered HTML for the defaults, each kind of
 * media, the two link placements, the title tag, the alignment, the style
 * properties (accent colour, icon size), nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$src    = 'https://example.test/a.jpg';
$to     = 'https://example.test/go';
$star   = Icons::svg('star', 'uniblocks-info-box__icon');
$img    = '<img src="' . $src . '" alt="" class="uniblocks-info-box__image" loading="lazy">';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('info-box', $raw, $attrs);
$box    = static fn(string $inner, string $attrs = 'class="uniblocks-info-box uniblocks-info-box--center"') => "<div $attrs>\n$inner</div>\n";
$media  = static fn(string $html) => "\t<div class=\"uniblocks-info-box__media\">$html</div>\n";
$title  = static fn(string $html = 'Info box title', string $tag = 'h3') => "\t<$tag class=\"uniblocks-info-box__title\">$html</$tag>\n";
$text   = static fn(string $html = '<p>Describe the feature or service here.</p>') => "\t<div class=\"uniblocks-info-box__text\">$html\n</div>\n";
$more   = static fn(string $label, string $attrs) => "\t<a class=\"uniblocks-info-box__link\" $attrs>$label</a>\n";
$none   = array('media' => 'none');
$empty  = array('media' => 'none', 'title' => '', 'text' => '');

// Render with `wp_get_attachment_image()` answering $markup; returns the HTML and the calls made to it.
$library = static function (array $raw, string $markup) use ($render): array {
	$GLOBALS['uniblocks_calls']            = array();
	$GLOBALS['uniblocks_attachment_image'] = $markup;
	$html = $render($raw);
	$GLOBALS['uniblocks_attachment_image'] = '';
	return array($html, $GLOBALS['uniblocks_calls']['wp_get_attachment_image'] ?? array());
};

// Definition.
$def = Registry::get('info-box');
check('info box: the variant and the icon shape are appended after the icon size, with their options', array('media', 'icon', 'image', 'title', 'titleTag', 'titleColor', 'titleWeight', 'titleLineHeight', 'titleGap', 'titleSize', 'text', 'textColor', 'textSize', 'link', 'linkLabel', 'alignment', 'accentColor', 'iconSize', 'variant', 'iconShape', 'iconPadding', 'iconBorderWidth', 'iconBorderColor', 'backgroundColor', 'imageHeight', 'tilePadding', 'textMobile', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('plain', 'card', 'feature', 'tile') === array_keys($def['properties']['variant']['options']) && array('plain', 'circle') === array_keys($def['properties']['iconShape']['options']) && 'plain' === $def['properties']['variant']['default'] && 'plain' === $def['properties']['iconShape']['default'] && '1.4.0' === $def['version']);
check('info box: the title controls inherit by default and the weight and the line height are class selects without a variable', 'select' === $def['properties']['titleWeight']['type'] && array('inherit', 400, 500, 600) === array_keys($def['properties']['titleWeight']['options']) && 'inherit' === $def['properties']['titleWeight']['default'] && !isset($def['properties']['titleWeight']['cssVar']) && array('inherit', '1.2', '1.3', '1.4') === array_keys($def['properties']['titleLineHeight']['options']) && 'inherit' === $def['properties']['titleLineHeight']['default'] && !isset($def['properties']['titleLineHeight']['cssVar']));
check('info box: the title colour and the title gap feed their own variables, the gap without a default', 'color' === $def['properties']['titleColor']['type'] && '--uniblocks-info-box-title-color' === $def['properties']['titleColor']['cssVar'] && '' === $def['properties']['titleColor']['default'] && 'number' === $def['properties']['titleGap']['type'] && '--uniblocks-info-box-title-gap' === $def['properties']['titleGap']['cssVar'] && array(0, 4, 8, 12, 16) === $def['properties']['titleGap']['presets'] && !isset($def['properties']['titleGap']['default']));

// Defaults.
$html = $render();
check('info box defaults: the star icon, the title in <h3> and the text, centred', $box($media($star) . $title() . $text()) === $html && '' !== $star);
check('info box defaults: one inline svg, no link and no style attribute', 1 === substr_count($html, '<svg class="uniblocks-icon uniblocks-info-box__icon" ') && false === strpos($html, '<a') && false === strpos($html, 'style='));
check('info box: the same input renders the same HTML', $html === $render());
check('info box: the default render still equals the render baseline', $html === (string) file_get_contents(__DIR__ . '/fixtures/render-baseline/info-box-default.html'));

// Card title size: a style number without a default, so a box that sets none keeps the 24 px of the card stylesheet.
$size = $def['properties']['titleSize'] ?? array();
check('info box: the title size is a pixel number with the 15, 17, 18 and 24 presets, its own variable and no default', 'number' === ($size['type'] ?? '') && 'px' === ($size['unit'] ?? '') && array(15, 17, 18, 24) === ($size['presets'] ?? null) && '--uniblocks-info-box-title-size' === ($size['cssVar'] ?? '') && !isset($size['default']) && str_contains((string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/style.css'), "info-box--card .uniblocks-info-box__title {\n\tfont-size: var(--uniblocks-info-box-title-size, 24px);"));
check('info box: a card with title size 18 prints the variable at 18 px on the root', str_contains($render(array('variant' => 'card', 'titleSize' => 18)), 'style="--uniblocks-info-box-title-size:18px"') && !str_contains($render(array('variant' => 'card')), '--uniblocks-info-box-title-size'));
check('info box: a mobile title size of 18 reads 18 px in the phone rule', str_contains(\Uniblocks\Engine\Responsive::component_css('info-box', array('titleSize' => array('mobile' => 18))), '--uniblocks-info-box-title-size:18px'));

// Media.
check('info box: media none shows no media element', $box($title() . $text()) === $render($none));
check('info box: another icon of the library is printed as its inline svg', $box($media(Icons::svg('heart', 'uniblocks-info-box__icon')) . $title() . $text()) === $render(array('icon' => 'heart')) && $box($media(Icons::svg('brand-facebook', 'uniblocks-info-box__icon')) . $title() . $text()) === $render(array('icon' => 'brand-facebook')));
check('info box: an unknown icon name falls back to the default icon', array() === array_filter(array('no-such-icon', 'Heart', '../icons', '<svg onload=alert(1)>', array('heart'), 5), static fn($icon) => $html !== $render(array('icon' => $icon))));
check('info box: an emptied icon shows no media element', $box($title() . $text()) === $render(array('icon' => '')));
check('info box: media icon ignores the image', $html === $render(array('image' => $src)));
check('info box: media image with a URL image is one lazy <img> with an empty alt', $box($media($img) . $title() . $text()) === $render(array('media' => 'image', 'image' => $src)) && $box($media($img) . $title() . $text()) === $render(array('media' => 'image', 'image' => array('id' => 0, 'url' => $src, 'alt' => 'Stored'), 'icon' => 'heart')));
check('info box: media image without an image shows no media element', $box($title() . $text()) === $render(array('media' => 'image')) && $box($title() . $text()) === $render(array('media' => 'image', 'image' => 'javascript:alert(1)')));
$lib = '<img width="300" height="200" src="https://example.test/lib-300.jpg" class="uniblocks-info-box__image" alt="From the library">';
check('info box: a media library image prints the WordPress markup in the medium size, with the alt text of the library', array($box($media($lib) . $title() . $text()), array(array(7, 'medium', false, array('class' => 'uniblocks-info-box__image')))) === $library(array('media' => 'image', 'image' => array('id' => 7, 'url' => $src, 'alt' => 'Stored')), $lib));
check('info box: media icon and none do not ask the media library', array() === $library(array('image' => array('id' => 7)), $lib)[1] && array() === $library($none + array('image' => array('id' => 7)), $lib)[1]);
check('info box: an unlisted media value falls back to the icon', $html === $render(array('media' => 'video')) && $html === $render(array('media' => array('image'))));

// Link.
check('info box: a link without a label makes the title the link', $box($title('<a href="' . $to . '">Info box title</a>') . $text()) === $render($none + array('link' => array('url' => $to))) && $box($title('<a href="' . $to . '">Info box title</a>') . $text()) === $render($none + array('link' => $to)));
check('info box: a link with a label leaves the title plain and adds a link after the text', $box($title() . $text() . $more('Learn more', 'href="' . $to . '"')) === $render($none + array('link' => $to, 'linkLabel' => 'Learn more')));
check('info box: the linked title carries target and rel', $box($title('<a href="' . $to . '" target="_blank" rel="noopener nofollow">Info box title</a>') . $text()) === $render($none + array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => true))));
check('info box: the separate link carries target and rel', $box($title() . $text() . $more('Learn more', 'href="' . $to . '" target="_blank" rel="noopener"')) === $render($none + array('link' => array('url' => $to, 'newTab' => 'yes'), 'linkLabel' => 'Learn more')));
check('info box: a label without a link URL adds no link', $box($title() . $text()) === $render($none + array('linkLabel' => 'Learn more')) && $box($title() . $text()) === $render($none + array('link' => array('url' => '', 'newTab' => true), 'linkLabel' => 'Learn more')));
check('info box: a script link adds no link, with or without a label', $box($title() . $text()) === $render($none + array('link' => 'javascript:alert(1)')) && $box($title() . $text()) === $render($none + array('link' => 'javascript:alert(1)', 'linkLabel' => 'Learn more')));
check('info box: a blank label counts as no label', $box($title('<a href="' . $to . '">Info box title</a>') . $text()) === $render($none + array('link' => $to, 'linkLabel' => "  \n ")));
check('info box: a link without a label and without a title adds no link', $box($text()) === $render($none + array('link' => $to, 'title' => '')));
check('info box: the separate link follows the title when there is no text', $box($title() . $more('0', 'href="' . $to . '"')) === $render($none + array('link' => $to, 'linkLabel' => '0', 'text' => '')));
check('info box: the link URL is escaped', false !== strpos($render($none + array('link' => $to . '?a=1&b=2')), '<a href="' . $to . '?a=1&#038;b=2">'));

// Title, title tag and text.
check('info box: every listed title tag renders', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $box($title('A', $tag) . $text()) !== $render($none + array('title' => 'A', 'titleTag' => $tag))));
check('info box: an unlisted title tag falls back to <h3>', array() === array_filter(array('script', 'H2', 'h2 onclick=alert(1)', 'h2><i onclick=x', array('h2')), static fn($tag) => $box($title() . $text()) !== $render($none + array('titleTag' => $tag))));
check('info box: an empty title prints no title element', $box($media($star) . $text()) === $render(array('title' => '')) && $box($media($star) . $text()) === $render(array('title' => "  \n ")));
check('info box: an empty text prints no text element', $box($media($star) . $title()) === $render(array('text' => '')) && $box($media($star) . $title()) === $render(array('text' => "  \n ")));
check('info box: the text goes through wpautop and keeps post markup', $box($title() . $text("<p>One <b>bold</b><br />\nline</p>\n<p>Two</p>")) === $render($none + array('text' => "One <b>bold</b>\nline\n\nTwo")));
check('info box: a title of 0 and a text of 0 are printed', $box($title('0') . $text('<p>0</p>')) === $render($none + array('title' => '0', 'text' => '0')));

// Alignment and accent colour.
check('info box: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--' . $side . '"') !== $render($none + array('alignment' => $side))));
check('info box: an unlisted alignment falls back to center', array() === array_filter(array('justify', 'LEFT', 'left" onclick="x', array('left')), static fn($side) => $box($title() . $text()) !== $render($none + array('alignment' => $side))));
check('info box: an accent colour becomes the --uniblocks-accent variable on the root', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-accent:#16a34a"') === $render($none + array('accentColor' => '#16a34a')) && 0 === strpos($render(array('accentColor' => '#ABC', 'alignment' => 'right')), '<div class="uniblocks-info-box uniblocks-info-box--right" style="--uniblocks-accent:#ABC">' . "\n"));
check('info box: no accent colour, an emptied and an invalid one add no style attribute', array() === array_filter(array(array(), array('accentColor' => ''), array('accentColor' => 'red'), array('accentColor' => '#fff;color:red'), array('accentColor' => '#fff" onmouseover="x'), array('accentColor' => array('#fff'))), static fn($raw) => $box($title() . $text()) !== $render($none + $raw)));
check('info box: the class and the style join the ones the root attributes already carry', $box($title() . $text(), 'class="uniblocks-info-box wp-block-test uniblocks-info-box--left" style="color:red;--uniblocks-accent:#fff" id="x"') === $render($none + array('alignment' => 'left', 'accentColor' => '#fff'), 'class="uniblocks-info-box wp-block-test" style="color:red;" id="x"'));
check('info box: an icon size becomes the --uniblocks-info-box-icon-size variable in pixels', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-icon-size:64px"') === $render($none + array('iconSize' => 64)) && $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-icon-size:64.5px"') === $render($none + array('iconSize' => '64.5')));
check('info box: an out-of-range icon size is clamped', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-icon-size:16px"') === $render($none + array('iconSize' => 0)) && $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-icon-size:200px"') === $render($none + array('iconSize' => 999)));
check('info box: no icon size, an emptied one and one that is not a number add no style attribute', array() === array_filter(array(array('iconSize' => null), array('iconSize' => ''), array('iconSize' => 'big'), array('iconSize' => array(64)), array('iconSize' => '64px;color:red')), static fn($raw) => $box($title() . $text()) !== $render($none + $raw)));
check('info box: the accent colour and the icon size share one style attribute, in definition order', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--left" style="--uniblocks-accent:#16a34a;--uniblocks-info-box-icon-size:64px"') === $render($none + array('iconSize' => 64, 'alignment' => 'left', 'accentColor' => '#16a34a')));
check('info box: with native style the colour and the size are left to the builder', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--left"') === Renderer::render('info-box', $none + array('iconSize' => 64, 'alignment' => 'left', 'accentColor' => '#16a34a'), '', true));
check('info box: the template prints no variable itself and the stylesheet reads both', false === strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/render.php'), '--uniblocks-') && false !== strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/style.css'), 'font-size: var(--uniblocks-info-box-icon-size, var(--uniblocks-icon-size, 3rem));') && false !== strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/style.css'), 'color: var(--uniblocks-accent, currentColor);'));
check('info box: a root style stays untouched without an accent colour', $box($title() . $text(), 'class="x uniblocks-info-box--center" style="color:red;"') === $render($none, 'class="x" style="color:red;"'));

// Title typography.
check('info box: every title weight adds its class after the alignment, inherit and an unlisted one add none', array() === array_filter(array('400', '500', '600'), static fn($weight) => $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--tw-' . $weight . '"') !== $render($none + array('titleWeight' => $weight))) && $render($none) === $render($none + array('titleWeight' => 'inherit')) && $render($none) === $render($none + array('titleWeight' => '700')));
check('info box: every title line height adds its class after the weight', array() === array_filter(array('1.2', '1.3', '1.4'), static fn($lh) => $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--tlh-' . str_replace('.', '', $lh) . '"') !== $render($none + array('titleLineHeight' => $lh))) && $render($none) === $render($none + array('titleLineHeight' => 'inherit')) && $render($none) === $render($none + array('titleLineHeight' => '1.1')));
check('info box: the title colour adds its class and its variable, only when it is set', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--title-custom" style="--uniblocks-info-box-title-color:#1d1d1d"') === $render($none + array('titleColor' => '#1d1d1d')) && $render($none) === $render($none + array('titleColor' => '')) && $render($none) === $render($none + array('titleColor' => 'red')));
check('info box: the title gap becomes the --uniblocks-info-box-title-gap variable in pixels and 0 is a value', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-title-gap:8px"') === $render($none + array('titleGap' => 8)) && $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-info-box-title-gap:0px"') === $render($none + array('titleGap' => 0)));
check('info box: no title gap, an emptied one and one that is not a number add no style attribute', array() === array_filter(array(array('titleGap' => null), array('titleGap' => ''), array('titleGap' => 'gappy'), array('titleGap' => array(8)), array('titleGap' => '8px;color:red')), static fn($raw) => $render($none) !== $render($none + $raw)));
check('info box: the title controls share one style attribute and one class list in definition order', $box($title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--tw-600 uniblocks-info-box--tlh-13 uniblocks-info-box--title-custom" style="--uniblocks-info-box-title-color:#1d1d1d;--uniblocks-info-box-title-gap:8px;--uniblocks-accent:#16a34a;--uniblocks-info-box-icon-size:64px"') === $render($none + array('iconSize' => 64, 'accentColor' => '#16a34a', 'titleGap' => 8, 'titleColor' => '#1d1d1d', 'titleLineHeight' => '1.3', 'titleWeight' => '600')));

// Variants and icon shape.
$ring = Icons::svg('star', 'uniblocks-info-box__icon uniblocks-info-box__icon--circle');
check('info box: the card and feature variants add their modifier after the alignment', $box($media($star) . $title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--card"') === $render(array('variant' => 'card')) && $box($media($star) . $title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--feature"') === $render(array('variant' => 'feature')));
check('info box: the plain variant and an unlisted one add no modifier', $html === $render(array('variant' => 'plain')) && $html === $render(array('variant' => 'grid')));
check('info box: the circle icon shape puts its modifier on the media icon', $box($media($ring) . $title() . $text()) === $render(array('iconShape' => 'circle')) && $box($media($ring) . $title() . $text(), 'class="uniblocks-info-box uniblocks-info-box--center uniblocks-info-box--card"') === $render(array('iconShape' => 'circle', 'variant' => 'card')));
check('info box: the circle icon shape leaves an image and an unlisted shape alone', false === strpos($render(array('media' => 'image', 'image' => $src, 'iconShape' => 'circle')), '__icon--circle') && $html === $render(array('iconShape' => 'round')));
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/style.css');
check('info box: the card variant has its background, padding, radius and gap', false !== strpos($css, ".uniblocks-info-box--card {\n\tbackground: #FAFAFA;\n\tpadding: 50px;\n\tborder-radius: 24px;\n\tgap: 24px;\n}"));
check('info box: the card variant draws its icon at 36 pixels', false !== strpos($css, ".uniblocks-info-box--card .uniblocks-info-box__icon {\n\tfont-size: 36px;\n}"));
check('info box: the feature variant has its background, padding, radius and full-width image', false !== strpos($css, ".uniblocks-info-box--feature {\n\tbackground: #FAFAFA;\n\tpadding: 40px;\n\tborder-radius: 32px;\n}") && false !== strpos($css, ".uniblocks-info-box--feature .uniblocks-info-box__image {\n\twidth: 100%;\n\tborder-radius: 20px;\n\tobject-fit: cover;\n}"));
check('info box: the variants set their title and text sizes with two component classes', false !== strpos($css, ".uniblocks-info-box--card .uniblocks-info-box__title {\n\tfont-size: var(--uniblocks-info-box-title-size, 24px);\n\tfont-weight: 600;\n\tline-height: 1.4;\n}") && false !== strpos($css, ".uniblocks-info-box--feature .uniblocks-info-box__title {\n\tfont-size: 28px;\n\tfont-weight: 500;\n\tline-height: 1.2;\n}") && false !== strpos($css, ".uniblocks-info-box--card .uniblocks-info-box__text {\n\tfont-size: var(--uniblocks-info-box-text-size, 16px);\n\tline-height: 1.7;\n}") && false !== strpos($css, ".uniblocks-info-box--feature .uniblocks-info-box__text {\n\tfont-size: var(--uniblocks-info-box-text-size, 18px);\n\tline-height: 1.7;\n}"));
check('info box: the circle icon shape draws a round accent badge and the icon stays 1em', false !== strpos($css, ".uniblocks-info-box__icon--circle {\n\tbackground: var(--uniblocks-accent, #5EA977);\n\tcolor: #fff;\n\tpadding: var(--uniblocks-info-box-icon-padding, 16px);\n\tborder-radius: 999px;\n\tbox-sizing: content-box;\n}"));
check('info box: the circle badge is written with two component classes, so a builder reset such as Beaver Builder\'s `.fl-builder-content * {box-sizing: border-box}` (0,1,0, loaded later) cannot shrink the icon inside its padding', 1 === preg_match('/\n\.uniblocks-info-box \.uniblocks-info-box__icon--circle \{\n[^}]*\tbox-sizing: content-box;/', $css) && 0 === preg_match('/\n\.uniblocks-info-box__icon--circle \{/', $css));
check('info box: the title takes the gap under it, with 0 as the fallback, and the colour only when one is chosen', false !== strpos($css, ".uniblocks-info-box__title {\n\tmargin: 0 0 var(--uniblocks-info-box-title-gap, 0);\n}") && false !== strpos($css, ".uniblocks-info-box--title-custom .uniblocks-info-box__title {\n\tcolor: var(--uniblocks-info-box-title-color, inherit);\n}"));
check('info box: every title weight and line height sets the title with two component classes, after the variants', array() === array_filter(array(400, 500, 600), static fn($weight) => false === strpos($css, "\n.uniblocks-info-box--tw-$weight .uniblocks-info-box__title {\n\tfont-weight: $weight;\n}\n")) && array() === array_filter(array('1.2', '1.3', '1.4'), static fn($lh) => false === strpos($css, "\n.uniblocks-info-box--tlh-" . str_replace('.', '', $lh) . " .uniblocks-info-box__title {\n\tline-height: $lh;\n}\n")) && strpos($css, '.uniblocks-info-box--tw-400 ') > strpos($css, '.uniblocks-info-box--feature .uniblocks-info-box__title'));

// Nothing to show.
check('info box: no media, no title and no text render nothing', '' === $render($empty));
check('info box: a link, a label, an alignment and a colour alone render nothing', '' === $render($empty + array('link' => $to, 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a')));
check('info box: an emptied icon or a missing image with no title and no text render nothing', '' === $render(array('icon' => '', 'title' => '', 'text' => '')) && '' === $render(array('media' => 'image', 'title' => '', 'text' => " \n ")) && '' === $render(array('media' => 'image', 'image' => array('id' => 7), 'title' => '', 'text' => '')));
check('info box: the media alone, the title alone and the text alone render', $box($media($star)) === $render(array('title' => '', 'text' => '')) && $box($title('A')) === $render($none + array('title' => 'A', 'text' => '')) && $box($text('<p>B</p>')) === $render($none + array('title' => '', 'text' => 'B')));

// Everything at once.
check('info box: icon, title, text, labelled link, alignment and accent colour', $box($media(Icons::svg('heart', 'uniblocks-info-box__icon')) . $title('Fast setup') . $text('<p>Ready in minutes.</p>') . $more('Learn more', 'href="https://example.com/go"'), 'class="uniblocks-info-box uniblocks-info-box--left" style="--uniblocks-accent:#16a34a"') === $render(array('icon' => 'heart', 'title' => 'Fast setup', 'text' => 'Ready in minutes.', 'link' => array('url' => 'https://example.com/go'), 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a')));

// Hostile input.
$html = $render(array('icon' => '"><script>alert(1)</script>', 'title' => '<script>alert(2)</script><b>Bold</b> & "quoted"', 'titleTag' => 'script', 'titleColor' => 'red;background:url(x)', 'titleWeight' => '600" onclick="x', 'titleLineHeight' => '1.2;color:red', 'titleGap' => '8px" onclick="x', 'text' => '<script>x</script><b>ok</b><img src="x.png" onerror="alert(4)"><a href="javascript:alert(5)">x</a>', 'link' => $to, 'linkLabel' => '"><img src=x onerror=alert(6)> & \'more\'', 'alignment' => '"><script>', 'accentColor' => 'red;background:url(x)'));
check('info box hostile: no script tag, event handler or script protocol reaches the output', false === stripos($html, '<script') && false === stripos($html, 'onerror') && false === stripos($html, 'javascript:'));
check('info box hostile: markup in the title is dropped and the rest is escaped', false !== strpos($html, $title('Bold &amp; &quot;quoted&quot;')));
check('info box hostile: safe markup in the text is kept', false !== strpos($html, '<p><b>ok</b><img src="x.png"><a '));
check('info box hostile: markup in the link label is dropped and the rest is escaped', false !== strpos($html, $more('&quot;&gt; &amp; &#039;more&#039;', 'href="' . $to . '"')));
check('info box hostile: the icon, the alignment and the colour fall back', 0 === strpos($html, '<div class="uniblocks-info-box uniblocks-info-box--center">' . "\n" . $media($star) . "\t<h3 "));
check('info box hostile: a hostile title cannot break out of the title link', $box($title('<a href="' . $to . '">&quot;&gt;</a>') . $text()) === $render($none + array('link' => $to, 'title' => '"><img src=x onerror=alert(1)>')));
check('info box hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<div class="uniblocks-info-box uniblocks-info-box--center">\n\t<h3 class="uniblocks-info-box__title"><a href="[^" <>]+">Info box title</a></h3>\n@', $render($none + array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@\n\t<a class="uniblocks-info-box__link" href="[^" <>]+">More</a>\n</div>\n$@', $render($none + array('link' => $to . '" onclick="alert(1)', 'linkLabel' => 'More'))));
check('info box hostile: an image URL cannot break out of its attribute', 1 === preg_match('@^<div class="uniblocks-info-box uniblocks-info-box--center">\n\t<div class="uniblocks-info-box__media"><img src="[^" <>]+" alt="" class="uniblocks-info-box__image" loading="lazy"></div>\n@', $render(array('media' => 'image', 'image' => $src . '" onerror="alert(1)'))));
check('info box hostile: wrong types everywhere render the defaults', $render() === $render(array('media' => array('none'), 'icon' => new stdClass(), 'image' => 5, 'title' => array('x'), 'titleTag' => array('h2'), 'titleColor' => array('#fff'), 'titleWeight' => array('600'), 'titleLineHeight' => array('1.2'), 'titleGap' => array(8), 'text' => array('x'), 'link' => true, 'linkLabel' => array('x'), 'alignment' => array('left'), 'accentColor' => array('#fff'), 'iconSize' => array(64))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('info box: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-info-box'))) === $GLOBALS['uniblocks_calls']);
