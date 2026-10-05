<?php
/**
 * Code block component tests: the definition, the default block with its copy button, the file name and language, the line numbers, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('code-block', $raw, $attrs);
$def    = Registry::get('code-block');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('code-block: the definition loads with its properties in order', is_array($def) && array('code', 'language', 'fileName', 'lineNumbers', 'copyLabel', 'copiedLabel', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'code' === $def['properties']['code']['type'] && 'plain' === $def['properties']['code']['sanitize'] && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('code-block defaults: the code is printed as text in a focusable pre, with a hidden copy button, a status and the copied label for the script', false !== strpos($html, '<pre class="uniblocks-code-block__pre" tabindex="0"><code>&lt;?php') && false !== strpos($html, "echo &#039;Hello&#039;;") && false !== strpos($html, '<button class="uniblocks-code-block__copy" type="button" hidden>Copy</button>') && false !== strpos($html, 'role="status"') && false !== strpos($html, 'data-uniblocks-copied="Copied"') && false === strpos($html, 'aria-label=') && false === strpos($html, 'has-lines') && false === strpos($html, '__line'));
check('code-block: the file name and the language are printed and name the pre', false !== ($named = $render(array('fileName' => 'a.html', 'language' => 'html'))) && false !== strpos($named, '__title">a.html</span>') && false !== strpos($named, '__language">html</span>') && false !== strpos($named, 'aria-label="a.html html"'));
check('code-block: with line numbers each line is a span of its own and the root says so', false !== ($lines = $render(array('code' => "a\nb\nc", 'lineNumbers' => true))) && false !== strpos($lines, 'uniblocks-code-block has-lines') && 3 === substr_count($lines, 'class="uniblocks-code-block__line"') && false !== strpos($lines, "a\n</span>"));
check('code-block: the labels are printed', false !== ($labels = $render(array('copyLabel' => 'Copy it', 'copiedLabel' => 'Done'))) && false !== strpos($labels, '>Copy it</button>') && false !== strpos($labels, 'data-uniblocks-copied="Done"'));
check('code-block: an empty code renders nothing', '' === $render(array('code' => '')) && '' === $render(array('code' => " \n ")));
check('code-block: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-code-block')), 'wp_enqueue_script' => array(array('uniblocks-code-block'))) === $calls && array('uniblocks-code-block') === Assets::handles('code-block', 'script'));
$evil = $render(array('code' => '</code></pre><script>alert(1)</script><img src=x onerror=alert(1)>', 'language' => $bad, 'fileName' => $bad, 'copyLabel' => $bad, 'copiedLabel' => $bad, 'lineNumbers' => true, 'accentColor' => $bad));
check('code-block hostile: the code is shown as text and cannot close its own element, the labels are escaped', false === stripos($evil, '<script') && false === stripos($evil, '<img') && 1 === substr_count($evil, '</pre>') && false !== strpos($evil, '&lt;/code&gt;&lt;/pre&gt;&lt;script&gt;') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
