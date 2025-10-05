<?php
/**
 * Reads and writes a page as layout sections in Gutenberg block content.
 *
 * A section is a `core/group` (`alignfull` unless its width is boxed, a wide one with a content size): its items directly, or one
 * `core/columns` block of 1 to 6 non-empty `core/column` blocks. An item is a
 * component block; a nested row a `core/columns` block inside its column (read
 * back raw). Everything else is a `raw` element, read as its serialized
 * markup and written back verbatim from the stored content by its id: the
 * block's index path in the parsed content (`"3"`, `"3.0.1.2"`), valid while
 * the content is unchanged.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Features;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Responsive;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Section_Style;

if (!defined('ABSPATH')) exit;

/**
 * Static Gutenberg layout reader and writer.
 */
class Gutenberg_Layout {

	/**
	 * Read the post content as sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version' => sha1 of the content, 'blocked' => '', 'sections' => read_blocks()].
	 */
	public static function read(int $post_id): array {
		$content = (string) get_post_field('post_content', $post_id, 'raw');
		return array('version' => sha1($content), 'blocked' => '', 'sections' => self::read_blocks(parse_blocks($content)));
	}

	/**
	 * Write the sections as the post content; ids are resolved against the stored content.
	 *
	 * @param int   $post_id  Post to write.
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return string Edit URL of the post, or '' when it could not be written.
	 */
	public static function write(int $post_id, array $sections): string {
		$stored = parse_blocks((string) get_post_field('post_content', $post_id, 'raw'));
		if (is_wp_error(wp_update_post(wp_slash(array('ID' => $post_id, 'post_content' => serialize_blocks(self::blocks($sections, $stored)))), true))) return '';
		return (string) get_edit_post_link($post_id, 'raw');
	}

	/**
	 * Sections of parsed blocks. Whitespace between blocks is skipped; a top-level block that is not a group with children is a raw section.
	 *
	 * @param array $blocks Parsed blocks, from parse_blocks().
	 * @return array Sections: ['id', 'responsive'? (the stored map, read-only), 'columns' => [[item]]] or ['raw' => ['id', 'type', 'content']].
	 */
	public static function read_blocks(array $blocks): array {
		$sections = array();
		foreach ($blocks as $i => $block) {
			if (null === $block['blockName'] && '' === trim($block['innerHTML'])) continue;
			$id    = (string) $i;
			$cells = self::cells($block);
			if ('core/group' !== $block['blockName'] || !$block['innerBlocks']) $sections[] = self::raw($block, $id);
			else $sections[] = array('id' => $id) + array_filter(array('responsive' => (array) ($block['attrs']['metadata']['uniblocksBlockSection']['responsive'] ?? array()))) + array('columns' => null === $cells ? array(self::items($block['innerBlocks'], $id)) : array_map(static fn($cell, $c) => self::items($cell['innerBlocks'], "$id.0.$c"), $cells, array_keys($cells)));
		}
		return $sections;
	}

	/**
	 * Blocks of the sections: a group each (see group()), with its items, or with one core columns block when it has several columns.
	 * A section or item with an id starts from its stored block: a group keeps its attributes and markup (its responsive map in
	 * `metadata.uniblocksBlockSection.responsive` and its class included: a stored section's options are never written), and its `core/columns`
	 * and, when their count is unchanged, its `core/column` blocks by position; a raw element is copied verbatim.
	 *
	 * @param array $sections Normalized sections.
	 * @param array $stored   Parsed blocks of the stored content the ids point into; [] for a new page.
	 * @return array Parsed blocks, ready for serialize_blocks().
	 */
	public static function blocks(array $sections, array $stored = array()): array {
		$sections = array_values($sections);
		return array_values(array_filter(array_map(static fn($section, $i) => isset($section['raw']) ? self::find($stored, $section['raw']['id']) : self::section($section, $stored, $i > 0), $sections, array_keys($sections))));
	}

	/**
	 * One section as a group block. A new `core/column` of a column with a width (`$section['widths']`) gets it as core saves
	 * it: the `width` attribute in percent and `flex-basis` inline; a column without one stays a plain `core/column`, and a
	 * single column with a width is a `core/columns` block of that one column.
	 *
	 * @param array $section Section with its columns, its optional `widths`, and an id when stored.
	 * @param array $stored  Parsed blocks of the stored content.
	 * @param bool  $after   Whether a section comes before it (see group()).
	 * @return array
	 */
	private static function section(array $section, array $stored, bool $after = false): array {
		$group   = isset($section['id']) ? self::find($stored, $section['id']) : null;
		$cells   = $group ? self::cells($group) : null;
		$same    = count((array) $cells) === count($section['columns']);
		$columns = self::columns($section['columns'], $stored, !empty($section['flush']));
		$wrapper = $cells ? $group['innerBlocks'][0] : self::wrap('core/columns', 'wp-block-columns', array(), self::gap($section['gap'] ?? array(), count($columns)));
		$children = 1 === count($columns) && !($cells && $same) && empty($section['widths']) ? $columns[0] : array(self::fill($wrapper, array_map(static fn($column, $c) => self::fill($same ? $cells[$c] : self::cell($section['widths'][$c] ?? null, self::column_gap($section)), $column), $columns, array_keys($columns))));
		return self::fill($group ?: self::group($section, 1 === count($columns), $after), $children);
	}

	/**
	 * A nested row as a new `core/columns` block inside its column, written as a new multi-column section's: its gap (gap()) and
	 * a `core/column` per column, a width as core saves it (cell()); a single column too. `mobile` `row` is core's own
	 * `isStackedOnMobile: false` (class `is-not-stacked-on-mobile`), so the columns stay side by side below 782 px.
	 *
	 * @param array $row    Nested row: 'gap'?, 'mobile'?, 'columns', 'widths'?.
	 * @param array $stored Parsed blocks of the stored content.
	 * @return array
	 */
	private static function row(array $row, array $stored): array {
		$columns = self::columns($row['columns'], $stored);
		$side    = 'row' === ($row['mobile'] ?? 'stack');
		return self::fill(self::wrap('core/columns', 'wp-block-columns' . ($side ? ' is-not-stacked-on-mobile' : ''), array(), ($side ? array('isStackedOnMobile' => false) : array()) + self::gap($row['gap'] ?? array(), count($columns))), array_map(static fn($column, $c) => self::fill(self::cell($row['widths'][$c] ?? null, self::column_gap($row)), $column), $columns, array_keys($columns)));
	}

	/**
	 * Gap between the items of a new `core/column` of a flush section or of its nested rows (R41): the row gap, as Elementor's cells
	 * and Beaver's module margins space them, instead of the theme's block gap; null otherwise, so other sections are written as before.
	 *
	 * @param array $section Section or nested row: 'flush'?, 'gap'? => ['row'?].
	 * @return int|null
	 */
	private static function column_gap(array $section): ?int {
		return !empty($section['flush']) && isset($section['gap']['row']) ? (int) $section['gap']['row'] : null;
	}

	/**
	 * Blocks of each column of a section or nested row, an entry whose id is not in the stored content left out.
	 *
	 * @param array $columns Normalized columns.
	 * @param bool  $flush   Whether the section is `flush` (its nested rows space their columns' items, column_gap()).
	 * @param array $stored  Parsed blocks of the stored content.
	 * @return array Parsed blocks per column.
	 */
	private static function columns(array $columns, array $stored, bool $flush = false): array {
		return array_map(static fn($column) => array_values(array_filter(array_map(static fn($item) => self::item($item, $stored, $flush), $column))), $columns);
	}

	/**
	 * A new `core/column` block: with a width (percent) its `width` attribute and core's inline `flex-basis`, else plain.
	 *
	 * @param int|float|null $width Column width, null for none.
	 * @param int|null       $gap   Gap between the column's items in px (column_gap()), null for the theme's.
	 * @return array
	 */
	private static function cell($width, ?int $gap = null): array {
		return self::wrap('core/column', 'wp-block-column', array(), (null === $width ? array() : array('width' => "$width%")) + (null === $gap ? array() : array('style' => array('spacing' => array('blockGap' => "{$gap}px")))), null === $width ? '' : "flex-basis:$width%");
	}

	/**
	 * A new group of a section, saved as core saves it: width `full` (the default) as `align: full` (`alignfull`),
	 * `boxed` without align, `wide` as `align: full` with the constrained layout's `contentSize` and side padding from
	 * Layouts::width(), so its content box is that wide (core adds the size on render); a custom background color as `has-background` and an inline `background-color`; the padding as
	 * `style.spacing.padding` and inline `padding-top` / `-right` / `-bottom` / `-left` (no class), after the color as core's style
	 * engine orders them; a single-column section's row gap as `style.spacing.blockGap`; a section after the first a top margin of 0 in
	 * `style.spacing.margin` and inline after the padding, since the post content's flow layout gives every block after the first the
	 * theme's block gap (`> * + *`), which no other builder puts between sections; a background image only in `style.background`,
	 * centered and covering as in the other builders (core renders it, its save skips it). A section with a gradient or an overlay keeps
	 * the design in `metadata.uniblocksBlockSection`, core's metadata attribute, and gets Section_Style's class in `className` and in its markup;
	 * the min height as `style.dimensions.minHeight` and inline `min-height` after the color (core's style engine order);
	 * a section with a responsive map keeps it there as `responsive` (a stacked base as `stack.base`, a vertical alignment as `align.base`, Responsive::section_map()), outside the
	 * design, and gets Responsive's class beside it; its rules stack the `core/columns` child where the section stacks.
	 *
	 * @param array $section Section: 'width'? => 'boxed|full|wide' or ['type', 'size', 'side'], 'padding'? => ['top'?, 'bottom'?], 'gap'? => ['row'?, 'column'?], 'stack'? => 'row|stack', 'minHeight'? => px, 'verticalAlign'?, 'background'? => ['color'?, 'image'? => ['id', 'url'], 'gradient'?, 'overlay'?], 'responsive'? (Layouts::sections()).
	 * @param bool  $one     Whether the section has a single column: only then its row gap is the group's block gap.
	 * @param bool  $after   Whether a section comes before it: only then it sets its top margin.
	 * @return array
	 */
	private static function group(array $section, bool $one = false, bool $after = false): array {
		$width   = Layouts::width($section);
		$wide    = 'wide' === $width['type'];
		$full    = 'boxed' !== $width['type'];
		$color   = (string) ($section['background']['color'] ?? '');
		$image   = $section['background']['image'] ?? null;
		$map     = Responsive::section_map($section);
		$design  = array_intersect_key((array) ($section['background'] ?? array()), array('gradient' => 0, 'overlay' => 0)) + ($map ? array('responsive' => $map) : array());
		$class   = trim(Section_Style::class_name((array) ($section['background'] ?? array())) . ' ' . Responsive::class_name('section', $map));
		$sides   = ($section['padding'] ?? array()) + ($wide ? array('right' => $width['side'], 'left' => $width['side']) : array());
		$padding = array_map(static fn($px) => $px . 'px', array_intersect_key(array_replace(array('top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0), $sides), $sides));
		$gap     = $one ? ($section['gap']['row'] ?? null) : null;
		$min     = isset($section['minHeight']) ? $section['minHeight'] . 'px' : null;
		$spacing = (null === $gap ? array() : array('blockGap' => $gap . 'px')) + ($padding ? array('padding' => $padding) : array()) + ($after ? array('margin' => array('top' => '0')) : array());
		$style   = array_filter(array('color' => $color ? array('background' => $color) : null, 'dimensions' => $min ? array('minHeight' => $min) : null, 'spacing' => $spacing ?: null, 'background' => $image ? array('backgroundImage' => array('url' => $image['url'], 'id' => (int) $image['id'], 'source' => 'file'), 'backgroundPosition' => '50% 50%', 'backgroundSize' => 'cover') : null));
		$inline  = implode(';', array_merge($color ? array("background-color:$color") : array(), $min ? array("min-height:$min") : array(), array_map(static fn($side, $px) => "padding-$side:$px", array_keys($padding), $padding), $after ? array('margin-top:0') : array()));
		return self::wrap('core/group', 'wp-block-group' . ($full ? ' alignfull' : '') . ($color ? ' has-background' : '') . ('' === $class ? '' : ' ' . $class), array(), ($full ? array('align' => 'full') : array()) + ('' === $class ? array() : array('className' => $class, 'metadata' => array('uniblocksBlockSection' => $design))) + ($style ? array('style' => $style) : array()) + array('layout' => array('type' => 'constrained') + ($wide ? array('contentSize' => $width['size'] . 'px') : array())), $inline);
	}

	/**
	 * Block attributes with one key of core's `metadata` attribute set, or removed when empty; an emptied `metadata` is removed.
	 *
	 * @param array  $attrs Block attributes.
	 * @param string $key   Metadata key.
	 * @param array  $value Value, [] to remove the key.
	 * @return array
	 */
	private static function meta(array $attrs, string $key, array $value): array {
		if ($value) $attrs['metadata'][$key] = $value; else unset($attrs['metadata'][$key]);
		if (isset($attrs['metadata']) && !$attrs['metadata']) unset($attrs['metadata']);
		return $attrs;
	}

	/**
	 * Attributes of a new multi-column section's `core/columns` block: the row gap as the block gap between rows and the column gap
	 * between columns, an absent side left out. A stored `core/columns` block keeps its own attributes.
	 *
	 * @param array $gap   Section gap: 'row'? => px, 'column'? => px.
	 * @param int   $count Number of columns of the section.
	 * @return array
	 */
	private static function gap(array $gap, int $count): array {
		$spacing = 1 === $count ? array() : array_filter(array('top' => isset($gap['row']) ? $gap['row'] . 'px' : null, 'left' => isset($gap['column']) ? $gap['column'] . 'px' : null), static fn($px) => null !== $px);
		return $spacing ? array('style' => array('spacing' => array('blockGap' => $spacing))) : array();
	}

	/**
	 * One item as a parsed block; its markup is written by the server render. A new slot item holds its children as inner
	 * blocks with no markup of its own, as its `<InnerBlocks.Content />` save gives it. With an id it keeps the stored block and its
	 * other attributes (`className`, `anchor`, `metadata`, `lock`, …): an unchanged value keeps its stored attribute exactly,
	 * a changed one is written, a missing one is removed (the block default). Its responsive map is `metadata.uniblocksBlockResponsive`,
	 * removed when the item has none; the render callback derives its class from it. A nested row is a new `core/columns` (row()).
	 *
	 * @param array $item   Item: `component` and normalized `values`, and an id when stored; or `raw`, or a nested `row`.
	 * @param array $stored Parsed blocks of the stored content.
	 * @param bool  $flush  Whether its section is `flush`, passed on to a nested row.
	 * @return array|null Null when an id is not in the stored content.
	 */
	private static function item(array $item, array $stored = array(), bool $flush = false): ?array {
		if (isset($item['raw'])) return self::find($stored, $item['raw']['id']);
		if (isset($item['row'])) return self::row($item['row'] + ($flush ? array('flush' => true) : array()), $stored);
		$block = isset($item['id']) ? self::find($stored, $item['id']) : null;
		$children = array_map(static fn($child) => self::item($child), $item['children'] ?? array());
		if (!$block) return array('blockName' => "uniblocks/{$item['component']}", 'attrs' => $item['values'] + (isset($item['responsive']) ? array('metadata' => array('uniblocksBlockResponsive' => $item['responsive'])) : array()), 'innerBlocks' => $children, 'innerHTML' => '', 'innerContent' => array_fill(0, count($children), null));
		$attrs = $block['attrs'];
		$props = self::props($item['component']);
		$old   = Schema::normalize($props, $attrs);
		foreach (array_keys($props) as $key) {
			if (!array_key_exists($key, $item['values'])) unset($attrs[$key]);
			elseif ($item['values'][$key] !== $old[$key]) $attrs[$key] = $item['values'][$key];
		}
		if (isset($item['responsive']) || isset($attrs['metadata']['uniblocksBlockResponsive'])) $attrs = self::meta($attrs, 'uniblocksBlockResponsive', $item['responsive'] ?? array());
		return array_merge($block, array('attrs' => $attrs));
	}

	/**
	 * Items of a column: writable non-slot component blocks without inner blocks; any other block is raw.
	 *
	 * @param array  $blocks Parsed blocks of the column.
	 * @param string $path   Index path of the column's parent block.
	 * @return array Items: ['id', 'component', 'values' (the normalized attributes it sets, a stored responsive map as `{"base"?, "tablet"?, "mobile"?}`)] or ['raw' => …].
	 */
	private static function items(array $blocks, string $path): array {
		$writable = Layouts::writable(Gutenberg::slug());
		return array_map(static function ($block, $j) use ($path, $writable) {
			$name = str_starts_with((string) $block['blockName'], 'uniblocks/') ? substr($block['blockName'], strlen('uniblocks/')) : '';
			if (!isset($writable[$name]) || !empty($writable[$name]['slot']) || $block['innerBlocks']) return self::raw($block, "$path.$j");
			$values = array_intersect_key(Schema::normalize($props = self::props($name), $block['attrs']), $block['attrs']);
			foreach ((array) ($block['attrs']['metadata']['uniblocksBlockResponsive'] ?? array()) as $key => $steps) if (isset($props[$key]['cssVar']) && is_array($steps) && $steps) $values[$key] = (isset($values[$key]) ? array('base' => $values[$key]) : array()) + $steps;
			return array('id' => "$path.$j", 'component' => $name, 'values' => $values);
		}, $blocks, array_keys($blocks));
	}

	/**
	 * Column blocks of a multi-column section: a group whose only child is `core/columns` of 1 to 6 non-empty `core/column` blocks.
	 *
	 * @param array $group Parsed group block.
	 * @return array|null Column blocks, or null when the group is not a multi-column section.
	 */
	private static function cells(array $group): ?array {
		$cells = $group['innerBlocks'][0]['innerBlocks'] ?? array();
		if (1 !== count($group['innerBlocks']) || 'core/columns' !== $group['innerBlocks'][0]['blockName'] || !$cells || count($cells) > Layouts::MAX_COLUMNS) return null;
		return array_filter($cells, static fn($cell) => 'core/column' !== $cell['blockName'] || !$cell['innerBlocks']) ? null : $cells;
	}

	/**
	 * A block as a raw element: its id, name (`core/freeform` for classic content) and serialized markup.
	 *
	 * @param array  $block Parsed block.
	 * @param string $id    Index path.
	 * @return array
	 */
	private static function raw(array $block, string $id): array {
		return array('raw' => array('id' => $id, 'type' => $block['blockName'] ?? 'core/freeform', 'content' => serialize_block($block)));
	}

	/**
	 * The block at an index path of parsed blocks.
	 *
	 * @param array  $blocks Parsed blocks.
	 * @param string $path   Index path, e.g. `3.0.1`.
	 * @return array|null
	 */
	private static function find(array $blocks, string $path): ?array {
		$block = null;
		foreach (explode('.', $path) as $i) if (!$block = $blocks[(int) $i] ?? null) return null; else $blocks = $block['innerBlocks'];
		return $block;
	}

	/**
	 * Properties of a component the block editor shows.
	 *
	 * @param string $name Component name.
	 * @return array Property map.
	 */
	private static function props(string $name): array {
		return Features::for_builder(Layouts::writable(Gutenberg::slug())[$name]['properties'] ?? array(), Gutenberg::slug());
	}

	/**
	 * A new core container block with its saved markup. Layout classes (`is-layout-*`) are added on render, never saved: in the markup the editor would move them into a custom class.
	 *
	 * @param string $name     Block name.
	 * @param string $class    Wrapper classes as the block saves them.
	 * @param array  $children Parsed child blocks.
	 * @param array  $attrs    Block attributes.
	 * @param string $style    Inline style as the block saves it, or ''.
	 * @return array
	 */
	private static function wrap(string $name, string $class, array $children, array $attrs = array(), string $style = ''): array {
		return self::fill(array('blockName' => $name, 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array(sprintf('<div class="%s"%s>', $class, '' === $style ? '' : ' style="' . esc_attr($style) . '"'), null, '</div>')), $children);
	}

	/**
	 * A container block with new children inside its own opening and closing markup: the text before its first and after its last child, or around the last chunk of a block without children.
	 *
	 * @param array $block    Parsed container block.
	 * @param array $children Parsed child blocks.
	 * @return array
	 */
	private static function fill(array $block, array $children): array {
		$content = $block['innerContent'];
		$nulls   = array_keys($content, null, true);
		$open    = implode('', array_slice($content, 0, $nulls[0] ?? -1));
		$close   = implode('', array_slice($content, $nulls ? end($nulls) + 1 : -1));
		return array_merge($block, array('innerBlocks' => $children, 'innerHTML' => $open . $close, 'innerContent' => array_merge(array($open), array_fill(0, count($children), null), array($close))));
	}
}
