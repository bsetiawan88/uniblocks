<?php
/**
 * Beaver Builder layout: layout nodes read as sections (a row of one column group, its columns, component modules as items
 * with the `uniblocks_` prefix, everything else raw with its node subtree) and written back with the stored ids, settings,
 * responsive values, columns and raw subtrees kept; a page without ids is written exactly as before. Against the
 * `FLBuilderModel` stand-in of `tests/stand-ins/builders.php` and `tests/stand-ins/post-meta.php`.
 *
 * @package Uniblocks
 */

require_once __DIR__ . '/stand-ins/attachments.php';
use Uniblocks\Adapters\Beaver;
use Uniblocks\Adapters\Beaver_Layout;
use Uniblocks\Adapters\Beaver_Module;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Section_Style;

require_once __DIR__ . '/stand-ins/post-meta.php';
require_once __DIR__ . '/stand-ins/block-templates.php';

$options = $GLOBALS['uniblocks_options'];

$node   = static fn(string $id, string $type, ?string $parent, int $position, $settings = array(), array $extra = array()) => (object) array_replace(array('node' => $id, 'type' => $type, 'parent' => $parent, 'position' => $position, 'settings' => is_array($settings) ? (object) $settings : $settings), $extra);
$module = static fn(string $id, string $parent, int $position, string $type, array $settings = array(), array $extra = array()) => $node($id, 'module', $parent, $position, array('type' => $type) + $settings, $extra);
$row    = static fn(string $id, int $position, array $settings = array(), array $extra = array()) => $node($id, 'row', null, $position, $settings, $extra);
$list   = array(
	$row('row1', 0, array('width' => 'fixed', 'class' => 'hero', 'margin_top' => '40')),
	$node('grp1', 'column-group', 'row1', 0, ''),
	$node('c1', 'column', 'grp1', 0, array('size' => 60)),
	$node('c2', 'column', 'grp1', 1, array('size' => 40)),
	$module('m2', 'c1', 1, 'uniblocks-button', array('uniblocks_label' => 'Go', 'uniblocks_link' => 'https://example.test/go', 'uniblocks_link_target' => '_blank', 'uniblocks_link_nofollow' => 'yes')),
	$module('m1', 'c1', 0, 'uniblocks-heading', array('uniblocks_text' => 'Hello', 'uniblocks_separator' => 'yes', 'uniblocks_textColor' => 'ff0000', 'uniblocks_size' => '40', 'uniblocks_size_medium' => '30', 'uniblocks_size_responsive' => '20', 'class' => 'big', 'visibility_display' => '')),
	$module('m3', 'c1', 2, 'rich-text', array('text' => '<p>Foreign</p>')),
	$module('m4', 'c2', 0, 'uniblocks-info-box', array('uniblocks_media' => 'image', 'uniblocks_image' => '12', 'uniblocks_image_src' => 'https://example.test/a.jpg', 'uniblocks_accentColor' => '16a34a')),
	$module('m5', 'c2', 1, 'uniblocks-popup', array('uniblocks_trigger' => 'button')),
	$module('m6', 'm5', 0, 'rich-text', array('text' => '<p>Inside</p>')),
	$row('row2', 1),
	$node('g2a', 'column-group', 'row2', 0, ''),
	$node('c2a', 'column', 'g2a', 0, array('size' => 100)),
	$module('x1', 'c2a', 0, 'uniblocks-heading', array('uniblocks_text' => 'One')),
	$node('g2b', 'column-group', 'row2', 1, ''),
	$node('c2b', 'column', 'g2b', 0, array('size' => 100)),
	$module('x2', 'c2b', 0, 'uniblocks-heading', array('uniblocks_text' => 'Two')),
	$module('box1', '', 2, 'box', array(), array('parent' => null)),
	$module('bx', 'box1', 0, 'rich-text', array('text' => 'Boxed')),
	$row('row3', 3, array(), array('template_id' => 'tpl1', 'template_node_id' => 'row3', 'template_root_node' => true)),
	$node('g3', 'column-group', 'row3', 0, '', array('template_id' => 'tpl1', 'template_node_id' => 'g3')),
	$node('c3', 'column', 'g3', 0, array('size' => 100), array('template_id' => 'tpl1', 'template_node_id' => 'c3')),
	$module('h3', 'c3', 0, 'uniblocks-heading', array('uniblocks_text' => 'Global'), array('template_id' => 'tpl1', 'template_node_id' => 'h3')),
	$row('row4', 4),
	$node('g4', 'column-group', 'row4', 0, ''),
	$row('row5', 5),
	$node('g5', 'column-group', 'row5', 0, ''),
	$node('c5', 'column', 'g5', 0, array('size' => 100)),
	$node('g5n', 'column-group', 'c5', 0, ''),
	$node('c5n', 'column', 'g5n', 0, array('size' => 100)),
	$module('h5', 'c5n', 0, 'uniblocks-heading', array('uniblocks_text' => 'Nested')),
	$row('row6', 6),
	$node('g6', 'column-group', 'row6', 0, ''),
	$node('c6', 'column', 'g6', 0, array('size' => 100)),
	$module('gal', 'c6', 0, 'uniblocks-image-gallery', array('uniblocks_images' => '[12,13]')),
	$module('vid', 'c6', 1, 'uniblocks-video', array('uniblocks_file' => '44')),
);
for ($i = 1; $i <= 7; $i++) array_push($list, $node("f$i", 'column', 'g4', $i - 1, array('size' => 14.28)), $module("fm$i", "f$i", 0, 'uniblocks-heading', array('uniblocks_text' => "$i")));
$stored = array_column($list, null, 'node');
$read   = Beaver_Layout::read_nodes($stored);
$write  = static fn(array $sections, array $stored = array()) => Beaver_Layout::nodes(Layouts::sections(array('sections' => $sections)), $stored);
$raw    = static fn(string $id): array => array('raw' => array('id' => $id));
$canon  = static function (array $nodes): string {
	ksort($nodes);
	return (string) json_encode($nodes);
};
$pick   = static fn(array $nodes, array $ids) => array_intersect_key($nodes, array_flip($ids));
$kids   = static fn(array $nodes, string $parent) => array_column(array_filter($nodes, static fn($n) => $parent === $n->parent), 'node', 'position');

// Reader.
check('beaver layout: every root node by position is a section, ids are node ids', array('row1', 'row2', 'box1', 'row3', 'row4', 'row5', 'row6') === array_map(static fn($section) => $section['id'] ?? $section['raw']['id'], $read));
check('beaver layout: a row of one column group is a section with a column per column, modules by position', array(array('m1', 'm2', 'm3'), array('m4', 'm5')) === array_map(static fn($column) => array_map(static fn($item) => $item['id'] ?? $item['raw']['id'], $column), $read[0]['columns']));
check('beaver layout: a component module is an item with the normalized values it stores, read without the uniblocks_ prefix (yes is true, a hex colour gets its #, a number string a number)', array('id' => 'm1', 'component' => 'heading', 'values' => array('text' => 'Hello', 'separator' => true, 'textColor' => '#ff0000', 'size' => array('base' => 40, 'tablet' => 30, 'mobile' => 20))) === $read[0]['columns'][0][0]);
check('beaver layout: a link is read with its target as newTab and its nofollow', array('url' => 'https://example.test/go', 'newTab' => true, 'nofollow' => true) === $read[0]['columns'][0][1]['values']['link']);
check('beaver layout: a photo is read as id and _src, a colour stored without # gets it', array('id' => 12, 'url' => 'https://example.test/a.jpg', 'alt' => '') === $read[0]['columns'][1][0]['values']['image'] && '#16a34a' === $read[0]['columns'][1][0]['values']['accentColor']);
check('beaver layout: a foreign module is a raw item with its type and node subtree', array('raw' => array('id' => 'm3', 'type' => 'rich-text', 'content' => array('m3' => $stored['m3']))) === $read[0]['columns'][0][2]);
check('beaver layout: a slot module is a raw item with its children', array('m5', 'uniblocks-popup', array('m5', 'm6')) === array($read[0]['columns'][1][1]['raw']['id'], $read[0]['columns'][1][1]['raw']['type'], array_keys($read[0]['columns'][1][1]['raw']['content'])));
check('beaver layout: a row of two column groups is a raw section with its whole subtree', array('row', array('row2', 'g2a', 'c2a', 'x1', 'g2b', 'c2b', 'x2')) === array($read[1]['raw']['type'], array_keys($read[1]['raw']['content'])) && $stored['x1'] === $read[1]['raw']['content']['x1']);
check('beaver layout: a top-level module, a global row, a row of seven columns and a nested column group are raw sections', array('box', 'row', 'row', 'row') === array_map(static fn($section) => $section['raw']['type'], array_slice($read, 2, 4)) && array('box1', 'bx') === array_keys($read[2]['raw']['content']));
check('beaver layout: a gallery stored as JSON ids and a media file stored as its id are read', array(array('id' => 12, 'url' => '', 'alt' => ''), array('id' => 13, 'url' => '', 'alt' => '')) === $read[6]['columns'][0][0]['values']['images'] && array('id' => 44, 'url' => '') === $read[6]['columns'][0][1]['values']['file']);
check('beaver layout: the page read is valid page sections against itself', '' === Layouts::page_error($read, 'beaver', $read));

// Unchanged write-back: the very same nodes.
check('beaver layout: writing the page back unchanged gives the stored nodes exactly (ids, settings, responsive values, columns, raw subtrees)', $canon($stored) === $canon($write($read, $stored)));

// Item merge.
$edit = static fn(array $values, string $id = 'm1', string $component = 'heading'): object => $write(array(array('id' => 'row1', 'columns' => array(array(array('id' => $id, 'component' => $component, 'values' => $values))))), $stored)[$id];
$text = $edit(array('text' => 'Bye', 'separator' => true, 'textColor' => '#ff0000', 'size' => array('base' => 40, 'tablet' => 30, 'mobile' => 20)));
check('beaver layout: a changed value is written and every other setting is kept exactly', 'm1' === $text->node && array_replace((array) $stored['m1']->settings, array('uniblocks_text' => 'Bye')) === (array) $text->settings);
$gone = (array) $edit(array('text' => 'Hello', 'textColor' => '#ff0000'))->settings;
check('beaver layout: a value missing from the item is written as its translated default, its _medium and _responsive values removed', array('no', '', 'big', 'Your heading') === array($gone['uniblocks_separator'], $gone['uniblocks_size'], $gone['class'], $edit(array())->settings->uniblocks_text) && array() === array_intersect_key($gone, array_flip(array('uniblocks_size_medium', 'uniblocks_size_responsive'))));
check('beaver layout: an unchanged colour keeps its stored setting, a changed one is written without #', 'ff0000' === $gone['uniblocks_textColor'] && '123456' === $edit(array('text' => 'Hello', 'textColor' => '#123456'))->settings->uniblocks_textColor);
$link = (array) $edit(array('label' => 'Go', 'link' => array('url' => 'https://example.test/new', 'newTab' => false, 'nofollow' => true)), 'm2', 'button')->settings;
check('beaver layout: a changed link is written as URL, target and nofollow', array('https://example.test/new', '', 'yes') === array($link['uniblocks_link'], $link['uniblocks_link_target'], $link['uniblocks_link_nofollow']));
$image = (array) $edit(array('media' => 'image', 'image' => array('id' => 13, 'url' => 'https://example.test/b.jpg'), 'accentColor' => '#16a34a'), 'm4', 'info-box')->settings;
check('beaver layout: a changed photo is written as its id and _src', array(13, 'https://example.test/b.jpg', '16a34a') === array($image['uniblocks_image'], $image['uniblocks_image_src'], $image['uniblocks_accentColor']));
$GLOBALS['uniblocks_node_ids'] = 0;
$media = $write(array(array('columns' => array(array(array('component' => 'image-gallery', 'values' => array('images' => array(array('id' => 12, 'url' => 'https://example.test/a.jpg'), array('id' => 13)))), array('component' => 'video', 'values' => array('file' => array('id' => 44, 'url' => 'https://example.test/v.mp4'))))))));
check('beaver layout: a new gallery is written as a list of ids, a media file as its id', array(12, 13) === $media['fl00004']->settings->uniblocks_images && 44 === $media['fl00005']->settings->uniblocks_file && array(array('id' => 12, 'url' => '', 'alt' => ''), array('id' => 13, 'url' => '', 'alt' => '')) === Beaver_Layout::read_nodes($media)[0]['columns'][0][0]['values']['images']);

// Sections, columns and raw subtrees.
$moved = $write(array($raw('row2'), array('id' => 'row1', 'columns' => array(array($raw('m5')), array(array('id' => 'm1', 'component' => 'heading', 'values' => $read[0]['columns'][0][0]['values']), $raw('m3'))))), $stored);
check('beaver layout: a raw section is copied verbatim with its subtree, only its position set', array_map('serialize', $pick($stored, array('g2a', 'c2a', 'x1', 'g2b', 'c2b', 'x2'))) === array_map('serialize', $pick($moved, array('g2a', 'c2a', 'x1', 'g2b', 'c2b', 'x2'))) && 0 === $moved['row2']->position && 1 === $moved['row1']->position);
check('beaver layout: raw items and items move between columns, a raw module keeps its children', array('m5') === $kids($moved, 'c1') && array('m1', 'm3') === $kids($moved, 'c2') && 'm5' === $moved['m6']->parent && $stored['m6'] == $moved['m6'] && $stored['m3']->settings == $moved['m3']->settings);
check('beaver layout: an unchanged column count keeps the row, the column group and the columns with their settings by position', $stored['row1']->settings == $moved['row1']->settings && array('c1', 'c2') === $kids($moved, 'grp1') && 60 === $moved['c1']->settings->size && 40 === $moved['c2']->settings->size);
check('beaver layout: deleted sections and modules are left out with their subtrees', !array_intersect(array('row3', 'h3', 'box1', 'bx', 'm2', 'm4', 'row6', 'gal'), array_keys($moved)));
$GLOBALS['uniblocks_node_ids'] = 0;
$three = $write(array(array('id' => 'row1', 'columns' => array(array($raw('m3')), array($raw('m5')), array(array('component' => 'heading', 'values' => array('text' => 'New')))))), $stored);
check('beaver layout: a changed column count keeps the row and its column group and writes new columns of equal width', array('fl00001', 'fl00002', 'fl00003') === $kids($three, 'grp1') && array(33.33, 33.33, 33.33) === array_map(static fn($id) => $three[$id]->settings->size, $kids($three, 'grp1')) && !isset($three['c1']) && 'hero' === $three['row1']->settings->class && array('m3') === $kids($three, 'fl00001'));
check('beaver layout: a new item in a stored section is a new module with only its values', array('type' => 'uniblocks-heading', 'uniblocks_text' => 'New') === (array) $three['fl00004']->settings && 'fl00003' === $three['fl00004']->parent);

// Column widths: a new column's `size` (Beaver Builder's column width in percent) is its width, a column without one sharing the rest.
$w_col   = static fn(?int $width, array $items): array => (null === $width ? array() : array('width' => $width)) + array('items' => $items);
$w_ab    = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('component' => 'button', 'values' => array('label' => 'B'))));
$w_new   = static function (array $columns) use ($write): array {
	$GLOBALS['uniblocks_node_ids'] = 0;
	return $write(array(array('columns' => $columns)));
};
$w_sizes = static fn(array $nodes): array => array_values(array_map(static fn($node) => $node->settings->size, array_filter($nodes, static fn($node) => 'column' === $node->type)));
check('beaver layout: a 33/67 section writes column sizes 33 and 67', array(33.0, 67.0) === $w_sizes($w_new(array($w_col(33, $w_ab[0]), $w_col(67, $w_ab[1])))));
check('beaver layout: a column without a width shares the rest of the row', array(33.0, 33.5, 33.5) === $w_sizes($w_new(array($w_col(33, $w_ab[0]), $w_ab[1], $w_ab[0]))));
check('beaver layout: a single column with a width is one column of that size', array(67.0) === $w_sizes($w_new(array($w_col(67, $w_ab[0])))));
check('beaver layout: column objects without widths write exactly the nodes of plain columns', json_encode($w_new($w_ab)) === json_encode($w_new(array($w_col(null, $w_ab[0]), $w_col(null, $w_ab[1])))) && array(50.0, 50.0) === $w_sizes($w_new($w_ab)));
check('beaver layout: stored columns of the same count keep their own sizes', array(60, 40) === $w_sizes($write(array(array('id' => 'row1', 'columns' => array($w_col(33, array($raw('m1'))), $w_col(67, array($raw('m3')))))), $stored)));
$w_six = $w_new(array_merge(array($w_col(25, $w_ab[0])), array_fill(0, 5, $w_ab[1])));
check('beaver layout: a six-column section is one column group of six columns, a width kept and the others sharing the rest', array(25.0, 15.0, 15.0, 15.0, 15.0, 15.0) === $w_sizes($w_six) && 6 === current(array_filter($w_six, static fn($node) => 'column-group' === $node->type))->settings->count && array(16.67, 16.67, 16.67, 16.67, 16.67, 16.67) === $w_sizes($w_new(array_fill(0, 6, $w_ab[0]))));
check('beaver layout: a written six-column row reads back as six columns of items', array_fill(0, 6, 'heading') === array_map(static fn($column) => $column[0]['component'], Beaver_Layout::read_nodes($w_new(array_fill(0, 6, $w_ab[0])))[0]['columns'] ?? array()));

// A page without ids is written exactly as before ids existed (as Pages::create() writes it).
$golden = trim((string) file_get_contents(__DIR__ . '/fixtures/beaver-layouts.json'));
$extra  = array('sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A "quoted" \'one\'')), array('component' => 'button', 'values' => array('label' => 'B', 'link' => array('url' => 'https://x.test', 'newTab' => true, 'nofollow' => true)))), array(array('component' => 'accordion', 'values' => array('allowMultiple' => true, 'items' => array(array('title' => 'Q', 'content' => 'A'))))), array(array('component' => 'button', 'values' => array('label' => 'C', 'link' => array('url' => 'https://y.test'))))) ), array('columns' => array(array(array('component' => 'heading', 'values' => array()))))));
$same   = array();
foreach (array('extra' => $extra) as $name => $layout) {
	$GLOBALS['uniblocks_node_ids'] = 0;
	$same[$name] = Beaver_Layout::nodes(Layouts::sections($layout));
}
if (getenv('UNIBLOCKS_UPDATE_FIXTURES')) file_put_contents(__DIR__ . '/fixtures/beaver-layouts.json', json_encode($same));
check('beaver layout: without ids a layout is written exactly as before', $golden === json_encode($same));

// Post I/O: version, blocked, revisions, cache and the draft.
$GLOBALS['uniblocks_meta'] = array('_fl_builder_data' => $stored, '_fl_builder_draft' => unserialize(serialize($stored)));
$page = Beaver::read(7);
check('beaver layout: read() gives the sha1 of the raw published and draft meta and the sections of the published layout', array('version' => sha1(serialize($stored) . serialize($stored)), 'blocked' => '', 'sections' => $read) == $page && sha1(serialize($stored) . serialize($stored)) === $page['version']);
$GLOBALS['uniblocks_meta']['_fl_builder_draft']['m1']->settings->uniblocks_text = 'Unpublished';
$pending = Beaver::read(7);
check('beaver layout: a draft that differs from the published layout blocks the page and changes the version', '' !== $pending['blocked'] && $page['version'] !== $pending['version']);
$GLOBALS['uniblocks_meta']['_fl_builder_draft'] = '';
check('beaver layout: an empty draft does not block', '' === Beaver::read(7)['blocked']);
$GLOBALS['uniblocks_calls']['FLBuilderModel'] = array();
$quoted = $read;
$quoted[0]['columns'][0][0]['values']['text'] = 'It\'s "new"';
$url = Beaver::layout(7, Layouts::sections(array('sections' => $quoted)));
check('beaver layout: layout() saves a revision, writes the draft and publishes it, saves a revision and drops the post\'s cached assets', array(array('save_layout_revision', 7), array('update_layout_data', 'draft', 7), array('update_layout_data', 'published', 7), array('save_layout_revision', 7), array('delete_all_asset_cache', 7)) === $GLOBALS['uniblocks_calls']['FLBuilderModel']);
check('beaver layout: layout() merges against the stored layout, publishes the draft as stored (unslashed, module versions included), enables the builder and returns its URL', 'It\'s "new"' === $GLOBALS['uniblocks_meta']['_fl_builder_data']['m1']->settings->uniblocks_text && 1 === $GLOBALS['uniblocks_meta']['_fl_builder_data']['m1']->version && $GLOBALS['uniblocks_meta']['_fl_builder_data'] == $GLOBALS['uniblocks_meta']['_fl_builder_draft'] && 1 === $GLOBALS['uniblocks_meta']['_fl_builder_enabled'] && '' === Beaver::read(7)['blocked'] && 'https://example.test/?p=7&fl_builder' === $url);
check('beaver layout: layout() without chrome none keeps the page template', !isset($GLOBALS['uniblocks_meta']['_wp_page_template']));
$GLOBALS['uniblocks_block_theme'] = true;
Beaver::layout(7, Layouts::sections(array('sections' => $quoted)), 'none');
check('beaver layout: layout() with chrome none puts the page on the canvas template of a block theme', 'uniblocks-canvas' === $GLOBALS['uniblocks_meta']['_wp_page_template']);
$GLOBALS['uniblocks_block_theme'] = false;
unset($GLOBALS['uniblocks_meta']['_wp_page_template']);

// The settings translation lives in one place.
check('beaver layout: the module has no settings translation of its own', !method_exists(Beaver_Module::class, 'props') && is_callable(array(Beaver_Layout::class, 'values')));
$slotted  = array_values($write(array(array('columns' => array(array(array('component' => 'content-carousel', 'values' => array('dots' => true), 'children' => array(array('component' => 'heading', 'values' => array('text' => 'A')), array('component' => 'button', 'values' => array('label' => 'B'))))))))));
$carousel = $slotted[3];
check('beaver layout: a slot item is a module whose children are modules with the slot module as parent', 'uniblocks-content-carousel' === $carousel->settings->type && 'yes' === $carousel->settings->uniblocks_dots && 6 === count($slotted) && array(array('uniblocks-heading', $carousel->node, 0), array('uniblocks-button', $carousel->node, 1)) === array_map(static fn($n) => array($n->settings->type, $n->parent, $n->position), array_slice($slotted, 4)));

$heading = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))));
$settings_of = static fn(array $section): array => (array) current($write(array($section + array('columns' => $heading))))->settings;
check('beaver layout: a full section and one without a width are full-width rows, a boxed one a fixed-width row', 'full' === $settings_of(array('width' => 'full'))['width'] && 'fixed' === $settings_of(array('width' => 'boxed'))['width'] && 'full' === $settings_of(array())['width']);
check('beaver layout: a wide section is a full-width row with fixed content of Layouts::WIDE + 2 × MARGIN px and no side padding, so its module content box is Layouts::WIDE', 20 === Beaver_Layout::MARGIN && array('width' => 'full', 'content_width' => 'fixed', 'max_content_width' => '1260', 'max_content_width_unit' => 'px', 'padding_right' => '0', 'padding_left' => '0', 'padding_top' => '60') === $settings_of(array('width' => 'wide', 'padding' => array('top' => 60))) && !isset($settings_of(array('width' => 'boxed'))['content_width']));
check('beaver layout: a width object writes max_content_width as its size plus 2 × side and keeps the side padding rule', array('width' => 'full', 'content_width' => 'fixed', 'max_content_width' => '1340', 'max_content_width_unit' => 'px', 'padding_right' => '0', 'padding_left' => '0') === $settings_of(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30))) && '1520' === $settings_of(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 40)))['max_content_width'] && '1500' === $settings_of(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 30), 'gap' => array('column' => 60)))['max_content_width']);
check('beaver layout: a padding is the row padding_top / padding_bottom in px, only the sides given', array('width' => 'full', 'padding_top' => '120', 'padding_bottom' => '0', 'bg_type' => 'color', 'bg_color' => 'f4f7fb') === $settings_of(array('width' => 'full', 'padding' => array('top' => 120, 'bottom' => 0), 'background' => array('color' => '#f4f7fb'))) && array('width' => 'full', 'padding_bottom' => '60') === $settings_of(array('padding' => array('bottom' => 60))));

// Section gap.
$two    = array(
	array(array('component' => 'heading', 'values' => array('text' => 'A')), array('component' => 'button', 'values' => array('label' => 'B'))),
	array(array('component' => 'heading', 'values' => array('text' => 'C'))),
);
$gapped = $write(array(array('gap' => array('row' => 16, 'column' => 40), 'columns' => $two)));
$root   = current(array_filter($gapped, static fn($n) => 'row' === $n->type));
$across = array_values($kids($gapped, $kids($gapped, $root->node)[0]));
$first  = array_values($kids($gapped, $across[0]));
$second = array_values($kids($gapped, $across[1]));
check('beaver layout: a new two-column section gap gives the row Layouts::SIDE side padding, each column half the column gap and each module no side margin', array('width' => 'full', 'padding_right' => '0', 'padding_left' => '0') === (array) $root->settings && '20' === $gapped[$across[0]]->settings->margin_left && '20' === $gapped[$across[1]]->settings->margin_right && array('0', '0') === array($gapped[$first[0]]->settings->margin_left, $gapped[$first[0]]->settings->margin_right));
check('beaver layout: the row gap is the bottom margin of every module of a column but the last, and none on a single module', array('0', '16', '0', '0') === array($gapped[$first[0]]->settings->margin_top, $gapped[$first[0]]->settings->margin_bottom, $gapped[$first[1]]->settings->margin_top, $gapped[$first[1]]->settings->margin_bottom) && !isset($gapped[$second[0]]->settings->margin_top) && '0' === $gapped[$second[0]]->settings->margin_left);
check('beaver layout: gaps go to the node fields Beaver Builder reads (margin_*), never the global-only module_margins_* / column_margins_*', array() === preg_grep('/^(module|column)_margins_/', array_merge(...array_map(static fn($n) => array_keys((array) $n->settings), array_values($gapped)))));
// Decision, not an accident: with a column gap a wide row's content is size + gap, not size + 2 × side, because the outer
// columns' half gaps keep the content box exactly size; the gap rule predates widths and outranks the side.
check('beaver layout: a wide row with a column gap widens its content by the gap instead of 2 × side (the gap rule outranks the side), a full row keeps its content at Layouts::SIDE', '1280' === $settings_of(array('width' => 'wide', 'gap' => array('column' => 60)))['max_content_width'] && '15' === $settings_of(array('gap' => array('column' => 10)))['padding_left'] && !isset($settings_of(array('gap' => array('row' => 16)))['padding_left']));
$storedGap = $write(array(array('id' => 'row1', 'gap' => array('row' => 16, 'column' => 40), 'columns' => array(array($raw('m1')), array($raw('m4'))))), $stored);
check('beaver layout: a stored row keeps its own settings, columns and modules, its gap ignored', $stored['row1']->settings == $storedGap['row1']->settings && !isset($storedGap['c1']->settings->margin_left) && !isset($storedGap['m1']->settings->margin_top));

$painted = $write(array(array('columns' => array(array(array('component' => 'button', 'values' => array('label' => 'B', 'backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff')))))));
check('beaver layout: an item color is written as the prefixed module setting without # (what render_css reads) and reads back as hex', array('1d1d1d', 'ffffff') === array(end($painted)->settings->uniblocks_backgroundColor, end($painted)->settings->uniblocks_textColor) && array('label' => 'B', 'backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff') === Beaver_Layout::read_nodes($painted)[0]['columns'][0][0]['values']);

// Section background layers: the gradient is native and only ever native; every overlay (an image or only a colour) is the engine's generated CSS.
$layered = static fn(array $background): object => current($write(array(array('background' => $background, 'columns' => $heading))));
$graded  = $layered(array('gradient' => array('from' => '#ffffff', 'to' => '#fcfcfc', 'angle' => 135), 'overlay' => array('image' => array('id' => 4, 'url' => 'https://x.test/o.png'), 'opacity' => 0.9)));
check('beaver layout: a gradient section is a gradient row with two colours', 'gradient' === $graded->settings->bg_type && '#ffffff' === $graded->settings->bg_gradient['colors'][0] && '#fcfcfc' === $graded->settings->bg_gradient['colors'][1] && '135' === (string) $graded->settings->bg_gradient['angle']);
$gradedCss = Beaver_Layout::section_styles(array((object) array('settings' => (object) (array) $graded->settings)));
check('beaver layout: an image overlay is stored for the generated CSS and scoped by its class, and the gradient stays only in the native row', str_starts_with($graded->settings->class, 'uniblocks-section-bg--') && 'https://x.test/o.png' === $graded->settings->uniblocks_section['overlay']['image']['url'] && str_contains($gradedCss, '.' . $graded->settings->class . ' .fl-row-content-wrap::before{') && !str_contains($gradedCss, '.' . $graded->settings->class . '::before') && !str_contains($gradedCss, 'linear-gradient'));
$tinted  = $layered(array('overlay' => array('color' => '#ffffff', 'opacity' => 0.5)));
$tint    = Beaver_Layout::section_styles(array((object) array('settings' => (object) (array) $tinted->settings)));
check('beaver layout: a colour overlay writes no native overlay, carries the generated class and design, and its CSS paints the colour and opacity', 'color' === $tinted->settings->bg_type && !isset($tinted->settings->bg_overlay_type, $tinted->settings->bg_overlay_color, $tinted->settings->bg_overlay_opacity) && str_starts_with($tinted->settings->class, 'uniblocks-section-bg--') && '#ffffff' === $tinted->settings->uniblocks_section['overlay']['color'] && str_contains($tint, '.' . $tinted->settings->class . ' .fl-row-content-wrap::before{') && str_contains($tint, 'background-color:#ffffff') && str_contains($tint, 'opacity:0.5') && !str_contains($tint, 'linear-gradient'));
$plain   = $layered(array('gradient' => array('from' => '#222222', 'to' => '#333333', 'angle' => 90)));
check('beaver layout: a gradient-only row writes no class and no stored design, and prints no generated CSS', 'gradient' === $plain->settings->bg_type && !isset($plain->settings->class, $plain->settings->uniblocks_section) && '' === Beaver_Layout::section_styles(array((object) array('settings' => (object) (array) $plain->settings))));
$wide    = $layered(array('gradient' => array('from' => '#444444', 'to' => '#555555', 'angle' => 45), 'overlay' => array('color' => '#000000', 'opacity' => 0.2)));
$user    = Beaver_Layout::section_styles(array((object) array('settings' => (object) array('class' => 'my-row ' . $wide->settings->class, 'uniblocks_section' => $wide->settings->uniblocks_section))));
check('beaver layout: a user CSS class on the row does not leak into the generated selector, which stays .<hash> .fl-row-content-wrap', str_starts_with($wide->settings->class, 'uniblocks-section-bg--') && str_contains($user, '.' . $wide->settings->class . ' .fl-row-content-wrap{') && !str_contains($user, 'my-row'));
$designA = array('gradient' => array('from' => '#111111', 'to' => '#222222'), 'overlay' => array('color' => '#0a0b0c'));
$designB = array('gradient' => array('from' => '#333333', 'to' => '#444444'), 'overlay' => array('color' => '#0a0b0c'));
$shared  = Beaver_Layout::section_styles(array(
	(object) array('settings' => (object) array('class' => 'my-row', 'uniblocks_section' => $designA)),
	(object) array('settings' => (object) array('uniblocks_section' => $designB)),
	(object) array('settings' => (object) array('uniblocks_section' => $designB)),
));
check('beaver layout: two rows that share an overlay but not a gradient print a rule each, an identical row is printed once, and a row without settings is skipped', 2 === substr_count($shared, '<style>') && str_contains($shared, '.' . Section_Style::class_name($designA) . ' .fl-row-content-wrap::before{') && str_contains($shared, '.' . Section_Style::class_name($designB) . ' .fl-row-content-wrap::before{') && !str_contains($shared, 'my-row') && '' === Beaver_Layout::section_styles(array((object) array(), 'not a row')));

// Responsive values: Beaver Builder's own `_medium` (tablet) / `_responsive` (mobile) fields (its own breakpoints).
$sized = static fn($size): array => (array) array_values($write(array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A', 'size' => $size))))))))[3]->settings;
$big   = $sized(array('base' => 40, 'tablet' => 32, 'mobile' => 24));
check('beaver layout: a responsive number is the prefixed base field plus its _medium / _responsive fields, a missing breakpoint written nowhere', array(40, 32, 24) === array($big['uniblocks_size'], $big['uniblocks_size_medium'], $big['uniblocks_size_responsive']) && !isset($sized(array('base' => 40, 'mobile' => 24))['uniblocks_size_medium']));
$resized = (array) $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '#ff0000', 'size' => array('base' => 40, 'mobile' => 16)))->settings;
check('beaver layout: a stored module takes the breakpoints of its map, a stale stored breakpoint removed, its other settings kept', array_diff_key(array_replace((array) $stored['m1']->settings, array('uniblocks_size_responsive' => 16)), array('uniblocks_size_medium' => 0)) === $resized);
$same = (array) $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '#ff0000', 'size' => array('base' => 40, 'tablet' => 28, 'mobile' => 28)))->settings;
$flat = (array) $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '#ff0000', 'size' => 40))->settings;
check('beaver layout: a stored module\'s breakpoints are replaced by the new map (a mobile equal to the tablet drops the stale mobile), a scalar write removes them', 28 === $same['uniblocks_size_medium'] && !isset($same['uniblocks_size_responsive']) && array() === array_intersect_key($flat, array_flip(array('uniblocks_size_medium', 'uniblocks_size_responsive'))) && '40' === $flat['uniblocks_size']);
check('beaver layout: a row or module without a responsive map writes no _medium / _responsive field', array() === preg_grep('/_(medium|responsive)(_unit)?$/', array_keys($settings_of(array('width' => array('type' => 'wide', 'side' => 30), 'padding' => array('top' => 120), 'gap' => array('column' => 10))))) && !isset($sized(40)['uniblocks_size_medium']));
$padded = $settings_of(array('padding' => array('top' => array('base' => 120, 'tablet' => 80), 'bottom' => array('base' => 60, 'mobile' => 40))));
check('beaver layout: a responsive section padding is padding_top_medium / padding_bottom_responsive, only the sides that change', array('width' => 'full', 'padding_top' => '120', 'padding_bottom' => '60', 'padding_top_medium' => '80', 'padding_bottom_responsive' => '40') === $padded);
check('beaver layout: a responsive width side is max_content_width_responsive (size + 2 × side), the tablet inheriting', array('1360', '1320') === array_values(array_intersect_key($settings_of(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => array('base' => 40, 'mobile' => 20)))), array('max_content_width' => 0, 'max_content_width_responsive' => 0))) && !isset($settings_of(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => array('base' => 40, 'mobile' => 20))))['max_content_width_medium']));
$rgap    = $write(array(array('gap' => array('row' => array('base' => 16, 'tablet' => 8), 'column' => array('base' => 40, 'mobile' => 24)), 'columns' => $two)));
$rroot   = current(array_filter($rgap, static fn($n) => 'row' === $n->type));
$racross = array_values($kids($rgap, $kids($rgap, $rroot->node)[0]));
$rfirst  = array_values($kids($rgap, $racross[0]));
check('beaver layout: a responsive gap writes the row side padding, column margins and module bottom margin of each breakpoint that changes', array('width' => 'full', 'padding_right' => '0', 'padding_left' => '0', 'padding_right_responsive' => '8', 'padding_left_responsive' => '8') === (array) $rroot->settings && '12' === $rgap[$racross[0]]->settings->margin_left_responsive && !isset($rgap[$racross[0]]->settings->margin_left_medium) && '8' === $rgap[$rfirst[0]]->settings->margin_bottom_medium && !isset($rgap[$rfirst[0]]->settings->margin_top_medium, $rgap[$rfirst[1]]->settings->margin_bottom_medium, $rgap[$rfirst[0]]->settings->margin_left_responsive));

// Section stack: each new column's own responsive width, 100 % where the columns stack (Beaver floats them one below the other).
$s_cols  = static fn($stack, array $columns): array => array_values(array_map(static fn($n) => (array) $n->settings, array_filter($write(array(array('columns' => $columns) + (null === $stack ? array() : array('stack' => $stack)))), static fn($n) => 'column' === $n->type)));
$s_plain = $s_cols(null, $two);
check('beaver layout: a section that stacks at tablet gives each new column size_medium 100, the rest as without a stack', array_map(static fn($col) => $col + array('size_medium' => 100), $s_plain) === $s_cols(array('tablet' => 'stack'), $two) && $s_plain === $s_cols('row', $two));
$s_back = $s_cols(array('base' => 'stack', 'tablet' => 'row', 'mobile' => 'stack'), array(array('width' => 33, 'items' => $two[0]), array('width' => 67, 'items' => $two[1])));
check('beaver layout: a stacked base is size 100, a row breakpoint after it the widths again (size_medium), a mobile stack after it size_responsive 100, a mobile row after a stacked tablet the width', array(array(100, 33.0, 100), array(100, 67.0, 100)) === array_map(static fn($col) => array($col['size'], $col['size_medium'], $col['size_responsive']), $s_back) && array($s_plain[0]['size'], $s_plain[1]['size']) === array_column($s_cols(array('tablet' => 'stack', 'mobile' => 'row'), $two), 'size_responsive'));
$k5 = static fn(array $section): array => (array) array_values(array_filter($write(array($section + array('columns' => $heading))), static fn($n) => 'row' === $n->type))[0]->settings;
$k5r = $k5(array('minHeight' => array('base' => 1102, 'mobile' => 774), 'verticalAlign' => 'center'));
check('beaver layout: a min height is a minimum height row in px with its breakpoints and the alignment (top unless set), none writes neither', array('custom', 'center', '1102', '774', 'px', 'px') === array($k5r['full_height'], $k5r['content_alignment'], $k5r['min_height'], $k5r['min_height_responsive'], $k5r['min_height_unit'], $k5r['min_height_responsive_unit']) && 'top' === $k5(array('minHeight' => 600))['content_alignment'] && !isset($k5(array())['full_height'], $k5(array('verticalAlign' => 'center'))['content_alignment']));

// A layout gallery: each image its attachment, stored as Beaver Builder's list of photo ids.
$g_options = $GLOBALS['uniblocks_options'];
$GLOBALS['uniblocks_options'][\Uniblocks\Engine\Attachments::OPTION] = array('assets/layouts/zz-test/hero.svg' => 42);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/hero.svg';
$g_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'image-carousel', 'values' => array('images' => array(array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'One'), array('url' => 'assets/layouts/zz-test/hero.svg')))))))));
$g_module = current(array_filter(Beaver_Layout::nodes(Layouts::sections($g_layout)), static fn($node) => 'module' === $node->type));
check('beaver layout: a layout gallery is the module photo id list, each image its attachment', '' === Layouts::error($g_layout, 'zz-layout') && array(42, 42) === $g_module->settings->uniblocks_images);
$GLOBALS['uniblocks_attachment_url'] = '';
$GLOBALS['uniblocks_options']        = $g_options;

$q_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'post-grid', 'values' => array('postType' => 'post', 'terms' => array(), 'count' => 6, 'orderBy' => 'title', 'excludeCurrent' => false)))))));
check('beaver layout: a layout query component is its module with the prefixed query settings it sets, a switch as no', '' === Layouts::error($q_layout, 'zz-layout') && array('type' => 'uniblocks-post-grid', 'uniblocks_postType' => 'post', 'uniblocks_terms' => array(), 'uniblocks_count' => 6, 'uniblocks_orderBy' => 'title', 'uniblocks_excludeCurrent' => 'no') === (array) current(array_filter($write($q_layout['sections']), static fn($node) => 'module' === $node->type))->settings);

$n_sections = array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A')), array('row' => array('gap' => array('row' => 16, 'column' => 24), 'columns' => array(array('width' => 33, 'items' => array(array('component' => 'heading', 'values' => array('text' => 'B')))), array(array('component' => 'button', 'values' => array('label' => 'C'))))))))));
$GLOBALS['uniblocks_node_ids'] = 0;
$n_nodes = $write($n_sections);
$n_shape = array_values(array_map(static fn($node) => array($node->node, $node->type, $node->parent, $node->position, $node->settings->size ?? null), $n_nodes));
check('beaver layout: a nested row is a column group inside its column after the modules before it, its columns sized by their widths and their modules inside', array(array('fl00001', 'row', null, 0, null), array('fl00002', 'column-group', 'fl00001', 0, null), array('fl00003', 'column', 'fl00002', 0, 100.0), array('fl00004', 'module', 'fl00003', 0, null), array('fl00005', 'column-group', 'fl00003', 1, null), array('fl00006', 'column', 'fl00005', 0, 33.0), array('fl00007', 'module', 'fl00006', 0, null), array('fl00008', 'column', 'fl00005', 1, 67.0), array('fl00009', 'module', 'fl00008', 0, null)) === $n_shape);
check('beaver layout: a nested row gives its columns half its column gap between them and none on its outer edges (R41), and its modules no side margin, as a section does', '0' === $n_nodes['fl00006']->settings->margin_left && '12' === $n_nodes['fl00006']->settings->margin_right && '12' === $n_nodes['fl00008']->settings->margin_left && '0' === $n_nodes['fl00008']->settings->margin_right && 2 === $n_nodes['fl00005']->settings->count && '0' === $n_nodes['fl00007']->settings->margin_left && 'uniblocks-button' === $n_nodes['fl00009']->settings->type);
check('beaver layout: a row holding a nested row reads back as a raw section', 'row' === (Beaver_Layout::read_nodes($n_nodes)[0]['raw']['type'] ?? null));

unset($GLOBALS['uniblocks_meta'], $GLOBALS['uniblocks_node_ids'], $GLOBALS['uniblocks_calls']['FLBuilderModel']);
$GLOBALS['uniblocks_options'] = $options;
