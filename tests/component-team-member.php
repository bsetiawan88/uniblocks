<?php
/**
 * Team member component tests: the definition, the rendered HTML for the
 * defaults, the photo, the name and its tag, the role and the bio, the social
 * links it takes from the Social icons component, the alignment, the style
 * properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$bio    = 'Jane has led campaigns for brands of every size and still answers every email herself.';
$root   = 'class="uniblocks-team-member uniblocks-team-member--center"';
$three  = array(array('icon' => 'brand-facebook'), array('icon' => 'brand-instagram'), array('icon' => 'brand-x'));
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('team-member', $raw, $attrs);
$links  = static fn(?array $rows = null, string $side = 'center') => Renderer::render('social-icons', array('items' => $rows ?? $three, 'shape' => 'none', 'alignment' => $side));
$photo  = static fn(string $img = '<img src="https://example.test/p.jpg" alt="" class="uniblocks-team-member__photo" loading="lazy">') => "\t$img\n";
$name   = static fn(string $text = 'Jane Doe', string $tag = 'h3') => "\t<$tag class=\"uniblocks-team-member__name\">$text</$tag>\n";
$role   = static fn(string $text = 'Marketing Lead') => "\t<div class=\"uniblocks-team-member__role\">$text</div>\n";
$about  = static fn(string $html = '') => "\t<div class=\"uniblocks-team-member__bio\">" . ($html ?: "<p>$bio</p>\n") . "</div>\n";
$card   = static fn(string $inner, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n" . $inner . "</div>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/team-member/' . $file);
$none   = array('memberName' => '', 'role' => '', 'bio' => '');

// Definition.
$def = Registry::get('team-member');
check('team member: the definition loads with its properties in order, the links with the fields of a Social icons row', is_array($def) && array('photo', 'memberName', 'nameTag', 'role', 'bio', 'socialLinks', 'alignment', 'backgroundColor', 'textColor', 'photoSize', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array_keys(Registry::get('social-icons')['properties']['items']['fields']) === array_keys($def['properties']['socialLinks']['fields']) && $three === $def['properties']['socialLinks']['default']);
check('team member: the style properties feed their variables', array('backgroundColor' => '--uniblocks-team-member-bg', 'textColor' => '--uniblocks-team-member-color', 'photoSize' => '--uniblocks-team-member-photo-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['photoSize']['default']));
check('team member: the definition is a content component for the three builders that requires Social icons', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('social-icons') === $def['requires']);

// Defaults.
$html = $render();
check('team member defaults: a centred card with the name in a heading, the role, the bio and three social links', $card($name() . $role() . $about() . $links()) === $html && 3 === substr_count($html, '<a class="uniblocks-social-icons__link" role="img" aria-label="'));
check('team member defaults: no photo and no style attribute', false === strpos($html, '<img') && false === strpos($html, 'style='));
check('team member: the same input renders the same HTML', $html === $render());

// Photo.
check('team member: a photo by URL comes first, with an empty alt text', $card($photo() . $name() . $role() . $about() . $links()) === $render(array('photo' => array('url' => 'https://example.test/p.jpg', 'alt' => 'Ignored'))) && $card($photo()) === $render(array('photo' => 'https://example.test/p.jpg', 'socialLinks' => array()) + $none));
$GLOBALS['uniblocks_calls']            = array();
$GLOBALS['uniblocks_attachment_image'] = '<img src="lib.jpg" alt="From the library" class="uniblocks-team-member__photo">';
$html = $render(array('photo' => array('id' => 7, 'url' => 'https://example.test/p.jpg')));
$GLOBALS['uniblocks_attachment_image'] = '';
check('team member: a media library photo is the medium size of the library, with the alt text of the library', $card($photo('<img src="lib.jpg" alt="From the library" class="uniblocks-team-member__photo">') . $name() . $role() . $about() . $links()) === $html && array(array(7, 'medium', false, array('class' => 'uniblocks-team-member__photo'))) === $GLOBALS['uniblocks_calls']['wp_get_attachment_image']);

// Name, role and bio.
check('team member: the name takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $card($name('Jane Doe', $tag) . $role() . $about() . $links()) !== $render(array('nameTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('nameTag' => $tag))));
check('team member: the name and the role are printed as text and the bio keeps its paragraphs and its inline markup', $card($name('A &amp; B') . $role('C &amp; D') . $about("<p>One</p>\n<p>Two <em>x</em></p>\n") . $links()) === $render(array('memberName' => 'A & B', 'role' => 'C & D', 'bio' => "One\n\nTwo <em>x</em>")));
check('team member: each part stands alone', $card($name('0') . $links()) === $render(array('memberName' => '0') + $none) && $card($role() . $links()) === $render(array('role' => 'Marketing Lead') + $none) && $card($about() . $links()) === $render(array('bio' => $bio) + $none));
check('team member: without a photo, a name, a role and a bio nothing is rendered', '' === $render($none) && '' === $render(array('memberName' => ' ', 'role' => '', 'bio' => " \n ", 'backgroundColor' => '#000', 'photo' => 'javascript:alert(1)')));

// Social links.
$rows = array(array('icon' => 'brand-github', 'link' => array('url' => 'https://example.test/gh', 'newTab' => true), 'label' => 'Code'), array('icon' => '', 'link' => 'https://example.test/none'));
check('team member: the links are the markup of the Social icons component, without a shape', $card($name() . $role() . $about() . $links($rows)) === $render(array('socialLinks' => $rows)) && false !== strpos($links($rows), '<a class="uniblocks-social-icons__link" href="https://example.test/gh" target="_blank" rel="noopener" aria-label="Code">') && 1 === substr_count($links($rows), '<li') && 0 === strpos($links(), '<ul class="uniblocks-social-icons uniblocks-social-icons--none uniblocks-social-icons--center" role="list">'));
check('team member: without rows, or with rows that have no icon, there is no list', $card($name() . $role() . $about()) === $render(array('socialLinks' => array())) && $card($name() . $role() . $about()) === $render(array('socialLinks' => array(array('icon' => '')))));

// Alignment.
check('team member: every alignment has its class modifier, on the links too', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $card($name() . $role() . $about() . $links(null, $side), 'class="uniblocks-team-member uniblocks-team-member--' . $side . '"') !== $render(array('alignment' => $side))));
check('team member: an unlisted alignment falls back to the centre', array() === array_filter(array('justify', 'LEFT', 'left" onclick="x', array('left')), static fn($side) => $render() !== $render(array('alignment' => $side))));
check('team member: the stylesheet has a rule for every alignment', array() === array_filter(array('left', 'center', 'right'), static fn($side) => false === strpos($files('style.css'), "\n.uniblocks-team-member--$side {\n")));

// Style properties.
check('team member: the colours and the photo size become their variables on the root, in definition order', $card($name() . $role() . $about() . $links(), $root . ' style="--uniblocks-team-member-bg:#fff;--uniblocks-team-member-color:#111;--uniblocks-team-member-photo-size:120px"') === $render(array('photoSize' => 120, 'textColor' => '#111', 'backgroundColor' => '#fff')));
check('team member: the links carry no style of their own', false === strpos($links(), 'style=') && 1 === substr_count($render(array('textColor' => '#111')), 'style='));
check('team member: an invalid colour or size adds no style attribute', array() === array_filter(array(array('backgroundColor' => 'red'), array('textColor' => '#fff;color:red'), array('photoSize' => 'big')), static fn($raw) => $render() !== $render($raw)));
check('team member: with native style the variables are left to the builder', $render() === Renderer::render('team-member', array('backgroundColor' => '#fff', 'photoSize' => 120), '', true));
check('team member: the class and the style join the root attributes already there', $card($name() . $role() . $about() . $links(), 'class="uniblocks-team-member wp-block-test uniblocks-team-member--center" style="color:red;--uniblocks-team-member-bg:#000" id="x"') === $render(array('backgroundColor' => '#000'), 'class="uniblocks-team-member wp-block-test" style="color:red;" id="x"'));
check('team member: the template prints no variable itself and the stylesheet reads its own three, without !important and without rules for the links', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('bg', 'color', 'photo-size'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-team-member-$part, ")) && false === strpos($files('style.css'), '!important') && false === strpos($files('style.css'), '.uniblocks-social-icons'));
check('team member: the photo and the name are styled with two classes and every selector of the stylesheet starts with the root class', array() === array_filter(array('photo', 'name'), static fn($part) => false === strpos($files('style.css'), "\n.uniblocks-team-member .uniblocks-team-member__$part {\n")) && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-team-member(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('photo' => 'javascript:alert(5)', 'memberName' => '<script>alert(1)</script><b>Bold</b> & "quoted"', 'nameTag' => 'script', 'role' => '"><img src=x onerror=alert(2)>', 'bio' => '<script>alert(3)</script>Fine <b onclick="alert(4)">text</b>', 'socialLinks' => array('x', array('icon' => '"><script>', 'link' => 'javascript:alert(6)', 'label' => '"><script>alert(7)</script>')), 'alignment' => '"><script>', 'backgroundColor' => 'red;background:url(x)', 'textColor' => '#fff" onmouseover="x', 'photoSize' => '1;color:red'));
check('team member hostile: no script tag, event handler attribute, script protocol or style attribute reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onerror') && false === strpos($html, 'onmouseover') && false === stripos($html, 'javascript:') && false === strpos($html, 'style=') && false === strpos($html, '<img'));
check('team member hostile: markup in the name and the role is dropped, the rest is escaped, and the other values fall back', $card($name('Bold &amp; &quot;quoted&quot;') . $role('&quot;&gt;') . $about("<p>Fine <b>text</b></p>\n") . $links(array(array('icon' => 'brand-facebook', 'label' => '">')))) === $html && false !== strpos($html, 'aria-label="&quot;&gt;"'));
check('team member hostile: a photo URL cannot break out of its attribute', 1 === preg_match('@<img src="[^" <>]+" alt="" class="uniblocks-team-member__photo" loading="lazy">@', $render(array('photo' => 'https://example.test/p.jpg"><script>alert(1)</script>'))));
check('team member hostile: wrong types everywhere render the defaults', $render() === $render(array('photo' => true, 'memberName' => new stdClass(), 'nameTag' => array('h2'), 'role' => array('y'), 'bio' => array('x'), 'socialLinks' => 'x', 'alignment' => array('left'), 'backgroundColor' => array('#000'), 'textColor' => new stdClass(), 'photoSize' => array(1))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('team member: rendering enqueues its style and that of the Social icons component, and no script', array('wp_enqueue_style' => array(array('uniblocks-team-member'), array('uniblocks-social-icons'))) === $GLOBALS['uniblocks_calls']);
$GLOBALS['uniblocks_calls'] = array();
$render($none);
check('team member: with nothing to show only its own style is enqueued', array('wp_enqueue_style' => array(array('uniblocks-team-member'))) === $GLOBALS['uniblocks_calls']);
