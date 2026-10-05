<?php
/**
 * Reads and writes a page as layout sections in Beaver Builder layout nodes.
 *
 * A section is a row with exactly one column group of 1 to 6 columns that hold
 * only modules. An item is a module of its component, its settings carrying
 * the `uniblocks_` prefix and the values Beaver Builder stores. A nested row
 * is written as a column group inside a column (its row reads back raw). Everything
 * else (rows with several or nested column groups, more than six columns,
 * global nodes, top-level modules, other modules and their children) is a
 * `raw` element, read as its node subtree and written back verbatim from the
 * stored layout by its node id.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Features;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Responsive;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Section_Style;

if (!defined('ABSPATH')) exit;

/**
 * Static Beaver Builder layout reader and writer.
 */
class Beaver_Layout {

	/**
	 * Prefix of every Uniblocks module setting in Beaver Builder. Never change it: saved layouts depend on it.
	 *
	 * @var string
	 */
	const PREFIX = 'uniblocks_';

	/**
	 * Beaver Builder's field suffix of each engine breakpoint. Beaver applies them at its own medium/responsive breakpoints,
	 * which default to Layouts::BREAKPOINTS (Beaver::init()); a site that saved its own breakpoints keeps them.
	 *
	 * @var array
	 */
	const SUFFIXES = array('tablet' => 'medium', 'mobile' => 'responsive');

	/**
	 * Test-only alias of Layouts::SIDE (= Beaver Builder's default module margin), kept for back-compat: the writers read the
	 * side padding of a wide row from Layouts::width(), and widen its content by the column gap when it sets one.
	 *
	 * @deprecated Test-only; use Layouts::width()['side'].
	 * @var int
	 */
	const MARGIN = 20;

	/**
	 * Read the published layout as sections.
	 *
	 * The writer writes the published layout and the draft, so a draft that differs from the published layout
	 * (builder changes not published yet) blocks the page: writing would wipe them.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version' => sha1 of the raw `_fl_builder_data` and `_fl_builder_draft` meta, 'blocked' => '' or why, 'sections' => read_nodes()].
	 */
	public static function read(int $post_id): array {
		$published = get_post_meta($post_id, '_fl_builder_data', true);
		$draft     = get_post_meta($post_id, '_fl_builder_draft', true);
		return array('version' => sha1(serialize($published) . serialize($draft)), 'blocked' => $draft && $draft != $published ? 'Beaver Builder has unpublished changes on this page: publish or discard them in the builder first' : '', 'sections' => self::read_nodes(\FLBuilderModel::get_layout_data('published', $post_id)));
	}

	/**
	 * Save the sections as the post's layout (draft, then published) and return its builder address; ids are resolved against the stored layout.
	 * A revision is saved before and after (Beaver Builder copies the layout into it), then the cached layout CSS and JS are dropped.
	 *
	 * @param int   $post_id  Post to write.
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return string Builder URL of the post.
	 */
	public static function write(int $post_id, array $sections): string {
		$nodes = self::nodes($sections, \FLBuilderModel::get_layout_data('published', $post_id));
		\FLBuilderModel::save_layout_revision($post_id);
		\FLBuilderModel::update_layout_data($nodes, 'draft', $post_id);
		// Like Beaver Builder's publish: the published layout is the draft as stored, with the version it gives new modules
		// (only in a draft), not the nodes update_layout_data() slashed in place.
		\FLBuilderModel::update_layout_data(get_post_meta($post_id, '_fl_builder_draft', true), 'published', $post_id);
		update_post_meta($post_id, '_fl_builder_enabled', 1);
		\FLBuilderModel::save_layout_revision($post_id);
		\FLBuilderModel::delete_all_asset_cache($post_id);
		return (string) \FLBuilderModel::get_edit_url($post_id);
	}

	/**
	 * Sections of Beaver Builder layout nodes: each root node, by position, is a section or a raw section.
	 *
	 * @param array $nodes Layout nodes (objects), from FLBuilderModel::get_layout_data().
	 * @return array Sections: ['id', 'columns' => [[item]]] or ['raw' => ['id', 'type', 'content' (the node subtree keyed by node id)]].
	 */
	public static function read_nodes(array $nodes): array {
		$children = self::children($nodes);
		return array_map(static fn($row) => null === ($columns = self::columns($row, $children)) ? self::raw($row, $children) : array('id' => (string) $row->node, 'columns' => $columns), $children[''] ?? array());
	}

	/**
	 * Layout nodes of the sections. A section or item with an id starts from its stored node and keeps its id and settings:
	 * a row keeps its column group, and its columns by position when the column count is unchanged (new columns share
	 * the width equally); a raw element is copied verbatim with its subtree. Without ids every node is new. A new column
	 * of a section with column widths (Layouts::column_sizes()) takes its width as `size`, the percent Beaver Builder prints
	 * as the column's width (`width: <size>%`) and shows back in the column's Width field; equal columns keep 100 / count.
	 * Where a new section stacks (`stack`) each new column is 100 wide, Beaver's own responsive width (`size` for a stacked base,
	 * `size_medium` / `size_responsive` per breakpoint, its width again where it goes back to a row); Beaver stacks on mobile by itself.
	 *
	 * @param array $sections Normalized sections.
	 * @param array $stored   Nodes of the stored layout the ids point into; [] for a new page.
	 * @return array Nodes keyed by node id, ready for FLBuilderModel::update_layout_data().
	 */
	public static function nodes(array $sections, array $stored = array()): array {
		$nodes    = array();
		$index    = array_column($stored, null, 'node');
		$children = self::children($stored);
		foreach (array_values($sections) as $position => $section) {
			if (isset($section['raw'])) {
				self::copy($nodes, $index, $children, $section['raw']['id'], null, $position);
				continue;
			}
			$gap   = $section['gap'] ?? array();
			$count = count($section['columns']);
			$sizes = Layouts::column_sizes($section);
			$old   = $index[$section['id'] ?? ''] ?? null;
			$group = $old ? $children[$old->node][0] ?? null : null;
			$cols  = $group ? $children[$group->node] ?? array() : array();
			$row   = self::node($nodes, 'row', null, $position, self::row($section), $old);
			$group = self::node($nodes, 'column-group', $row, 0, array('count' => $count), $group);
			// R41: a flush wide row whose side is narrower than half its column gap gives its outer columns the side as their outer
			// margin (frame() then sizes the row for it), so the content stays the side away from the edge as in the other builders;
			// Its stacked phone columns keep no margin, as Beaver's phone rules give the others. A vertical alignment other than top
			// aligns the columns beside each other (Beaver's equal heights and content alignment).
			$edge  = static fn(array $at) => !empty($section['flush']) && 'wide' === Layouts::width($at)['type'] ? Layouts::width($at)['side'] : null;
			$phone = null !== $edge($section) && isset($gap['column']) ? array('margin_left_responsive' => '0', 'margin_right_responsive' => '0') : array();
			// Stacked on phones (unless the section keeps a row there), a flush section's columns are its row gap apart, as in the other builders.
			$below = !empty($section['flush']) && 'row' !== ($section['responsive']['stack']['mobile'] ?? '') ? Responsive::section_at($section, 'mobile')['gap']['row'] ?? null : null;
			$align = $count > 1 && in_array($section['verticalAlign'] ?? 'top', array('center', 'bottom'), true) ? array('equal_height' => 'yes', 'content_alignment' => $section['verticalAlign']) : array();
			foreach (array_values($section['columns']) as $c => $column) {
				$size = static fn(array $at) => array('size' => 'stack' === ($at['stack'] ?? 'row') ? 100 : ($sizes[$c] ?? round(100 / $count, 2)));
				$col  = self::node($nodes, 'column', $group, $c, $size($section) + ($old ? array() : array_replace($align + self::column_margins($gap, $c, $count, $edge($section)) + self::breakpoints($section, static fn(array $at) => self::column_margins($at['gap'] ?? array(), $c, $count, $edge($at)) + $size($at)), $phone + (null !== $below && $c < $count - 1 ? array('margin_bottom_responsive' => (string) $below) : array()))), count($cols) === $count ? $cols[$c] : null);
				self::modules($nodes, $col, $column, $section, $index, $children);
			}
		}
		return $nodes;
	}

	/**
	 * Add the entries of a column under its column node: a raw element copied with its subtree, a nested row as a column group
	 * (group()), an item as its stored module (item()) or a new module with the row gap of the section as its margins, and a slot
	 * module's children as module nodes whose parent is the module (rendered by render_children(); they take no margins).
	 *
	 * @param array  $nodes    Nodes keyed by id, filled by reference.
	 * @param string $col      Column node id.
	 * @param array  $column   Entries of the column.
	 * @param array  $section  Section or nested row: 'gap'?, 'responsive'?.
	 * @param array  $index    Stored nodes keyed by id.
	 * @param array  $children Stored child nodes by parent id.
	 * @return void
	 */
	private static function modules(array &$nodes, string $col, array $column, array $section, array $index, array $children): void {
		$gap = $section['gap'] ?? array();
		foreach (array_values($column) as $slot => $item) {
			if (isset($item['raw'])) {
				self::copy($nodes, $index, $children, $item['raw']['id'], $col, $slot);
				continue;
			}
			if (isset($item['row'])) {
				self::group($nodes, $col, $slot, $item['row'] + array_intersect_key($section, array('flush' => 0)), $index, $children);
				continue;
			}
			$kept   = self::item($item, $index);
			$module = self::node($nodes, 'module', $col, $slot, $kept ? array() : self::module($item) + self::module_margins($gap, $slot, count($column), !empty($section['flush'])) + self::breakpoints($section, static fn(array $at) => self::module_margins($at['gap'] ?? array(), $slot, count($column), !empty($section['flush']))), $kept);
			foreach (array_values($item['children'] ?? array()) as $i => $child) self::node($nodes, 'module', $module, $i, self::module($child));
		}
	}

	/**
	 * Add a nested row as a new column group inside a column (Beaver Builder's nested columns), written as a section's: each
	 * column its width as `size` (an equal share without widths, also `size_responsive` for `mobile` `row`, so the columns stay side by
	 * side on phones) and half the row's column gap as its margins between the columns (none on the row's outer edges, R41), its modules inside.
	 *
	 * @param array  $nodes    Nodes keyed by id, filled by reference.
	 * @param string $parent   Column node id.
	 * @param int    $position Position among the column's entries.
	 * @param array  $row      Nested row: 'gap'?, 'mobile'?, 'columns', 'widths'?, and its section's 'flush'?.
	 * @param array  $index    Stored nodes keyed by id.
	 * @param array  $children Stored child nodes by parent id.
	 * @return void
	 */
	private static function group(array &$nodes, string $parent, int $position, array $row, array $index, array $children): void {
		$count = count($row['columns']);
		$sizes = Layouts::column_sizes($row);
		$group = self::node($nodes, 'column-group', $parent, $position, array('count' => $count));
		$side  = 'row' === ($row['mobile'] ?? 'stack');
		foreach (array_values($row['columns']) as $c => $column) {
			// Beaver's phone rules drop every column margin, so a side-by-side row repeats its gap for phones. Its outer columns
			// keep no outer margin (R41), so the row spans its column as in the other builders.
			$gap  = self::column_margins($row['gap'] ?? array(), $c, $count, 0);
			$size = $sizes[$c] ?? round(100 / $count, 2);
			self::modules($nodes, self::node($nodes, 'column', $group, $c, array('size' => $size) + ($side ? array('size_responsive' => $size) + array_combine(array_map(static fn($key) => "{$key}_responsive", array_keys($gap)), $gap) : array()) + $gap), $column, $row, $index, $children);
		}
	}

	/**
	 * Generated CSS of the rows that carry the engine's own layer: the overlay of each row's `uniblocks_section` design on
	 * `.<class> .fl-row-content-wrap`, where Beaver Builder paints a row's background, printed once per request.
	 *
	 * Beaver Builder's generated CSS owns the overlay only: the gradient is written natively in the row settings and is
	 * never printed here, so the row's own gradient field stays the one place that decides those pixels.
	 *
	 * The class is derived from the stored design, never read from the row's `class` setting: that field is Beaver
	 * Builder's own CSS Class input, so a user class in it ("featured-row") would turn the selector into a descendant
	 * combinator that matches nothing and silently drop the overlay. `Section_Style::hash()` ignores key order, so the
	 * derived class is the one `section()` wrote.
	 *
	 * @param array $rows Layout rows of the render, as Beaver Builder hands them to `fl_builder_before_render_rows`.
	 * @return string
	 */
	public static function section_styles(array $rows): string {
		$css = '';
		foreach ($rows as $row) {
			$settings = is_object($row) ? (array) ($row->settings ?? array()) : array();
			$design   = json_decode((string) json_encode($settings['uniblocks_section'] ?? array()), true);
			$class    = is_array($design) ? Section_Style::class_name($design) : '';
			if ('' === $class || !is_array($design['overlay'] ?? null) || !$design['overlay']) continue;
			$css .= Section_Style::style_tag(array('overlay' => $design['overlay']), '.' . $class . ' .fl-row-content-wrap');
		}
		return $css;
	}

	/**
	 * Settings of a new row: width `fixed` for a boxed section, else `full` (full bleed, the default); a wide one with fixed
	 * content of its resolved size + 2 × side in px and no side padding (its modules' content box is that size). A wide row
	 * that sets a column gap takes the gap instead of 2 × side, as it did before widths existed: each outer column carries
	 * half the gap, so its content box stays exactly the resolved size. A full or boxed row with a column gap puts its content
	 * the resolved side minus half the gap from the edge through side padding (the columns carry the other half); the padding
	 * in px; the background and the engine's own layer (`class`, `uniblocks_section`).
	 *
	 * @param array $section Section: 'width'? => 'boxed|full|wide' or ['type', 'size', 'side'], 'padding'? => ['top'?, 'bottom'?], 'gap'? => ['row'?, 'column'?], 'background'?.
	 * @return array
	 */
	private static function row(array $section): array {
		$background = $section['background'] ?? array();
		$frame      = self::frame($section);
		// R35: a flush wide row writes its side for tablets and phones too, where a site's global row padding would replace it;
		// on phones its stacked columns lose their margins, so the row there carries the whole side.
		$flush      = !empty($section['flush']) && 'wide' === Layouts::width($section)['type'];
		$phone      = $flush ? array_fill_keys(array('padding_right_responsive', 'padding_left_responsive'), (string) Layouts::width(Responsive::section_at($section, 'mobile'))['side']) : array();
		return array_replace($frame + self::height($section) + self::background($background) + self::section($background) + self::breakpoints($section, array(self::class, 'frame')) + ($flush ? array('padding_right_medium' => $frame['padding_right'], 'padding_left_medium' => $frame['padding_left']) : array()), $phone);
	}

	/**
	 * Row settings of a min height (at any breakpoint): Beaver's minimum height rows (`full_height` `custom`) with the vertical
	 * alignment of their content, `top` unless the section sets another (Beaver's own default is `center`), and the px unit of
	 * every breakpoint (a breakpoint field without its own unit would print a bare number). Nothing without one.
	 *
	 * @param array $section Section from Layouts::sections().
	 * @return array
	 */
	private static function height(array $section): array {
		return isset($section['minHeight']) || isset($section['responsive']['min']) ? array('full_height' => 'custom', 'content_alignment' => $section['verticalAlign'] ?? 'top', 'min_height_unit' => 'px', 'min_height_medium_unit' => 'px', 'min_height_responsive_unit' => 'px') : array();
	}

	/**
	 * Row settings of a section's min height, width, side, column gap and padding (row()), the part a breakpoint can change.
	 *
	 * @param array $section Section: 'width'?, 'padding'? => ['top'?, 'bottom'?], 'gap'? => ['row'?, 'column'?].
	 * @return array
	 */
	private static function frame(array $section): array {
		$width = Layouts::width($section);
		$gap   = $section['gap']['column'] ?? null;
		$side  = null === $gap ? '' : (string) max(0, $width['side'] - $gap / 2);
		// R35: a flush wide section keeps its side as row padding at every width (the content box is the size and the column
		// gap), as it does not count on module margins for it.
		$flush = !empty($section['flush']) && 'wide' === $width['type'] ? (string) max(0, $width['side'] - ($gap ?? 0) / 2) : null;
		return (isset($section['minHeight']) ? array('min_height' => (string) $section['minHeight'], 'min_height_unit' => 'px') : array()) + array('width' => 'boxed' === $width['type'] ? 'fixed' : 'full') + ('wide' === $width['type'] ? array('content_width' => 'fixed', 'max_content_width' => (string) ($width['size'] + (null === $gap ? (null === $flush ? 2 * $width['side'] : 0) : (null === $flush ? $gap : 2 * min($width['side'], $gap / 2)))), 'max_content_width_unit' => 'px', 'padding_right' => $flush ?? '0', 'padding_left' => $flush ?? '0') : (null === $gap ? array() : array('padding_right' => $side, 'padding_left' => $side))) + array_combine(array_map(static fn($s) => "padding_$s", array_keys($section['padding'] ?? array())), array_map('strval', $section['padding'] ?? array()));
	}

	/**
	 * Responsive fields of a new node: each setting `$settings` gives that changes at a breakpoint, under Beaver Builder's
	 * field of that breakpoint (`padding_top_medium`, `max_content_width_responsive_unit`), at its own breakpoints (SUFFIXES).
	 * A side that does not change is not written: Beaver prints each side of each breakpoint on its own and the rest cascades.
	 *
	 * @param array    $section  Section from Layouts::sections().
	 * @param callable $settings Settings of the node as the section stands at a breakpoint.
	 * @return array Nothing without a responsive map.
	 */
	private static function breakpoints(array $section, callable $settings): array {
		$fields = array();
		$above  = $settings($section);
		foreach (self::SUFFIXES as $breakpoint => $suffix) {
			foreach (array_diff_assoc($at = $settings(Responsive::section_at($section, $breakpoint)), $above) as $key => $value) $fields[preg_replace('/(_unit)?$/', "_$suffix\$1", $key, 1)] = $value;
			$above = $at;
		}
		return $fields;
	}

	/**
	 * Settings with the responsive fields of an item: each number of its map as the prefixed field of that breakpoint, which
	 * render_css() reads. A stored module's breakpoints of its responsive properties are replaced by the map (Responsive::replace()).
	 *
	 * @param array $item     Item from Layouts::item(), with its `responsive` map.
	 * @param array $settings Settings of the module.
	 * @param array $props    Property map of a stored module, [] for a new one.
	 * @return array
	 */
	private static function steps(array $item, array $settings = array(), array $props = array()): array {
		return Responsive::replace($settings, $props, $item['responsive'] ?? array(), static fn($key, $breakpoint) => self::PREFIX . $key . '_' . self::SUFFIXES[$breakpoint]);
	}

	/**
	 * Row settings of a section background: a gradient (Beaver Builder's own gradient field), else photo (a library photo id
	 * plus `bg_image_src`) over the color. The overlay never goes native: Beaver Builder offers its own overlay fields only for
	 * rows with a photo, video, slideshow, parallax or pattern background, so the engine prints every overlay (see section()).
	 * A section has one base layer, so a gradient and a photo never meet.
	 *
	 * @param array $background ['color'? => '#rrggbb', 'image'? => ['id', 'url'], 'gradient'? => [type, from, to, angle|position], 'overlay'? => [image, color, opacity]].
	 * @return array
	 */
	private static function background(array $background): array {
		if (!$background) return array();
		if (isset($background['gradient'])) return array('bg_type' => 'gradient', 'bg_gradient' => self::gradient($background['gradient']));
		$image = isset($background['image']) ? array('bg_image_source' => 'library', 'bg_image' => (int) $background['image']['id'] ?: '', 'bg_image_src' => $background['image']['url']) : array();
		return array('bg_type' => $image ? 'photo' : 'color') + (isset($background['color']) ? array('bg_color' => ltrim($background['color'], '#')) : array()) + $image;
	}

	/**
	 * Row settings of a section gradient: Beaver Builder's gradient field, which needs both ends, their stops, the type and
	 * the angle in degrees (linear) or the position words (radial).
	 *
	 * @param array $gradient ['type'? => 'linear|radial', 'from' => '#rrggbb', 'to' => '#rrggbb', 'angle'? => 0-360, 'position'? => words].
	 * @return array
	 */
	private static function gradient(array $gradient): array {
		return array(
			'type'     => 'radial' === ($gradient['type'] ?? '') ? 'radial' : 'linear',
			'colors'   => array((string) ($gradient['from'] ?? ''), (string) ($gradient['to'] ?? '')),
			'stops'    => array(0, 100),
			'angle'    => (int) ($gradient['angle'] ?? 180),
			'position' => (string) ($gradient['position'] ?? 'center center'),
		);
	}

	/**
	 * Row settings of the engine's own layer: the class its design derives and the design itself, written only when the
	 * section has an overlay — a gradient-only row keeps its native `bg_type=gradient` and stores nothing, so there is one
	 * owner of those pixels. The overlay's CSS `section_styles()` prints on `.fl-row-content-wrap` (where Beaver Builder
	 * paints a row's background). The design is always stored next to the class, so the class is never dead and
	 * `section_styles()` can derive it without the row's own `class` field (Beaver's CSS Class input). Beaver Builder
	 * paints its own overlay only on some background types, never on a colour or gradient row, so every overlay goes
	 * through the engine. An empty overlay (e.g. `overlay => array()`) writes nothing.
	 *
	 * @param array $background Section background.
	 * @return array
	 */
	private static function section(array $background): array {
		if (!is_array($background['overlay'] ?? null) || !$background['overlay']) return array();
		$design = array_intersect_key($background, array('gradient' => 0, 'overlay' => 0));
		if (!$class = Section_Style::class_name($design)) return array();
		return array('class' => $class, 'uniblocks_section' => $design);
	}

	/**
	 * Node settings of a section's column gap: half the gap on each side of a new column, so two neighbouring columns are the gap
	 * apart and a column plus its module fills its share of the row. Written as the column's own margin fields (`margin_left`),
	 * the ones Beaver Builder prints per node; `column_margins_*` are its global settings only and do nothing on a node. With an
	 * edge (a flush wide row's side, R41) the first and last column take at most that edge on their outer side.
	 *
	 * @param array    $gap   Section gap: 'row'? => px, 'column'? => px.
	 * @param int      $c     Position of the column.
	 * @param int      $count Number of columns.
	 * @param int|null $edge  Most an outer column margin may be; null for half the gap.
	 * @return array
	 */
	private static function column_margins(array $gap, int $c = 1, int $count = 3, ?int $edge = null): array {
		if (!isset($gap['column'])) return array();
		$half  = $gap['column'] / 2;
		$outer = null === $edge ? $half : min($edge, $half);
		return array('margin_left' => (string) (0 === $c ? $outer : $half), 'margin_right' => (string) ($count - 1 === $c ? $outer : $half));
	}

	/**
	 * Node settings of a section gap on a new module: its row gap as the bottom margin, none above it or below the last item of the
	 * column, and the column gap carried by the column instead of the module. A `flush` section (its nested rows too) also drops
	 * Beaver Builder's 20 px margin above the first and below the last module of a column, a single module included, so its items
	 * sit against the section padding as in the other builders, and its side margins, as its row carries the side (frame(), R35). Written as the module's own margin fields
	 * (`margin_top`), the ones Beaver Builder prints per node; `module_margins_*` are its global settings only (default 20 px).
	 *
	 * @param array $gap   Section gap: 'row'? => px, 'column'? => px.
	 * @param int   $slot  Position of the module among the items of its column.
	 * @param int   $count Number of items in the column.
	 * @param bool  $flush Whether the section is `flush`.
	 * @return array
	 */
	private static function module_margins(array $gap, int $slot, int $count, bool $flush = false): array {
		$settings = array();
		if (isset($gap['row']) && ($count > 1 || $flush)) $settings = array('margin_top' => '0', 'margin_bottom' => $slot < $count - 1 ? (string) $gap['row'] : '0');
		elseif ($flush) $settings = array_filter(array('margin_top' => 0 === $slot ? '0' : null, 'margin_bottom' => $slot === $count - 1 ? '0' : null), static fn($px) => null !== $px);
		if (isset($gap['column']) || $flush) $settings += array('margin_left' => '0', 'margin_right' => '0');
		return $settings;
	}

	/**
	 * Translate Beaver Builder settings into raw values keyed by property name.
	 *
	 * Covers what the normalizer cannot read: hex colours stored without `#`,
	 * repeater lists and rows that arrive as objects, and the parts of a link
	 * (`<name>_target`) and of a photo (`<name>_src`) that Beaver Builder keeps
	 * in sibling settings, next to the link's `<name>_nofollow`, and a media file,
	 * stored as its id or, in audio modules saved with the former playlist
	 * field, as a list of ids (an array, or its JSON), whose first id is the
	 * file. Its URL comes from the id.
	 *
	 * @param array  $properties Property map.
	 * @param array  $settings   Settings of a node or of a repeater row.
	 * @param string $prefix     Prefix of the setting names.
	 * @return array
	 */
	public static function values(array $properties, array $settings, string $prefix = ''): array {
		$props = array();
		foreach ($properties as $key => $prop) {
			$name        = $prefix . $key;
			$value       = $settings[$name] ?? null;
			$props[$key] = match ($prop['type']) {
				'color'    => is_string($value) ? '#' . ltrim($value, '#') : $value,
				'link'     => null === $value ? null : array('url' => $value, 'newTab' => '_blank' === ($settings[$name . '_target'] ?? ''), 'nofollow' => $settings[$name . '_nofollow'] ?? ''),
				'image'    => is_array($value) ? $value : (in_array($value, array(null, ''), true) && '' === ($settings[$name . '_src'] ?? '') ? null : array('id' => $value, 'url' => $settings[$name . '_src'] ?? '')),
				'gallery'  => in_array($value, array(null, ''), true) ? null : array_map(static fn($id) => array('id' => $id), array_values((array) (is_string($value) ? json_decode($value, true) ?? array() : $value))),
				'media'    => null === $value ? null : array('id' => current((array) (is_string($value) ? json_decode($value, true) ?? $value : $value))),
				'repeater' => is_array($value) || is_object($value) ? array_map(static fn($row) => is_array($row) || is_object($row) ? self::values($prop['fields'], json_decode(json_encode($row), true)) : $row, (array) $value) : $value,
				default    => $value,
			};
		}
		return $props;
	}

	/**
	 * Columns of a root node: a non-global row with one column group of 1 to 6 non-global columns holding only modules.
	 *
	 * @param object $row      Root node.
	 * @param array  $children Child nodes by parent id.
	 * @return array|null Columns of items, or null when the node is not a section.
	 */
	private static function columns(object $row, array $children): ?array {
		$groups = $children[$row->node] ?? array();
		$cols   = 'row' === $row->type && 1 === count($groups) && 'column-group' === $groups[0]->type ? $children[$groups[0]->node] ?? array() : array();
		if (!$cols || count($cols) > Layouts::MAX_COLUMNS || self::global($row) || self::global($groups[0])) return null;
		$columns = array();
		foreach ($cols as $col) {
			$modules = $children[$col->node] ?? array();
			if ('column' !== $col->type || self::global($col) || !$modules || array_diff(array_column($modules, 'type'), array('module'))) return null;
			$columns[] = self::items($modules, $children);
		}
		return $columns;
	}

	/**
	 * Items of a column: writable non-slot component modules; any other module is raw with its children.
	 *
	 * @param array $modules  Module nodes of the column, by position.
	 * @param array $children Child nodes by parent id.
	 * @return array Items: ['id', 'component', 'values' (the normalized values it stores, a responsive one as `{"base"?, "tablet"?, "mobile"?}`)] or ['raw' => …].
	 */
	private static function items(array $modules, array $children): array {
		$writable = Layouts::writable(Beaver::slug());
		return array_map(static function ($node) use ($writable, $children) {
			$settings = (array) $node->settings;
			$type     = (string) ($settings['type'] ?? '');
			$name     = str_starts_with($type, 'uniblocks-') ? substr($type, strlen('uniblocks-')) : '';
			if (!isset($writable[$name]) || !empty($writable[$name]['slot']) || self::global($node) || isset($children[$node->node])) return self::raw($node, $children);
			$props = self::props($name);
			$set   = array_filter(array_keys($props), static fn($key) => array_key_exists(self::PREFIX . $key, $settings));
			return array('id' => (string) $node->node, 'component' => $name, 'values' => Responsive::read(array_intersect_key(Schema::normalize($props, self::values($props, $settings, self::PREFIX)), array_flip($set)), $settings, $props, static fn($key, $breakpoint) => self::PREFIX . $key . '_' . self::SUFFIXES[$breakpoint]));
		}, $modules);
	}

	/**
	 * A stored module of an item with its settings merged: an unchanged value keeps its stored setting exactly, a changed one
	 * is written, a missing one that the module stores is written as its default (Beaver Builder stores every setting, and
	 * the reader gives every stored one, so a setting it never stored stays unset); the `_medium` / `_responsive` fields of its
	 * responsive properties are the map's; every other setting (class, margins, visibility, animation) is kept.
	 *
	 * @param array $item  Item: `component` and normalized `values`, and an id when stored.
	 * @param array $index Stored nodes keyed by id.
	 * @return object|null Null when the item has no stored node.
	 */
	private static function item(array $item, array $index): ?object {
		if (!isset($index[$item['id'] ?? ''])) return null;
		$node     = unserialize(serialize($index[$item['id']]));
		$props    = self::props($item['component']);
		$settings = (array) $node->settings;
		$old      = Schema::normalize($props, self::values($props, $settings, self::PREFIX));
		$default  = Schema::normalize($props, array());
		foreach (array_keys($props) as $key) {
			$given = array_key_exists($key, $item['values']);
			if ($given ? $item['values'][$key] === $old[$key] : !array_key_exists(self::PREFIX . $key, $settings)) continue;
			$settings = array_replace($settings, self::settings($props, array($key => $given ? $item['values'][$key] : $default[$key]), self::PREFIX));
		}
		$node->settings = (object) self::steps($item, $settings, $props);
		return $node;
	}

	/**
	 * Add a node to the layout and return its id: a copy of the stored node when given (its settings kept), else a new one.
	 *
	 * @param array       $nodes    Nodes keyed by id, filled by reference.
	 * @param string      $type     row, column-group, column or module.
	 * @param string|null $parent   Parent node id; null for a row.
	 * @param int         $position Position among its siblings.
	 * @param array       $settings Settings of a new node.
	 * @param object|null $old      Stored node to keep.
	 * @return string
	 */
	private static function node(array &$nodes, string $type, ?string $parent, int $position, array $settings, ?object $old = null): string {
		$node           = $old ? unserialize(serialize($old)) : (object) array('node' => \FLBuilderModel::generate_node_id(), 'type' => $type, 'parent' => $parent, 'position' => $position, 'visible' => true, 'settings' => (object) $settings);
		$node->parent   = $parent;
		$node->position = $position;
		return ($nodes[$node->node] = $node)->node;
	}

	/**
	 * Copy a stored node and its subtree verbatim, under a new parent and position.
	 *
	 * @param array       $nodes    Nodes keyed by id, filled by reference.
	 * @param array       $index    Stored nodes keyed by id.
	 * @param array       $children Stored child nodes by parent id.
	 * @param string      $id       Node id.
	 * @param string|null $parent   Parent node id; null for a root node.
	 * @param int         $position Position among its siblings.
	 * @return void
	 */
	private static function copy(array &$nodes, array $index, array $children, string $id, ?string $parent, int $position): void {
		if (!isset($index[$id])) return;
		foreach (self::tree($index[$id], $children) as $key => $node) $nodes[$key] = unserialize(serialize($node));
		$nodes[$id]->parent   = $parent;
		$nodes[$id]->position = $position;
	}

	/**
	 * A node as a raw element: its id, type (module type for a module) and subtree.
	 *
	 * @param object $node     Node.
	 * @param array  $children Child nodes by parent id.
	 * @return array
	 */
	private static function raw(object $node, array $children): array {
		return array('raw' => array('id' => (string) $node->node, 'type' => (string) ('module' === $node->type ? ((array) $node->settings)['type'] ?? 'module' : $node->type), 'content' => self::tree($node, $children)));
	}

	/**
	 * A node and all its descendants keyed by node id, each list of children by position.
	 *
	 * @param object $node     Node.
	 * @param array  $children Child nodes by parent id.
	 * @return array
	 */
	private static function tree(object $node, array $children): array {
		$tree = array((string) $node->node => $node);
		foreach ($children[$node->node] ?? array() as $child) $tree += self::tree($child, $children);
		return $tree;
	}

	/**
	 * Child nodes by parent id ('' for root nodes), each list ordered by position.
	 *
	 * @param array $nodes Layout nodes.
	 * @return array
	 */
	private static function children(array $nodes): array {
		$children = array();
		foreach ($nodes as $node) $children[(string) ($node->parent ?? '')][] = $node;
		foreach ($children as &$list) usort($list, static fn($a, $b) => (int) $a->position <=> (int) $b->position);
		return $children;
	}

	/**
	 * Whether a node belongs to a global template (its settings live in the template, not in the page).
	 *
	 * @param object $node Node.
	 * @return bool
	 */
	private static function global(object $node): bool {
		return !empty($node->template_id) || !empty($node->template_node_id);
	}

	/**
	 * Properties of a component the Beaver Builder module shows.
	 *
	 * @param string $name Component name.
	 * @return array Property map.
	 */
	private static function props(string $name): array {
		return Features::for_builder(Layouts::writable(Beaver::slug())[$name]['properties'] ?? array(), Beaver::slug());
	}

	/**
	 * Settings of a new module node for one component item.
	 *
	 * @param array $item Item: `component` and normalized `values`.
	 * @return array
	 */
	private static function module(array $item): array {
		return array('type' => 'uniblocks-' . $item['component']) + self::settings(Registry::get($item['component'])['properties'], $item['values'], self::PREFIX) + self::steps($item);
	}

	/**
	 * Turn raw values into Beaver Builder settings, as its fields store them: prefixed names, booleans as yes/no, links as URL
	 * plus target and nofollow, repeater rows as plain arrays, and at the top level colours as hex without `#`, a photo as its
	 * id plus `_src`, a media file as its id and a gallery as a list of ids.
	 *
	 * @param array  $properties Property map.
	 * @param array  $values     Raw values keyed by property name.
	 * @param string $prefix     Prefix of the setting names.
	 * @return array
	 */
	private static function settings(array $properties, array $values, string $prefix = ''): array {
		$settings = array();
		foreach ($values as $key => $value) {
			$name      = $prefix . $key;
			// Repeater rows (no prefix) keep their values as written before: the shipped layouts store a row's image as {id, url, alt}, which values() reads.
			$settings += match ('' === $prefix && in_array($properties[$key]['type'], array('color', 'image', 'media', 'gallery'), true) ? '' : $properties[$key]['type']) {
				'link'     => array($name => $value['url'] ?? '', $name . '_target' => empty($value['newTab']) ? '' : '_blank', $name . '_nofollow' => empty($value['nofollow']) ? 'no' : 'yes'),
				'boolean'  => array($name => $value ? 'yes' : 'no'),
				'repeater' => array($name => array_map(static fn($row) => self::settings($properties[$key]['fields'], $row), (array) $value)),
				'color'    => array($name => ltrim((string) $value, '#')),
				'image'    => array($name => ($value['id'] ?? 0) ?: '', $name . '_src' => $value['url'] ?? ''),
				'media'    => array($name => ($value['id'] ?? 0) ?: ''),
				'gallery'  => array($name => array_values(array_filter(array_column((array) $value, 'id')))),
				default    => array($name => $value ?? ''),
			};
		}
		return $settings;
	}
}
