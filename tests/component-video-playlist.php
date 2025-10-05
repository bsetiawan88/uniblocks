<?php
/**
 * Video playlist component tests: the definition, the default playlist with its first video on the stage, the play button of a hosted file and of a YouTube or Vimeo video, dropped videos, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('video-playlist', $raw, $attrs);
$def    = Registry::get('video-playlist');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$two    = array('items' => array(array('title' => 'First video', 'externalUrl' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'duration' => '3:33'), array('title' => 'Second video', 'externalUrl' => 'https://vimeo.com/76979871', 'duration' => '5:20')));
$html   = $render($two);
$calls  = (static function () use ($render, $two) { $GLOBALS['uniblocks_calls'] = array(); $render($two); return $GLOBALS['uniblocks_calls']; })();

$mp4  = 'https://example.test/v.mp4';
$list = static fn(array ...$items) => $render(array('items' => $items));
check('video-playlist: the definition loads with its properties in order', is_array($def) && array('items', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('title', 'source', 'file', 'externalUrl', 'poster', 'duration') === array_keys($def['properties']['items']['fields']) && 'media' === $def['properties']['items']['fields']['file']['type'] && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('video-playlist defaults: one entry with no address and no sample video, so nothing is printed', '' === $render() && array(array('title' => 'Video', 'source' => 'external', 'externalUrl' => '', 'duration' => '')) === $def['properties']['items']['default']);
check('video-playlist two videos: the first video on the stage as a play button, a list of two items with their duration, the first current', 1 === substr_count($html, '<div class="uniblocks-video-playlist__stage"><button') && 2 === substr_count($html, '__item"') && 1 === substr_count($html, 'aria-current="true"') && false !== strpos($html, '__name">First video</span><span class="uniblocks-video-playlist__duration">3:33</span>') && false !== strpos($html, '__name">Second video</span>') && 2 === substr_count($html, '<template>') && 3 === substr_count($html, 'class="uniblocks-video-playlist__play"'));
check('video-playlist two videos: no iframe, no video element and no outside request before a click, only the address the script will load', false === strpos($html, '<iframe') && false === strpos($html, '<video') && false !== strpos($html, 'data-uniblocks-kind="embed" data-uniblocks-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1" data-uniblocks-title="First video" aria-label="Play: First video"') && false !== strpos($html, 'data-uniblocks-src="https://player.vimeo.com/video/76979871?autoplay=1"'));
check('video-playlist: a hosted file is a file button with its poster, and an empty title falls back to a translatable name', false !== ($file = $list(array('title' => '', 'source' => 'hosted', 'file' => array('url' => $mp4), 'poster' => array('url' => 'https://example.test/p.jpg')))) && false !== strpos($file, 'data-uniblocks-kind="file" data-uniblocks-src="' . $mp4 . '" data-uniblocks-title="Video" aria-label="Play: Video"') && false !== strpos($file, '<img src="https://example.test/p.jpg" alt=""') && false === strpos($file, '__duration'));
check('video-playlist: a video without a usable address is dropped, and none left renders nothing', 1 === substr_count($list(array('title' => 'a', 'externalUrl' => 'https://youtu.be/dQw4w9WgXcQ'), array('title' => 'b', 'externalUrl' => 'https://evil.example/x'), array('title' => 'c', 'source' => 'hosted', 'file' => array('url' => 'javascript:alert(1)'))), '__item"') && '' === $list(array('title' => 'b', 'externalUrl' => 'https://evil.example/x')) && '' === $render(array('items' => array())));
check('video-playlist: only the first video is current and on the stage', false !== ($three = $list(array('title' => 'a', 'externalUrl' => 'https://youtu.be/dQw4w9WgXcQ'), array('title' => 'b', 'externalUrl' => 'https://vimeo.com/123456789'))) && 1 === preg_match('/__stage"><button[^>]*data-uniblocks-title="a"/', $three) && 1 === substr_count($three, 'aria-current'));
check('video-playlist: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-video-playlist')), 'wp_enqueue_script' => array(array('uniblocks-video-playlist'))) === $calls && array('uniblocks-video-playlist') === Assets::handles('video-playlist', 'script'));
$evil = $list(array('title' => $bad, 'source' => 'hosted', 'file' => array('url' => $mp4 . $bad), 'poster' => array('url' => 'https://example.test/p.jpg', 'alt' => $bad), 'duration' => $bad), array('title' => $bad, 'externalUrl' => 'https://youtu.be/dQw4w9WgXcQ"><script>alert(1)</script>'));
check('video-playlist hostile: the titles and durations are escaped, an address carrying markup is refused and nothing breaks out of an attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2 && 1 === substr_count($evil, '__item"'));
