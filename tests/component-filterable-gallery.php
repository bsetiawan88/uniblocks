<?php
/**
 * Filterable gallery component tests: the definition, the default filters and items, the categories, the All label, the columns and gap, items without an image, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('filterable-gallery', $raw, $attrs);
$def    = Registry::get('filterable-gallery');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('filterable-gallery: the definition loads with its properties in order', is_array($def) && array('items', 'allLabel', 'columns', 'gap', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('image', 'category') === array_keys($def['properties']['items']['fields']) && 3 === count($def['properties']['items']['default']) && 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 2 === $def['schemaVersion'] && array('lightbox') === $def['helpers']);
check('filterable-gallery defaults: an All button pressed and one button per unique category, not pressed', 3 === substr_count($html, '__filter"') && 1 === substr_count($html, 'aria-pressed="true"') && 2 === substr_count($html, 'aria-pressed="false"') && false !== strpos($html, 'data-uniblocks-filter="" aria-pressed="true">All</button>') && false !== strpos($html, 'data-uniblocks-filter="Nature"') && 1 === substr_count($html, 'data-uniblocks-filter="City"'));
check('filterable-gallery defaults: three items with their category, in one lightbox group', 3 === substr_count($html, '__item"') && 2 === substr_count($html, 'data-uniblocks-category="Nature"') && 1 === substr_count($html, 'data-uniblocks-category="City"') && 1 === (preg_match_all('/data-uniblocks-group="([^"]+)"/', $html, $group) ? count(array_unique($group[1])) : 0) && false !== strpos($html, '--uniblocks-filterable-gallery-columns:3'));
check('filterable-gallery: the All label is printed', false !== strpos($render(array('allLabel' => 'Everything')), '>Everything</button>'));
check('filterable-gallery: without a category no filter bar is printed', false === strpos($render(array('items' => array(array('image' => array('url' => 'https://example.test/a.jpg'), 'category' => '')))), '__filters'));
check('filterable-gallery: an item without an image is dropped, and no item renders nothing', 1 === substr_count($render(array('items' => array(array('image' => array('url' => 'https://example.test/a.jpg'), 'category' => 'x'), array('image' => array(), 'category' => 'y')))), '__item"') && '' === $render(array('items' => array(array('image' => array(), 'category' => 'x')))) && '' === $render(array('items' => array())));
check('filterable-gallery: the columns and the gap become their variables and are clamped', false !== strpos($render(array('columns' => 4, 'gap' => 12)), 'columns:4;--uniblocks-filterable-gallery-gap:12px') && false !== strpos($render(array('columns' => 99)), 'columns:8'));
check('filterable-gallery: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-filterable-gallery')), 'wp_enqueue_script' => array(array('uniblocks-filterable-gallery'))) === $calls && array('uniblocks-filterable-gallery') === Assets::handles('filterable-gallery', 'script'));
$evil = $render(array('items' => array(array('image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'category' => $bad)), 'allLabel' => $bad, 'columns' => $bad, 'gap' => $bad, 'accentColor' => $bad));
check('filterable-gallery hostile: the category, the label and the alt text are escaped', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
