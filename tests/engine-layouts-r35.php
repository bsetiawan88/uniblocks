<?php
/**
 * Additive settings of R35: a nested row's `mobile` (`row` keeps its
 * columns side by side on phones in the three writers), a section's `flush` (no Beaver Builder module margin at the column
 * edges and the side as row padding at every width, no Elementor kit padding on its inner containers), the wide size 1180,
 * and the component settings that each print a class only when set: image `height`, info-box `imageHeight` and its `tile`
 * variant, heading `eyebrowStyle` and `tracking` (its subheading colour and size removed by R37), icon-list `badge`, call-to-action `layout`
 * `split` and `titleWeight`. Unset, every one renders as before.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Beaver_Layout;
use Uniblocks\Adapters\Elementor_Layout;
use Uniblocks\Adapters\Gutenberg_Layout;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Renderer;

$item    = static fn(string $component, array $values = array()): array => array('component' => $component, 'values' => $values);
$row     = static fn(array $extra = array()): array => array('row' => array('columns' => array(array($item('heading')), array($item('heading')))) + $extra);
$section = static fn(array $extra = array(), ?array $entry = null): array => array('columns' => array(array($entry ?? $row()))) + $extra;
$err     = static fn(array $one): string => Layouts::error(array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array($one)), 'zz-layout');

check('r35: a nested row takes mobile row or stack, nothing else', '' === $err($section(array(), $row(array('mobile' => 'row')))) && '' === $err($section(array(), $row(array('mobile' => 'stack')))) && 'a nested row\'s mobile is one of "row", "stack"' === $err($section(array(), $row(array('mobile' => 'wrap')))) && '' !== $err($section(array(), $row(array('mobile' => array('base' => 'row'))))));
check('r35: a section takes flush true or false, and the wide size 1180', '' === $err($section(array('flush' => true))) && '' === $err($section(array('flush' => false, 'width' => array('type' => 'wide', 'size' => 1180)))) && 'the section flush is true or false' === $err($section(array('flush' => 'yes'))));
$sections = Layouts::sections(array('sections' => array($section(array('flush' => true), $row(array('mobile' => 'row'))))), false);
check('r35: sections() keeps flush and a nested row\'s mobile', true === $sections[0]['flush'] && 'row' === $sections[0]['columns'][0][0]['row']['mobile']);

$plain = Layouts::sections(array('sections' => array($section())), false);
$gb    = serialize_blocks(Gutenberg_Layout::blocks($sections));
check('r35: Gutenberg writes mobile row as core\'s isStackedOnMobile false, a row without it as before', str_contains($gb, '<!-- wp:columns {"isStackedOnMobile":false} -->') && str_contains($gb, '<div class="wp-block-columns is-not-stacked-on-mobile">') && !str_contains(serialize_blocks(Gutenberg_Layout::blocks($plain)), 'stacked'));
$inner = static fn(array $list) => $list[0]['elements'][0];
check('r35: Elementor repeats the column template on mobile for mobile row, ROWS stacks a row without it', array('unit' => 'fr', 'size' => 2) === $inner(Elementor_Layout::elements($sections))['settings']['grid_columns_grid_mobile'] && array('unit' => 'fr', 'size' => 1) === $inner(Elementor_Layout::elements($plain))['settings']['grid_columns_grid_mobile']);
$zero  = array('unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true);
check('r35: Elementor drops the kit padding of a flush section\'s inner containers, nested rows included; not without flush', $zero === ($inner(Elementor_Layout::elements($sections))['settings']['padding'] ?? null) && !isset($inner(Elementor_Layout::elements($plain))['settings']['padding']));
$cols = static fn(array $nodes) => array_values(array_filter($nodes, static fn($node) => 'column' === $node->type && 'column' === ($nodes[$node->parent]->parent ? $nodes[$nodes[$node->parent]->parent]->type : '')));
$bb   = Beaver_Layout::nodes($sections);
$mods = array_values(array_filter($bb, static fn($node) => 'module' === $node->type));
check('r35: Beaver gives each nested column its width on phones too for mobile row, none without it', array(50.0, 50.0) === array_map(static fn($node) => $node->settings->size_responsive ?? null, $cols($bb)) && array(null, null) === array_map(static fn($node) => $node->settings->size_responsive ?? null, $cols(Beaver_Layout::nodes($plain))));
check('r35: Beaver drops the margin above and below a column\'s single module of a flush section, nested rows included; not without flush', array(array('0', '0'), array('0', '0')) === array_map(static fn($node) => array($node->settings->margin_top ?? null, $node->settings->margin_bottom ?? null), $mods) && array() === array_filter(Beaver_Layout::nodes($plain), static fn($node) => 'module' === $node->type && isset($node->settings->margin_top)));
$multi = array_values(array_filter(Beaver_Layout::nodes(Layouts::sections(array('sections' => array(array('flush' => true, 'columns' => array(array($item('heading'), $item('heading'), $item('heading')))))), false)), static fn($node) => 'module' === $node->type));
check('r35: a flush column of three modules loses only the outer margins without a row gap', array(array('0', null), array(null, null), array(null, '0')) === array_map(static fn($node) => array($node->settings->margin_top ?? null, $node->settings->margin_bottom ?? null), $multi));

// Components: each setting prints its class only when set.
$has = static fn(string $component, array $values, string $class) => str_contains(Renderer::render($component, $values), $class) && !str_contains(Renderer::render($component, array_diff_key($values, array_flip(array('height', 'imageHeight', 'variant', 'eyebrowStyle', 'layout', 'titleWeight', 'tracking')))), $class);
$img = array('url' => 'assets/placeholder.svg', 'alt' => 'x');
check('r35: image height crops through uniblocks-image--fit and its variable', $has('image', array('image' => $img, 'height' => 190), 'uniblocks-image--fit') && str_contains(Renderer::render('image', array('image' => $img, 'height' => 190)), '--uniblocks-image-height:190px'));
check('r35: info-box imageHeight (with an image) and the tile variant', $has('info-box', array('media' => 'image', 'image' => $img, 'imageHeight' => 145), 'uniblocks-info-box--fit') && !str_contains(Renderer::render('info-box', array('imageHeight' => 145)), '--fit') && $has('info-box', array('variant' => 'tile'), 'uniblocks-info-box--tile'));
check('r49: heading italic highlight without underline, the default and an unknown value print the released markup', str_contains(Renderer::render('heading', array('highlight' => 'A', 'text' => 'A b', 'highlightStyle' => 'italic')), 'uniblocks-heading--hl-italic') && Renderer::render('heading', array('highlight' => 'A', 'text' => 'A b')) === Renderer::render('heading', array('highlight' => 'A', 'text' => 'A b', 'highlightStyle' => 'underline')) && !str_contains(Renderer::render('heading', array('highlight' => 'A', 'text' => 'A b', 'highlightStyle' => 'bold')), '--hl-'));
$faq = array('items' => array(array('title' => 'Q', 'content' => 'A')));
check('r50: accordion text colour prints its class only when set, the default and an invalid colour the released markup', str_contains(Renderer::render('accordion', $faq + array('textColor' => '#F4F6F8')), 'uniblocks-accordion--text') && Renderer::render('accordion', $faq) === Renderer::render('accordion', $faq + array('textColor' => '')) && Renderer::render('accordion', $faq) === Renderer::render('accordion', $faq + array('textColor' => 'red')));
check('r35: heading eyebrow caps and tight tracking', $has('heading', array('tracking' => 'tight'), 'uniblocks-heading--tight') && $has('heading', array('eyebrow' => 'E', 'eyebrowStyle' => 'caps'), 'uniblocks-heading--eyebrow-caps'));
check('r35: icon-list badge circles its icons', str_contains(Renderer::render('icon-list', array('variant' => 'badge', 'items' => array(array('title' => 'T', 'icon' => 'star')))), 'uniblocks-icon-list--badge uniblocks-icon-list--cols-1') && str_contains(Renderer::render('icon-list', array('variant' => 'badge', 'items' => array(array('title' => 'T', 'icon' => 'star')))), 'uniblocks-icon-list__icon--circle'));
$split = Renderer::render('call-to-action', array('layout' => 'split', 'titleWeight' => '700'));
check('r35: call-to-action split wraps the title and text beside the button, and a title weight', $has('call-to-action', array('layout' => 'split'), 'uniblocks-call-to-action--split') && str_contains($split, 'uniblocks-call-to-action--tw-700') && str_contains($split, '<div class="uniblocks-call-to-action__body">') && !str_contains(Renderer::render('call-to-action'), '__body'));
$wideRow = static fn(bool $flush, array $gap) => array_values(array_filter(Beaver_Layout::nodes(Layouts::sections(array('sections' => array(array('flush' => $flush, 'width' => array('type' => 'wide', 'size' => 1180, 'side' => 20), 'gap' => $gap, 'columns' => array(array($item('heading')), array($item('heading')))))), false)), static fn($node) => 'row' === $node->type))[0]->settings;
check('r35: Beaver keeps a flush wide section\'s side as row padding at every width (tablet fields too, the whole side on phones where its columns stack), the content box the size and the column gap; not without flush', array('13', '1194', '13', '20') === array($wideRow(true, array('column' => 14))->padding_left, $wideRow(true, array('column' => 14))->max_content_width, $wideRow(true, array('column' => 14))->padding_left_medium, $wideRow(true, array('column' => 14))->padding_left_responsive) && array('20', '1180') === array($wideRow(true, array())->padding_left, $wideRow(true, array())->max_content_width) && array('0', '1220') === array($wideRow(false, array())->padding_left, $wideRow(false, array())->max_content_width) && !isset($wideRow(false, array())->padding_left_responsive));
