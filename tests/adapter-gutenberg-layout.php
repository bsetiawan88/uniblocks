<?php
/**
 * Gutenberg layout: block content read as sections (groups, columns, component items, raw blocks with index-path ids)
 * and written back with the stored group, columns, attributes and raw blocks kept. Against the block parser and
 * serializer stand-ins of `tests/stand-ins/blocks.php`.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Adapters\Gutenberg_Layout;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Section_Style;

require_once __DIR__ . '/stand-ins/blocks.php';

$options = $GLOBALS['uniblocks_options'];

$content = '<!-- wp:group {"align":"full","className":"hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull hero"><!-- wp:uniblocks/heading {"text":"Hello","size":"40","className":"big","anchor":"top","lock":{"move":true}} /-->

<!-- wp:paragraph -->
<p>Foreign</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"width":"33%"} -->
<div class="wp-block-column" style="flex-basis:33%"><!-- wp:uniblocks/button {"label":"Go"} /--></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:uniblocks/popup -->
<div class="inner"><!-- wp:uniblocks/heading {"text":"In"} /--></div>
<!-- /wp:uniblocks/popup --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:html -->
<marquee>x</marquee>
<!-- /wp:html -->

<!-- wp:group -->
<div class="wp-block-group"></div>
<!-- /wp:group -->

<p>classic</p>
';
$parsed = parse_blocks($content);
$read   = Gutenberg_Layout::read_blocks($parsed);
$by_id  = static fn(array $blocks, string $path) => array_reduce(explode('.', $path), static fn($found, $i) => (null === $found ? $blocks : $found['innerBlocks'])[(int) $i], null);
$tree   = static function (array $blocks) use (&$tree): array {
	return array_values(array_map(static fn($block) => array($block['blockName'], $block['attrs'], $tree($block['innerBlocks'])), array_filter($blocks, static fn($block) => null !== $block['blockName'] || '' !== trim($block['innerHTML']))));
};
$write = static fn(array $sections, array $stored = array()): string => serialize_blocks(Gutenberg_Layout::blocks(Layouts::sections(array('sections' => $sections)), $stored));
$raw   = static fn(string $id): array => array('raw' => array('id' => $id));

check('gutenberg layout: the stand-in parser keeps whitespace between top-level blocks and serializes back to the same content', 8 === count($parsed) && null === $parsed[1]['blockName'] && $content === serialize_blocks($parsed));
check('gutenberg layout: whitespace is skipped and every other top-level block is a section, ids are index paths', array('0', '2', '4', '6', '7') === array_map(static fn($section) => $section['id'] ?? $section['raw']['id'], $read));
check('gutenberg layout: a group of items is a one-column section', '0' === $read[0]['id'] && 1 === count($read[0]['columns']) && 2 === count($read[0]['columns'][0]));
check('gutenberg layout: a component block is an item with the normalized values it sets', array('id' => '0.0', 'component' => 'heading', 'values' => array('text' => 'Hello', 'size' => 40)) === $read[0]['columns'][0][0]);
check('gutenberg layout: a foreign block is a raw item with its name and serialized markup', array('raw' => array('id' => '0.1', 'type' => 'core/paragraph', 'content' => "<!-- wp:paragraph -->\n<p>Foreign</p>\n<!-- /wp:paragraph -->")) === $read[0]['columns'][0][1]);
check('gutenberg layout: a group holding only core/columns is a multi-column section', 2 === count($read[1]['columns']) && array('id' => '2.0.0.0', 'component' => 'button', 'values' => array('label' => 'Go')) === $read[1]['columns'][0][0]);
check('gutenberg layout: a slot block with inner blocks is raw', '2.0.1.0' === $read[1]['columns'][1][0]['raw']['id'] && 'uniblocks/popup' === $read[1]['columns'][1][0]['raw']['type'] && str_contains($read[1]['columns'][1][0]['raw']['content'], '"text":"In"'));
check('gutenberg layout: another top-level block, an empty group and classic content are raw sections', array('core/html', 'core/group', 'core/freeform') === array_map(static fn($section) => $section['raw']['type'], array_slice($read, 2)) && "\n\n<p>classic</p>\n" === $read[4]['raw']['content']);
check('gutenberg layout: the page read is valid page sections against itself', '' === Layouts::page_error($read, 'gutenberg', $read));
$five = parse_blocks('<!-- wp:group --><div class="wp-block-group"><!-- wp:columns --><div class="wp-block-columns">' . str_repeat('<!-- wp:column --><div class="wp-block-column"><!-- wp:uniblocks/heading /--></div><!-- /wp:column -->', 7) . '</div><!-- /wp:columns --></div><!-- /wp:group -->');
check('gutenberg layout: seven columns are one column holding the columns block as raw', 1 === count(Gutenberg_Layout::read_blocks($five)[0]['columns']) && '0.0' === Gutenberg_Layout::read_blocks($five)[0]['columns'][0][0]['raw']['id']);

// Unchanged write-back: the block tree is the same.
$same = parse_blocks($write($read, $parsed));
check('gutenberg layout: writing the page back unchanged keeps the block tree', $tree($parsed) === $tree($same));
check('gutenberg layout: writing back keeps the group opening markup and raw blocks verbatim', str_starts_with($write($read, $parsed), '<!-- wp:group {"align":"full","className":"hero","layout":{"type":"constrained"}} -->' . "\n" . '<div class="wp-block-group alignfull hero"><!-- wp:uniblocks/heading') && str_contains($write($read, $parsed), "<!-- wp:html -->\n<marquee>x</marquee>\n<!-- /wp:html -->"));
check('gutenberg layout: an unchanged value keeps its stored attribute exactly', '40' === $by_id($same, '0.0')['attrs']['size']);

// Item merge.
$edit    = static fn(array $values): array => array(array('id' => '0', 'columns' => array(array(array('id' => '0.0', 'component' => 'heading', 'values' => $values)))));
$changed = parse_blocks($write($edit(array('text' => 'Bye', 'size' => 40)), $parsed))[0]['innerBlocks'][0]['attrs'];
check('gutenberg layout: a changed value is written and the other attributes of the block are kept', array('text' => 'Bye', 'size' => '40', 'className' => 'big', 'anchor' => 'top', 'lock' => array('move' => true)) === $changed);
$dropped = parse_blocks($write($edit(array('text' => 'Hello')), $parsed))[0]['innerBlocks'][0]['attrs'];
check('gutenberg layout: a value missing from the item is removed (the block default)', !isset($dropped['size']) && 'big' === $dropped['className']);
$styled = parse_blocks($write($edit(array('text' => 'Hello', 'size' => 50)), $parsed))[0]['innerBlocks'][0]['attrs'];
check('gutenberg layout: a changed style value is written normalized', 50 === $styled['size']);

// Moves and columns.
$moved = parse_blocks($write(array($raw('4'), array('id' => '2', 'columns' => array(array($raw('0.1')), array(array('id' => '0.0', 'component' => 'heading', 'values' => array('text' => 'Hello')))))), $parsed));
check('gutenberg layout: raw blocks and items move between sections and levels keep their kind', 'core/html' === $moved[0]['blockName'] && 'core/paragraph' === $moved[1]['innerBlocks'][0]['innerBlocks'][0]['innerBlocks'][0]['blockName'] && 'top' === $moved[1]['innerBlocks'][0]['innerBlocks'][1]['innerBlocks'][0]['attrs']['anchor']);
check('gutenberg layout: same column count keeps core/columns and each core/column by position', array('verticalAlignment' => 'center') === $moved[1]['innerBlocks'][0]['attrs'] && array('width' => '33%') === $moved[1]['innerBlocks'][0]['innerBlocks'][0]['attrs'] && str_contains($moved[1]['innerBlocks'][0]['innerBlocks'][0]['innerHTML'], 'flex-basis:33%'));
$three = parse_blocks($write(array(array('id' => '2', 'columns' => array(array($raw('0.1')), array($raw('4')), array(array('component' => 'heading', 'values' => array()))))), $parsed));
check('gutenberg layout: a changed column count keeps core/columns but writes new columns', array('verticalAlignment' => 'center') === $three[0]['innerBlocks'][0]['attrs'] && 3 === count($three[0]['innerBlocks'][0]['innerBlocks']) && array() === $three[0]['innerBlocks'][0]['innerBlocks'][0]['attrs']);
$one = parse_blocks($write(array(array('id' => '2', 'columns' => array(array($raw('0.1'), $raw('4'))))), $parsed));
check('gutenberg layout: a multi-column section written with one column holds its items directly', array('core/paragraph', 'core/html') === array_column($one[0]['innerBlocks'], 'blockName') && array('align' => 'full', 'layout' => array('type' => 'constrained')) === $one[0]['attrs']);
$flat = parse_blocks($write(array(array('id' => '0', 'columns' => array(array($raw('0.1')), array(array('id' => '0.0', 'component' => 'heading', 'values' => array('text' => 'Hello')))))), $parsed));
check('gutenberg layout: a one-column group written with two columns gets a core/columns block inside the stored group', 'hero' === $flat[0]['attrs']['className'] && 'core/columns' === $flat[0]['innerBlocks'][0]['blockName'] && 2 === count($flat[0]['innerBlocks'][0]['innerBlocks']));
check('gutenberg layout: deleting sections leaves them out', 1 === count(parse_blocks($write(array($raw('7')), $parsed))) && "\n\n<p>classic</p>\n" === $write(array($raw('7')), $parsed));

// A new page: no stored content.
$new = $write(array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('component' => 'button', 'values' => array('label' => 'B')))))));
check('gutenberg layout: a new multi-column section is a full-width group with core/columns', '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:uniblocks/button {"label":"B"} /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->' === $new);
check('gutenberg layout: a new one-column section holds its items directly', '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))))))));
check('gutenberg layout: a slot item is its block holding the children as inner blocks, with no markup of its own', '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:uniblocks/content-carousel {"dots":true} --><!-- wp:uniblocks/heading {"text":"A"} /--><!-- wp:uniblocks/button {"label":"B"} /--><!-- /wp:uniblocks/content-carousel --></div><!-- /wp:group -->' === $write(array(array('columns' => array(array(array('component' => 'content-carousel', 'values' => array('dots' => true), 'children' => array(array('component' => 'heading', 'values' => array('text' => 'A')), array('component' => 'button', 'values' => array('label' => 'B'))))))))));

$heading = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))));
check('gutenberg layout: a full section is an alignfull group, a boxed one has no align', '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => 'full', 'columns' => $heading))) && '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => 'boxed', 'columns' => $heading))));
check('gutenberg layout: a wide section is an alignfull group whose constrained layout has the content size of Layouts::WIDE and Layouts::SIDE side padding in place of the theme root padding, in core\'s top, right, bottom, left order', '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"right":"20px","left":"20px"}}},"layout":{"type":"constrained","contentSize":"1220px"}} --><div class="wp-block-group alignfull" style="padding-right:20px;padding-left:20px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => 'wide', 'columns' => $heading))) && '<!-- wp:group {"align":"full","style":{"color":{"background":"#ffffff"},"spacing":{"padding":{"top":"80px","right":"20px","bottom":"60px","left":"20px"}}},"layout":{"type":"constrained","contentSize":"1220px"}} --><div class="wp-block-group alignfull has-background" style="background-color:#ffffff;padding-top:80px;padding-right:20px;padding-bottom:60px;padding-left:20px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => 'wide', 'padding' => array('bottom' => 60, 'top' => 80), 'background' => array('color' => '#ffffff'), 'columns' => $heading))) && 1220 === Layouts::WIDE && 20 === Layouts::SIDE);
check('gutenberg layout: a width object writes its own content size and side padding', '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"right":"30px","left":"30px"}}},"layout":{"type":"constrained","contentSize":"1280px"}} --><div class="wp-block-group alignfull" style="padding-right:30px;padding-left:30px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30), 'columns' => $heading))) && '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"80px","right":"30px","bottom":"60px","left":"30px"}}},"layout":{"type":"constrained","contentSize":"1440px"}} --><div class="wp-block-group alignfull" style="padding-top:80px;padding-right:30px;padding-bottom:60px;padding-left:30px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 30), 'padding' => array('bottom' => 60, 'top' => 80), 'columns' => $heading))));
check('gutenberg layout: a padding is style.spacing.padding in px and inline padding-top / padding-bottom after the background color, top first', '<!-- wp:group {"align":"full","style":{"color":{"background":"#f4f7fb"},"spacing":{"padding":{"top":"120px","bottom":"0px"}}},"layout":{"type":"constrained"}} --><div class="wp-block-group alignfull has-background" style="background-color:#f4f7fb;padding-top:120px;padding-bottom:0px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('width' => 'full', 'padding' => array('bottom' => 0, 'top' => 120), 'background' => array('color' => '#f4f7fb'), 'columns' => $heading))));
check('gutenberg layout: a background image is style.background, centered and covering like Elementor and Beaver, and not in the saved markup', '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"right":"20px","left":"20px"}},"background":{"backgroundImage":{"url":"https://x.test/hero.svg","id":7,"source":"file"},"backgroundPosition":"50% 50%","backgroundSize":"cover"}},"layout":{"type":"constrained","contentSize":"1220px"}} --><div class="wp-block-group alignfull" style="padding-right:20px;padding-left:20px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === serialize_blocks(Gutenberg_Layout::blocks(array(array('width' => 'wide', 'background' => array('image' => array('id' => 7, 'url' => 'https://x.test/hero.svg')), 'columns' => $heading)))));
check('gutenberg layout: a padding alone writes only its side', '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"bottom":"60px"}}},"layout":{"type":"constrained"}} --><div class="wp-block-group alignfull" style="padding-bottom:60px"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:group -->' === $write(array(array('padding' => array('bottom' => 60), 'columns' => $heading))));

// Section gradient and overlay: the design is block metadata, the class, and CSS printed at render.
$styled = array('background' => array('gradient' => array('from' => '#ffffff', 'to' => '#fcfcfc'), 'overlay' => array('image' => array('id' => 3, 'url' => 'https://x.test/o.png'))), 'columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi')))));
$group  = Gutenberg_Layout::blocks(array($styled))[0];
check('gutenberg layout: a styled section stores its design in the block metadata', array('gradient' => array('from' => '#ffffff', 'to' => '#fcfcfc'), 'overlay' => array('image' => array('id' => 3, 'url' => 'https://x.test/o.png'))) === $group['attrs']['metadata']['uniblocksBlockSection']);
check('gutenberg layout: a styled section carries the generated class', str_contains($group['attrs']['className'], 'uniblocks-section-bg--'));
check('gutenberg layout: a plain section has neither metadata nor class', !isset(Gutenberg_Layout::blocks(array(array('columns' => array(array(array('component' => 'heading', 'values' => array()))))))[0]['attrs']['metadata']));
$html = '<div class="wp-block-group"></div>';
check('gutenberg: the render filter prints the section CSS once before its own block', 1 === substr_count(Gutenberg::section_style($html, $group) . Gutenberg::section_style($html, $group), '<style>') && str_ends_with(Gutenberg::section_style($html, $group), $html));
check('gutenberg: a block without the design is returned untouched', $html === Gutenberg::section_style($html, array('blockName' => 'core/group', 'attrs' => array())));

// Section gap.
$cols   = static fn(int $n): array => array_fill(0, $n, $heading[0]);
$gapped = parse_blocks($write(array(array('gap' => array('row' => 100), 'columns' => $heading))));
check('gutenberg layout: a single-column section gap is the group block gap', array('align' => 'full', 'style' => array('spacing' => array('blockGap' => '100px')), 'layout' => array('type' => 'constrained')) === $gapped[0]['attrs']);
$gappedPad = parse_blocks($write(array(array('gap' => array('row' => 100), 'padding' => array('top' => 60), 'columns' => $heading))));
check('gutenberg layout: a gap and a padding share style.spacing, the gap first', array('spacing' => array('blockGap' => '100px', 'padding' => array('top' => '60px'))) === $gappedPad[0]['attrs']['style']);
$spread = parse_blocks($write(array(array('gap' => array('row' => 100, 'column' => 24), 'columns' => $cols(3)))));
check('gutenberg layout: a new multi-column section writes the row gap top and the column gap left on its core/columns block', 'core/columns' === $spread[0]['innerBlocks'][0]['blockName'] && array('style' => array('spacing' => array('blockGap' => array('top' => '100px', 'left' => '24px')))) === $spread[0]['innerBlocks'][0]['attrs'] && !isset($spread[0]['attrs']['style']));
$column = parse_blocks($write(array(array('gap' => array('column' => 24), 'columns' => $cols(2)))));
check('gutenberg layout: a gap of only a column leaves the row side out', array('left' => '24px') === $column[0]['innerBlocks'][0]['attrs']['style']['spacing']['blockGap']);
$stacked = parse_blocks($write(array(array('padding' => array('top' => 60), 'columns' => $heading), array('padding' => array('top' => 60), 'background' => array('color' => '#f4f7fb'), 'columns' => $heading))));
check('gutenberg layout: a new section after the first sets margin top 0 in style.spacing and inline after its padding, so the theme\'s block gap never opens between sections; the first keeps its markup', !isset($stacked[0]['attrs']['style']['spacing']['margin']) && array('padding' => array('top' => '60px'), 'margin' => array('top' => '0')) === $stacked[1]['attrs']['style']['spacing'] && str_contains($stacked[1]['innerHTML'], 'style="background-color:#f4f7fb;padding-top:60px;margin-top:0"'));
$k5 = parse_blocks($write(array(array('minHeight' => array('base' => 600, 'mobile' => 400), 'verticalAlign' => 'center', 'background' => array('color' => '#f4f7fb'), 'padding' => array('top' => 60), 'columns' => $heading))))[0];
check('gutenberg layout: a min height is style.dimensions.minHeight and inline after the colour, its breakpoints and a vertical alignment in the section map', array('minHeight' => '600px') === $k5['attrs']['style']['dimensions'] && str_contains($k5['innerHTML'], 'style="background-color:#f4f7fb;min-height:600px;padding-top:60px"') && array('min' => array('mobile' => 400), 'align' => array('base' => 'center')) === $k5['attrs']['metadata']['uniblocksBlockSection']['responsive']);
$kept = parse_blocks($write(array(array('id' => '0', 'gap' => array('row' => 60, 'column' => 10), 'columns' => $cols(3))), parse_blocks($write(array(array('columns' => $cols(3)))))));
check('gutenberg layout: a stored section keeps its own core/columns attributes, its gap ignored', !isset($kept[0]['innerBlocks'][0]['attrs']['style']));

// Responsive values: an item's map in metadata.uniblocksBlockResponsive, a section's in metadata.uniblocksBlockSection.responsive with its class.
$r_hash  = static fn(array $map): string => substr(md5(json_encode($map)), 0, 8);
$r_item  = array('component' => 'hero-header', 'values' => array('titleSize' => array('base' => 64, 'tablet' => 52, 'mobile' => 40)));
$r_new   = parse_blocks($write(array(array('columns' => array(array($r_item))))))[0]['innerBlocks'][0]['attrs'];
check('gutenberg layout: a new item keeps the base in its number attribute and the map in metadata.uniblocksBlockResponsive', array('titleSize' => 64, 'metadata' => array('uniblocksBlockResponsive' => array('titleSize' => array('tablet' => 52, 'mobile' => 40)))) === $r_new);
$r_size  = static fn(array $size): array => array(array('id' => '0', 'columns' => array(array(array('id' => '0.0', 'component' => 'heading', 'values' => array('text' => 'Hello', 'size' => $size))))));
$r_kept  = $write($r_size(array('base' => 40, 'mobile' => 28)), $parsed);
check('gutenberg layout: a stored item gets the map in metadata and keeps every other attribute verbatim', array('text' => 'Hello', 'size' => '40', 'className' => 'big', 'anchor' => 'top', 'lock' => array('move' => true), 'metadata' => array('uniblocksBlockResponsive' => array('size' => array('mobile' => 28)))) === parse_blocks($r_kept)[0]['innerBlocks'][0]['attrs']);
check('gutenberg layout: a stored item written without a map loses it and is back to its stored attributes', $parsed[0]['innerBlocks'][0]['attrs'] === parse_blocks($write($edit(array('text' => 'Hello', 'size' => 40)), parse_blocks($r_kept)))[0]['innerBlocks'][0]['attrs']);
$r_read  = Gutenberg_Layout::read_blocks(parse_blocks($r_kept));
check('gutenberg layout: a stored map reads back as the responsive value, valid against itself', array('text' => 'Hello', 'size' => array('base' => 40, 'mobile' => 28)) === $r_read[0]['columns'][0][0]['values'] && '' === Layouts::page_error($r_read, 'gutenberg', $r_read));
$r_map   = array('padding' => array('mobile' => array('top' => 60)), 'gap' => array('mobile' => array('row' => 24)));
$r_class = 'uniblocks-section--r' . $r_hash(array('gap' => array('mobile' => array('row' => 24)), 'padding' => array('mobile' => array('top' => 60))));
$r_group = parse_blocks($write(array(array('padding' => array('top' => array('base' => 120, 'mobile' => 60), 'bottom' => 120), 'gap' => array('row' => array('base' => 40, 'mobile' => 24)), 'columns' => $heading))))[0];
check('gutenberg layout: a responsive section stores its map in metadata.uniblocksBlockSection.responsive and its class in className and markup, the base values unchanged', array('uniblocksBlockSection' => array('responsive' => $r_map)) === ($r_group['attrs']['metadata'] ?? null) && $r_class === ($r_group['attrs']['className'] ?? null) && str_contains($r_group['innerContent'][0], 'class="wp-block-group alignfull ' . $r_class . '"') && array('blockGap' => '40px', 'padding' => array('top' => '120px', 'bottom' => '120px')) === $r_group['attrs']['style']['spacing']);
$r_bg    = array('gradient' => array('from' => '#ffffff', 'to' => '#fcfcfc'));
$r_both  = Gutenberg_Layout::blocks(Layouts::sections(array('sections' => array(array('background' => $r_bg, 'padding' => array('top' => array('base' => 120, 'mobile' => 60)), 'columns' => $heading)))))[0];
check('gutenberg layout: a design and a responsive map share the metadata, both classes are written and the design hash is unchanged', $r_bg + array('responsive' => array('padding' => array('mobile' => array('top' => 60)))) === $r_both['attrs']['metadata']['uniblocksBlockSection'] && Section_Style::class_name($r_bg) . ' uniblocks-section--r' . $r_hash(array('padding' => array('mobile' => array('top' => 60)))) === $r_both['attrs']['className'] && $r_bg === Section_Style::of_attrs($r_both['attrs']));
$r_stored = $write(array(array('id' => '0', 'padding' => array('top' => array('base' => 120, 'mobile' => 60)), 'gap' => array('row' => array('mobile' => 24)), 'columns' => array(array($raw('0.0'), $raw('0.1'))))), $parsed);
check('gutenberg layout: a stored group keeps its own attributes and markup, a responsive map of the section written ignored', $parsed[0]['attrs'] === parse_blocks($r_stored)[0]['attrs'] && $parsed[0]['innerContent'][0] === parse_blocks($r_stored)[0]['innerContent'][0]);
$r_page = $write(array(array('padding' => array('top' => array('base' => 120, 'mobile' => 60), 'bottom' => 120), 'gap' => array('row' => array('base' => 40, 'mobile' => 24)), 'columns' => $heading)));
check('gutenberg layout: a stored section written without a responsive map keeps its stored map and class', $r_page === $write(array(array('id' => '0', 'columns' => array(array($raw('0.0'))))), parse_blocks($r_page)));
check('gutenberg layout: read_blocks() gives a stored section its responsive map (read-only), a section without one none', $r_map === (Gutenberg_Layout::read_blocks(parse_blocks($r_page))[0]['responsive'] ?? null) && !isset(Gutenberg_Layout::read_blocks($parsed)[0]['responsive']));
$r_css = method_exists(Gutenberg::class, 'responsive_style') ? Gutenberg::responsive_style($html, $r_group) : '';
check('gutenberg: the render filter prints the section media rules as the last child inside the group', '<div class="wp-block-group">' . "<style>@media (max-width:767px){.$r_class{padding-top:60px!important}.$r_class>*+*{margin-block-start:24px!important}.$r_class>.wp-block-columns{row-gap:24px!important}}</style></div>" === $r_css);

// Section stack: the columns block stacked by the section's responsive rule; a base stack is stored as stack.base.
$s_cols  = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('component' => 'button', 'values' => array('label' => 'B'))));
$s_group = parse_blocks($write(array(array('stack' => array('tablet' => 'stack'), 'columns' => $s_cols))))[0];
$s_class = 'uniblocks-section--r' . $r_hash(array('stack' => array('tablet' => 'stack')));
check('gutenberg layout: a section that stacks at tablet stores stack.tablet in metadata.uniblocksBlockSection.responsive and its class', array('uniblocksBlockSection' => array('responsive' => array('stack' => array('tablet' => 'stack')))) === ($s_group['attrs']['metadata'] ?? null) && $s_class === ($s_group['attrs']['className'] ?? null) && str_contains($s_group['innerContent'][0], 'class="wp-block-group alignfull ' . $s_class . '"'));
check('gutenberg: the render filter stacks the section\'s columns block from tablets down', '<div class="wp-block-group">' . "<style>@media (max-width:1024px){.$s_class>.wp-block-columns{flex-direction:column!important}}</style></div>" === Gutenberg::responsive_style($html, $s_group));
check('gutenberg layout: a base stack is stored as stack.base, a row stack writes exactly the markup of no stack', array('stack' => array('base' => 'stack')) === (parse_blocks($write(array(array('stack' => 'stack', 'columns' => $s_cols))))[0]['attrs']['metadata']['uniblocksBlockSection']['responsive'] ?? null) && $write(array(array('columns' => $s_cols))) === $write(array(array('stack' => 'row', 'columns' => $s_cols))) && $write(array(array('columns' => $s_cols))) === $write(array(array('stack' => array('tablet' => 'row'), 'columns' => $s_cols))));

$painted = array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A', 'textColor' => '#1d1d1d')), array('component' => 'button', 'values' => array('label' => 'B', 'backgroundColor' => '#1d1d1d', 'textColor' => '#ffffff'))))));
check('gutenberg layout: an item color is written as the block attribute of its property, which the render prints as its variable', str_contains($write($painted), '<!-- wp:uniblocks/heading {"text":"A","textColor":"#1d1d1d"} /--><!-- wp:uniblocks/button {"label":"B","backgroundColor":"#1d1d1d","textColor":"#ffffff"} /-->') && str_contains(\Uniblocks\Engine\Renderer::render('heading', array('text' => 'A', 'textColor' => '#1d1d1d')), '--uniblocks-heading-color:#1d1d1d'));

// Column widths: a new core/column takes its width as `width` and core's flex-basis, a column without one is as before.
$w_col  = static fn(?int $width, array $items): array => (null === $width ? array() : array('width' => $width)) + array('items' => $items);
$w_ab   = array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('component' => 'button', 'values' => array('label' => 'B'))));
$w_open = '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:columns --><div class="wp-block-columns">';
check('gutenberg layout: a 33/67 section writes core/column width "33%" and "67%" with core\'s flex-basis', $w_open . '<!-- wp:column {"width":"33%"} --><div class="wp-block-column" style="flex-basis:33%"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:column --><!-- wp:column {"width":"67%"} --><div class="wp-block-column" style="flex-basis:67%"><!-- wp:uniblocks/button {"label":"B"} /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->' === $write(array(array('columns' => array($w_col(33, $w_ab[0]), $w_col(67, $w_ab[1]))))));
check('gutenberg layout: a column without a width beside one with a width is a plain core/column', $w_open . '<!-- wp:column {"width":"40%"} --><div class="wp-block-column" style="flex-basis:40%"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:uniblocks/button {"label":"B"} /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->' === $write(array(array('columns' => array($w_col(40, $w_ab[0]), $w_ab[1])))));
check('gutenberg layout: a single column with a width is a core/columns block of one core/column of that width', $w_open . '<!-- wp:column {"width":"67%"} --><div class="wp-block-column" style="flex-basis:67%"><!-- wp:uniblocks/heading {"text":"A"} /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->' === $write(array(array('columns' => array($w_col(67, $w_ab[0]))))));
check('gutenberg layout: column objects without widths write exactly the markup of plain columns', $new === $write(array(array('columns' => array($w_col(null, $w_ab[0]), $w_col(null, $w_ab[1]))))) && $new === $write(array(array('columns' => $w_ab))));

// Up to Layouts::MAX_COLUMNS columns: six new core/column blocks, a width among them, read back as six columns.
$six_cols = array_merge(array(array('width' => 25, 'items' => $heading[0])), array_fill(0, 5, $heading[0]));
$six      = parse_blocks($write(array(array('columns' => $six_cols))));
check('gutenberg layout: a six-column section is one core/columns of six core/column blocks, a width written as before', 6 === count($six[0]['innerBlocks'][0]['innerBlocks']) && array('width' => '25%') === $six[0]['innerBlocks'][0]['innerBlocks'][0]['attrs'] && array() === $six[0]['innerBlocks'][0]['innerBlocks'][5]['attrs']);
check('gutenberg layout: a written six-column section reads back as six columns of items', 6 === count(Gutenberg_Layout::read_blocks($six)[0]['columns']) && 'heading' === (Gutenberg_Layout::read_blocks($six)[0]['columns'][5][0]['component'] ?? null));

// A layout gallery: each image its attachment, written as the gallery value of the builder.
$g_options = $GLOBALS['uniblocks_options'];
$GLOBALS['uniblocks_options'][\Uniblocks\Engine\Attachments::OPTION] = array('assets/layouts/zz-test/hero.svg' => 42);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/hero.svg';
$g_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'image-gallery', 'values' => array('images' => array(array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'One'), array('url' => 'assets/layouts/zz-test/hero.svg')))))))));
$g_images = array(array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => 'One'), array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => ''));
check('gutenberg layout: a layout gallery is the images attribute of its block, each image its attachment', '' === Layouts::error($g_layout, 'zz-layout') && $g_images === parse_blocks(serialize_blocks(Gutenberg_Layout::blocks(Layouts::sections($g_layout))))[0]['innerBlocks'][0]['attrs']['images']);
$GLOBALS['uniblocks_attachment_url'] = '';
$GLOBALS['uniblocks_options']        = $g_options;

$q_layout = array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'post-grid', 'values' => array('postType' => 'post', 'terms' => array(), 'count' => 6, 'orderBy' => 'title', 'excludeCurrent' => false)))))));
check('gutenberg layout: a layout query component is its block with the query attributes it sets', '' === Layouts::error($q_layout, 'zz-layout') && array('postType' => 'post', 'terms' => array(), 'count' => 6, 'orderBy' => 'title', 'excludeCurrent' => false) === parse_blocks($write($q_layout['sections']))[0]['innerBlocks'][0]['attrs']);

$n_sections = array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A')), array('row' => array('gap' => array('row' => 16, 'column' => 24), 'columns' => array(array('width' => 33, 'items' => array(array('component' => 'heading', 'values' => array('text' => 'B')))), array(array('component' => 'button', 'values' => array('label' => 'C'))))))))));
$n_markup   = $write($n_sections);
check('gutenberg layout: a nested row is a core/columns block inside its column, after the items before it, with its gap and widths as a section writes them', '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull"><!-- wp:uniblocks/heading {"text":"A"} /--><!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"16px","left":"24px"}}}} --><div class="wp-block-columns"><!-- wp:column {"width":"33%"} --><div class="wp-block-column" style="flex-basis:33%"><!-- wp:uniblocks/heading {"text":"B"} /--></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:uniblocks/button {"label":"C"} /--></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->' === $n_markup);
check('gutenberg layout: a nested row reads back as a raw item of its column, written back verbatim', 'core/columns' === (Gutenberg_Layout::read_blocks(parse_blocks($n_markup))[0]['columns'][0][1]['raw']['type'] ?? null) && $n_markup === $write(Gutenberg_Layout::read_blocks(parse_blocks($n_markup)), parse_blocks($n_markup)));
$n_two = parse_blocks($write(array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))), array(array('row' => array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'B'))))))))))));
check('gutenberg layout: a one-column row in a column of a multi-column section is a core/columns of one core/column', 'core/columns' === $n_two[0]['innerBlocks'][0]['innerBlocks'][1]['innerBlocks'][0]['blockName'] && 1 === count($n_two[0]['innerBlocks'][0]['innerBlocks'][1]['innerBlocks'][0]['innerBlocks']) && array() === $n_two[0]['innerBlocks'][0]['innerBlocks'][1]['innerBlocks'][0]['attrs']);

// Adapter contract.
check('gutenberg layout: Gutenberg owns every post as the fallback builder', true === Gutenberg::owns(1));

$GLOBALS['uniblocks_options'] = $options;
