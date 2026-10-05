<?php
/**
 * Tabs component tests: the definition, the default tabs and panels with their ARIA wiring, orientation, icons, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('tabs', $raw, $attrs);
$def    = Registry::get('tabs');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();

check('tabs: the definition loads with its properties in order', is_array($def) && array('items', 'orientation', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('tabs: the items are a repeater of a title, an icon and a content, two tabs by default', array('title', 'icon', 'content') === array_keys($def['properties']['items']['fields']) && 2 === count($def['properties']['items']['default']) && 'horizontal' === $def['properties']['orientation']['default']);
check('tabs defaults: a tablist of two tab buttons and two panels, the first tab selected and its panel open', 1 === substr_count($html, 'role="tablist"') && 2 === substr_count($html, 'role="tab"') && 2 === substr_count($html, 'role="tabpanel"') && 1 === substr_count($html, 'aria-selected="true"') && 1 === substr_count($html, 'aria-selected="false" tabindex="-1"') && 1 === substr_count($html, ' hidden>') && false !== strpos($html, 'uniblocks-tabs--horizontal'));
check('tabs defaults: the default titles and contents are printed', false !== strpos($html, '>First tab</button>') && false !== strpos($html, '>Second tab</button>') && false !== strpos($html, '<p>Content of the first tab.</p>'));
check('tabs: every tab controls its panel and every panel is labelled by its tab', 1 === preg_match('/id="(uniblocks-tabs-\d+)-tab-0" aria-controls="\1-panel-0"/', $html) && 1 === preg_match('/id="(uniblocks-tabs-\d+)-panel-1" aria-labelledby="\1-tab-1"/', $html));
check('tabs: two instances never share an id', 1 === preg_match('/uniblocks-tabs-(\d+)-tab-0/', $html, $a) && 1 === preg_match('/uniblocks-tabs-(\d+)-tab-0/', $render(), $b) && $a[1] !== $b[1]);
check('tabs: the vertical orientation reaches the class and aria-orientation, an unlisted one falls back to horizontal', false !== strpos($render(array('orientation' => 'vertical')), 'uniblocks-tabs--vertical') && false !== strpos($render(array('orientation' => 'vertical')), 'aria-orientation="vertical"') && false !== strpos($render(array('orientation' => 'diagonal')), 'aria-orientation="horizontal"'));
check('tabs: an icon is printed inside its tab', false !== strpos($render(array('items' => array(array('title' => 'A', 'icon' => 'star', 'content' => 'x')))), '<svg') && false === strpos($html, '<svg'));
check('tabs: no tab renders nothing', '' === $render(array('items' => array())));
check('tabs: the accent colour becomes the shared variable, an invalid one adds nothing', false !== strpos($render(array('accentColor' => '#ff0000')), '--uniblocks-accent:#ff0000') && false === strpos($render(array('accentColor' => 'red;x')), 'style='));
check('tabs: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-tabs')), 'wp_enqueue_script' => array(array('uniblocks-tabs'))) === (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })() && array('uniblocks-tabs') === Assets::handles('tabs', 'script'));
$evil = $render(array('orientation' => $bad, 'accentColor' => $bad, 'items' => array(array('title' => $bad, 'icon' => $bad, 'content' => $bad))));
check('tabs hostile: a title is escaped, a content keeps no script, no other value breaks out', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil));
