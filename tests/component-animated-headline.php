<?php
/**
 * Animated headline component tests: the definition, the default sentence with its rotating words, the screen reader sentence, the tag and effect, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('animated-headline', $raw, $attrs);
$def    = Registry::get('animated-headline');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('animated-headline: the definition loads with its properties in order', is_array($def) && array('before', 'words', 'after', 'tag', 'effect', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('fade', 'type', 'slide') === array_keys($def['properties']['effect']['options']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('in-view') === $def['helpers']);
check('animated-headline defaults: a heading with the full sentence for screen readers and the rotating part hidden from them', false !== strpos($html, '<h2 class="uniblocks-animated-headline__title">') && false !== strpos($html, '__sr">We build websites that last.</span>') && false !== strpos($html, '<span aria-hidden="true">We build') && 3 === substr_count($html, 'uniblocks-animated-headline__word') - 1 && 1 === substr_count($html, 'word is-active">websites<') && false !== strpos($html, 'that last.</span>') && false !== strpos($html, 'uniblocks-animated-headline--fade') && false !== strpos($html, 'data-uniblocks-in-view="0.5"'));
check('animated-headline: the tag and the effect are chosen from their lists, unlisted ones fall back', false !== strpos($render(array('tag' => 'p', 'effect' => 'type')), '<p class="uniblocks-animated-headline__title">') && false !== strpos($render(array('tag' => 'p', 'effect' => 'type')), '--type') && false !== strpos($render(array('tag' => 'script', 'effect' => 'zzz')), '<h2 class') && false !== strpos($render(array('tag' => 'script', 'effect' => 'zzz')), '--fade'));
check('animated-headline: without a word only the text around prints, and without any text nothing', false === strpos($render(array('words' => array())), '__words') && 1 === preg_match('/__sr">We build\s+that last\.<\/span>/', $render(array('words' => array()))) && '' === $render(array('before' => '', 'after' => '', 'words' => array())) && '' === $render(array('before' => '', 'after' => '', 'words' => array(array('word' => '')))));
check('animated-headline: the words alone make a headline', false !== strpos($render(array('before' => '', 'after' => '', 'words' => array(array('word' => 'Hi')))), '__sr">Hi</span>'));
check('animated-headline: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-animated-headline')), 'wp_enqueue_script' => array(array('uniblocks-animated-headline'))) === $calls && array('uniblocks-animated-headline') === Assets::handles('animated-headline', 'script'));
$evil = $render(array('before' => $bad, 'after' => $bad, 'words' => array(array('word' => $bad)), 'tag' => $bad, 'effect' => $bad, 'accentColor' => $bad));
check('animated-headline hostile: the texts are escaped and no value breaks out of its attribute', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
