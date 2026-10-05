<?php
/**
 * Testimonial component tests: the definition, the rendered HTML for the
 * defaults, the quote, the name, the role and the photo, the star rating it
 * takes from the Star rating component, the alignment, the card variant, the
 * author-first order, the style properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$said    = 'This is exactly what we were looking for. Clear, fast and easy to work with.';
$root    = 'class="uniblocks-testimonial uniblocks-testimonial--left"';
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('testimonial', $raw, $attrs);
$rated   = static fn($rating = 5, string $side = 'left') => Renderer::render('star-rating', array('rating' => $rating, 'max' => 5, 'alignment' => $side));
$quote   = static fn(string $html = '') => "\t<blockquote class=\"uniblocks-testimonial__quote\">" . ($html ?: "<p>$said</p>\n") . "</blockquote>\n";
$meta    = static fn(string $name = 'Jane Doe', string $role = 'Founder, Example Co.') => '<span class="uniblocks-testimonial__meta">' . ('' === $name ? '' : '<span class="uniblocks-testimonial__name">' . $name . '</span>') . ('' === $role ? '' : '<span class="uniblocks-testimonial__role">' . $role . '</span>') . '</span>';
$caption = static fn(string $inner) => "\t<figcaption class=\"uniblocks-testimonial__author\">" . $inner . "</figcaption>\n";
$figure  = static fn(string $inner, string $attrs = '') => '<figure ' . ($attrs ?: $root) . ">\n" . $inner . "</figure>\n";
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/testimonial/' . $file);

// Definition.
$def = Registry::get('testimonial');
check('testimonial: the definition loads with its properties in order', is_array($def) && array('quote', 'author', 'role', 'photo', 'rating', 'alignment', 'backgroundColor', 'textColor', 'nameColor', 'roleColor', 'starColor', 'photoSize', 'variant', 'order', 'quoteSize', 'roleSize', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('testimonial: the style properties feed their variables, the star colour that of the Star rating component', array('backgroundColor' => '--uniblocks-testimonial-bg', 'textColor' => '--uniblocks-testimonial-color', 'nameColor' => '--uniblocks-testimonial-name-color', 'roleColor' => '--uniblocks-testimonial-role-color', 'starColor' => '--uniblocks-star-rating-color', 'photoSize' => '--uniblocks-testimonial-photo-size', 'quoteSize' => '--uniblocks-testimonial-quote-size', 'roleSize' => '--uniblocks-testimonial-role-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && $def['properties']['starColor']['cssVar'] === Registry::get('star-rating')['properties']['starColor']['cssVar']);
check('testimonial: the card variant, the order and the two sizes are appended after the photo size, with their options and presets', array('plain', 'card') === array_keys($def['properties']['variant']['options']) && 'plain' === $def['properties']['variant']['default'] && array('quote-first', 'author-first') === array_keys($def['properties']['order']['options']) && 'quote-first' === $def['properties']['order']['default'] && array(16, 18, 20) === $def['properties']['quoteSize']['presets'] && array(14, 16) === $def['properties']['roleSize']['presets'] && array(40, 48, 60, 72) === $def['properties']['photoSize']['presets'] && '1.2.0' === $def['version']);
check('testimonial: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);

// Defaults.
$html = $render();
check('testimonial defaults: a figure with five stars, the quote, and the name and the role in its caption', $figure($rated() . $quote() . $caption($meta())) === $html && false !== strpos($html, 'aria-label="Rated 5 out of 5"'));
check('testimonial defaults: no photo and no style attribute', false === strpos($html, '<img') && false === strpos($html, 'style='));
check('testimonial: the same input renders the same HTML', $html === $render());
check('testimonial defaults: the plain variant and the quote-first order render the HTML of the two defaults', $html === $render(array('variant' => 'plain', 'order' => 'quote-first')) && false === strpos($html, '--card'));

// Quote.
check('testimonial: the quote keeps its paragraphs and its inline markup', $figure($rated() . $quote("<p>Line one</p>\n<p>Line <em>two</em></p>\n") . $caption($meta())) === $render(array('quote' => "Line one\n\nLine <em>two</em>")));
check('testimonial: without a quote nothing is rendered', '' === $render(array('quote' => '')) && '' === $render(array('quote' => " \n ")) && '' === $render(array('quote' => '', 'author' => 'A', 'role' => 'B', 'photo' => 'https://example.test/p.jpg', 'rating' => 5)));

// Name, role and photo.
check('testimonial: the name and the role are printed as text, each on its own', $figure($rated() . $quote() . $caption($meta('A &amp; B', ''))) === $render(array('author' => 'A & B', 'role' => '')) && $figure($rated() . $quote() . $caption($meta('', 'CEO'))) === $render(array('author' => '', 'role' => 'CEO')));
check('testimonial: without a name, a role and a photo there is no caption', $figure($rated() . $quote()) === $render(array('author' => '', 'role' => '')));
check('testimonial: a photo by URL comes before the name, with an empty alt text', $figure($rated() . $quote() . $caption('<img src="https://example.test/p.jpg" alt="" class="uniblocks-testimonial__photo" loading="lazy">' . $meta())) === $render(array('photo' => array('url' => 'https://example.test/p.jpg', 'alt' => 'Ignored'))) && $figure($rated() . $quote() . $caption('<img src="https://example.test/p.jpg" alt="" class="uniblocks-testimonial__photo" loading="lazy">')) === $render(array('photo' => 'https://example.test/p.jpg', 'author' => '', 'role' => '')));
$GLOBALS['uniblocks_calls']            = array();
$GLOBALS['uniblocks_attachment_image'] = '<img src="lib.jpg" alt="From the library" class="uniblocks-testimonial__photo">';
$html = $render(array('photo' => array('id' => 7, 'url' => 'https://example.test/p.jpg')));
$GLOBALS['uniblocks_attachment_image'] = '';
check('testimonial: a media library photo is the thumbnail of the library, with the alt text of the library', $figure($rated() . $quote() . $caption('<img src="lib.jpg" alt="From the library" class="uniblocks-testimonial__photo">' . $meta())) === $html && array(array(7, 'thumbnail', false, array('class' => 'uniblocks-testimonial__photo'))) === $GLOBALS['uniblocks_calls']['wp_get_attachment_image']);

// Rating.
check('testimonial: the stars are the markup of the Star rating component, rounded to a half', $figure($rated(3.5) . $quote() . $caption($meta())) === $render(array('rating' => 3.5)) && false !== strpos($rated(3.5), 'uniblocks-star-rating__half') && $figure($rated(1) . $quote() . $caption($meta())) === $render(array('rating' => '1')));
check('testimonial: a rating of zero shows no stars, and one above five is five', $figure($quote() . $caption($meta())) === $render(array('rating' => 0)) && $figure($quote() . $caption($meta())) === $render(array('rating' => -3)) && $render() === $render(array('rating' => 12)));

// Alignment.
check('testimonial: every alignment has its class modifier, on the stars too', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $figure($rated(5, $side) . $quote() . $caption($meta()), 'class="uniblocks-testimonial uniblocks-testimonial--' . $side . '"') !== $render(array('alignment' => $side))));
check('testimonial: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $render() !== $render(array('alignment' => $side))));
check('testimonial: the stylesheet has a rule for every alignment', array() === array_filter(array('left', 'center', 'right'), static fn($side) => false === strpos($files('style.css'), "\n.uniblocks-testimonial--$side {\n")));

// Variant and order.
check('testimonial: the card variant adds its modifier after the alignment, the plain and an unlisted one add none', $figure($rated() . $quote() . $caption($meta()), 'class="uniblocks-testimonial uniblocks-testimonial--left uniblocks-testimonial--card uniblocks-testimonial--quote-first"') === $render(array('variant' => 'card')) && $render() === $render(array('variant' => 'plain')) && $render() === $render(array('variant' => 'panel')));
check('testimonial: the card variant keeps the alignment and the author-first order', $figure($caption($meta()) . $quote() . $rated(5, 'center'), 'class="uniblocks-testimonial uniblocks-testimonial--center uniblocks-testimonial--card uniblocks-testimonial--author-first"') === $render(array('variant' => 'card', 'order' => 'author-first', 'alignment' => 'center')));
check('testimonial: the card order modifier names the normalized order and the plain variant carries none', false !== strpos($render(array('variant' => 'card')), 'uniblocks-testimonial--quote-first') && false !== strpos($render(array('variant' => 'card', 'order' => 'author-first')), 'uniblocks-testimonial--author-first') && false === strpos($render(array('variant' => 'card', 'order' => 'author-first')), 'uniblocks-testimonial--quote-first') && false !== strpos($render(array('variant' => 'card', 'order' => array('quote-first'))), 'uniblocks-testimonial--quote-first') && false === strpos($render(), 'uniblocks-testimonial--quote-first') && false === strpos($render(array('order' => 'author-first')), 'uniblocks-testimonial--author-first'));
check('testimonial: the card surface and the card text read their style variables', $figure($rated() . $quote() . $caption($meta()), 'class="uniblocks-testimonial uniblocks-testimonial--left uniblocks-testimonial--card uniblocks-testimonial--quote-first" style="--uniblocks-testimonial-bg:#fff;--uniblocks-testimonial-color:#111"') === $render(array('variant' => 'card', 'backgroundColor' => '#fff', 'textColor' => '#111')));
$authorRoot = 'class="uniblocks-testimonial uniblocks-testimonial--left"';
check('testimonial: the author-first order prints the author, then the quote, then the stars', $figure($caption($meta()) . $quote() . $rated(), $authorRoot) === $render(array('order' => 'author-first')));
check('testimonial: the author-first order prints the photo and the caption first, and no stars without a rating', $figure($caption('<img src="https://example.test/p.jpg" alt="" class="uniblocks-testimonial__photo" loading="lazy">' . $meta()) . $quote(), $authorRoot) === $render(array('order' => 'author-first', 'rating' => 0, 'photo' => 'https://example.test/p.jpg')));
check('testimonial: the author-first order without an author prints only the quote', $figure($quote(), $authorRoot) === $render(array('order' => 'author-first', 'author' => '', 'role' => '', 'rating' => 0)));
$css = $files('style.css');
check('testimonial: the card variant is a white panel with a 32px padding and a 16px radius, 24px on a phone', false !== strpos($css, ".uniblocks-testimonial.uniblocks-testimonial--card {\n\tbackground: var(--uniblocks-testimonial-bg, #FFFFFF);\n\tcolor: var(--uniblocks-testimonial-color, #0C0E17);\n\tpadding: 32px;\n\tborder-radius: 16px;\n\tgap: 0;\n\t--uniblocks-star-rating-empty: #e7e7e7;\n}") && false !== strpos($css, "@media (max-width: 600px) {\n\t.uniblocks-testimonial.uniblocks-testimonial--card {\n\t\tpadding: 24px;\n\t}\n}"));
check('testimonial: the card author-first author row has its margin, the name its size and colour, the role its variable', false !== strpos($css, ".uniblocks-testimonial--card.uniblocks-testimonial--author-first .uniblocks-testimonial__author {\n\tmargin-bottom: 24px;\n}") && false !== strpos($css, ".uniblocks-testimonial--card .uniblocks-testimonial__name {\n\tcolor: var(--uniblocks-testimonial-name-color, #0B0B0C);\n\tfont-size: 20px;\n\tfont-weight: 600;\n\tline-height: 1.7;\n}") && false !== strpos($css, ".uniblocks-testimonial--card .uniblocks-testimonial__role {\n\tcolor: var(--uniblocks-testimonial-role-color, #5E6075);\n\tfont-size: var(--uniblocks-testimonial-role-size, 16px);\n\tfont-weight: 500;\n\tline-height: 1.7;\n}"));
check('testimonial: the card quote reads its size variable and the author-first stars sit 32px below it', false !== strpos($css, ".uniblocks-testimonial--card .uniblocks-testimonial__quote {\n\tcolor: var(--uniblocks-testimonial-color, #0C0E17);\n\tfont-size: var(--uniblocks-testimonial-quote-size, 18px);\n\tline-height: 1.7;\n}") && false !== strpos($css, ".uniblocks-testimonial--card.uniblocks-testimonial--author-first > .uniblocks-star-rating {\n\tmargin-top: 32px;\n}"));
check('testimonial: the card quote-first stars open the card without the dead space above and with 16px below', false !== strpos($css, ".uniblocks-testimonial--card.uniblocks-testimonial--quote-first > .uniblocks-star-rating {\n\tmargin-top: 0;\n\tmargin-bottom: 16px;\n}") && false === strpos($css, ".uniblocks-testimonial--card > .uniblocks-star-rating {\n\tmargin-top: 32px;\n}"));
check('testimonial: the card photo is 60px through its size variable and keeps the base circle', false !== strpos($css, ".uniblocks-testimonial.uniblocks-testimonial--card .uniblocks-testimonial__photo {\n\twidth: var(--uniblocks-testimonial-photo-size, 60px);\n}") && false !== strpos($css, ".uniblocks-testimonial .uniblocks-testimonial__photo {\n\tflex: none;\n\twidth: var(--uniblocks-testimonial-photo-size, 3rem);\n\tmax-width: 100%;\n\theight: auto;\n\taspect-ratio: 1;\n\tborder-radius: 50%;"));

// Style properties.
check('testimonial: the colours and the photo size become their variables on the root, in definition order', $figure($rated() . $quote() . $caption($meta()), $root . ' style="--uniblocks-testimonial-bg:#fff;--uniblocks-testimonial-color:#111;--uniblocks-star-rating-color:#f00;--uniblocks-testimonial-photo-size:64px"') === $render(array('photoSize' => 64, 'starColor' => '#f00', 'textColor' => '#111', 'backgroundColor' => '#fff')));
check('testimonial: the stars carry no style of their own', false === strpos($rated(), 'style=') && 1 === substr_count($render(array('starColor' => '#f00')), 'style='));
check('testimonial: the quote and the role sizes become their variables after the photo size', $figure($rated() . $quote() . $caption($meta()), $root . ' style="--uniblocks-testimonial-photo-size:64px;--uniblocks-testimonial-quote-size:20px;--uniblocks-testimonial-role-size:14px"') === $render(array('photoSize' => 64, 'quoteSize' => 20, 'roleSize' => 14)) && $figure($rated() . $quote() . $caption($meta()), $root . ' style="--uniblocks-testimonial-quote-size:100px;--uniblocks-testimonial-role-size:0px"') === $render(array('quoteSize' => 999, 'roleSize' => -1)));
check('testimonial: an invalid colour or size adds no style attribute', array() === array_filter(array(array('backgroundColor' => 'red'), array('textColor' => '#fff;color:red'), array('starColor' => array('#000')), array('photoSize' => 'big'), array('quoteSize' => 'big'), array('roleSize' => array(14))), static fn($raw) => $render() !== $render($raw)));
check('testimonial: with native style the variables are left to the builder', $render() === Renderer::render('testimonial', array('backgroundColor' => '#fff', 'photoSize' => 64), '', true));
check('testimonial: the class and the style join the root attributes already there', $figure($rated() . $quote() . $caption($meta()), 'class="uniblocks-testimonial wp-block-test uniblocks-testimonial--left" style="color:red;--uniblocks-testimonial-bg:#000" id="x"') === $render(array('backgroundColor' => '#000'), 'class="uniblocks-testimonial wp-block-test" style="color:red;" id="x"'));
check('testimonial: the template prints no variable itself and the stylesheet reads its own five, without !important and without star internals', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('bg', 'color', 'photo-size', 'quote-size', 'role-size'), static fn($name) => false === strpos($files('style.css'), "var(--uniblocks-testimonial-$name, ")) && false === strpos($files('style.css'), '!important') && false === strpos($files('style.css'), '.uniblocks-star-rating__'));
check('testimonial: the quote, the caption and the photo are styled with two classes and every selector of the stylesheet starts with the root class', array() === array_filter(array('quote', 'author', 'photo'), static fn($part) => false === strpos($files('style.css'), "\n.uniblocks-testimonial .uniblocks-testimonial__$part {\n")) && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-testimonial(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('quote' => '<script>alert(1)</script>Fine <b onclick="alert(2)">text</b>', 'author' => '<script>alert(3)</script><b>Bold</b> & "quoted"', 'role' => '"><img src=x onerror=alert(4)>', 'photo' => 'javascript:alert(5)', 'rating' => '"><script>', 'alignment' => '"><script>', 'backgroundColor' => 'red;background:url(x)', 'textColor' => '#fff" onmouseover="x', 'starColor' => '<i>', 'photoSize' => '1;color:red', 'variant' => 'card" onclick="x', 'order' => array('author-first'), 'quoteSize' => '1;color:red', 'roleSize' => '" onmouseover="x'));
check('testimonial hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onerror') && false === strpos($html, 'onmouseover') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('testimonial hostile: markup in the name and the role is dropped, the rest is escaped, and the other values fall back', $figure($rated() . $quote("<p>Fine <b>text</b></p>\n") . $caption($meta('Bold &amp; &quot;quoted&quot;', '&quot;&gt;'))) === $html);
check('testimonial hostile: a photo URL cannot break out of its attribute', 1 === preg_match('@<img src="[^" <>]+" alt="" class="uniblocks-testimonial__photo" loading="lazy">@', $render(array('photo' => 'https://example.test/p.jpg"><script>alert(1)</script>'))));
check('testimonial hostile: wrong types everywhere render the defaults', $render() === $render(array('quote' => array('x'), 'author' => new stdClass(), 'role' => array('y'), 'photo' => true, 'rating' => array(3), 'alignment' => array('right'), 'backgroundColor' => array('#000'), 'textColor' => new stdClass(), 'starColor' => 5, 'photoSize' => array(1), 'variant' => array('card'), 'order' => new stdClass(), 'quoteSize' => array(18), 'roleSize' => true)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('testimonial: rendering enqueues its style and that of the Star rating component, and no script', array('wp_enqueue_style' => array(array('uniblocks-testimonial'), array('uniblocks-star-rating'))) === $GLOBALS['uniblocks_calls']);
$GLOBALS['uniblocks_calls'] = array();
$render(array('rating' => 0));
check('testimonial: without stars only its own style is enqueued', array('wp_enqueue_style' => array(array('uniblocks-testimonial'))) === $GLOBALS['uniblocks_calls']);
