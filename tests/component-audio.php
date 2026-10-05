<?php
/**
 * Audio component tests: the definition, nothing to play, the native player
 * for a file by URL and from the media library, the title, the cover, the
 * cover size (a style property) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$mp3    = 'https://example.test/a.mp3';
$jpg    = 'https://example.test/c.jpg';
$by_url = array('file' => array('id' => 0, 'url' => $mp3));
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('audio', $raw, $attrs);
$player = static fn(string $src = 'https://example.test/a.mp3', string $label = '') => "\t\t<audio class=\"uniblocks-audio__player\" controls preload=\"none\" src=\"$src\"" . ('' === $label ? '' : " aria-label=\"$label\"") . "></audio>\n";
$title  = static fn(string $text) => "\t\t<p class=\"uniblocks-audio__title\">$text</p>\n";
$cover  = '<img src="' . $jpg . '" alt="" class="uniblocks-audio__cover" loading="lazy">';
$box    = static fn(string $body, string $cover = '', string $attrs = 'class="uniblocks-audio"') => "<div $attrs>\n" . ('' === $cover ? '' : "\t$cover\n") . "\t<div class=\"uniblocks-audio__body\">\n$body\t</div>\n</div>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/audio/' . $file);

// Render with the media library answering: $url for the file, $markup for the cover; returns the HTML and the calls made to the library.
$library = static function (array $raw, string $url = '', string $markup = '') use ($render): array {
	$GLOBALS['uniblocks_calls']            = array();
	$GLOBALS['uniblocks_attachment_url']   = $url;
	$GLOBALS['uniblocks_attachment_image'] = $markup;
	$html = $render($raw);
	$GLOBALS['uniblocks_attachment_url']   = '';
	$GLOBALS['uniblocks_attachment_image'] = '';
	return array($html, $GLOBALS['uniblocks_calls']['wp_get_attachment_url'] ?? array(), $GLOBALS['uniblocks_calls']['wp_get_attachment_image'] ?? array());
};

// Definition.
$def = Registry::get('audio');
check('audio: the definition loads with its properties in order', is_array($def) && array('file', 'title', 'cover', 'coverSize', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('audio: the file is a media file limited to audio, the cover an image', array('type' => 'media', 'label' => 'Audio file', 'mime' => 'audio') === $def['properties']['file'] && 'image' === $def['properties']['cover']['type']);
check('audio: the cover size is a style property without a default', array('coverSize' => '--uniblocks-audio-cover-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['coverSize']['default']));
check('audio: the definition is a media component for the three builders', 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Nothing to play.
check('audio: no input renders nothing', '' === $render());
check('audio: a title, a cover and a cover size without a file render nothing', '' === $render(array('title' => 'Episode', 'cover' => array('url' => $jpg), 'coverSize' => 120)));
check('audio: an emptied file renders nothing', '' === $render(array('file' => array('id' => 0, 'url' => ''))) && '' === $render(array('file' => array())) && '' === $render(array('file' => '')));
check('audio: a file that is not an http or https address renders nothing', array() === array_filter(array('javascript:alert(1)', 'ftp://example.test/a.mp3', 'data:audio/mpeg;base64,AAAA', '/uploads/a.mp3', 'a.mp3'), static fn($url) => '' !== $render(array('file' => $url)) || '' !== $render(array('file' => array('id' => 0, 'url' => $url)))));
check('audio: a media library id that does not resolve, without a URL, renders nothing', array('', array(array(7)), array()) === $library(array('file' => array('id' => 7), 'title' => 'Episode')));

// The player.
$html = $render($by_url);
check('audio: a file by URL is a box holding the native player', $box($player()) === $html);
check('audio: the player has the browser controls and loads nothing before it is played', 1 === substr_count($html, '<audio ') && false !== strpos($html, ' controls preload="none" ') && false === strpos($html, 'autoplay') && false === strpos($html, '<source'));
check('audio: a file given as a plain URL renders the same, and the same input the same HTML', $html === $render(array('file' => $mp3)) && $html === $render($by_url));
check('audio: the file URL is escaped', $box($player($mp3 . '?a=1&#038;b=2')) === $render(array('file' => $mp3 . '?a=1&b=2')));
check('audio: a media library file plays from its current URL, whatever URL was stored', array($box($player('https://example.test/library.mp3')), array(array(7)), array()) === $library(array('file' => array('id' => 7, 'url' => $mp3)), 'https://example.test/library.mp3') && $box($player('https://example.test/library.mp3')) === $library(array('file' => array('id' => '7')), 'https://example.test/library.mp3')[0]);
check('audio: an id that does not resolve falls back to the stored URL', array($box($player()), array(array(7)), array()) === $library(array('file' => array('id' => 7, 'url' => $mp3))));
check('audio: a file by URL does not ask the media library', array() === $library($by_url, 'https://example.test/library.mp3')[1]);

// Title.
check('audio: a title is printed above the player and names it', $box($title('Episode 1') . $player($mp3, 'Episode 1')) === $render($by_url + array('title' => 'Episode 1')));
check('audio: the title is plain text, escaped in the paragraph and in the name', $box($title('A &amp; B') . $player($mp3, 'A &amp; B')) === $render($by_url + array('title' => '<b>A</b> & B')) && $box($title('0') . $player($mp3, '0')) === $render($by_url + array('title' => '0')));
check('audio: an empty or blank title adds no paragraph and no name', $html === $render($by_url + array('title' => '')) && $html === $render($by_url + array('title' => "  \n ")));

// Cover.
check('audio: a cover by URL is a decorative image before the player', $box($player(), $cover) === $render($by_url + array('cover' => array('url' => $jpg, 'alt' => 'A cat'))) && $box($player(), $cover) === $render($by_url + array('cover' => $jpg)));
$lib = '<img width="300" height="300" src="https://example.test/c-300.jpg" class="uniblocks-audio__cover" alt="From the library">';
check('audio: a media library cover prints the WordPress markup in the medium size, keeping the alt text of the library', array($box($player(), $lib), array(), array(array(9, 'medium', false, array('class' => 'uniblocks-audio__cover')))) === $library($by_url + array('cover' => array('id' => 9, 'url' => $jpg, 'alt' => 'A cat')), '', $lib));
check('audio: a cover that is not an image address adds no image', $html === $render($by_url + array('cover' => 'javascript:alert(1)')) && $html === $render($by_url + array('cover' => array('id' => 0, 'url' => ''))));
check('audio: cover, title and file together', $box($title('Episode 1') . $player($mp3, 'Episode 1'), $cover) === $render($by_url + array('title' => 'Episode 1', 'cover' => $jpg)));

// Cover size.
check('audio: a cover size becomes the --uniblocks-audio-cover-size variable in pixels', $box($player(), $cover, 'class="uniblocks-audio" style="--uniblocks-audio-cover-size:120px"') === $render($by_url + array('cover' => $jpg, 'coverSize' => 120)) && $box($player(), '', 'class="uniblocks-audio" style="--uniblocks-audio-cover-size:120px"') === $render($by_url + array('coverSize' => '120')));
check('audio: an out-of-range cover size is clamped', $box($player(), '', 'class="uniblocks-audio" style="--uniblocks-audio-cover-size:400px"') === $render($by_url + array('coverSize' => 9999)) && $box($player(), '', 'class="uniblocks-audio" style="--uniblocks-audio-cover-size:48px"') === $render($by_url + array('coverSize' => 0)));
check('audio: no cover size, an emptied one and one that is not a number add no style', array() === array_filter(array(array(), array('coverSize' => null), array('coverSize' => ''), array('coverSize' => 'big'), array('coverSize' => array(120)), array('coverSize' => '120px;color:red')), static fn($raw) => $html !== $render($by_url + $raw)));
check('audio: with native style the cover size is left to the builder', $html === Renderer::render('audio', $by_url + array('coverSize' => 120), '', true));
check('audio: the class and the style join the ones the root attributes already carry', $box($player(), '', 'class="uniblocks-audio wp-block-test" style="color:red;--uniblocks-audio-cover-size:120px" id="x"') === $render($by_url + array('coverSize' => 120), 'class="uniblocks-audio wp-block-test" style="color:red;" id="x"'));
check('audio: the template prints no size itself and the stylesheet reads the variable, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'var(--uniblocks-audio-cover-size, 6em)') && false === strpos($files('style.css'), '!important'));
check('audio: the cover, the title and the player are styled with two classes, above the image and paragraph rules of themes and builders', array() === array_filter(array('cover', 'title', 'player'), static fn($part) => false === strpos($files('style.css'), "\n.uniblocks-audio .uniblocks-audio__$part {\n")));

// Hostile input.
$hostile = $render(array('file' => array('id' => '7" onerror="x', 'url' => $mp3 . '" onerror="alert(1)'), 'title' => '"><script>alert(1)</script>', 'cover' => array('url' => $jpg . '" onload="alert(2)', 'alt' => 'x" onload="alert(3)'), 'coverSize' => '9;color:red'));
check('audio hostile: no script tag and no new attribute reach the output', false === stripos($hostile, '<script') && 0 === preg_match('/\son\w+="/', $hostile) && 1 === substr_count($hostile, '<audio ') && 1 === substr_count($hostile, '<img '));
check('audio hostile: markup in the title is dropped and the rest is escaped, in the paragraph and in the name', false !== strpos($hostile, '<p class="uniblocks-audio__title">&quot;&gt;</p>') && false !== strpos($hostile, ' aria-label="&quot;&gt;">'));
check('audio hostile: the file URL cannot break out of its attribute', 1 === preg_match('@<audio class="uniblocks-audio__player" controls preload="none" src="https://example\.test/[^" <>]+" aria-label="[^"<>]*"></audio>@', $hostile));
check('audio hostile: the cover URL cannot break out of its attribute and its stored alt text is not used', 1 === preg_match('@<img src="https://example\.test/[^" <>]+" alt="" class="uniblocks-audio__cover" loading="lazy">@', $hostile));
check('audio hostile: an id that is not a number never reaches the media library', array() === $library(array('file' => array('id' => '7" onerror="x', 'url' => $mp3)), 'https://example.test/library.mp3')[1]);
check('audio hostile: every attribute value is free of raw quotes and angle brackets', 0 === preg_match('/="[^"]*[<>][^"]*"/', $hostile) && 0 === substr_count($hostile, '"') % 2);
check('audio hostile: wrong types everywhere render nothing or the bare player', '' === $render(array('file' => 5, 'title' => array('x'), 'cover' => new stdClass(), 'coverSize' => array(1))) && $html === $render($by_url + array('title' => array('x'), 'cover' => true, 'coverSize' => new stdClass())));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render($by_url);
check('audio: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-audio'))) === $GLOBALS['uniblocks_calls'] && !is_file(Registry::dir('audio') . 'script.js'));
