<?php
/**
 * Video component tests: the definition, nothing to play, the native player
 * of a video file with its poster, the poster and play button of a YouTube or
 * Vimeo video (no outside address before a click), the accepted and rejected
 * page addresses, the script that loads the player, the aspect ratio, the
 * style properties and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$mp4      = 'https://example.test/v.mp4';
$jpg      = 'https://example.test/p.jpg';
$id       = 'dQw4w9WgXcQ';
$hosted   = array('file' => array('id' => 0, 'url' => $mp4));
$external = static fn(string $url, array $raw = array()) => array('source' => 'external', 'externalUrl' => $url) + $raw;
$render   = static fn(array $raw = array(), string $attrs = '') => Renderer::render('video', $raw, $attrs);
$box      = static fn(string $inner, string $attrs = 'class="uniblocks-video uniblocks-video--16-9"') => "<div $attrs>\n\t<div class=\"uniblocks-video__frame\">$inner</div>\n</div>\n";
$player   = static fn(string $extra = '', string $src = 'https://example.test/v.mp4') => '<video class="uniblocks-video__player" controls preload="none" playsinline src="' . $src . '"' . $extra . '></video>';
$poster   = '<img src="' . $jpg . '" alt="" class="uniblocks-video__poster" loading="lazy">';
$button   = static fn(string $video, string $name = 'Video', string $image = '') => '<button class="uniblocks-video__play" type="button" data-uniblocks-video="' . $video . '" data-uniblocks-title="' . $name . '" aria-label="Play: ' . $name . '">' . $image . Icons::svg('play', 'uniblocks-video__icon') . '</button>';
$found    = static fn(string $url) => 1 === preg_match('/ data-uniblocks-video="([^"]*)" /', $render($external($url)), $match) ? $match[1] : '';
$files    = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/video/' . $file);

// Render with the media library answering $url for a file and $markup for an image; returns the HTML and the calls made to the library.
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
$def = Registry::get('video');
check('video: the definition loads with its properties in order', is_array($def) && array('source', 'file', 'externalUrl', 'poster', 'title', 'ratio', 'accentColor', 'maxWidth', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('video: the source is a file of the media library by default, or YouTube or Vimeo', array('hosted', 'external') === array_keys($def['properties']['source']['options']) && 'hosted' === $def['properties']['source']['default']);
check('video: the file is a media file limited to video, the address a text and the poster an image', array('type' => 'media', 'label' => 'Video file', 'mime' => 'video') === $def['properties']['file'] && 'text' === $def['properties']['externalUrl']['type'] && 'image' === $def['properties']['poster']['type']);
check('video: the style properties feed their variables, without defaults', array('accentColor' => '--uniblocks-accent', 'maxWidth' => '--uniblocks-video-max-width') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && '' === $def['properties']['accentColor']['default'] && !isset($def['properties']['maxWidth']['default']));
check('video: the definition is a media component for the three builders', 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Nothing to play.
check('video: no input renders nothing', '' === $render());
check('video: a poster, a title, a ratio and style values without a video render nothing', '' === $render(array('poster' => $jpg, 'title' => 'Tour', 'ratio' => '4-3', 'accentColor' => '#f00', 'maxWidth' => 640)) && '' === $render($external('', array('poster' => $jpg, 'title' => 'Tour'))));
check('video: an emptied file renders nothing', '' === $render(array('file' => array('id' => 0, 'url' => ''))) && '' === $render(array('file' => '')) && '' === $render(array('source' => 'hosted', 'file' => array())));
check('video: a file that is not an http or https address renders nothing', array() === array_filter(array('javascript:alert(1)', 'ftp://example.test/v.mp4', 'data:video/mp4;base64,AAAA', '/uploads/v.mp4', 'v.mp4'), static fn($url) => '' !== $render(array('file' => $url))));
check('video: each source reads its own value only', '' === $render(array('source' => 'hosted', 'externalUrl' => "https://youtu.be/$id")) && '' === $render($external('', $hosted)) && $box($player()) === $render($hosted + array('externalUrl' => "https://youtu.be/$id")) && $box($button("youtube:$id")) === $render($external("https://youtu.be/$id", $hosted)));

// Video file.
$html = $render($hosted);
check('video hosted: a file by URL is a frame holding the native player', $box($player()) === $html);
check('video hosted: the player has the browser controls and loads nothing before it is played', 1 === substr_count($html, '<video ') && false !== strpos($html, ' controls preload="none" ') && false === strpos($html, 'autoplay') && false === strpos($html, '<button') && false === strpos($html, 'data-uniblocks-video'));
check('video hosted: a file given as a plain URL renders the same, and the same input the same HTML', $html === $render(array('file' => $mp4)) && $html === $render($hosted));
check('video hosted: a poster is the poster of the player', $box($player(' poster="' . $jpg . '"')) === $render($hosted + array('poster' => array('url' => $jpg, 'alt' => 'A cat'))) && $box($player(' poster="' . $jpg . '"')) === $render($hosted + array('poster' => $jpg)));
check('video hosted: a title names the player', $box($player(' poster="' . $jpg . '" aria-label="Product tour"')) === $render($hosted + array('poster' => $jpg, 'title' => 'Product tour')) && $box($player(' aria-label="A &amp; B"')) === $render($hosted + array('title' => '<b>A</b> & B')) && $html === $render($hosted + array('title' => " \n ")));
check('video hosted: the file and poster URLs are escaped', $box($player(' poster="' . $jpg . '?a=1&#038;b=2"', $mp4 . '?a=1&#038;b=2')) === $render(array('file' => $mp4 . '?a=1&b=2', 'poster' => $jpg . '?a=1&b=2')));
check('video hosted: a media library file plays from its current URL, and a media library poster is its full-size file', array($box($player('', 'https://example.test/library')), array(array(7)), array()) === $library(array('file' => array('id' => 7, 'url' => $mp4)), 'https://example.test/library') && array($box($player(' poster="https://example.test/library"')), array(array(9)), array()) === $library($hosted + array('poster' => array('id' => 9, 'url' => $jpg)), 'https://example.test/library'));
check('video hosted: an id that does not resolve falls back to the stored URL, or to nothing', $html === $library(array('file' => array('id' => 7, 'url' => $mp4)))[0] && array('', array(array(7)), array()) === $library(array('file' => array('id' => 7))) && $html === $library($hosted + array('poster' => array('id' => 9)))[0]);

// YouTube or Vimeo: a poster and a play button only.
$html = $render($external("https://www.youtube.com/watch?v=$id", array('poster' => $jpg, 'title' => 'Product tour')));
check('video external: a frame holding one play button with the poster and the play icon', $box($button("youtube:$id", 'Product tour', $poster)) === $html && '' !== Icons::svg('play'));
check('video external: the page names no outside address before a click', 0 === preg_match('#(?:https?:)?//(?!example\.test/)#i', $html) && 0 === preg_match('/youtube\.com|youtu\.be|youtube-nocookie|vimeo\.com|ytimg/i', $html) && array('https://example.test/p.jpg') === (preg_match_all('#https?://[^"\s<>]+#', $html, $urls) ? $urls[0] : array()));
check('video external: no player, no frame and no link is printed, only the poster asks for a file', false === stripos($html, '<iframe') && false === stripos($html, '<video') && false === stripos($html, '<a ') && false === stripos($html, 'href=') && 1 === substr_count($html, 'src=') && false !== strpos($html, '<img src="' . $jpg . '"'));
check('video external: without a poster the button holds the icon alone, on the dark frame', $box($button("youtube:$id")) === $render($external("https://youtu.be/$id")) && false === strpos($render($external("https://youtu.be/$id")), '<img'));
check('video external: a media library poster prints the WordPress markup in the large size, as a decorative image', array($box($button("youtube:$id", 'Video', '<img src="lib.jpg" class="uniblocks-video__poster" alt="">')), array(), array(array(9, 'large', false, array('class' => 'uniblocks-video__poster')))) === $library($external("https://youtu.be/$id", array('poster' => array('id' => 9, 'url' => $jpg, 'alt' => 'A cat'))), '', '<img src="lib.jpg" class="uniblocks-video__poster" alt="">'));
check('video external: the button is a real button named after the video, the title also names the player to come', false !== strpos($html, '<button class="uniblocks-video__play" type="button" ') && false !== strpos($html, ' data-uniblocks-title="Product tour" aria-label="Play: Product tour">') && false !== strpos($render($external("https://youtu.be/$id")), ' data-uniblocks-title="Video" aria-label="Play: Video">'));
$GLOBALS['uniblocks_mark_i18n'] = true;
$marked = $render($external("https://youtu.be/$id"));
$named  = $render($external("https://youtu.be/$id", array('title' => 'Tour')));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('video external: the names are translatable, a title is used as written', false !== strpos($marked, ' data-uniblocks-title="[uniblocks]Video" aria-label="[uniblocks]Play: [uniblocks]Video">') && false !== strpos($named, ' data-uniblocks-title="Tour" aria-label="[uniblocks]Play: Tour">'));

// Accepted page addresses: only the video id is taken from them.
$youtube = array("https://www.youtube.com/watch?v=$id", "https://youtube.com/watch?v=$id", "http://www.youtube.com/watch?v=$id", "https://m.youtube.com/watch?v=$id", "https://www.youtube.com/watch?v=$id&t=30s", "https://www.youtube.com/watch?feature=share&v=$id", "https://www.youtube.com/watch?v=$id#t=5", "https://youtu.be/$id", "https://youtu.be/$id?si=AbC_d-1", "https://www.youtube.com/shorts/$id", "https://www.youtube.com/shorts/$id?feature=share", "https://www.youtube.com/embed/$id", "https://WWW.YouTube.com/watch?v=$id", "  https://youtu.be/$id  ");
check('video external: YouTube watch, short link, Shorts and embed addresses give the video id', array() === array_filter($youtube, static fn($url) => "youtube:$id" !== $found($url)));
check('video external: a YouTube id keeps its case, its dash and its underscore', 'youtube:a-B_c1D2e3F' === $found('https://youtu.be/a-B_c1D2e3F'));
$vimeo = array('https://vimeo.com/123456789' => 'vimeo:123456789', 'https://www.vimeo.com/123456789' => 'vimeo:123456789', 'http://vimeo.com/123456789/' => 'vimeo:123456789', 'https://vimeo.com/123456789?share=copy' => 'vimeo:123456789', 'https://vimeo.com/123456789#t=10s' => 'vimeo:123456789', 'https://player.vimeo.com/video/123456789' => 'vimeo:123456789', 'https://player.vimeo.com/video/123456789?h=abcdef0123' => 'vimeo:123456789', 'https://vimeo.com/123456789/abcdef0123' => 'vimeo:123456789:abcdef0123', 'https://vimeo.com/7' => 'vimeo:7');
check('video external: Vimeo addresses give the numeric id, an unlisted video also its hash', array() === array_filter($vimeo, static fn($expected, $url) => $expected !== $found($url), ARRAY_FILTER_USE_BOTH));
check('video external: a Vimeo video is a play button like a YouTube one', $box($button('vimeo:123456789', 'Tour', $poster)) === $render($external('https://vimeo.com/123456789', array('poster' => $jpg, 'title' => 'Tour'))));

// Rejected addresses render nothing.
$rejected = array(
	"https://evil.example/watch?v=$id", "https://youtube.com.evil.example/watch?v=$id", "https://evil.example/https://youtu.be/$id", "https://evil.example/?u=https://www.youtube.com/watch?v=$id", "https://youtu.be.evil.example/$id", "https://youtube.com@evil.example/watch?v=$id", "https://evil.example\\@youtube.com/watch?v=$id", "https://xyoutube.com/watch?v=$id", "https://notyoutu.be/$id", "https://www.youtube-nocookie.com/embed/$id", "https://music.youtube.com/watch?v=$id", "https://www.dailymotion.com/video/x8abcde", 'https://example.test/v.mp4',
	"//www.youtube.com/watch?v=$id", "www.youtube.com/watch?v=$id", "youtu.be/$id", "ftp://youtu.be/$id", "javascript:https://youtu.be/$id", "/watch?v=$id", $id, "youtube:$id",
	'https://www.youtube.com/watch?v=short', "https://www.youtube.com/watch?v={$id}x", "https://www.youtube.com/watch?xv=$id", "https://www.youtube.com/watch#v=$id", "https://www.youtube.com/watch?v=", 'https://www.youtube.com/', "https://www.youtube.com/playlist?list=$id", "https://www.youtube.com/channel/$id", "https://youtu.be/$id.js", "https://youtu.be/a/$id",
	'https://vimeo.com/', 'https://vimeo.com/channels/staffpicks/123456789', 'https://vimeo.com/user123', 'https://vimeo.com/123abc', 'https://vimeo.com/123456789/not-hex!', 'https://vimeo.com/-1', 'https://vimeo.com.evil.example/123456789', 'https://evil.example/vimeo.com/123456789', 'https://player.vimeo.com/123456789', 'https://player.vimeo.com.evil.example/video/123456789',
);
check('video external: any other host, any look-alike of an accepted host and any other page of an accepted host render nothing', array() === array_filter($rejected, static fn($url) => '' !== $render($external($url, array('poster' => $jpg, 'title' => 'Tour')))));
check('video external: an address that is not a string or is empty renders nothing', array() === array_filter(array('', ' ', null, 5, true, array("https://youtu.be/$id"), new stdClass()), static fn($url) => '' !== $render(array('source' => 'external', 'externalUrl' => $url))));

// The script: the only place an outside address exists, and it is fixed.
$script = $files('script.js');
check('video script: the player addresses are the two fixed hosts, youtube-nocookie.com and player.vimeo.com', array('https://www.youtube-nocookie.com/embed/', 'https://player.vimeo.com/video/') === (preg_match_all('#https?://[^\'"`\s]+#', $script, $urls) ? $urls[0] : array()));
check('video script: the player is made on a click of the play button, from a provider and an id of a fixed form', 1 === substr_count($script, "document.addEventListener('click',") && 1 === substr_count($script, "document.createElement('iframe')") && strpos($script, "document.addEventListener('click',") < strpos($script, "document.createElement('iframe')") && false !== strpos($script, "target.closest('.uniblocks-video__play')") && false !== strpos($script, '/^(youtube|vimeo):([\w-]+)(?::([\da-fA-F]+))?$/.exec(') && false !== strpos($script, 'if (!provider) return;'));
check('video script: what the template prints fits the form the script accepts', array() === array_filter(array_merge(array("youtube:$id", 'youtube:a-B_c1D2e3F'), array_values($vimeo)), static fn($video) => 1 !== preg_match('/^(youtube|vimeo):([\w-]+)(?::([\da-fA-F]+))?$/D', $video)));
check('video script: the player replaces the button, keeps the focus and carries a title', false !== strpos($script, 'button.replaceWith(player)') && false !== strpos($script, 'player.focus()') && false !== strpos($script, 'title: button.dataset.uniblocksBlockTitle'));
check('video script: nothing runs before a click and nothing is written as markup', 0 === preg_match('/innerHTML|insertAdjacentHTML|document\.write|eval\(|fetch\(|XMLHttpRequest|new Image|DOMContentLoaded|IntersectionObserver/', $script));

// Aspect ratio.
check('video: every aspect ratio is a class modifier of the root with a rule of its own', array('16-9', '4-3', '1-1', '9-16') === array_keys($def['properties']['ratio']['options']) && array() === array_filter(array('4-3', '1-1', '9-16'), static fn($ratio) => $box($player(), 'class="uniblocks-video uniblocks-video--' . $ratio . '"') !== $render($hosted + array('ratio' => $ratio)) || false === strpos($files('style.css'), "\n.uniblocks-video--$ratio .uniblocks-video__frame {\n")));
check('video: an unlisted aspect ratio falls back to 16:9', array() === array_filter(array('21-9', '16:9', '4-3" onclick="x', array('4-3'), 43), static fn($ratio) => $box($player()) !== $render($hosted + array('ratio' => $ratio))));

// Style properties.
check('video: the play button colour and the maximum width become their variables on the root, in definition order', $box($player(), 'class="uniblocks-video uniblocks-video--16-9" style="--uniblocks-accent:#ff0000;--uniblocks-video-max-width:640px"') === $render($hosted + array('maxWidth' => 640, 'accentColor' => '#ff0000')));
check('video: an out-of-range width is clamped, an invalid colour or width adds no style', $box($player(), 'class="uniblocks-video uniblocks-video--16-9" style="--uniblocks-video-max-width:2000px"') === $render($hosted + array('maxWidth' => 99999)) && $box($player(), 'class="uniblocks-video uniblocks-video--16-9" style="--uniblocks-video-max-width:200px"') === $render($hosted + array('maxWidth' => 0)) && array() === array_filter(array(array('accentColor' => 'red'), array('accentColor' => '#fff;color:red'), array('maxWidth' => 'wide'), array('maxWidth' => '640px;color:red'), array('maxWidth' => array(640))), static fn($raw) => $box($player()) !== $render($hosted + $raw)));
check('video: with native style the style values are left to the builder', $box($player(), 'class="uniblocks-video uniblocks-video--4-3"') === Renderer::render('video', $hosted + array('maxWidth' => 640, 'accentColor' => '#ff0000', 'ratio' => '4-3'), '', true));
check('video: the class and the style join the ones the root attributes already carry', $box($player(), 'class="uniblocks-video wp-block-test uniblocks-video--1-1" style="color:red;--uniblocks-video-max-width:640px" id="x"') === $render($hosted + array('maxWidth' => 640, 'ratio' => '1-1'), 'class="uniblocks-video wp-block-test" style="color:red;" id="x"'));
check('video: the template prints no style variable itself and the stylesheet reads them, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'var(--uniblocks-video-max-width, none)') && false !== strpos($files('style.css'), 'var(--uniblocks-accent, rgb(0 0 0 / 0.7))') && false === strpos($files('style.css'), '!important'));
check('video: the player, the poster and the button are styled with two classes, the hover and focus states of the button with three', array() === array_filter(array('player', 'poster', 'play', 'icon'), static fn($part) => false === strpos($files('style.css'), "\n.uniblocks-video .uniblocks-video__$part {\n")) && false !== strpos($files('style.css'), "\n.uniblocks-video .uniblocks-video__play,\n.uniblocks-video .uniblocks-video__play:is(:hover, :focus) {\n") && false !== strpos($files('style.css'), "\n.uniblocks-video .uniblocks-video__play:focus-visible .uniblocks-video__icon {\n"));

// Hostile input.
$evil = $render($external("https://youtu.be/$id", array('poster' => array('url' => $jpg . '" onload="alert(2)', 'alt' => 'x" onload="alert(3)'), 'title' => '" onfocus="alert(1)"><script>alert(4)</script>', 'ratio' => '16-9" onclick="x', 'accentColor' => '#fff" onmouseover="x', 'maxWidth' => '9;color:red')));
check('video hostile: no script tag and no new attribute reach the output', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+="/', $evil) && 1 === substr_count($evil, '<button ') && 1 === substr_count($evil, '<img ') && false === strpos($evil, 'style='));
check('video hostile: the title cannot break out of the attributes that carry it', false !== strpos($evil, ' data-uniblocks-title="&quot; onfocus=&quot;alert(1)&quot;&gt;" aria-label="Play: &quot; onfocus=&quot;alert(1)&quot;&gt;">'));
check('video hostile: the poster URL cannot break out of its attribute and its stored alt text is not used', 1 === preg_match('@<img src="https://example\.test/[^" <>]+" alt="" class="uniblocks-video__poster" loading="lazy">@', $evil));
check('video hostile: every attribute value is free of raw quotes and angle brackets', 0 === preg_match('/="[^"]*[<>][^"]*"/', preg_replace('@<svg.*?</svg>@s', '', $evil)) && 0 === substr_count($evil, '"') % 2);
check('video hostile: an address carrying markup or a second address is refused whole', array() === array_filter(array("https://youtu.be/$id\"><script>alert(1)</script>", "https://youtu.be/$id\" onclick=\"alert(1)", "https://youtu.be/$id'><img src=x onerror=alert(1)>", "https://www.youtube.com/watch?v=$id\"+onload=\"x", "https://vimeo.com/123456789\"><script>alert(1)</script>", "https://vimeo.com/123456789/abc\" onclick=\"x"), static fn($url) => '' !== $render($external($url))));
check('video hostile: whatever follows a valid id is dropped, never printed', "youtube:$id" === $found("https://youtu.be/$id?x=\"><b>&y='z'") && "youtube:$id" === $found("https://www.youtube.com/watch?v=$id&list=PL\"onclick=x") && 'vimeo:123456789' === $found('https://vimeo.com/123456789?x="><b>'));
$evil = $render(array('file' => array('id' => '7" onerror="x', 'url' => $mp4 . '" onerror="alert(1)'), 'poster' => array('url' => $jpg . '"><script>alert(2)</script>'), 'title' => '"><script>alert(3)</script>'));
check('video hostile: the file and poster URLs of the player cannot break out of their attributes', 1 === preg_match('@^<div class="uniblocks-video uniblocks-video--16-9">\n\t<div class="uniblocks-video__frame"><video class="uniblocks-video__player" controls preload="none" playsinline src="https://example\.test/[^" <>]+" poster="https://example\.test/[^" <>]+" aria-label="&quot;&gt;"></video></div>\n</div>\n$@', $evil));
check('video hostile: an id that is not a number never reaches the media library', array() === $library(array('file' => array('id' => '7" onerror="x', 'url' => $mp4)), 'https://example.test/library')[1]);
check('video hostile: wrong types everywhere render nothing or the bare player', '' === $render(array('source' => array('external'), 'file' => 5, 'externalUrl' => array('x'), 'poster' => new stdClass(), 'title' => array('x'), 'ratio' => array('4-3'), 'accentColor' => array('#fff'), 'maxWidth' => array(1))) && $box($player()) === $render($hosted + array('source' => 5, 'externalUrl' => new stdClass(), 'poster' => true, 'title' => array('x'), 'ratio' => new stdClass(), 'accentColor' => 5, 'maxWidth' => new stdClass())));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render($hosted);
check('video: rendering enqueues the component style and script', array('wp_enqueue_style' => array(array('uniblocks-video')), 'wp_enqueue_script' => array(array('uniblocks-video'))) === $GLOBALS['uniblocks_calls']);
