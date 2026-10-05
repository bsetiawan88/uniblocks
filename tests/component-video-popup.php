<?php
/**
 * Video popup component tests: the definition, the default poster without a player, a hosted file and a YouTube or Vimeo video behind an inert template, the rejected addresses, the ratio and maximum width, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('video-popup', $raw, $attrs);
$def    = Registry::get('video-popup');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

$mp4      = 'https://example.test/v.mp4';
$external = static fn(string $url, array $raw = array()) => $render(array('source' => 'external', 'externalUrl' => $url) + $raw);
check('video-popup: the definition loads with its properties in order', is_array($def) && array('source', 'file', 'externalUrl', 'poster', 'title', 'buttonLabel', 'ratio', 'accentColor', 'maxWidth', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('hosted', 'external') === array_keys($def['properties']['source']['options']) && 'media' === $def['properties']['file']['type'] && 'video' === $def['properties']['file']['mime'] && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && array('lightbox') === $def['helpers']);
check('video-popup defaults: without a video the poster and the title show, with no link and no template', false !== strpos($html, 'uniblocks-video-popup--16-9') && false !== strpos($html, '<div class="uniblocks-video-popup__trigger">') && false !== strpos($html, 'class="uniblocks-video-popup__poster"') && false !== strpos($html, '>Watch the video</span>') && false === strpos($html, '<a ') && false === strpos($html, '<template'));
$hosted = $render(array('source' => 'hosted', 'file' => array('url' => $mp4)));
check('video-popup hosted: a lightbox trigger names the video and points at a template holding a native player, nothing playing before a click', 1 === preg_match('/<a class="uniblocks-video-popup__trigger" role="button" aria-haspopup="dialog" href="#(uniblocks-video-popup-\d+)" aria-label="Play video: Watch the video" data-uniblocks-lightbox="\1" data-uniblocks-lightbox-template="\1-player">/', $hosted) && 1 === preg_match('/<template id="uniblocks-video-popup-\d+-player"><div class="uniblocks-video-popup__stage"><video class="uniblocks-video-popup__player" controls autoplay playsinline src="https:\/\/example\.test\/v\.mp4"><\/video><\/div><\/template>/', $hosted) && false !== strpos($hosted, 'popup__icon'));
$youtube = $external('https://youtu.be/dQw4w9WgXcQ');
check('video-popup external: the player is an iframe of the privacy-friendly host inside the template, never on the page', 1 === preg_match('/<template id="[^"]+"><div class="uniblocks-video-popup__stage"><iframe class="uniblocks-video-popup__player" src="https:\/\/www\.youtube-nocookie\.com\/embed\/dQw4w9WgXcQ\?autoplay=1" title="Watch the video" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"><\/iframe><\/div><\/template>/', $youtube) && 1 === substr_count($youtube, '<iframe') && strpos($youtube, '<template') < strpos($youtube, '<iframe') && false !== strpos($external('https://vimeo.com/123456789'), 'https://player.vimeo.com/video/123456789'));
check('video-popup external: any other host, any look-alike and a missing address leave the poster without a player', array() === array_filter(array('https://evil.example/watch?v=dQw4w9WgXcQ', 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', 'https://example.test/v.mp4', '', 'dQw4w9WgXcQ'), static fn($url) => false !== strpos($external($url), '<template') || false !== strpos($external($url), '<iframe')));
check('video-popup hosted: a file that is not an http or https address leaves the poster without a player', array() === array_filter(array('javascript:alert(1)', 'ftp://example.test/v.mp4', '/uploads/v.mp4'), static fn($url) => false !== strpos($render(array('file' => array('url' => $url))), '<video')));
check('video-popup: the button label, the title and the poster alt are used in the trigger, with a translatable default for an empty label', false !== strpos($render(array('file' => array('url' => $mp4), 'buttonLabel' => 'Watch', 'title' => 'Tour')), 'aria-label="Watch: Tour"') && false !== strpos($render(array('file' => array('url' => $mp4), 'buttonLabel' => '', 'title' => '')), 'aria-label="Play video: Video"'));
check('video-popup: the ratio becomes a class modifier, an unlisted one falls back, and the maximum width a clamped variable', false !== strpos($render(array('ratio' => '4-3')), '--4-3') && false !== strpos($render(array('ratio' => '21-9')), '--16-9') && false !== strpos($render(array('maxWidth' => 640)), '--uniblocks-video-popup-max-width:640px') && false !== strpos($render(array('maxWidth' => 99999)), 'max-width:2000px') && false !== strpos($render(array('maxWidth' => 5)), 'max-width:200px'));
check('video-popup: rendering enqueues the style and the lightbox helper, without a script of its own', array('wp_enqueue_style' => array(array('uniblocks-video-popup')), 'wp_enqueue_script' => array(array('uniblocks-helper-lightbox'))) === $calls && array('uniblocks-helper-lightbox') === Assets::handles('video-popup', 'script'));
$evil = $render(array('source' => 'external', 'externalUrl' => 'https://youtu.be/dQw4w9WgXcQ"><script>alert(1)</script>', 'title' => $bad, 'buttonLabel' => $bad, 'poster' => array('url' => 'https://example.test/p.jpg', 'alt' => $bad), 'ratio' => $bad, 'maxWidth' => $bad, 'accentColor' => $bad));
check('video-popup hostile: an address carrying markup is refused whole, the texts are escaped', false === stripos($evil, '<script') && false === strpos($evil, '<iframe') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
$evil = $render(array('file' => array('url' => $mp4 . $bad), 'title' => $bad));
check('video-popup hostile: the file address and the title cannot break out of their attributes', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
