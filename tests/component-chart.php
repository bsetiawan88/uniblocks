<?php
/**
 * Chart component tests: the definition, the default bar chart with its data table, the line and pie charts, rows that are not numbers, nothing to show, the assets (CSS only) and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('chart', $raw, $attrs);
$def    = Registry::get('chart');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

check('chart: the definition loads with its properties in order', is_array($def) && array('data', 'chartType', 'title', 'accentColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('bar', 'line', 'pie') === array_keys($def['properties']['chartType']['options']) && 'plain' === $def['properties']['data']['sanitize'] && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('chart defaults: a bar chart of four bars in an SVG hidden from assistive technology, with its labels', false !== strpos($html, 'uniblocks-chart uniblocks-chart--bar') && 1 === substr_count($html, '<svg') && false !== strpos($html, 'viewBox="0 0 400 224" aria-hidden="true" focusable="false"') && 4 === substr_count($html, '<rect ') && 4 === substr_count($html, '__label"') && false !== strpos($html, 'uniblocks-chart__axis') && false !== strpos($html, '>Jan</text>'));
check('chart defaults: the same data as a real table for assistive technology, with its header row', 1 === substr_count($html, '<table') && false !== strpos($html, '<thead><tr><th scope="col">Month</th><th scope="col">Visits</th></tr></thead>') && 4 === substr_count($html, '<th scope="row">') && false !== strpos($html, '<th scope="row">Apr</th><td>240</td>') && false === strpos($html, '<caption') && false === strpos($html, '<figcaption'));
check('chart: the tallest bar fills the plot and the others scale to it', false !== strpos($html, 'y="20" width="') && 1 === preg_match('/<rect class="uniblocks-chart__s0" x="[\d.]+" y="110" /', $html));
check('chart: the line chart draws a polyline through a point per row', false !== ($line = $render(array('chartType' => 'line', 'data' => "a,1\nb,2\nc,3"))) && false !== strpos($line, '--line') && false !== strpos($line, '<polyline class="uniblocks-chart__line" points="90,140 210,80 330,20"') && 3 === substr_count($line, '<circle ') && false === strpos($line, '<thead>'));
check('chart: the pie chart draws a slice per row, each with a class of its own, in a square box', false !== ($pie = $render(array('chartType' => 'pie'))) && false !== strpos($pie, '--pie') && false !== strpos($pie, 'viewBox="0 0 200 200"') && 4 === substr_count($pie, '<path class="uniblocks-chart__s') && false !== strpos($pie, '__s3"') && false === strpos($pie, '__axis'));
check('chart: a single value fills the whole pie', false !== strpos($render(array('chartType' => 'pie', 'data' => 'a,5')), 'd="M100 20a80 80 0 1 1 0 160a80 80 0 1 1 0-160z"'));
check('chart: a title becomes the caption of the figure and of the table', false !== ($titled = $render(array('title' => 'Visits'))) && false !== strpos($titled, '<figcaption class="uniblocks-chart__title">Visits</figcaption>') && false !== strpos($titled, '<caption>Visits</caption>'));
check('chart: a row whose value is not a number is dropped, a negative value draws a bar of no height', false === strpos(($mixed = $render(array('data' => "a,1\nb,abc\nc,3"))), '>b<') && 2 === substr_count($mixed, '<rect ') && false !== strpos($render(array('data' => "a,-5\nb,3")), 'height="0"'));
check('chart: no usable row renders nothing, and neither does a pie of zeros', '' === $render(array('data' => '')) && '' === $render(array('data' => 'a,b')) && '' === $render(array('data' => "a,x\nb,y")) && '' === $render(array('chartType' => 'pie', 'data' => "a,0\nb,0")));
check('chart: an unlisted type falls back to the bar chart', false !== strpos($render(array('chartType' => 'radar')), '--bar'));
check('chart: rendering enqueues the style and no script', array('wp_enqueue_style' => array(array('uniblocks-chart'))) === $calls && array() === Assets::handles('chart', 'script'));
$evil = $render(array('data' => "Month,Visits\n<script>alert(1)</script>,5\n\"q\"\"t\",7", 'title' => $bad, 'chartType' => $bad, 'accentColor' => $bad));
check('chart hostile: the labels and the title are escaped in the drawing and in the table, and a numeric value is the only thing printed as a number', false === stripos($evil, '<script') && false !== strpos($evil, '&lt;script&gt;') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2);
