<?php
/**
 * Template helper tests: merging root attributes, link attributes, the image
 * tag and the URL of a media library file.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

$url   = 'https://example.test/page';
$src   = 'https://example.test/a.jpg';
$evil  = '"><script>alert(1)</script>';
$safe  = '&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;';
$image = static function (array $image, string $markup = '', ...$args): array {
	$GLOBALS['uniblocks_calls']            = array();
	$GLOBALS['uniblocks_attachment_image'] = $markup;
	$html = Html::image($image, ...$args);
	$GLOBALS['uniblocks_attachment_image'] = '';
	return array($html, $GLOBALS['uniblocks_calls']['wp_get_attachment_image'] ?? array());
};

// Root attributes.
check('html attrs: nothing to add leaves the string as it is', 'class="uniblocks-x" id="a"' === Html::attrs('class="uniblocks-x" id="a"', array()));
check('html attrs: a new attribute is appended', 'class="uniblocks-x" id="a"' === Html::attrs('class="uniblocks-x"', array('id' => 'a')));
check('html attrs: attributes are appended in the given order', 'class="uniblocks-x" data-a="1" data-b="2"' === Html::attrs('class="uniblocks-x"', array('data-a' => '1', 'data-b' => '2')));
check('html attrs: a class joins the existing class attribute', 'class="uniblocks-x wp-block is-wide" id="a"' === Html::attrs('class="uniblocks-x wp-block" id="a"', array('class' => 'is-wide')));
check('html attrs: a style joins the existing style attribute', 'class="a" style="color:red;--x:1"' === Html::attrs('class="a" style="color:red"', array('style' => '--x:1')));
check('html attrs: a trailing semicolon or space of the existing style is not doubled', 'style="color:red;--x:1"' === Html::attrs('style="color:red;"', array('style' => '--x:1')) && 'style="color:red;--x:1"' === Html::attrs('style="color:red; "', array('style' => '--x:1')));
check('html attrs: class and style merge together, with bare attributes after them', 'class="a b" style="color:red;margin:0" data-on' === Html::attrs('class="a" style="color:red"', array('class' => 'b', 'style' => 'margin:0', 'data-on' => true)));
check('html attrs: merging never produces a second class or style attribute', 1 === substr_count(Html::attrs('class="a" style="b:c"', array('class' => 'd', 'style' => 'e:f')), 'class=') && 1 === substr_count(Html::attrs('class="a" style="b:c"', array('class' => 'd', 'style' => 'e:f')), 'style='));
check('html attrs: without an existing class or style the attribute is added', 'id="a" class="b" style="c:d"' === Html::attrs('id="a"', array('class' => 'b', 'style' => 'c:d')));
check('html attrs: an empty existing class or style takes the value alone', 'class="b" style="c:d"' === Html::attrs('class="" style=""', array('class' => 'b', 'style' => 'c:d')));
check('html attrs: an attribute that only ends in class or style is not merged into', 'data-class="x" data-style="y" class="b" style="c:d"' === Html::attrs('data-class="x" data-style="y"', array('class' => 'b', 'style' => 'c:d')));
check('html attrs: true adds a bare attribute', 'class="a" hidden data-uniblocks-multiple' === Html::attrs('class="a"', array('hidden' => true, 'data-uniblocks-multiple' => true)));
check('html attrs: false, null and an empty string add nothing', 'class="a"' === Html::attrs('class="a"', array('hidden' => false, 'title' => null, 'lang' => '', 'class' => '', 'style' => null)));
check('html attrs: zero is a value', 'class="a" tabindex="0" data-n="0"' === Html::attrs('class="a"', array('tabindex' => 0, 'data-n' => '0')));
check('html attrs: an added value is escaped', 'class="a" title="' . $safe . '"' === Html::attrs('class="a"', array('title' => $evil)));
check('html attrs: a merged class or style is escaped', 'class="a ' . $safe . '" style="b:c;' . $safe . '"' === Html::attrs('class="a" style="b:c"', array('class' => $evil, 'style' => $evil)));
check('html attrs: existing escaped values are kept as they are', 'class="a b" title="x &quot;y&quot; &amp; z"' === Html::attrs('class="a" title="x &quot;y&quot; &amp; z"', array('class' => 'b')));
check('html attrs: an empty string gets no leading space', 'class="b" hidden' === Html::attrs('', array('class' => 'b', 'hidden' => true)) && '' === Html::attrs('', array()));
check('html attrs: block wrapper attributes merge the same way', 'class="uniblocks-x wp-block-test is-wide" style="color:red;--x:1"' === Html::attrs(get_block_wrapper_attributes(array('class' => 'uniblocks-x', 'style' => 'color:red')), array('class' => 'is-wide', 'style' => '--x:1')));

// Link attributes.
check('html link: an empty or missing URL gives nothing', '' === Html::link(array('url' => '', 'newTab' => true, 'nofollow' => true)) && '' === Html::link(array()));
check('html link: a URL alone gives only href, with a leading space', ' href="' . $url . '"' === Html::link(array('url' => $url, 'newTab' => false, 'nofollow' => false)) && ' href="' . $url . '"' === Html::link(array('url' => $url)));
check('html link: a new tab adds target and rel noopener', ' href="' . $url . '" target="_blank" rel="noopener"' === Html::link(array('url' => $url, 'newTab' => true, 'nofollow' => false)));
check('html link: nofollow alone adds rel nofollow and no target', ' href="' . $url . '" rel="nofollow"' === Html::link(array('url' => $url, 'newTab' => false, 'nofollow' => true)));
check('html link: a new tab with nofollow joins both rel values', ' href="' . $url . '" target="_blank" rel="noopener nofollow"' === Html::link(array('url' => $url, 'newTab' => true, 'nofollow' => true)));
check('html link: the URL is escaped for an attribute', ' href="' . $url . '?a=1&#038;b=&#039;2&#039;"' === Html::link(array('url' => $url . "?a=1&b='2'")));
check('html link: a script URL gives nothing', '' === Html::link(array('url' => 'javascript:alert(1)', 'newTab' => true)));
check('html link: relative, anchor and mail URLs are kept', ' href="/contact"' === Html::link(array('url' => '/contact')) && ' href="#top"' === Html::link(array('url' => '#top')) && ' href="mailto:a@example.test"' === Html::link(array('url' => 'mailto:a@example.test')));

// Image tag.
check('html image: no id and no URL gives nothing', array('', array()) === $image(array('id' => 0, 'url' => '', 'alt' => 'A')) && array('', array()) === $image(array()));
check('html image: a URL alone gives a lazy <img> with an empty alt', array('<img src="' . $src . '" alt="" loading="lazy">', array()) === $image(array('id' => 0, 'url' => $src, 'alt' => '')));
check('html image: alt and class are printed', '<img src="' . $src . '" alt="A cat" class="uniblocks-x__img" loading="lazy">' === $image(array('id' => 0, 'url' => $src, 'alt' => 'A cat'), '', 'large', 'uniblocks-x__img')[0]);
check('html image: src, alt and class are escaped', '<img src="' . $src . '?a=1&#038;b=2" alt="' . $safe . '" class="' . $safe . '" loading="lazy">' === $image(array('id' => 0, 'url' => $src . '?a=1&b=2', 'alt' => $evil), '', 'large', $evil)[0]);
check('html image: a script URL gives nothing', '' === $image(array('id' => 0, 'url' => 'javascript:alert(1)', 'alt' => 'A'))[0]);
check('html image: an id that resolves gives the media library markup', array('<img src="lib.jpg">', array(array(7, 'large', false, array()))) === $image(array('id' => 7, 'url' => $src, 'alt' => ''), '<img src="lib.jpg">'));
check('html image: the media library gets the size, the class and a filled alt', array(array(7, 'medium', false, array('class' => 'uniblocks-x__img', 'alt' => 'A cat'))) === $image(array('id' => 7, 'url' => '', 'alt' => 'A cat'), '<img src="lib.jpg">', 'medium', 'uniblocks-x__img')[1]);
check('html image: an empty alt is not passed, so the media library alt stays', array(array(7, 'large', false, array('class' => 'c'))) === $image(array('id' => 7, 'url' => '', 'alt' => ''), '<img src="lib.jpg">', 'large', 'c')[1]);
check('html image: an id that does not resolve falls back to the URL', array('<img src="' . $src . '" alt="A" loading="lazy">', array(array(7, 'large', false, array('alt' => 'A')))) === $image(array('id' => 7, 'url' => $src, 'alt' => 'A')));
check('html image: an id that does not resolve and no URL gives nothing', '' === $image(array('id' => 7, 'url' => '', 'alt' => 'A'))[0]);

// URL of a media library file. Resolve with `wp_get_attachment_url()` answering $library; returns the URL and the calls made to it.
$mp4   = 'https://example.test/a.mp4';
$media = static function (array $media, string $library = ''): array {
	$GLOBALS['uniblocks_calls']          = array();
	$GLOBALS['uniblocks_attachment_url'] = $library;
	$found = Html::media_url($media);
	$GLOBALS['uniblocks_attachment_url'] = '';
	return array($found, $GLOBALS['uniblocks_calls']['wp_get_attachment_url'] ?? array());
};
check('html media url: no id and no URL gives nothing', array('', array()) === $media(array('id' => 0, 'url' => '')) && array('', array()) === $media(array()));
check('html media url: a URL alone is that URL, without asking the media library', array($mp4, array()) === $media(array('id' => 0, 'url' => $mp4), 'https://example.test/library.mp4'));
check('html media url: an id that resolves gives the current URL of the file, whatever URL was stored', array('https://example.test/library.mp4', array(array(7))) === $media(array('id' => 7, 'url' => $mp4), 'https://example.test/library.mp4') && 'https://example.test/library.mp4' === $media(array('id' => 7, 'url' => ''), 'https://example.test/library.mp4')[0]);
check('html media url: an id that does not resolve falls back to the stored URL, or to nothing', array($mp4, array(array(7))) === $media(array('id' => 7, 'url' => $mp4)) && '' === $media(array('id' => 7, 'url' => ''))[0]);
check('html media url: the URL is escaped for an attribute', $mp4 . '?a=1&#038;b=2' === $media(array('id' => 0, 'url' => $mp4 . '?a=1&b=2'))[0] && 'https://example.test/l.mp4?a=1&#038;b=2' === $media(array('id' => 7, 'url' => ''), 'https://example.test/l.mp4?a=1&b=2')[0] && false === strpbrk($media(array('id' => 0, 'url' => $mp4 . '" onerror="x<y>'))[0], '"<> '));
check('html media url: a script URL gives nothing, stored or from the media library', '' === $media(array('id' => 0, 'url' => 'javascript:alert(1)'))[0] && '' === $media(array('id' => 7, 'url' => ''), 'javascript:alert(1)')[0]);
check('html media url: an image gives the URL of its file', array('https://example.test/full.jpg', array(array(7))) === $media(array('id' => 7, 'url' => $src, 'alt' => 'A'), 'https://example.test/full.jpg') && $src === $media(array('id' => 0, 'url' => $src, 'alt' => 'A'))[0]);
