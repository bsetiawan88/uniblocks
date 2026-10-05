<?php
/**
 * Page layouts: page mode of `Layouts` lifts the shipped-layout restrictions but keeps components writable for the builder,
 * checks ids and raw references against the stored page, and `sections()` carries ids and raw elements through.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;

$options = $GLOBALS['uniblocks_options'];

$item    = static fn(string $component, array $values, ?string $id = null): array => (null === $id ? array() : array('id' => $id)) + array('component' => $component, 'values' => $values);
$raw     = static fn(string $id): array => array('raw' => array('id' => $id));
$page    = static fn(array ...$columns): array => array(array('columns' => $columns));
$heading = $item('heading', array('text' => 'Hi'));

check('layouts page: a plain section has no error', '' === Layouts::page_error($page(array($heading)), 'gutenberg'));
check('layouts page: no sections is a valid empty page', '' === Layouts::page_error(array(), 'gutenberg'));
check('layouts page: sections must be a list', 'sections must be a list' === Layouts::page_error(array('a' => array('columns' => array(array($heading)))), 'gutenberg'));
check('layouts page: more sections than a shipped layout may hold are fine', '' === Layouts::page_error(array_fill(0, Layouts::MAX_SECTIONS + 1, array('columns' => array(array($heading)))), 'gutenberg'));
check('layouts page: image, color and style values are allowed', '' === Layouts::page_error($page(array($item('hero-header', array('image' => array('id' => 3, 'url' => 'https://x.test/a.jpg', 'alt' => '')))), array($item('heading', array('textColor' => '#ff0000', 'size' => 40)))), 'gutenberg'));
check('layouts page: a query component is allowed', '' === Layouts::page_error($page(array($item('post-grid', array()))), 'gutenberg'));
check('layouts page: a slot component is still rejected', str_contains(Layouts::page_error($page(array($item('popup', array()))), 'gutenberg'), 'popup'));
check('layouts page: six columns pass, seven are rejected', '' === Layouts::page_error($page(...array_fill(0, 6, array($heading))), 'gutenberg') && 'a section needs 1 to 6 columns' === Layouts::page_error($page(...array_fill(0, 7, array($heading))), 'gutenberg'));
check('layouts page: an empty column is rejected', 'a column needs at least one item' === Layouts::page_error($page(array()), 'gutenberg'));
check('layouts page: a component not enabled for the builder is rejected', str_contains(Layouts::page_error($page(array($item('post-title', array()))), 'gutenberg'), 'not enabled for gutenberg') && '' === Layouts::page_error($page(array($item('post-title', array()))), 'elementor'));
check('layouts page: an unknown property is rejected', str_contains(Layouts::page_error($page(array($item('heading', array('zzNope' => 1)))), 'gutenberg'), 'zzNope'));
check('layouts page: a feature property the builder replaces natively is rejected', '' === Layouts::page_error($page(array($item('heading', array('entrance' => 'fade')))), 'gutenberg') && str_contains(Layouts::page_error($page(array($item('heading', array('entrance' => 'fade')))), 'elementor'), 'entrance'));
check('layouts page: writable() is the builder definitions keyed by name', isset(Layouts::writable('gutenberg')['heading']) && !isset(Layouts::writable('gutenberg')['post-title']) && isset(Layouts::writable('beaver')['post-title']));

// Ids against a stored page.
$stored = array(
	array('id' => '0', 'columns' => array(array($item('heading', array('text' => 'A'), '0.0'), array('raw' => array('id' => '0.1', 'type' => 'core/image', 'content' => '<img>'))))),
	array('raw' => array('id' => '1', 'type' => 'core/html', 'content' => '<p>x</p>')),
);
check('layouts page: the stored page written back unchanged is valid', '' === Layouts::page_error($stored, 'gutenberg', $stored));
check('layouts page: raw elements written as bare id references are valid, moved and reordered', '' === Layouts::page_error(array($raw('1'), array('id' => '0', 'columns' => array(array($raw('0.1')), array($item('heading', array('text' => 'B'), '0.0'))))), 'gutenberg', $stored));
check('layouts page: items without ids are new', '' === Layouts::page_error(array(array('id' => '0', 'columns' => array(array($heading, $heading)))), 'gutenberg', $stored));
check('layouts page: an unknown id is rejected', str_contains(Layouts::page_error($page(array($item('heading', array(), '9'))), 'gutenberg', $stored), '"9" is not the id of a stored heading item'));
check('layouts page: an id of another component is rejected', str_contains(Layouts::page_error($page(array($item('button', array(), '0.0'))), 'gutenberg', $stored), 'stored button item'));
check('layouts page: an id used twice is rejected', str_contains(Layouts::page_error($page(array($item('heading', array(), '0.0'), $item('heading', array(), '0.0'))), 'gutenberg', $stored), 'more than once'));
check('layouts page: a raw item at section level is rejected', str_contains(Layouts::page_error(array($raw('0.1')), 'gutenberg', $stored), 'raw section'));
check('layouts page: a raw section at item level is rejected', str_contains(Layouts::page_error($page(array($raw('1'))), 'gutenberg', $stored), 'raw item'));
check('layouts page: a raw id cannot name a component item', '' !== Layouts::page_error($page(array($raw('0.0'))), 'gutenberg', $stored));
check('layouts page: a section id must name a stored section', '' !== Layouts::page_error(array(array('id' => '1', 'columns' => array(array($heading)))), 'gutenberg', $stored) && '' !== Layouts::page_error(array(array('id' => 1, 'columns' => array(array($heading)))), 'gutenberg', $stored));
check('layouts page: a raw element needs a string id', str_contains(Layouts::page_error(array(array('raw' => array())), 'gutenberg', $stored), '{"raw": {"id"'));
check('layouts page: a new page refuses ids and raw elements', '' !== Layouts::page_error($stored, 'gutenberg') && '' !== Layouts::page_error(array($raw('1')), 'gutenberg'));

// Shipped layouts keep every restriction.
$doc = static fn(array $items): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array($items))));
check('layouts page: a shipped layout still refuses a post type of the site and style values', '' !== Layouts::error($doc(array($item('post-grid', array('postType' => 'product')))), 'zz-layout') && '' !== Layouts::error($doc(array($item('divider', array('weight' => 5)))), 'zz-layout'));
check('layouts page: a shipped layout refuses raw items', str_contains(Layouts::error($doc(array($raw('1'))), 'zz-layout'), 'unknown component'));

// sections(): ids and raw elements pass through, values are normalized.
$out = Layouts::sections(array('sections' => array($raw('1'), array('id' => '0', 'columns' => array(array($item('heading', array('size' => '40'), '0.0'), $raw('0.1')))))));
check('layouts page: sections() keeps a raw section untouched', $raw('1') === $out[0]);
check('layouts page: sections() keeps the section and item ids', '0' === $out[1]['id'] && '0.0' === $out[1]['columns'][0][0]['id'] && 'heading' === $out[1]['columns'][0][0]['component']);
check('layouts page: sections() normalizes the values it keeps', array('size' => 40) === $out[1]['columns'][0][0]['values']);
check('layouts page: sections() keeps a raw item untouched', $raw('0.1') === $out[1]['columns'][0][1]);
check('layouts page: sections() of a layout without ids adds none', array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi'))))) === Layouts::sections(array('sections' => $page(array($heading))))[0]);

// Fix pass: responsive values on a page.
check('layouts page: a forwarded number cannot be responsive on a page either', str_contains(Layouts::page_error($page(array($item('hero-header', array('buttonPaddingY' => array('base' => 12, 'mobile' => 8))))), 'gutenberg'), 'passes it on') && '' === Layouts::page_error($page(array($item('hero-header', array('titleSize' => array('base' => 64, 'mobile' => 33))))), 'gutenberg'));
check('layouts page: a colour object of breakpoints is rejected, a link, image and gallery object still valid', '"heading" cannot set "textColor" responsively: only a number may have breakpoints' === Layouts::page_error($page(array($item('heading', array('textColor' => array('base' => '#ff0000', 'mobile' => '#00ff00'))))), 'gutenberg') && '' === Layouts::page_error($page(array($item('button', array('link' => array('url' => 'https://x.test/', 'newTab' => true))), $item('image-gallery', array('images' => array(array('id' => 3, 'url' => 'https://x.test/a.jpg', 'alt' => '')))))), 'gutenberg'));
check('layouts page: a stored section\'s responsive values are read-only', 'a stored section keeps its own responsive values: leave "responsive" out (it is read-only)' === Layouts::page_error(array(array('id' => '0', 'responsive' => array('padding' => array('mobile' => array('top' => 60))), 'columns' => array(array($heading)))), 'gutenberg', array(array('id' => '0', 'columns' => array(array($heading))))));

$GLOBALS['uniblocks_options'] = $options;
