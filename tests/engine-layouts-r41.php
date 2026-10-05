<?php
/**
 * Additive settings of R41 (GaiaResto on phones): a section overlay's `mobile` image, position and size (generated CSS for
 * Gutenberg and Beaver Builder, native mobile settings for Elementor), the wide sides 17 and 24, image `radius` and
 * `frameColor`, and info-box `textMobile`. Unset, every one renders as before.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Beaver_Layout;
use Uniblocks\Adapters\Elementor_Layout;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Section_Style;

$err     = static fn(array $extra): string => Layouts::error(array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array())))) + $extra)), 'zz-layout');
$overlay = static fn(array $more = array()): array => array('background' => array('overlay' => array('color' => '#000000') + $more));

check('r41: an overlay takes mobile with image, position and/or size; an empty, unknown or invalid mobile is rejected', '' === $err($overlay(array('mobile' => array('position' => array('x' => 'center', 'y' => 'bottom'), 'size' => 'cover')))) && str_contains($err($overlay(array('mobile' => array()))), 'the mobile background overlay is an object') && str_contains($err($overlay(array('mobile' => array('opacity' => 1)))), 'the mobile background overlay is an object') && str_contains($err($overlay(array('mobile' => array('size' => 'fill')))), 'is not one of "cover", "contain", "auto"') && str_contains($err($overlay(array('mobile' => array('image' => 'assets/layouts/zz-missing.jpg')))), 'the background overlay image is invalid'));
check('r41: the wide sides 17 and 24, per breakpoint too', '' === $err(array('width' => array('type' => 'wide', 'size' => 1180, 'side' => array('base' => 20, 'tablet' => 24, 'mobile' => 17)))) && str_contains($err(array('width' => array('type' => 'wide', 'side' => 18))), 'not one of 17, 20, 24, 30, 40'));

$base   = array('overlay' => array('image' => 'https://x.test/o.png', 'size' => 'contain'));
$mobile = array('overlay' => $base['overlay'] + array('mobile' => array('image' => 'https://x.test/m.png', 'position' => array('x' => 'center', 'y' => 'bottom'), 'size' => 'cover')));
check('r41: the mobile overlay prints its image, position and size below 768 px after the released rule', Section_Style::css($mobile, '.s') === Section_Style::css($base, '.s') . '@media (max-width:767px){.s::before{background-image:url("https://x.test/m.png");background-position:50% bottom;background-size:cover}}');
check('r41: a mobile overlay of only a size prints only the size, and an overlay without mobile keeps its hash', str_ends_with(Section_Style::css(array('overlay' => array('color' => '#000000', 'mobile' => array('size' => 'auto'))), '.s'), '@media (max-width:767px){.s::before{background-size:auto}}') && Section_Style::hash($base) !== Section_Style::hash($mobile) && Section_Style::hash($base) === Section_Style::hash(array('overlay' => array('size' => 'contain', 'image' => 'https://x.test/o.png'))));

$el = static fn(array $background): array => Elementor_Layout::elements(array(array('background' => $background, 'columns' => array(array(array('component' => 'heading', 'values' => array()))))))[0]['settings'];
$on = $el(array('overlay' => array('image' => array('id' => 9, 'url' => 'https://x.test/o.png'), 'mobile' => array('image' => array('id' => 10, 'url' => 'https://x.test/m.png'), 'position' => array('x' => 'center', 'y' => 'bottom'), 'size' => 'cover'))));
check('r41: Elementor writes the mobile overlay as its native mobile image, position and size', array('id' => 10, 'url' => 'https://x.test/m.png', 'source' => 'library') === $on['background_overlay_image_mobile'] && 'bottom center' === $on['background_overlay_position_mobile'] && 'cover' === $on['background_overlay_size_mobile']);
check('r41: Elementor writes no mobile overlay setting without mobile', array() === preg_grep('/^background_overlay_.*_mobile$/', array_keys($el(array('overlay' => array('image' => array('id' => 9, 'url' => 'https://x.test/o.png')))))));

$img = array('url' => 'assets/placeholder.svg', 'alt' => 'x');
check('r41: image radius feeds its variable and frameColor adds the frame class, neither printed unset', str_contains(Renderer::render('image', array('image' => $img, 'radius' => 18)), '--uniblocks-image-radius:18px') && str_contains($framed = Renderer::render('image', array('image' => $img, 'frameColor' => '#c96a35')), 'uniblocks-image--frame') && str_contains($framed, '--uniblocks-image-frame-color:#c96a35') && !str_contains(Renderer::render('image', array('image' => $img)), 'frame') && !str_contains(Renderer::render('image', array('image' => $img)), 'radius'));
check('r41: info-box textMobile first prints its class, all (the default) prints the released markup', str_contains(Renderer::render('info-box', array('textMobile' => 'first')), 'uniblocks-info-box--text-first') && Renderer::render('info-box', array('textMobile' => 'all')) === Renderer::render('info-box') && !str_contains(Renderer::render('info-box'), 'text-first'));

// Beaver Builder (R41): a flush wide row narrower at its side than half its column gap, and columns aligned beside each other.
$bb    = static fn(array $extra): array => Beaver_Layout::nodes(Layouts::sections(array('sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array())), array(array('component' => 'heading', 'values' => array())))) + $extra)), false));
$typed = static fn(array $nodes, string $type): array => array_values(array_filter($nodes, static fn($node) => $type === $node->type));
$wide  = $bb(array('flush' => true, 'width' => array('type' => 'wide', 'size' => 1180, 'side' => 20), 'gap' => array('column' => 64), 'verticalAlign' => 'center'));
check('r41: Beaver gives the outer columns of a flush wide row the side as their outer margin and sizes the row for it', array(array('20', '32'), array('32', '20')) === array_map(static fn($node) => array($node->settings->margin_left, $node->settings->margin_right), $typed($wide, 'column')) && '1220' === $typed($wide, 'row')[0]->settings->max_content_width);
$wider = $bb(array('flush' => true, 'width' => array('type' => 'wide', 'size' => 1180, 'side' => 40), 'gap' => array('column' => 20)));
$plain = $bb(array('width' => array('type' => 'wide', 'size' => 1180, 'side' => 20), 'gap' => array('column' => 64)));
check('r41: Beaver keeps half the gap on every column when the side is wide enough or the row is not flush', array(array('10', '10'), array('10', '10')) === array_map(static fn($node) => array($node->settings->margin_left, $node->settings->margin_right), $typed($wider, 'column')) && '1200' === $typed($wider, 'row')[0]->settings->max_content_width && array(array('32', '32'), array('32', '32')) === array_map(static fn($node) => array($node->settings->margin_left, $node->settings->margin_right), $typed($plain, 'column')) && '1244' === $typed($plain, 'row')[0]->settings->max_content_width);
check('r41: Beaver aligns the columns of a centred section through equal heights, a top section writes neither', array(array('yes', 'center'), array('yes', 'center')) === array_map(static fn($node) => array($node->settings->equal_height ?? null, $node->settings->content_alignment ?? null), $typed($wide, 'column')) && array() === array_filter($typed($plain, 'column'), static fn($node) => isset($node->settings->equal_height)));
check('r41: info-box tilePadding feeds its variable, whose fallbacks are the tile\'s released paddings', str_contains(Renderer::render('info-box', array('variant' => 'tile', 'tilePadding' => 12)), '--uniblocks-info-box-tile-padding:12px') && !str_contains(Renderer::render('info-box', array('variant' => 'tile')), 'tile-padding') && str_contains((string) file_get_contents(UNIBLOCKS_PATH . 'components/info-box/style.css'), 'padding-top: var(--uniblocks-info-box-tile-padding, 15px);'));
check('r41: Beaver drops the column margins of a flush wide row on phones and stacks its columns its row gap apart there', array(array('0', '0', '24'), array('0', '0', null)) === array_map(static fn($node) => array($node->settings->margin_left_responsive ?? null, $node->settings->margin_right_responsive ?? null, $node->settings->margin_bottom_responsive ?? null), $typed($bb(array('flush' => true, 'width' => array('type' => 'wide'), 'gap' => array('column' => 64, 'row' => 24))), 'column')) && array() === array_filter($typed($plain, 'column'), static fn($node) => isset($node->settings->margin_bottom_responsive)));

// Gutenberg (R41): the columns of a flush section and of its nested rows space their items by the row gap.
$gb = static fn(array $extra): string => serialize_blocks(Uniblocks\Adapters\Gutenberg_Layout::blocks(Layouts::sections(array('sections' => array(array('gap' => array('row' => 14, 'column' => 20), 'columns' => array(array(array('component' => 'heading', 'values' => array())), array(array('row' => array('gap' => array('row' => 8), 'columns' => array(array(array('component' => 'heading', 'values' => array())))))))) + $extra)), false)));
check('r41: Gutenberg gives the core/column blocks of a flush section its row gap and those of its nested rows theirs, none without flush', 2 === substr_count($flushed = $gb(array('flush' => true)), '<!-- wp:column {"style":{"spacing":{"blockGap":"14px"}}} -->') && str_contains($flushed, '<!-- wp:column {"style":{"spacing":{"blockGap":"8px"}}} -->') && !str_contains($gb(array()), '"blockGap":"14px"}}} -->'));
