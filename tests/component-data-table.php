<?php
/**
 * Data table component tests: the definition, the default table with its header, the options, quoted values, nothing to show, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('data-table', $raw, $attrs);
$def    = Registry::get('data-table');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('data-table: the definition loads with its properties in order', is_array($def) && array('data', 'caption', 'header', 'sortable', 'searchable', 'striped', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && 'code' === $def['properties']['data']['type'] && 'plain' === $def['properties']['data']['sanitize'] && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('data-table defaults: a scrollable table with a header row of scoped column headers and three body rows', false !== strpos($html, 'uniblocks-data-table__scroll') && 1 === substr_count($html, '<thead>') && 3 === substr_count($html, '<th scope="col">') && false !== strpos($html, '<th scope="col">Name</th>') && 3 === substr_count($html, '<tr><td>') && false !== strpos($html, '<td>Grace</td><td>Admiral</td><td>88</td>') && false === strpos($html, '<caption'));
check('data-table defaults: striped and sortable for the script, without a search, with the row count text', false !== strpos($html, 'uniblocks-data-table is-striped') && false !== strpos($html, 'data-uniblocks-sortable') && false === strpos($html, 'data-uniblocks-search') && false !== strpos($html, 'data-uniblocks-count="%d rows"'));
check('data-table: the options are printed or removed', false !== ($opts = $render(array('caption' => 'Staff', 'searchable' => true, 'sortable' => false, 'striped' => false))) && false !== strpos($opts, '<caption>Staff</caption>') && false !== strpos($opts, 'data-uniblocks-search="Search"') && false === strpos($opts, 'data-uniblocks-sortable') && false === strpos($opts, 'is-striped'));
check('data-table: without a header row every row is a body row', false === strpos(($plain = $render(array('header' => false))), '<thead>') && 4 === substr_count($plain, '<tr><td>'));
check('data-table: a quoted value keeps its comma, a short row stays short', false !== strpos($render(array('data' => "A,B\n\"x,1\",2\n3")), '<td>x,1</td><td>2</td>') && false !== strpos($render(array('data' => "A,B\n\"x,1\",2\n3")), '<tr><td>3</td></tr>'));
check('data-table: an empty data renders nothing', '' === $render(array('data' => '')) && '' === $render(array('data' => " \n ")));
check('data-table: the accent colour becomes the shared variable', false !== strpos($render(array('accentColor' => '#abcdef')), '--uniblocks-accent:#abcdef'));
check('data-table: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-data-table')), 'wp_enqueue_script' => array(array('uniblocks-data-table'))) === $calls && array('uniblocks-data-table') === Assets::handles('data-table', 'script'));
$evil = $render(array('data' => "<b>H</b>,<script>alert(1)</script>\n<img src=x onerror=alert(1)>,\"a\"\"b\"", 'caption' => $bad, 'accentColor' => $bad));
check('data-table hostile: every cell and the caption are escaped, no markup of the data survives', false === stripos($evil, '<script') && false === stripos($evil, '<img') && false !== strpos($evil, '&lt;b&gt;H&lt;/b&gt;') && false !== strpos($evil, $esc) && 1 === substr_count($evil, '<table'));
