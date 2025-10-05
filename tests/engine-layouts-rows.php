<?php
/**
 * Nested rows: a column may hold a row, `{"row": {"columns": [...], "gap"?: {"row"?: px, "column"?: px}}}`, beside its items;
 * its columns take the forms and rules of a section's columns and hold items only (one level deep).
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;

$item   = static fn(string $component, array $values = array()): array => array('component' => $component, 'values' => $values);
$layout = static fn(array ...$columns): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => $columns)));
$err    = static fn(array ...$columns): string => Layouts::error($layout(...$columns), 'zz-layout');
$row    = static fn(array $columns, array $extra = array()): array => array('row' => array('columns' => $columns) + $extra);
$pair   = array(array('width' => 33, 'items' => array($item('heading', array('text' => 'B')))), array($item('button', array('label' => 'C'))));
$nested = $layout(array($item('heading', array('text' => 'A')), $row($pair, array('gap' => array('row' => 16, 'column' => 24)))), array($item('text-editor')));
$names  = new ReflectionMethod(Layouts::class, 'names');

check('rows: a column holding items and a row of two columns, one with a width, and a gap is a valid layout', '' === Layouts::error($nested, 'zz-layout'));
check('rows: a row may be a column\'s only entry and hold up to MAX_COLUMNS columns, a column of it a slot item with children', '' === $err(array($row(array_fill(0, 6, array($item('heading')))))) && '' === $err(array($row(array(array(array('component' => 'content-carousel', 'values' => array(), 'children' => array($item('heading')))), array($item('button')))))));
check('rows: names() lists the components inside a row in order', array('heading', 'button', 'text-editor') === $names->invoke(null, $nested));
$out = Layouts::sections($nested, false)[0];
check('rows: sections() gives a row its normalized columns, its widths and its gap, beside the items of its column', array('component' => 'heading', 'values' => array('text' => 'A')) === $out['columns'][0][0] && array('row' => array('gap' => array('row' => 16, 'column' => 24), 'columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'B'))), array(array('component' => 'button', 'values' => array('label' => 'C')))), 'widths' => array(0 => 33))) === $out['columns'][0][1] && array(33.0, 67.0) === Layouts::column_sizes($out['columns'][0][1]['row']));
check('rows: a row without a gap has none in sections()', array('columns' => array(array(array('component' => 'heading', 'values' => array())))) === Layouts::sections($layout(array($row(array(array($item('heading')))))), false)[0]['columns'][0][0]['row']);

$bad = array(
	'a row inside a row'          => array($row(array(array($row(array(array($item('heading')))))))),
	'another key of the row'      => array($row(array(array($item('heading'))), array('padding' => array('top' => 20)))),
	'another key beside row'      => array(array('row' => array('columns' => array(array($item('heading')))), 'component' => 'heading')),
	'a row that is not an object' => array(array('row' => 'columns')),
	'no columns'                  => array($row(array())),
	'seven columns'               => array($row(array_fill(0, 7, array($item('heading'))))),
	'columns that are not a list' => array(array('row' => array('columns' => array('a' => array($item('heading')))))),
	'an empty column'             => array($row(array(array()))),
	'a width outside the presets' => array($row(array(array('width' => 35, 'items' => array($item('heading')))))),
	'widths over 100'             => array($row(array(array('width' => 67, 'items' => array($item('heading'))), array('width' => 67, 'items' => array($item('heading')))))),
	'a responsive gap'            => array($row(array(array($item('heading'))), array('gap' => array('row' => array('base' => 16, 'mobile' => 8))))),
	'a gap over 200'              => array($row(array(array($item('heading'))), array('gap' => array('column' => 201)))),
	'a gap of another side'       => array($row(array(array($item('heading'))), array('gap' => array('top' => 20)))),
	'an unknown component'        => array($row(array(array($item('zz-missing'))))),
	'a banned value'              => array($row(array(array($item('video', array('file' => array('id' => 1, 'url' => 'https://x.test/a.mp4'))))))),
	'an image outside the assets' => array($row(array(array($item('hero-header', array('image' => array('url' => 'https://x.test/a.jpg'))))))),
);
check('rows: a row inside a row, another key, no or too many columns, a bad column, a responsive or invalid gap and a bad item inside a row are rejected: ' . implode(', ', array_keys(array_filter($bad, static fn($columns) => '' === $err($columns)))), array() === array_filter($bad, static fn($columns) => '' === $err($columns)));
check('rows: the messages name the rule', 'a nested row holds items, not another row' === $err($bad['a row inside a row']) && 'a nested row is {"row": {"columns": [...], "gap"?: {"row"?: px, "column"?: px}, "mobile"?: "row|stack"}}' === $err($bad['another key of the row']) && 'a nested row needs 1 to 6 columns' === $err($bad['seven columns']) && 'a nested row gap is a whole number of px per side, without breakpoints' === $err($bad['a responsive gap']) && str_contains($err($bad['an unknown component']), 'unknown component'));
check('rows: a row is not a child of a slot component', '' !== $err(array(array('component' => 'content-carousel', 'values' => array(), 'children' => array($row(array(array($item('heading')))))))));
check('rows: a page takes a row of new items', '' === Layouts::page_error($nested['sections'], 'gutenberg'));
check('rows: a stored item id inside a row is checked like any other', str_contains(Layouts::page_error(array(array('columns' => array(array($row(array(array(array('id' => 'zz', 'component' => 'heading', 'values' => array())))))))), 'gutenberg'), 'is not the id of a stored heading item'));
