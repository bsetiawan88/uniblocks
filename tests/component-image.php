<?php
/**
 * Image component tests: the rendered HTML without an image, for an image by
 * URL and from the media library, with an alt text, a link, a caption, a
 * maximum width (a style property), an alignment and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$src    = 'https://example.test/a.jpg';
$to     = 'https://example.test/page';
$img    = '<img src="' . $src . '" alt="" class="uniblocks-image__img" loading="lazy">';
$by_url = array('image' => array('id' => 0, 'url' => $src, 'alt' => ''));
$figure = static fn(string $inner, string $attrs = 'class="uniblocks-image"') => "<figure $attrs>\n\t$inner\n</figure>\n";
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('image', $raw, $attrs);

// Render with `wp_get_attachment_image()` answering $markup; returns the HTML and the calls made to it.
$library = static function (array $raw, string $markup) use ($render): array {
	$GLOBALS['uniblocks_calls']            = array();
	$GLOBALS['uniblocks_attachment_image'] = $markup;
	$html = $render($raw);
	$GLOBALS['uniblocks_attachment_image'] = '';
	return array($html, $GLOBALS['uniblocks_calls']['wp_get_attachment_image'] ?? array());
};

// No image.
check('image: no input renders nothing', '' === $render());
check('image: a caption, a link and a width without an image render nothing', '' === $render(array('caption' => 'Cap', 'alt' => 'Alt', 'link' => array('url' => $to, 'newTab' => true), 'maxWidth' => 400, 'alignment' => 'center')));
check('image: an emptied image renders nothing', '' === $render(array('image' => array('id' => 0, 'url' => '', 'alt' => 'A'))) && '' === $render(array('image' => array())) && '' === $render(array('image' => '')));
check('image: an image with a script URL renders nothing', '' === $render(array('image' => array('url' => 'javascript:alert(1)'))) && '' === $render(array('image' => 'javascript:alert(1)')));
check('image: a media library id that does not resolve, without a URL, renders nothing', '' === $render(array('image' => array('id' => 7))));

// Image by URL.
check('image: a URL-only image is a figure holding one lazy <img>', $figure($img) === $render($by_url));
check('image: an image given as a plain URL renders the same', $figure($img) === $render(array('image' => $src)));
check('image: the same input renders the same HTML', $render($by_url) === $render($by_url));
check('image: the alt property is the alt text', $figure(str_replace('alt=""', 'alt="Mine"', $img)) === $render($by_url + array('alt' => 'Mine')) && $figure(str_replace('alt=""', 'alt="Mine"', $img)) === $render(array('image' => array('url' => $src, 'alt' => 'A cat'), 'alt' => 'Mine')));
check('image: the alt text stored with the image is not used', $figure($img) === $render(array('image' => array('url' => $src, 'alt' => 'A cat'))) && $figure($img) === $render(array('image' => array('url' => $src, 'alt' => 'A cat'), 'alt' => '')));

// Media library image.
$lib = '<img width="800" height="600" src="https://example.test/lib-800.jpg" class="uniblocks-image__img" alt="From the library">';
check('image: a media library image prints the WordPress markup', array($figure($lib), array(array(7, 'large', false, array('class' => 'uniblocks-image__img')))) === $library(array('image' => array('id' => 7, 'url' => $src, 'alt' => '')), $lib));
check('image: the alt text stored with the image is not passed on, so the media library keeps its own', array($figure($lib), array(array(7, 'large', false, array('class' => 'uniblocks-image__img')))) === $library(array('image' => array('id' => '7', 'url' => $src, 'alt' => 'A cat')), $lib) && array(array(7, 'large', false, array('class' => 'uniblocks-image__img'))) === $library(array('image' => array('id' => 7, 'alt' => 'A cat'), 'alt' => ''), $lib)[1]);
check('image: a filled alt property is passed to the media library', array(array(7, 'large', false, array('class' => 'uniblocks-image__img', 'alt' => 'Mine'))) === $library(array('image' => array('id' => 7, 'alt' => 'A cat'), 'alt' => 'Mine'), $lib)[1]);
check('image: an id that does not resolve falls back to the URL', array($figure($img), array(array(7, 'large', false, array('class' => 'uniblocks-image__img')))) === $library(array('image' => array('id' => 7, 'url' => $src)), ''));
check('image: the URL fallback carries the alt property, not the stored alt text', $figure(str_replace('alt=""', 'alt="Mine"', $img)) === $library(array('image' => array('id' => 7, 'url' => $src, 'alt' => 'A cat'), 'alt' => 'Mine'), '')[0] && $figure($img) === $library(array('image' => array('id' => 7, 'url' => $src, 'alt' => 'A cat')), '')[0]);
check('image: an image by URL does not ask the media library', array() === $library($by_url, $lib)[1]);

// Link.
check('image: a link wraps the image', $figure('<a class="uniblocks-image__link" href="' . $to . '">' . $img . '</a>') === $render($by_url + array('link' => array('url' => $to))));
check('image: a link given as a plain URL wraps the image too', $figure('<a class="uniblocks-image__link" href="' . $to . '">' . $img . '</a>') === $render($by_url + array('link' => $to)));
check('image: a link in a new tab gets target and rel noopener', $figure('<a class="uniblocks-image__link" href="' . $to . '" target="_blank" rel="noopener">' . $img . '</a>') === $render($by_url + array('link' => array('url' => $to, 'newTab' => true))));
check('image: a nofollow link in a new tab joins both rel values', $figure('<a class="uniblocks-image__link" href="' . $to . '" target="_blank" rel="noopener nofollow">' . $img . '</a>') === $render($by_url + array('link' => array('url' => $to, 'newTab' => 'yes', 'nofollow' => 'yes'))));
check('image: a nofollow link in the same tab has no target', $figure('<a class="uniblocks-image__link" href="' . $to . '" rel="nofollow">' . $img . '</a>') === $render($by_url + array('link' => array('url' => $to, 'nofollow' => true))));
check('image: link flags without a URL add no link', $figure($img) === $render($by_url + array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))));
check('image: a script link adds no link', $figure($img) === $render($by_url + array('link' => array('url' => 'javascript:alert(1)', 'newTab' => true))) && $figure($img) === $render($by_url + array('link' => 'javascript:alert(1)')));
check('image: the link URL is escaped', false !== strpos($render($by_url + array('link' => $to . '?a=1&b=2')), ' href="' . $to . '?a=1&#038;b=2">'));

// Caption.
check('image: a caption follows the image in a <figcaption>', $figure($img . "\n\t" . '<figcaption class="uniblocks-image__caption">A caption</figcaption>') === $render($by_url + array('caption' => 'A caption')));
check('image: a caption follows a linked image, outside the link', $figure('<a class="uniblocks-image__link" href="' . $to . '">' . $img . '</a>' . "\n\t" . '<figcaption class="uniblocks-image__caption">0</figcaption>') === $render($by_url + array('link' => $to, 'caption' => '0')));
check('image: an empty or blank caption adds no <figcaption>', $figure($img) === $render($by_url + array('caption' => '')) && $figure($img) === $render($by_url + array('caption' => "  \n ")));

// Maximum width and alignment.
check('image: a maximum width becomes the --uniblocks-image-max-width variable in pixels', $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:400px"') === $render($by_url + array('maxWidth' => 400)));
check('image: a numeric string and a float width work as well', $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:400px"') === $render($by_url + array('maxWidth' => '400')) && $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:400.5px"') === $render($by_url + array('maxWidth' => 400.5)));
check('image: no width, an emptied one and a width that is not a number add no style', array() === array_filter(array(array(), array('maxWidth' => null), array('maxWidth' => ''), array('maxWidth' => 'wide'), array('maxWidth' => array(400)), array('maxWidth' => '400px;color:red')), static fn($raw) => $figure($img) !== $render($by_url + $raw)));
check('image: an out-of-range width is clamped, so zero cannot hide the image', $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:2000px"') === $render($by_url + array('maxWidth' => 99999)) && $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:50px"') === $render($by_url + array('maxWidth' => -50)) && $figure($img, 'class="uniblocks-image" style="--uniblocks-image-max-width:50px"') === $render($by_url + array('maxWidth' => 0)) && 50 === Registry::get('image')['properties']['maxWidth']['min']);
check('image: the template prints no width itself and the stylesheet reads the variable, without !important', false === strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/image/render.php'), 'max-width') && false !== strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/image/style.css'), 'var(--uniblocks-image-max-width, 100%)') && false === strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/image/style.css'), '!important'));
check('image: with native style the width is left to the builder', $figure($img) === Renderer::render('image', $by_url + array('maxWidth' => 400), '', true) && $figure($img, 'class="uniblocks-image uniblocks-image--center"') === Renderer::render('image', $by_url + array('maxWidth' => 400, 'alignment' => 'center'), '', true));
check('image: every alignment but none adds its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $figure($img, 'class="uniblocks-image uniblocks-image--' . $side . '"') !== $render($by_url + array('alignment' => $side))) && $figure($img) === $render($by_url + array('alignment' => 'none')));
check('image: an unlisted alignment falls back to none', array() === array_filter(array('justify', 'CENTER', 'center" onclick="x', array('left')), static fn($side) => $figure($img) !== $render($by_url + array('alignment' => $side))));
check('image: width and alignment together', $figure($img, 'class="uniblocks-image uniblocks-image--center" style="--uniblocks-image-max-width:400px"') === $render($by_url + array('maxWidth' => 400, 'alignment' => 'center')));
check('image: the class and the style join the ones the root attributes already carry', $figure($img, 'class="uniblocks-image wp-block-test uniblocks-image--right" style="color:red;--uniblocks-image-max-width:300px" id="x"') === $render($by_url + array('maxWidth' => 300, 'alignment' => 'right'), 'class="uniblocks-image wp-block-test" style="color:red;" id="x"'));

// Everything at once.
check('image: image, link in a new tab, caption, width and alignment', $figure('<a class="uniblocks-image__link" href="' . $to . '" target="_blank" rel="noopener">' . $img . '</a>' . "\n\t" . '<figcaption class="uniblocks-image__caption">Cap</figcaption>', 'class="uniblocks-image uniblocks-image--center" style="--uniblocks-image-max-width:400px"') === $render($by_url + array('link' => array('url' => $to, 'newTab' => true), 'caption' => 'Cap', 'maxWidth' => 400, 'alignment' => 'center')));

// Hostile input.
$html = $render(array('image' => array('url' => $src, 'alt' => 'x" onload="alert(3)'), 'alt' => '"><script>alert(1)</script>', 'caption' => '<script>alert(2)</script><b>Bold</b> & "quoted"', 'alignment' => 'left'));
check('image hostile: no script tag reaches the output', false === stripos($html, '<script') && false === stripos($html, 'alert('));
check('image hostile: markup in the alt property is dropped and the rest is escaped', false !== strpos($html, ' alt="&quot;&gt;" '));
check('image hostile: the alt text stored with the image does not reach the output', false === strpos($html, 'onload'));
check('image hostile: markup in the caption is dropped and the rest is escaped', false !== strpos($html, '<figcaption class="uniblocks-image__caption">Bold &amp; &quot;quoted&quot;</figcaption>'));
$html = $render(array('image' => array('url' => $src), 'alt' => '" onerror="alert(1)', 'caption' => '"><img src=x onerror=alert(1)>'));
check('image hostile: an alt property cannot break out of its attribute', false !== strpos($html, ' alt="&quot; onerror=&quot;alert(1)" ') && 1 === substr_count($html, '<img '));
check('image hostile: a caption cannot add an element', false !== strpos($html, '<figcaption class="uniblocks-image__caption">&quot;&gt;</figcaption>'));
check('image hostile: an image URL cannot break out of its attribute', 1 === preg_match('@^<figure class="uniblocks-image">\n\t<img src="[^" <>]+" alt="" class="uniblocks-image__img" loading="lazy">\n</figure>\n$@', $render(array('image' => $src . '" onerror="alert(1)'))));
check('image hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<figure class="uniblocks-image">\n\t<a class="uniblocks-image__link" href="[^" <>]+"><img [^<>]+></a>\n</figure>\n$@', $render($by_url + array('link' => $to . '"><script>alert(1)</script>'))));
check('image hostile: wrong types everywhere render nothing or the bare image', '' === $render(array('image' => 5, 'alt' => array('x'), 'caption' => new stdClass(), 'link' => true, 'maxWidth' => array(400), 'alignment' => array('left'))) && $figure($img) === $render($by_url + array('alt' => array('x'), 'caption' => array('x'), 'link' => 5, 'maxWidth' => array(400), 'alignment' => array('left'))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render($by_url);
check('image: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-image'))) === $GLOBALS['uniblocks_calls']);
