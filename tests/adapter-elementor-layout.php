<?php
/**
 * Elementor layout: a document's elements read as sections (containers, grid cells as columns, component widgets as items,
 * everything else raw with its element id) and written back with the stored ids, settings, Globals, responsive values and
 * raw elements kept; a page without ids is written exactly as before. Against `tests/stand-ins/elementor-documents.php`.
 *
 * @package Uniblocks
 */

require_once __DIR__ . '/stand-ins/attachments.php';
use Elementor\Document_Stand_In;
use Elementor\Documents_Manager_Stand_In;
use Elementor\Element_Types_Stand_In;
use Elementor\Plugin;
use Elementor\Plugin_Documents_Stand_In;
use Uniblocks\Adapters\Elementor;
use Uniblocks\Adapters\Elementor_Layout;
use Uniblocks\Adapters\Elementor_Widget;
use Uniblocks\Engine\Attachments;
use Uniblocks\Engine\Layouts;

require_once __DIR__ . '/stand-ins/elementor-documents.php';

$options = $GLOBALS['uniblocks_options'];

$widget = static fn(string $id, string $type, array $settings = array(), array $elements = array()) => array('id' => $id, 'elType' => 'widget', 'settings' => $settings, 'elements' => $elements, 'widgetType' => $type);
$box    = static fn(string $id, array $settings, array $elements, string $type = 'container') => array('id' => $id, 'elType' => $type, 'settings' => $settings, 'elements' => $elements, 'isInner' => false);
$stored = array(
	$box('sec1', array('content_width' => 'boxed', 'flex_direction' => 'row', 'padding' => array('unit' => 'px', 'top' => '40')), array(
		$widget('head1', 'uniblocks-heading', array('text' => 'Hello', 'separator' => 'yes', 'size' => '40', 'size_tablet' => '30', 'size_mobile' => '20', 'textColor' => '', '__globals__' => array('textColor' => 'globals/colors?id=primary'), '_css_classes' => 'big')),
		$widget('btn1', 'uniblocks-button', array('label' => 'Go', 'link' => array('url' => 'https://example.test/go', 'is_external' => 'on', 'nofollow' => '', 'custom_attributes' => ''))),
		$widget('txt1', 'text-editor', array('editor' => '<p>Foreign</p>')),
		array('isInner' => true) + $box('in1', array(), array($widget('deep1', 'uniblocks-heading', array('text' => 'Deep')))),
	)),
	$box('grid1', array('container_type' => 'grid', 'grid_columns_grid' => array('unit' => 'fr', 'size' => 2), 'grid_gaps' => array('row' => '20', 'column' => '20', 'unit' => 'px')), array(
		$widget('acc1', 'uniblocks-accordion', array('items' => array(array('_id' => 'r1', 'title' => 'Q', 'content' => 'A')), 'allowMultiple' => 'yes', 'accentColor' => '#ff000080')),
		array('isInner' => true) + $box('cell2', array('background_color' => '#eeeeee'), array(
			$widget('box1', 'uniblocks-info-box', array('media' => 'image', 'image' => array('url' => 'https://example.test/a.jpg', 'id' => 12, 'size' => '', 'alt' => 'Alt', 'source' => 'library'), 'accentColor' => '#16a34a')),
			$widget('pop1', 'uniblocks-popup', array(), array($box('popin', array(), array()))),
		)),
	)),
	$box('old1', array(), array(array('id' => 'col1', 'elType' => 'column', 'settings' => array('_column_size' => 100), 'elements' => array($widget('w1', 'heading', array('title' => 'Old'))))), 'section'),
	$box('empty1', array(), array()),
	$box('seven1', array('container_type' => 'grid'), array_map(static fn($i) => $widget("f$i", 'uniblocks-heading', array('text' => "$i")), range(1, 7))),
);
$read  = Elementor_Layout::read_elements($stored);
$write = static fn(array $sections, array $stored = array()) => Elementor_Layout::elements(Layouts::sections(array('sections' => $sections)), $stored);
$raw   = static fn(string $id): array => array('raw' => array('id' => $id));
$ids   = static fn(array $elements) => array_column($elements, 'id');

// Reader.
check('elementor layout: every top-level element is a section, ids are element ids', array('sec1', 'grid1', 'old1', 'empty1', 'seven1') === array_map(static fn($section) => $section['id'] ?? $section['raw']['id'], $read));
check('elementor layout: a flex container is one column of its children', 1 === count($read[0]['columns']) && 4 === count($read[0]['columns'][0]));
check('elementor layout: a component widget is an item with the normalized values it sets, a Global colour included (switcher yes is true, a stored number string a number, its _tablet / _mobile settings its breakpoints)', array('id' => 'head1', 'component' => 'heading', 'values' => array('text' => 'Hello', 'separator' => true, 'textColor' => '', 'size' => array('base' => 40, 'tablet' => 30, 'mobile' => 20))) === $read[0]['columns'][0][0]);
check('elementor layout: a URL control is read as a link, is_external as newTab', array('url' => 'https://example.test/go', 'newTab' => true, 'nofollow' => false) === $read[0]['columns'][0][1]['values']['link']);
check('elementor layout: a foreign widget and a nested container are raw items with their type and element array', array('raw' => array('id' => 'txt1', 'type' => 'text-editor', 'content' => $stored[0]['elements'][2])) === $read[0]['columns'][0][2] && 'container' === $read[0]['columns'][0][3]['raw']['type'] && $stored[0]['elements'][3] === $read[0]['columns'][0][3]['raw']['content']);
check('elementor layout: a grid container is a section with a column per cell, a widget cell or a container of items', array(array('acc1'), array('box1', 'pop1')) === array_map(static fn($column) => array_map(static fn($item) => $item['id'] ?? $item['raw']['id'], $column), $read[1]['columns']));
check('elementor layout: a repeater is read as rows without _id, a switcher as a boolean, an alpha colour the normalizer rejects as empty', array('items' => array(array('title' => 'Q', 'content' => 'A')), 'allowMultiple' => true, 'accentColor' => '') === $read[1]['columns'][0][0]['values']);
check('elementor layout: a media control is read as an image of id, url and alt', array('id' => 12, 'url' => 'https://example.test/a.jpg', 'alt' => 'Alt') === $read[1]['columns'][1][0]['values']['image'] && '#16a34a' === $read[1]['columns'][1][0]['values']['accentColor']);
check('elementor layout: a slot widget is a raw item', array('pop1', 'uniblocks-popup') === array($read[1]['columns'][1][1]['raw']['id'], $read[1]['columns'][1][1]['raw']['type']));
check('elementor layout: an old-style section, an empty container and a grid of seven cells are raw sections', array('section', 'container', 'container') === array_map(static fn($section) => $section['raw']['type'], array_slice($read, 2)) && $stored[2] === $read[2]['raw']['content']);
check('elementor layout: the page read is valid page sections against itself', '' === Layouts::page_error($read, 'elementor', $read));

// Unchanged write-back: the very same elements.
check('elementor layout: writing the page back unchanged gives the stored elements exactly (ids, settings, Globals, responsive values, raw elements, cell wrappers)', $stored === $write($read, $stored));

// Item merge.
$edit = static fn(array $values, string $id = 'head1', string $component = 'heading'): array => $write(array(array('id' => 'sec1', 'columns' => array(array(array('id' => $id, 'component' => $component, 'values' => $values))))), $stored)[0]['elements'][0];
$size = array('base' => 40, 'tablet' => 30, 'mobile' => 20);
$text = $edit(array('text' => 'Bye', 'separator' => true, 'textColor' => '', 'size' => $size));
check('elementor layout: a changed value is written and every other setting is kept, a Global of an unchanged value included', 'head1' === $text['id'] && array('text' => 'Bye') + $stored[0]['elements'][0]['settings'] === $text['settings']);
$color = $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '#123456', 'size' => 40))['settings'];
check('elementor layout: a changed value drops its Global', '#123456' === $color['textColor'] && array() === $color['__globals__']);
$gone = $edit(array('text' => 'Hello', 'textColor' => ''))['settings'];
check('elementor layout: a value missing from the item is removed with its responsive values, other settings kept', array() === array_intersect_key($gone, array_flip(array('size', 'separator', 'size_tablet', 'size_mobile'))) && 'big' === $gone['_css_classes'] && isset($gone['__globals__']['textColor']));
$link = $edit(array('label' => 'Go', 'link' => array('url' => 'https://example.test/go')), 'btn1', 'button')['settings']['link'];
check('elementor layout: a changed link is written with Elementor\'s flags', array('url' => 'https://example.test/go', 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '') === $link);
$GLOBALS['uniblocks_element_ids'] = 0;
$rows = $write(array(array('id' => 'grid1', 'columns' => array(array(array('id' => 'acc1', 'component' => 'accordion', 'values' => array('items' => array(array('title' => 'Q2', 'content' => 'A')), 'allowMultiple' => false, 'accentColor' => ''))), array($raw('box1'))))), $stored)[0]['elements'][0]['settings'];
check('elementor layout: a changed repeater gets new row ids, a switcher turned off is empty, an unchanged colour keeps its stored value', array(array('_id' => 'el00001', 'title' => 'Q2', 'content' => 'A')) === $rows['items'] && '' === $rows['allowMultiple'] && '#ff000080' === $rows['accentColor']);
$image = $edit(array('media' => 'image', 'image' => array('id' => 13, 'url' => 'https://example.test/b.jpg', 'alt' => ''), 'accentColor' => '#16a34a'), 'box1', 'info-box')['settings'];
check('elementor layout: a changed image is written as id, url and alt', array('id' => 13, 'url' => 'https://example.test/b.jpg', 'alt' => '') === $image['image']);

// Sections, columns and raw elements.
$moved = $write(array($raw('old1'), array('id' => 'grid1', 'columns' => array(array($raw('txt1')), array(array('id' => 'head1', 'component' => 'heading', 'values' => $read[0]['columns'][0][0]['values']), $raw('pop1'))))), $stored);
check('elementor layout: raw elements and items move between sections, raw ones verbatim', $stored[2] === $moved[0] && $stored[0]['elements'][2] === $moved[1]['elements'][0] && $stored[0]['elements'][0] === $moved[1]['elements'][1]['elements'][0] && $stored[1]['elements'][1]['elements'][1] === $moved[1]['elements'][1]['elements'][1]);
check('elementor layout: an unchanged column count keeps the grid settings and the cell wrappers by position', $stored[1]['settings'] === $moved[1]['settings'] && 'cell2' === $moved[1]['elements'][1]['id'] && array('background_color' => '#eeeeee') === $moved[1]['elements'][1]['settings']);
$GLOBALS['uniblocks_element_ids'] = 0;
$three = $write(array(array('id' => 'grid1', 'columns' => array(array($raw('acc1')), array($raw('box1'), $raw('pop1')), array(array('component' => 'heading', 'values' => array()))))), $stored)[0];
check('elementor layout: a changed column count sets only the grid columns and writes new cell wrappers', 'grid1' === $three['id'] && array('container_type' => 'grid', 'grid_columns_grid' => array('unit' => 'fr', 'size' => 3), 'grid_gaps' => $stored[1]['settings']['grid_gaps']) === $three['settings'] && array('acc1', 'el00001', 'el00002') === $ids($three['elements']) && array('box1', 'pop1') === $ids($three['elements'][1]['elements']) && true === $three['elements'][1]['isInner']);
$grown = $write(array(array('id' => 'sec1', 'columns' => array(array($raw('txt1')), array($raw('in1'))))), $stored)[0];
check('elementor layout: a flex section growing to two columns becomes a grid of one row, its other settings kept', 'sec1' === $grown['id'] && array('content_width' => 'boxed', 'flex_direction' => 'row', 'padding' => $stored[0]['settings']['padding'], 'container_type' => 'grid', 'grid_columns_grid' => array('unit' => 'fr', 'size' => 2)) + Elementor_Layout::ROWS === $grown['settings'] && array('txt1', 'in1') === $ids($grown['elements']));
$flat = $write(array(array('id' => 'grid1', 'columns' => array(array($raw('acc1'), $raw('box1'))))), $stored)[0];
check('elementor layout: a grid written with one column becomes a flex column container', array('container_type' => 'flex', 'grid_columns_grid' => $stored[1]['settings']['grid_columns_grid'], 'grid_gaps' => $stored[1]['settings']['grid_gaps'], 'flex_direction' => 'column') === $flat['settings'] && array('acc1', 'box1') === $ids($flat['elements']));
check('elementor layout: a flex section keeps its flex direction', 'row' === $write(array(array('id' => 'sec1', 'columns' => array(array($raw('txt1'))))), $stored)[0]['settings']['flex_direction']);
check('elementor layout: deleting sections leaves them out', array($stored[4]) === $write(array($raw('seven1')), $stored));

// Column widths: a new grid's column template (grid_columns_grid, custom unit) holds each column's width in fr, a column without one sharing the rest.
$w_col  = static fn(?int $width, array $items): array => (null === $width ? array() : array('width' => $width)) + array('items' => $items);
$w_ab   = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('component' => 'button', 'values' => array('label' => 'B'))));
$w_new  = static function (array $columns) use ($write): array {
	$GLOBALS['uniblocks_element_ids'] = 0;
	return $write(array(array('columns' => $columns)))[0];
};
$w_3367 = $w_new(array($w_col(33, $w_ab[0]), $w_col(67, $w_ab[1])));
check('elementor layout: a 33/67 section is a grid whose column template is "33fr 67fr"', 'grid' === $w_3367['settings']['container_type'] && array('unit' => 'custom', 'size' => '33fr 67fr') === $w_3367['settings']['grid_columns_grid'] && 2 === count($w_3367['elements']) && array_diff_key($w_new($w_ab)['settings'], array('grid_columns_grid' => 0)) === array_diff_key($w_3367['settings'], array('grid_columns_grid' => 0)));
check('elementor layout: a column without a width shares the rest of the row', array('unit' => 'custom', 'size' => '40fr 60fr') === $w_new(array($w_col(40, $w_ab[0]), $w_ab[1]))['settings']['grid_columns_grid']);
$w_one = $w_new(array($w_col(67, $w_ab[0])));
check('elementor layout: a single column with a width is a grid of its width and an empty track for the rest', 'grid' === $w_one['settings']['container_type'] && array('unit' => 'custom', 'size' => '67fr 33fr') === $w_one['settings']['grid_columns_grid'] && 1 === count($w_one['elements']) && 'widget' === $w_one['elements'][0]['elType']);
check('elementor layout: column objects without widths write exactly the elements of plain columns', $w_new($w_ab) === $w_new(array($w_col(null, $w_ab[0]), $w_col(null, $w_ab[1]))) && $w_new(array($w_ab[0])) === $w_new(array($w_col(null, $w_ab[0]))));
check('elementor layout: a stored grid of the same column count keeps its own column template', $stored[1]['settings'] === $write(array(array('id' => 'grid1', 'columns' => array($w_col(33, array($raw('acc1'))), $w_col(67, array($raw('box1'), $raw('pop1')))))), $stored)[0]['settings']);
$w_six = $w_new(array_merge(array($w_col(25, $w_ab[0])), array_fill(0, 5, $w_ab[1])));
check('elementor layout: a six-column section is a grid of six cells, its template a fr track per column', 6 === count($w_six['elements']) && array('unit' => 'custom', 'size' => '25fr 15fr 15fr 15fr 15fr 15fr') === $w_six['settings']['grid_columns_grid'] && array('unit' => 'fr', 'size' => 6) === $w_new(array_fill(0, 6, $w_ab[0]))['settings']['grid_columns_grid']);
check('elementor layout: a written six-column grid reads back as six columns of items', array_fill(0, 6, 'heading') === array_map(static fn($column) => $column[0]['component'], Elementor_Layout::read_elements(array($w_new(array_fill(0, 6, $w_ab[0]))))[0]['columns'] ?? array()));

// A page without ids is written exactly as before ids existed (as Pages::create() writes it).
$golden = json_decode((string) file_get_contents(__DIR__ . '/fixtures/elementor-layouts.json'), true);
$extra  = array('sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A')), array('component' => 'button', 'values' => array('label' => 'B', 'link' => array('url' => 'https://x.test', 'newTab' => true)))), array(array('component' => 'accordion', 'values' => array('allowMultiple' => true, 'items' => array(array('title' => 'Q', 'content' => 'A'))))))), array('columns' => array(array(array('component' => 'heading', 'values' => array()))))));
$same   = array();
foreach (array('extra' => $extra) as $name => $layout) {
	$GLOBALS['uniblocks_element_ids'] = 0;
	$same[$name] = Elementor_Layout::elements(Layouts::sections($layout));
}
if (getenv('UNIBLOCKS_UPDATE_FIXTURES')) file_put_contents(__DIR__ . '/fixtures/elementor-layouts.json', json_encode($same));
check('elementor layout: without ids a layout is written exactly as before', count($golden) === count($same) && $golden === $same);

// Document I/O.
$plugin                   = new Plugin_Documents_Stand_In();
$plugin->documents        = new Documents_Manager_Stand_In();
$plugin->elements_manager = new Element_Types_Stand_In();
$plugin->elements_manager->types = array('container', 'section', 'column', 'text-editor', 'heading', 'uniblocks-heading', 'uniblocks-button', 'uniblocks-accordion', 'uniblocks-info-box', 'uniblocks-popup');
$plugin->documents->documents[7] = $document = new Document_Stand_In($stored);
Plugin::$instance = $plugin;
$GLOBALS['uniblocks_meta']['_elementor_data'] = $json = (string) json_encode($stored);
$page = Elementor::read(7);
check('elementor layout: read() gives the sha1 of the raw _elementor_data meta and the sections of the document', array('version' => sha1($json), 'blocked' => '', 'sections' => $read) === $page);
$plugin->elements_manager->types = array_diff($plugin->elements_manager->types, array('uniblocks-popup', 'section'));
check('elementor layout: an element type Elementor has not registered blocks the page, named', 'Elementor would drop these unregistered elements on save: uniblocks-popup, section' === Elementor::read(7)['blocked']);
check('elementor layout: a post without a document is blocked', array('version' => sha1($json), 'blocked' => 'Elementor cannot load the document', 'sections' => array()) === Elementor::read(8));
$url = Elementor::layout(7, Layouts::sections(array('sections' => $read)));
check('elementor layout: layout() saves the merged elements through the document, built with Elementor, and returns its editor URL', 'https://example.test/wp-admin/post.php?action=elementor' === $url && true === $document->built && array(array('elements' => $stored)) === $document->saved);
$document->saved = array();
check('elementor layout: layout() with chrome none also saves the canvas page settings, without chrome none', '' !== Elementor::layout(7, Layouts::sections(array('sections' => $read)), 'none') && array('template' => 'elementor_canvas', 'hide_title' => 'yes') === $document->saved[0]['settings'] && '' !== Elementor::layout(7, Layouts::sections(array('sections' => $read))) && !isset($document->saved[1]['settings']));
$plugin->documents->documents[9] = new Document_Stand_In(array(), false);
check('elementor layout: a refused save or a missing document writes nothing', '' === Elementor::layout(9, array()) && '' === Elementor::layout(10, array()));

// The settings translation lives in one place.
check('elementor layout: the widget trait has no settings translation of its own', !method_exists(Elementor_Widget::class, 'props') && is_callable(array(Elementor_Layout::class, 'values')));
$carousel = $write(array(array('columns' => array(array(array('component' => 'content-carousel', 'values' => array('dots' => true), 'children' => array(array('component' => 'heading', 'values' => array('text' => 'A')), array('component' => 'button', 'values' => array('label' => 'B')))))))))[0]['elements'][0];
$inner    = $carousel['elements'][0] ?? array();
check('elementor layout: a slot item is its widget holding one locked inner Container of the child widgets', 'uniblocks-content-carousel' === $carousel['widgetType'] && 1 === count($carousel['elements']) && 'container' === $inner['elType'] && true === $inner['isInner'] && true === $inner['isLocked'] && array('_title' => 'Content Carousel', 'content_width' => 'full') === $inner['settings'] && array('uniblocks-heading', 'uniblocks-button') === array_column($inner['elements'], 'widgetType'));

$heading = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))));
$con     = static fn(array $section): array => $write(array($section + array('columns' => $heading)))[0]['settings'];
check('elementor layout: a full section is a full content_width container, a boxed one boxed', 'full' === $con(array('width' => 'full'))['content_width'] && 'boxed' === $con(array('width' => 'boxed'))['content_width'] && 'boxed' === $con(array())['content_width'] && 'full' === $write(array(array('width' => 'full', 'columns' => array($heading[0], $heading[0]))))[0]['settings']['content_width']);
check('elementor layout: a wide section is a boxed container of boxed_width Layouts::WIDE px, also as a grid; full and boxed get no boxed_width', array('content_width' => 'boxed', 'boxed_width' => array('unit' => 'px', 'size' => 1220, 'sizes' => array()), 'flex_direction' => 'column') === $con(array('width' => 'wide')) && array('unit' => 'px', 'size' => 1220, 'sizes' => array()) === $write(array(array('width' => 'wide', 'columns' => array($heading[0], $heading[0]))))[0]['settings']['boxed_width'] && !isset($con(array('width' => 'boxed'))['boxed_width']) && !isset($con(array('width' => 'full'))['boxed_width']));
check('elementor layout: a width object without a padding still writes padding.right / left = its side, Gutenberg\'s sides, top and bottom empty', array('unit' => 'px', 'top' => '', 'right' => '30', 'bottom' => '', 'left' => '30', 'isLinked' => false) === $con(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30)))['padding'] && '40' === $con(array('width' => array('type' => 'wide', 'side' => 40)))['padding']['right'] && !isset($con(array('width' => 'wide'))['padding']) && !isset($con(array('width' => 'boxed'))['padding']));
$custom = $con(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30), 'padding' => array('top' => 60)));
check('elementor layout: a width object writes its own boxed_width and side padding', array('unit' => 'px', 'size' => 1280, 'sizes' => array()) === $custom['boxed_width'] && array('unit' => 'px', 'top' => '60', 'right' => '30', 'bottom' => '', 'left' => '30', 'isLinked' => false) === $custom['padding'] && array('unit' => 'px', 'size' => 1440, 'sizes' => array()) === $con(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 40), 'padding' => array('bottom' => 20)))['boxed_width'] && '40' === $con(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 40), 'padding' => array('bottom' => 20)))['padding']['left']);
check('elementor layout: a padding is the container padding in px, top and bottom as given, 20 px on the sides so content never touches a phone screen edge, unlinked', 20 === Elementor_Layout::SIDE && array('unit' => 'px', 'top' => '120', 'right' => '20', 'bottom' => '60', 'left' => '20', 'isLinked' => false) === $con(array('padding' => array('top' => 120, 'bottom' => 60)))['padding'] && array('unit' => 'px', 'top' => '', 'right' => '20', 'bottom' => '0', 'left' => '20', 'isLinked' => false) === $con(array('padding' => array('bottom' => 0)))['padding'] && !isset($con(array())['padding']));
check('elementor layout: a single-column section gap is flex_gap on the container, an absent side Elementor\'s default 20 (an empty side drops the whole rule from its CSS)', array('unit' => 'px', 'row' => '100', 'column' => '24', 'isLinked' => false) === $con(array('gap' => array('row' => 100, 'column' => 24)))['flex_gap'] && array('unit' => 'px', 'row' => '20', 'column' => '24', 'isLinked' => false) === $con(array('gap' => array('column' => 24)))['flex_gap'] && !isset($con(array())['flex_gap']));
$two  = array($heading[0], array(array('component' => 'heading', 'values' => array('text' => 'B')), array('component' => 'button', 'values' => array('label' => 'C'))));
$grid = $write(array(array('gap' => array('row' => 16, 'column' => 40), 'columns' => $two)))[0];
check('elementor layout: a new multi-column section gap is grid_gaps on the grid, the row gap on each new inner cell container', array('unit' => 'px', 'row' => '16', 'column' => '40', 'isLinked' => false) === $grid['settings']['grid_gaps'] && array('unit' => 'px', 'row' => '16', 'column' => '20', 'isLinked' => false) === $grid['elements'][1]['settings']['flex_gap'] && 'widget' === $grid['elements'][0]['elType'] && !isset($grid['elements'][0]['settings']['flex_gap']));
check('elementor layout: a grid gap without a row side writes Elementor\'s default 20 there, so its CSS keeps the column gap', array('unit' => 'px', 'row' => '20', 'column' => '24', 'isLinked' => false) === $write(array(array('gap' => array('column' => 24), 'columns' => $two)))[0]['settings']['grid_gaps'] && 20 === Elementor_Layout::GAP);
$kept = $write(array(array('id' => 'grid1', 'gap' => array('row' => 16, 'column' => 40), 'columns' => array(array($raw('acc1')), array($raw('box1'), $raw('pop1'))))), $stored)[0];
check('elementor layout: a stored section keeps its own settings and cell wrappers, its gap ignored', $stored[1]['settings'] === $kept['settings'] && $stored[1]['elements'][1]['settings'] === $kept['elements'][1]['settings']);

$hero = Elementor_Layout::elements(array(array('background' => array('gradient' => array('type' => 'linear', 'from' => '#ffffff', 'to' => '#fcfcfc', 'angle' => 180), 'overlay' => array('image' => array('id' => 9, 'url' => 'https://x.test/o.png'), 'opacity' => 0.94, 'position' => array('x' => 'center', 'y' => 'bottom'), 'offset' => array('x' => -323))), 'columns' => array(array(array('component' => 'heading', 'values' => array()))))))[0]['settings'];
check('elementor layout: a gradient section uses the gradient background with two colours and an angle', 'gradient' === $hero['background_background'] && '#ffffff' === $hero['background_color'] && '#fcfcfc' === $hero['background_color_b'] && array('unit' => 'deg', 'size' => 180) === $hero['background_gradient_angle']);
check('elementor layout: an overlay image is the classic overlay layer with its position, offset, size, repeat and opacity', array('id' => 9, 'url' => 'https://x.test/o.png', 'source' => 'library') === $hero['background_overlay_image'] && 'bottom center' === $hero['background_overlay_position'] && array('unit' => 'px', 'size' => -323) === $hero['background_overlay_xpos'] && 'cover' === $hero['background_overlay_size'] && 'no-repeat' === $hero['background_overlay_repeat'] && array('unit' => 'px', 'size' => 0.94) === $hero['background_overlay_opacity']);

$radial = $con(array('background' => array('gradient' => array('type' => 'radial', 'from' => '#111111', 'to' => '#222222', 'position' => 'left top'))));
check('elementor layout: a radial gradient writes its type and its position in Elementor\'s y-x words, the default angle is 180', 'radial' === $radial['background_gradient_type'] && 'top left' === $radial['background_gradient_position'] && !isset($radial['background_gradient_angle']) && array('unit' => 'deg', 'size' => 180) === $con(array('background' => array('gradient' => array('from' => '#111111', 'to' => '#222222'))))['background_gradient_angle']);
$dark = $con(array('background' => array('color' => '#ffffff', 'overlay' => array('color' => '#000000'))));
check('elementor layout: an overlay without position, offset, size, repeat or opacity takes the engine defaults and no xpos or ypos', '#000000' === $dark['background_overlay_color'] && array('unit' => 'px', 'size' => 1.0) === $dark['background_overlay_opacity'] && 'center center' === $dark['background_overlay_position'] && 'cover' === $dark['background_overlay_size'] && 'no-repeat' === $dark['background_overlay_repeat'] && !isset($dark['background_overlay_xpos'], $dark['background_overlay_ypos'], $dark['background_overlay_image']) && 'classic' === $dark['background_background'] && '#ffffff' === $dark['background_color']);
$GLOBALS['uniblocks_options'][Attachments::OPTION] = array('assets/layouts/zz-test/hero.svg' => 9);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/o.png';
$imported = $con(array('background' => array('overlay' => array('image' => 'assets/layouts/zz-test/hero.svg'))));
check('elementor layout: an overlay image that is a plugin path is imported to its media library attachment, the base layer absent', array('id' => 9, 'url' => 'https://example.test/uploads/o.png', 'source' => 'library') === $imported['background_overlay_image'] && !isset($imported['background_background']));
unset($GLOBALS['uniblocks_options'][Attachments::OPTION]);
$GLOBALS['uniblocks_attachment_url'] = '';

$painted = $write(array(array('columns' => array(array(array('component' => 'button', 'values' => array('label' => 'B', 'backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff')))))))[0]['elements'][0]['settings'];
check('elementor layout: an item color is written as the widget setting of its property (the control whose selectors print the variable)', array('label' => 'B', 'backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff') === $painted && array('#1d1d1d', '#ffffff') === array_values(array_intersect_key(Elementor_Layout::read_elements($write(array(array('columns' => array(array(array('component' => 'button', 'values' => array('backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff'))))))))[0]['columns'][0][0]['values'], array('backgroundColor' => 0, 'textColor' => 0))));

// Responsive values: Elementor's own `<key>_tablet` / `<key>_mobile` settings of the same control (its own breakpoints).
$sized = static fn($size): array => $write(array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A', 'size' => $size)))))))[0]['elements'][0]['settings'];
check('elementor layout: a responsive number is the base setting plus <key>_tablet / <key>_mobile, a missing breakpoint written nowhere', array('text' => 'A', 'size' => 40, 'size_tablet' => 32, 'size_mobile' => 24) === $sized(array('base' => 40, 'tablet' => 32, 'mobile' => 24)) && array('text' => 'A', 'size' => 40, 'size_mobile' => 24) === $sized(array('base' => 40, 'mobile' => 24)));
$resized = $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '', 'size' => array('base' => 40, 'tablet' => 28)))['settings'];
check('elementor layout: a stored widget takes the breakpoints of its map, a stale stored breakpoint removed, its other settings kept', array_diff_key(array('size_tablet' => 28) + $stored[0]['elements'][0]['settings'], array('size_mobile' => 0)) == $resized && 28 === $resized['size_tablet'] && !isset($resized['size_mobile']));
$same = $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '', 'size' => array('base' => 40, 'tablet' => 28, 'mobile' => 28)))['settings'];
$flat = $edit(array('text' => 'Hello', 'separator' => true, 'textColor' => '', 'size' => 40))['settings'];
check('elementor layout: a stored widget\'s breakpoints are replaced by the new map (a mobile equal to the tablet drops the stale mobile), a scalar write removes them', 28 === $same['size_tablet'] && !isset($same['size_mobile']) && array() === array_intersect_key($flat, array_flip(array('size_tablet', 'size_mobile'))) && '40' === $flat['size']);
$plainSettings = $con(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30), 'padding' => array('top' => 60), 'gap' => array('row' => 24)));
check('elementor layout: a section or item without a responsive map writes no _tablet / _mobile setting', array() === preg_grep('/_(tablet|mobile)$/', array_keys($plainSettings)) && !isset($sized(40)['size_tablet']));
$padded = $con(array('padding' => array('top' => array('base' => 120, 'tablet' => 80, 'mobile' => 60), 'bottom' => 60)));
check('elementor layout: a responsive section padding is padding_tablet / padding_mobile with all four sides (Elementor drops a dimension with an empty side), the base kept', array('unit' => 'px', 'top' => '120', 'right' => '20', 'bottom' => '60', 'left' => '20', 'isLinked' => false) === $padded['padding'] && array('unit' => 'px', 'top' => '80', 'right' => '20', 'bottom' => '60', 'left' => '20', 'isLinked' => false) === $padded['padding_tablet'] && '60' === $padded['padding_mobile']['top'] && '60' === $padded['padding_mobile']['bottom']);
$sided = $con(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => array('base' => 40, 'mobile' => 20)), 'padding' => array('top' => 60)));
check('elementor layout: a responsive width side is the left / right of padding_mobile only, the tablet inheriting', '40' === $sided['padding']['left'] && !isset($sided['padding_tablet']) && array('unit' => 'px', 'top' => '60', 'right' => '20', 'bottom' => '', 'left' => '20', 'isLinked' => false) === $sided['padding_mobile']);
$flexed = $con(array('gap' => array('row' => array('base' => 100, 'tablet' => 64, 'mobile' => 40), 'column' => 24)));
check('elementor layout: a responsive gap on a flex section is flex_gap_tablet / flex_gap_mobile, both sides written', array('unit' => 'px', 'row' => '64', 'column' => '24', 'isLinked' => false) === $flexed['flex_gap_tablet'] && array('unit' => 'px', 'row' => '40', 'column' => '24', 'isLinked' => false) === $flexed['flex_gap_mobile']);
$gridded = $write(array(array('gap' => array('row' => array('base' => 16, 'mobile' => 8), 'column' => 40), 'columns' => $two)))[0];
check('elementor layout: a responsive gap on a new grid is grid_gaps_mobile, the row gap of a new inner cell flex_gap_mobile', array('unit' => 'px', 'row' => '8', 'column' => '40', 'isLinked' => false) === $gridded['settings']['grid_gaps_mobile'] && !isset($gridded['settings']['grid_gaps_tablet']) && array('unit' => 'px', 'row' => '8', 'column' => '20', 'isLinked' => false) === $gridded['elements'][1]['settings']['flex_gap_mobile']);
check('elementor layout: a stored section keeps its own settings, its responsive map ignored', $stored[1]['settings'] === $write(array(array('id' => 'grid1', 'gap' => array('row' => array('base' => 16, 'mobile' => 8)), 'columns' => array(array($raw('acc1')), array($raw('box1'), $raw('pop1'))))), $stored)[0]['settings']);

// Section stack: the grid's own responsive column template, one 1fr track where the columns stack.
$s_grid  = static fn($stack, array $columns): array => $write(array(array('stack' => $stack, 'columns' => $columns)))[0]['settings'];
$s_plain = $write(array(array('columns' => $two)))[0]['settings'];
$s_one   = array('unit' => 'fr', 'size' => 1);
check('elementor layout: a section that stacks at tablet writes grid_columns_grid_tablet 1fr, the rest as without a stack', $s_plain + array('grid_columns_grid_tablet' => $s_one) === $s_grid(array('tablet' => 'stack'), $two) && $s_plain === $s_grid('row', $two) && $s_plain === $s_grid(array('mobile' => 'stack'), $two));
$s_w = array(array('width' => 33, 'items' => $two[0]), array('width' => 67, 'items' => $two[1]));
$s_back = $s_grid(array('base' => 'stack', 'tablet' => 'row', 'mobile' => 'stack'), $s_w);
check('elementor layout: a stacked base is a 1fr template, a row breakpoint after it the widths again, a mobile row after a stacked tablet replacing the mobile 1fr', $s_one === $s_back['grid_columns_grid'] && array('unit' => 'custom', 'size' => '33fr 67fr') === $s_back['grid_columns_grid_tablet'] && $s_one === $s_back['grid_columns_grid_mobile'] && array('unit' => 'fr', 'size' => 2) === $s_grid(array('tablet' => 'stack', 'mobile' => 'row'), $two)['grid_columns_grid_mobile']);
check('elementor layout: a single-column flex section ignores a stack', $con(array()) === $con(array('stack' => array('tablet' => 'stack'))));
$k5 = static fn(array $columns): array => $write(array(array('minHeight' => array('base' => 1102, 'tablet' => 901), 'verticalAlign' => 'bottom', 'columns' => $columns)))[0]['settings'];
check('elementor layout: a min height is min_height in px with its breakpoints, a vertical alignment the flex justify of one column or the grid align of several', array('unit' => 'px', 'size' => 1102, 'sizes' => array()) === $k5($heading)['min_height'] && array('unit' => 'px', 'size' => 901, 'sizes' => array()) === $k5($heading)['min_height_tablet'] && 'flex-end' === $k5($heading)['flex_justify_content'] && 'end' === $k5($two)['grid_align_items'] && !isset($k5($two)['flex_justify_content'], $s_plain['min_height'], $s_plain['grid_align_items']));

// A layout gallery: each image its attachment, written as the gallery value of the builder.
$g_options = $GLOBALS['uniblocks_options'];
$GLOBALS['uniblocks_options'][\Uniblocks\Engine\Attachments::OPTION] = array('assets/layouts/zz-test/hero.svg' => 42);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/hero.svg';
$g_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'image-gallery', 'values' => array('images' => array(array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'One'), array('url' => 'assets/layouts/zz-test/hero.svg')))))))));
$g_images = array(array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => 'One'), array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => ''));
check('elementor layout: a layout gallery is the images setting of its widget, each image its attachment', '' === Layouts::error($g_layout, 'zz-layout') && $g_images === Elementor_Layout::elements(Layouts::sections($g_layout))[0]['elements'][0]['settings']['images']);
$GLOBALS['uniblocks_attachment_url'] = '';
$GLOBALS['uniblocks_options']        = $g_options;

$q_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'post-grid', 'values' => array('postType' => 'post', 'terms' => array(), 'count' => 6, 'orderBy' => 'title', 'excludeCurrent' => false)))))));
check('elementor layout: a layout query component is its widget with the query settings it sets, a switch as \'\'', '' === Layouts::error($q_layout, 'zz-layout') && array('postType' => 'post', 'terms' => array(), 'count' => 6, 'orderBy' => 'title', 'excludeCurrent' => '') === $write($q_layout['sections'])[0]['elements'][0]['settings']);

$n_sections = array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A')), array('row' => array('gap' => array('row' => 16, 'column' => 24), 'columns' => array(array('width' => 33, 'items' => array(array('component' => 'heading', 'values' => array('text' => 'B')))), array(array('component' => 'button', 'values' => array('label' => 'C'))))))))));
$GLOBALS['uniblocks_element_ids'] = 0;
$n_section = $write($n_sections)[0];
$n_inner   = $n_section['elements'][1] ?? array();
check('elementor layout: a nested row is an inner grid container after the items before it, full width, its widths and gap as a section writes them', 'uniblocks-heading' === $n_section['elements'][0]['widgetType'] && 'container' === ($n_inner['elType'] ?? null) && true === $n_inner['isInner'] && array('content_width' => 'full', 'container_type' => 'grid', 'grid_columns_grid' => array('unit' => 'custom', 'size' => '33fr 67fr')) + Elementor_Layout::ROWS + array('grid_gaps' => array('unit' => 'px', 'row' => '16', 'column' => '24', 'isLinked' => false)) === $n_inner['settings'] && array('uniblocks-heading', 'uniblocks-button') === array_column($n_inner['elements'], 'widgetType'));
check('elementor layout: a nested row reads back as a raw item of its column', 'container' === (Elementor_Layout::read_elements(array($n_section))[0]['columns'][0][1]['raw']['type'] ?? null));

Plugin::$instance = null;
unset($GLOBALS['uniblocks_meta']['_elementor_data'], $GLOBALS['uniblocks_element_ids']);
$GLOBALS['uniblocks_options'] = $options;
