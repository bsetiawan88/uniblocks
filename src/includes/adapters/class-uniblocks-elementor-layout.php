<?php
/**
 * Reads and writes a page as layout sections in an Elementor document.
 *
 * A section is a top-level container. A multi-column section is a grid container
 * whose grid cells are its columns (one row: Elementor's default of two adds an
 * empty row as tall as the first); a column with several items holds an inner
 * column container. Any other container is one column of its children. An item is
 * a widget of its component, with the settings the widget's controls read.
 * Everything else (other widgets, nested containers, old-style sections) is a
 * `raw` element, read as its element array and written back verbatim from the
 * stored document by its element id.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

use Uniblocks\Engine\Attachments;
use Uniblocks\Engine\Features;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Responsive;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Section_Style;

if (!defined('ABSPATH')) exit;

/**
 * Static Elementor layout reader and writer.
 */
class Elementor_Layout {

	/**
	 * Grid settings a container gets when it first becomes a grid: one row, one column on mobile.
	 *
	 * @var array
	 */
	const ROWS = array('grid_rows_grid' => array('unit' => 'fr', 'size' => 1), 'grid_columns_grid_mobile' => array('unit' => 'fr', 'size' => 1));

	/**
	 * Test-only alias of Layouts::SIDE, kept for back-compat: the writers read the side padding of a section from
	 * Layouts::width(), whose default is Layouts::SIDE, and write it in the container padding.
	 *
	 * @deprecated Test-only; use Layouts::width()['side'].
	 * @var int
	 */
	const SIDE = Layouts::SIDE;

	/**
	 * Elementor's default container gap in px (the kit's widget spacing, `--row-gap` / `--column-gap` fallback): the side a
	 * section gap leaves out. Elementor drops the whole gap rule from its CSS when one side is empty, so both are written.
	 *
	 * @var int
	 */
	const GAP = 20;

	/**
	 * Page settings of a page without the theme's chrome: Elementor's canvas template (no header, footer or title) and the title hidden.
	 *
	 * @var array
	 */
	const CANVAS = array('template' => 'elementor_canvas', 'hide_title' => 'yes');

	/**
	 * Read the document as sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version' => sha1 of the raw `_elementor_data` meta, 'blocked' => '' or the element types Elementor has not registered, 'sections' => read_elements()].
	 */
	public static function read(int $post_id): array {
		$plugin   = \Elementor\Plugin::$instance;
		$meta     = get_post_meta($post_id, '_elementor_data', true);
		$version  = sha1(is_string($meta) ? $meta : (string) wp_json_encode($meta));
		$document = $plugin?->documents->get($post_id);
		if (!$document) return array('version' => $version, 'blocked' => 'Elementor cannot load the document', 'sections' => array());
		$elements = (array) $document->get_elements_data();
		// Elementor drops an element whose type is not registered when it saves (Elements_Manager::create_element_instance()).
		$unknown = array_keys(array_filter(self::types($elements), static fn($type) => !$plugin->elements_manager->get_element(...$type)));
		return array('version' => $version, 'blocked' => $unknown ? 'Elementor would drop these unregistered elements on save: ' . implode(', ', $unknown) : '', 'sections' => self::read_elements($elements));
	}

	/**
	 * Save the sections as the document's elements and return its editor address; ids are resolved against the stored elements.
	 * Elementor's own save() keeps its revisions and rebuilds the page CSS; on the canvas it also saves the page settings CANVAS.
	 *
	 * @param int   $post_id  Post to write.
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @param bool  $canvas   Save the page on Elementor's canvas template with its title hidden.
	 * @return string Editor URL, or '' when the document is not available or not saved.
	 */
	public static function write(int $post_id, array $sections, bool $canvas = false): string {
		$document = \Elementor\Plugin::$instance?->documents->get($post_id);
		if (!$document) return '';
		$document->set_is_built_with_elementor(true);
		if (!$document->save(array('elements' => self::elements($sections, (array) $document->get_elements_data())) + ($canvas ? array('settings' => self::CANVAS) : array()))) return '';
		return (string) $document->get_edit_url();
	}

	/**
	 * Sections of an Elementor elements array: each top-level container with children is a section, anything else a raw section.
	 *
	 * @param array $elements Elements, from the document's get_elements_data().
	 * @return array Sections: ['id', 'columns' => [[item]]] or ['raw' => ['id', 'type', 'content']].
	 */
	public static function read_elements(array $elements): array {
		return array_map(static fn($element) => null === ($columns = self::columns($element)) ? self::raw($element) : array('id' => (string) $element['id'], 'columns' => $columns), array_values($elements));
	}

	/**
	 * Elements of the sections. A section or item with an id starts from its stored element and keeps its id and settings:
	 * a section sets only its shape (grid columns, or flex when a grid becomes one column) and keeps its grid cell wrappers
	 * by position when the column count is unchanged; a raw element is copied verbatim. Without ids every element is new.
	 *
	 * @param array $sections Normalized sections.
	 * @param array $stored   Elements of the stored document the ids point into; [] for a new page.
	 * @return array Elements, ready for the document's save().
	 */
	public static function elements(array $sections, array $stored = array()): array {
		$index = self::index($stored);
		return array_values(array_filter(array_map(static fn($section) => isset($section['raw']) ? $index[$section['raw']['id']] ?? null : self::section($section, $index), $sections)));
	}

	/**
	 * Translate Elementor settings into raw values the normalizer reads, recursing into repeater rows.
	 *
	 * Covers what the normalizer cannot read: a link's new-tab flag, stored as `is_external`.
	 *
	 * @param array $properties Property map.
	 * @param array $settings   Settings of a widget or of a repeater row.
	 * @return array
	 */
	public static function values(array $properties, array $settings): array {
		foreach ($properties as $id => $prop) {
			$value = $settings[$id] ?? null;
			if (!is_array($value)) continue;
			if ('link' === $prop['type']) $settings[$id]['newTab'] = $value['is_external'] ?? '';
			if ('repeater' === $prop['type']) $settings[$id] = array_map(static fn($row) => is_array($row) ? self::values($prop['fields'], $row) : $row, $value);
		}
		return $settings;
	}

	/**
	 * One section: a grid container of its columns (a single column too when it has a width, tracks()), or a container of its items. A new section's gap is its grid gaps, or its
	 * flex gap when it has one column (a new inner cell takes the row gap). A new grid stacks its columns where the section stacks
	 * (`stack`) with Elementor's own responsive column template: one 1fr track (`grid_columns_grid` for a stacked base,
	 * `grid_columns_grid_tablet` / `_mobile` per breakpoint, the widths again where it goes back to a row); ROWS already stacks it on mobile.
	 *
	 * @param array $section Section with its columns, and an id when stored.
	 * @param array $index   Stored elements keyed by id.
	 * @return array Element.
	 */
	private static function section(array $section, array $index): array {
		$gap   = $section['gap'] ?? array();
		$width = Layouts::width($section);
		$given = array_key_exists('width', $section);
		// A wide width object always gets its side padding, as Gutenberg writes it: the sections keep the side in the object, not in a padding.
		$sides = is_array($section['width'] ?? null) && 'wide' === $width['type'];
		$old   = $index[$section['id'] ?? ''] ?? null;
		$count = count($section['columns']);
		$sizes = Layouts::column_sizes($section);
		$multi = $count > 1 || $sizes;
		$grid  = $old && self::grid($old);
		$cells = $grid ? array_values($old['elements'] ?? array()) : array();
		$same  = $cells && count($cells) === $count;
		$items = static fn(array $column) => array_values(array_filter(array_map(static fn($item) => self::item($item, $index), $column)));
		$kept  = (array) ($old['settings'] ?? array());
		$stack = static fn(array $at) => 'stack' === ($at['stack'] ?? 'row') ? self::tracks(array(), 1) : self::tracks($sizes, $count);
		if ($multi || $same) {
			$elements = array_map(static fn($column, $c) => self::cell($items($column), $same ? $cells[$c] : null, $section), $section['columns'], array_keys($section['columns']));
			$shape    = array('container_type' => 'grid', 'grid_columns_grid' => $stack($section));
			$settings = match (true) { !$old => self::width($width, $given) + $shape + self::ROWS + self::grid_gaps($gap), $same => $kept, default => array_replace($kept, $shape) + ($grid ? array() : self::ROWS) };
		} else {
			$elements = $items($section['columns'][0]);
			$settings = match (true) { !$old => self::width($width, $given) + array('flex_direction' => 'column') + self::flex_gap($gap), $grid => array_replace($kept, array('container_type' => 'flex', 'flex_direction' => 'column')), default => $kept };
		}
		$frame = static fn(array $at) => self::min_height($at) + self::padding($at['padding'] ?? array(), Layouts::width($at)['side'], $sides) + ($multi ? self::grid_gaps($at['gap'] ?? array()) + array('grid_columns_grid' => $stack($at)) : self::flex_gap($at['gap'] ?? array()));
		// Replaced, not added: a mobile row after a stacked tablet overrides the mobile 1fr of ROWS.
		return $old ? array_merge($old, array('settings' => $settings, 'elements' => $elements)) : self::container(array_replace($settings + self::min_height($section) + self::align($section, $multi) + self::padding($section['padding'] ?? array(), $width['side'], $sides) + self::background($section['background'] ?? array()), self::breakpoints($section, $frame)), empty($section['flush']) ? $elements : self::flush($elements));
	}

	/**
	 * A flush section's new inner containers (cells and nested rows), at any depth, without the kit's default container
	 * padding, so their items line up with the section's columns (R35); a padding already set stays.
	 *
	 * @param array $elements Elements of a new section.
	 * @return array Elements.
	 */
	private static function flush(array $elements): array {
		return array_map(static fn($el) => empty($el['isInner']) ? $el : array_merge($el, array('settings' => $el['settings'] + array('padding' => array('unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true)), 'elements' => self::flush($el['elements']))), $elements);
	}

	/**
	 * Responsive settings of a new section: each setting `$frame` gives that changes at a breakpoint, written whole as
	 * `<key>_tablet` / `<key>_mobile` (Elementor drops a dimension or gap with an empty side, so every side is written).
	 * Elementor applies them at its own tablet/mobile breakpoints, not Layouts::BREAKPOINTS: the drift is accepted (spec Resolution 5).
	 *
	 * @param array    $section Section from Layouts::sections().
	 * @param callable $frame   Settings of the section as it stands at a breakpoint.
	 * @return array Nothing without a responsive map.
	 */
	private static function breakpoints(array $section, callable $frame): array {
		$settings = array();
		$above    = $frame($section);
		foreach (array_keys(Layouts::BREAKPOINTS) as $breakpoint) {
			foreach ($at = $frame(Responsive::section_at($section, $breakpoint)) as $key => $value) if ($value !== ($above[$key] ?? null)) $settings["{$key}_$breakpoint"] = $value;
			$above = $at;
		}
		return $settings;
	}

	/**
	 * Settings with the responsive ones of an item: each number of its map as `<key>_tablet` / `<key>_mobile` of the same responsive
	 * control, at Elementor's own breakpoints, not Layouts::BREAKPOINTS (accepted drift, spec Resolution 5). A stored widget's
	 * breakpoints of its responsive properties are replaced by the map (Responsive::replace()).
	 *
	 * @param array $item     Item from Layouts::item(), with its `responsive` map.
	 * @param array $settings Settings of the widget.
	 * @param array $props    Property map of a stored widget, [] for a new one.
	 * @return array
	 */
	private static function steps(array $item, array $settings = array(), array $props = array()): array {
		return Responsive::replace($settings, $props, $item['responsive'] ?? array(), static fn($key, $breakpoint) => "{$key}_$breakpoint");
	}

	/**
	 * Container setting of a section's min height in px (`min_height`, also per breakpoint), nothing without one.
	 *
	 * @param array $section Section, or the section at a breakpoint (Responsive::section_at()).
	 * @return array
	 */
	private static function min_height(array $section): array {
		return isset($section['minHeight']) ? array('min_height' => array('unit' => 'px', 'size' => $section['minHeight'], 'sizes' => array())) : array();
	}

	/**
	 * Container setting of a section's vertical alignment other than `top`: a grid's `grid_align_items` (its cells in the row and
	 * beside each other), a single column's `flex_justify_content` (its items in the min height).
	 *
	 * @param array $section Section.
	 * @param bool  $multi   Whether the section is a grid of columns.
	 * @return array
	 */
	private static function align(array $section, bool $multi): array {
		$align = array('center' => array('center', 'center'), 'bottom' => array('end', 'flex-end'))[$section['verticalAlign'] ?? ''] ?? null;
		return $align ? array($multi ? 'grid_align_items' : 'flex_justify_content' => $align[$multi ? 0 : 1]) : array();
	}

	/**
	 * Container settings of a section width: `content_width` `full` for an explicit full, else `boxed`, a wide one with
	 * `boxed_width` at the resolved size in px. Without a width (the default full) it stays `boxed` as before widths existed: a
	 * top-level container spans the page, its content stays boxed.
	 *
	 * @param array $width Resolved width from Layouts::width(): 'type', 'size', 'side'.
	 * @param bool  $given Whether the section sets a width.
	 * @return array
	 */
	private static function width(array $width, bool $given): array {
		return array('content_width' => $given && 'full' === $width['type'] ? 'full' : 'boxed') + ('wide' === $width['type'] ? array('boxed_width' => array('unit' => 'px', 'size' => $width['size'], 'sizes' => array())) : array());
	}

	/**
	 * Container settings of a section padding: Elementor's padding dimensions in px, top and bottom as given, the resolved side
	 * padding left and right. A wide width object writes its sides even without a padding (top and bottom empty), so the same
	 * width object gives the same side padding in every builder; a string width or none writes nothing without a padding.
	 *
	 * @param array $padding ['top'? => px, 'bottom'? => px].
	 * @param int   $side    Side padding in px, from Layouts::width().
	 * @param bool  $sides   Write the sides even without a padding.
	 * @return array
	 */
	private static function padding(array $padding, int $side, bool $sides = false): array {
		return $padding || $sides ? array('padding' => array('unit' => 'px', 'top' => (string) ($padding['top'] ?? ''), 'right' => (string) $side, 'bottom' => (string) ($padding['bottom'] ?? ''), 'left' => (string) $side, 'isLinked' => false)) : array();
	}

	/**
	 * Container settings of a section background: Elementor's native layers. A gradient is the base layer (its first colour is
	 * `background_color`); otherwise `classic` with the colour and the image (centered, cover). An overlay is its own `classic`
	 * layer above the base with its image or colour, opacity, position, offsets, size and repeat.
	 *
	 * @param array $background ['color'? => '#rrggbb', 'image'? => ['id', 'url'], 'gradient'? => [type, from, to, angle|position], 'overlay'? => [image, color, opacity, position, offset, size, repeat]].
	 * @return array
	 */
	private static function background(array $background): array {
		if (!$background) return array();
		$overlay = self::overlay($background['overlay'] ?? array());
		if (isset($background['gradient'])) return self::gradient($background['gradient']) + $overlay;
		$image = isset($background['image']) ? array('background_image' => self::asset($background['image']), 'background_position' => 'center center', 'background_size' => 'cover') : array();
		return (isset($background['color']) || $image ? array('background_background' => 'classic') : array()) + (isset($background['color']) ? array('background_color' => $background['color']) : array()) + $image + $overlay;
	}

	/**
	 * Container settings of a section gradient: Elementor's gradient background, its two colours, the type and the angle in
	 * degrees (linear) or the position in Elementor's `y x` words (radial).
	 *
	 * @param array $gradient ['type'? => 'linear|radial', 'from' => '#rrggbb', 'to' => '#rrggbb', 'angle'? => 0-360, 'position'? => words].
	 * @return array
	 */
	private static function gradient(array $gradient): array {
		$radial = 'radial' === ($gradient['type'] ?? '');
		$ends   = array('background_background' => 'gradient', 'background_color' => (string) ($gradient['from'] ?? ''), 'background_color_b' => (string) ($gradient['to'] ?? ''), 'background_gradient_type' => $radial ? 'radial' : 'linear');
		return $ends + ($radial ? array('background_gradient_position' => self::words((string) ($gradient['position'] ?? ''))) : array('background_gradient_angle' => array('unit' => 'deg', 'size' => (int) ($gradient['angle'] ?? 180))));
	}

	/**
	 * Container settings of a section overlay: Elementor's `classic` overlay layer with its image or colour, its opacity, its
	 * position and its offsets in px (only a non-zero side), and its size and repeat from the engine's single defaults
	 * (`Section_Style::size()` / `repeat()`), so a layer behaves like the generated CSS; its `mobile` part as the native mobile settings.
	 *
	 * @param array $overlay ['image'? => ['id', 'url'] or a plugin path, 'color'? => '#rrggbb', 'opacity'? => 0-1, 'position'? => ['x', 'y'], 'offset'? => ['x', 'y'], 'size'? => 'cover|contain|auto', 'repeat'? => 'no-repeat|repeat', 'mobile'? => [image, position, size]].
	 * @return array
	 */
	private static function overlay(array $overlay): array {
		if (!$overlay) return array();
		$x = (int) ($overlay['offset']['x'] ?? 0);
		$y = (int) ($overlay['offset']['y'] ?? 0);
		return array('background_overlay_background' => 'classic')
			+ (isset($overlay['image']) ? array('background_overlay_image' => self::asset($overlay['image'])) : array())
			+ (isset($overlay['color']) ? array('background_overlay_color' => $overlay['color']) : array())
			+ array('background_overlay_opacity' => array('unit' => 'px', 'size' => (float) ($overlay['opacity'] ?? 1)), 'background_overlay_position' => self::position((array) ($overlay['position'] ?? array())))
			+ (0 === $x ? array() : array('background_overlay_xpos' => array('unit' => 'px', 'size' => $x)))
			+ (0 === $y ? array() : array('background_overlay_ypos' => array('unit' => 'px', 'size' => $y)))
			+ array('background_overlay_size' => Section_Style::size($overlay), 'background_overlay_repeat' => Section_Style::repeat($overlay))
			+ self::overlay_mobile((array) ($overlay['mobile'] ?? array()));
	}

	/**
	 * Elementor's mobile overlay settings of an overlay's `mobile` image, position and size (R41); none without it.
	 *
	 * @param array $mobile ['image'? => plugin path or pack URL, 'position'? => ['x', 'y'], 'size'? => 'cover|contain|auto'].
	 * @return array
	 */
	private static function overlay_mobile(array $mobile): array {
		return (isset($mobile['image']) ? array('background_overlay_image_mobile' => self::asset($mobile['image'])) : array())
			+ (isset($mobile['position']) ? array('background_overlay_position_mobile' => self::position((array) $mobile['position'])) : array())
			+ (isset($mobile['size']) ? array('background_overlay_size_mobile' => Section_Style::size($mobile)) : array());
	}

	/**
	 * Elementor's position words of an overlay position: `y x` (Elementor's order), each `center` when not set.
	 *
	 * @param array $position ['x'? => 'left|center|right', 'y'? => 'top|center|bottom'].
	 * @return string
	 */
	private static function position(array $position): string {
		return self::words(($position['y'] ?? '') . ' ' . ($position['x'] ?? ''));
	}

	/**
	 * Elementor's position words (`y x`) from CSS position words (`x y`), `center center` when a side is not given.
	 *
	 * @param string $position CSS position words.
	 * @return string
	 */
	private static function words(string $position): string {
		$x = 'center';
		$y = 'center';
		foreach (preg_split('/\s+/', trim($position)) ?: array() as $word) {
			if (in_array(strtolower($word), array('left', 'right'), true)) $x = strtolower($word);
			elseif (in_array(strtolower($word), array('top', 'bottom'), true)) $y = strtolower($word);
		}
		return $y . ' ' . $x;
	}

	/**
	 * An image as Elementor's background image: id, url and `source` library. A plugin path is imported through
	 * Attachments::asset(); an overlay image stays a path in layout data so its design hash is stable, so it is imported here.
	 *
	 * @param array|string $image Image `['id', 'url']`, or a plugin path.
	 * @return array
	 */
	private static function asset($image): array {
		return (is_array($image) ? array('id' => (int) ($image['id'] ?? 0), 'url' => (string) ($image['url'] ?? '')) : Attachments::asset((string) $image, true)) + array('source' => 'library');
	}

	/**
	 * Container settings of a section gap on a flex container: Elementor's gap in px, row and column as given, an absent side
	 * Elementor's default (GAP), since an empty side drops the rule. An inner cell container stacks its items, so it takes only the row side.
	 *
	 * @param array $gap     Section gap: 'row'? => px, 'column'? => px.
	 * @param bool  $rowOnly Only the row side, for an inner cell container.
	 * @return array
	 */
	private static function flex_gap(array $gap, bool $rowOnly = false): array {
		return $gap ? array('flex_gap' => array('unit' => 'px', 'row' => (string) ($gap['row'] ?? self::GAP), 'column' => (string) ($rowOnly ? self::GAP : $gap['column'] ?? self::GAP), 'isLinked' => false)) : array();
	}

	/**
	 * Container settings of a section gap on a grid container: Elementor's grid gaps in px, row and column as given, an absent
	 * side Elementor's default (GAP), since an empty side drops the rule.
	 *
	 * @param array $gap Section gap: 'row'? => px, 'column'? => px.
	 * @return array
	 */
	private static function grid_gaps(array $gap): array {
		return $gap ? array('grid_gaps' => array('unit' => 'px', 'row' => (string) ($gap['row'] ?? self::GAP), 'column' => (string) ($gap['column'] ?? self::GAP), 'isLinked' => false)) : array();
	}

	/**
	 * Column template of a new grid: equal columns as `repeat(count, 1fr)` as before widths existed; with column widths
	 * (Layouts::column_sizes()) the custom unit of the same Grid control, one `<width>fr` track per column and an empty track
	 * for what they leave of 100, so Elementor's Columns field shows the widths back as given ("33fr 67fr"). The track is the
	 * setting of a grid cell's width: a widget's `_element_custom_width` (its "Custom" option is `initial`) or a cell
	 * container's `width` in % would be a share of its own 1fr track, not of the row. fr shares the row after the column gaps,
	 * as core/columns shrinks Gutenberg's flex-basis widths.
	 *
	 * @param float[] $sizes Column widths in percent, [] for equal columns.
	 * @param int     $count Number of columns.
	 * @return array The `grid_columns_grid` setting.
	 */
	private static function tracks(array $sizes, int $count): array {
		$rest = 100 - array_sum($sizes);
		return $sizes ? array('unit' => 'custom', 'size' => implode(' ', array_map(static fn($size) => $size . 'fr', $rest >= 1 ? array(...$sizes, $rest) : $sizes))) : array('unit' => 'fr', 'size' => $count);
	}

	/**
	 * One grid cell: the stored cell wrapper filled with the items, else a single item, else an inner column container holding
	 * them, spaced by the section's row gap and its breakpoints.
	 *
	 * @param array      $items   Elements of the column.
	 * @param array|null $wrapper Stored cell at the same position, when the column count is unchanged.
	 * @param array      $section Section: 'gap'? => ['row'?, 'column'?], 'responsive'?.
	 * @return array Element.
	 */
	private static function cell(array $items, ?array $wrapper = null, array $section = array()): array {
		if ('container' === ($wrapper['elType'] ?? '')) return array_merge($wrapper, array('elements' => $items));
		return 1 === count($items) ? $items[0] : array('isInner' => true) + self::container(array('content_width' => 'full', 'flex_direction' => 'column') + self::flex_gap($section['gap'] ?? array(), true) + self::breakpoints($section, static fn(array $at) => self::flex_gap($at['gap'] ?? array(), true)), $items);
	}

	/**
	 * One item as an element. With an id it keeps the stored widget and its other settings (Advanced tab, motion): an unchanged
	 * value keeps its stored setting exactly, with its Global (`__globals__`); a changed one is written and its Global unset;
	 * a missing one is removed (the control default). The `_tablet`/`_mobile` settings of its responsive properties are the map's.
	 * A nested row is a new inner grid container (row()).
	 *
	 * @param array $item  Item: `component` and normalized `values`, and an id when stored; or `raw`, or a nested `row`.
	 * @param array $index Stored elements keyed by id.
	 * @return array|null Null when a raw id is not in the stored document.
	 */
	private static function item(array $item, array $index): ?array {
		if (isset($item['raw'])) return $index[$item['raw']['id']] ?? null;
		if (isset($item['row'])) return self::row($item['row'], $index);
		$element = $index[$item['id'] ?? ''] ?? null;
		if (!$element) return self::widget($item);
		$props    = self::props($item['component']);
		$settings = (array) ($element['settings'] ?? array());
		$old      = Schema::normalize($props, self::values($props, $settings));
		$new      = self::settings($props, $item['values']);
		foreach (array_keys($props) as $key) {
			if (array_key_exists($key, $item['values']) && $item['values'][$key] === $old[$key]) continue;
			if (array_key_exists($key, $new)) $settings[$key] = $new[$key];
			else unset($settings[$key]);
			unset($settings['__globals__'][$key]);
		}
		return array_merge($element, array('settings' => self::steps($item, $settings, $props)));
	}

	/**
	 * A nested row as a new inner grid container, written as a new multi-column section is: full width (no boxed inner box), its
	 * column template from its widths (tracks()), one row (ROWS, one column on mobile; the same template on mobile for `mobile`
	 * `row`), its grid gaps, and a cell per column (cell()).
	 *
	 * @param array $row   Nested row: 'gap'?, 'mobile'?, 'columns', 'widths'?.
	 * @param array $index Stored elements keyed by id.
	 * @return array Element.
	 */
	private static function row(array $row, array $index): array {
		$cells = array_map(static fn($column) => self::cell(array_values(array_filter(array_map(static fn($item) => self::item($item, $index), $column))), null, $row), $row['columns']);
		$tracks = self::tracks(Layouts::column_sizes($row), count($row['columns']));
		return array('isInner' => true) + self::container(array('content_width' => 'full', 'container_type' => 'grid', 'grid_columns_grid' => $tracks) + ('row' === ($row['mobile'] ?? 'stack') ? array('grid_columns_grid_mobile' => $tracks) : array()) + self::ROWS + self::grid_gaps($row['gap'] ?? array()), $cells);
	}

	/**
	 * Columns of a section container: a grid's 1 to 6 cells (a widget, or a container of items), or the children of any other container.
	 *
	 * @param array $element Top-level element.
	 * @return array|null Columns of items, or null when the element is not a section.
	 */
	private static function columns(array $element): ?array {
		$children = array_values($element['elements'] ?? array());
		if ('container' !== ($element['elType'] ?? '') || !$children) return null;
		if (!self::grid($element)) return array(self::items($children));
		$columns = array_map(static fn($cell) => self::items('container' === ($cell['elType'] ?? '') ? array_values($cell['elements'] ?? array()) : array($cell)), $children);
		return count($columns) > Layouts::MAX_COLUMNS || in_array(array(), $columns, true) ? null : $columns;
	}

	/**
	 * Items of a column: writable non-slot component widgets; any other element is raw.
	 *
	 * @param array $elements Elements of the column.
	 * @return array Items: ['id', 'component', 'values' (the normalized values it sets, a Global included, a responsive one as `{"base"?, "tablet"?, "mobile"?}`)] or ['raw' => …].
	 */
	private static function items(array $elements): array {
		$writable = Layouts::writable(Elementor::slug());
		return array_map(static function ($element) use ($writable) {
			$type = (string) ($element['widgetType'] ?? '');
			$name = 'widget' === ($element['elType'] ?? '') && str_starts_with($type, 'uniblocks-') ? substr($type, strlen('uniblocks-')) : '';
			if (!isset($writable[$name]) || !empty($writable[$name]['slot'])) return self::raw($element);
			$settings = (array) ($element['settings'] ?? array());
			$props    = self::props($name);
			return array('id' => (string) $element['id'], 'component' => $name, 'values' => Responsive::read(array_intersect_key(Schema::normalize($props, self::values($props, $settings)), $settings + (array) ($settings['__globals__'] ?? array())), $settings, $props, static fn($key, $breakpoint) => "{$key}_$breakpoint"));
		}, $elements);
	}

	/**
	 * An element as a raw element: its id, type (widget type, else element type) and element array.
	 *
	 * @param array $element Element.
	 * @return array
	 */
	private static function raw(array $element): array {
		return array('raw' => array('id' => (string) ($element['id'] ?? ''), 'type' => (string) ($element['widgetType'] ?? $element['elType'] ?? ''), 'content' => $element));
	}

	/**
	 * Whether a container is a grid.
	 *
	 * @param array $element Element.
	 * @return bool
	 */
	private static function grid(array $element): bool {
		return 'grid' === ($element['settings']['container_type'] ?? '');
	}

	/**
	 * Every element of a tree keyed by its id.
	 *
	 * @param array $elements Elements.
	 * @return array
	 */
	private static function index(array $elements): array {
		$index = array();
		foreach ($elements as $element) $index += array((string) ($element['id'] ?? '') => $element) + self::index($element['elements'] ?? array());
		return $index;
	}

	/**
	 * Every element type of a tree: [elType, widgetType or null] keyed by the widget type, else the element type.
	 *
	 * @param array $elements Elements.
	 * @return array
	 */
	private static function types(array $elements): array {
		$types = array();
		foreach ($elements as $element) $types += array((string) ($element['widgetType'] ?? $element['elType'] ?? '') => array((string) ($element['elType'] ?? ''), $element['widgetType'] ?? null)) + self::types($element['elements'] ?? array());
		return $types;
	}

	/**
	 * Properties of a component the Elementor widget shows.
	 *
	 * @param string $name Component name.
	 * @return array Property map.
	 */
	private static function props(string $name): array {
		return Features::for_builder(Layouts::writable(Elementor::slug())[$name]['properties'] ?? array(), Elementor::slug());
	}

	/**
	 * A container element.
	 *
	 * @param array $settings Container settings.
	 * @param array $elements Child elements.
	 * @return array
	 */
	private static function container(array $settings, array $elements): array {
		return array('id' => self::id(), 'elType' => 'container', 'settings' => $settings, 'elements' => $elements);
	}

	/**
	 * A new widget element of a component item. A slot item's children sit in its one locked inner Container, the child
	 * Elementor_Nested gives a new widget (slot_settings()).
	 *
	 * @param array $item Item: `component` and normalized `values`, and `children` for a slot component.
	 * @return array
	 */
	private static function widget(array $item): array {
		$definition = Registry::get($item['component']);
		$slot       = isset($item['children']) ? array(array('isInner' => true, 'isLocked' => true) + self::container(self::slot_settings($definition['title'] ?? $definition['name']), array_map(static fn($child) => self::widget($child), $item['children']))) : array();
		return array('id' => self::id(), 'elType' => 'widget', 'widgetType' => 'uniblocks-' . $item['component'], 'settings' => self::settings($definition['properties'], $item['values']) + self::steps($item), 'elements' => $slot);
	}

	/**
	 * Settings of the one Container of a slot widget (Elementor_Nested): titled as the widget, full width (no `.e-con-inner`).
	 *
	 * @param string $title Widget title.
	 * @return array
	 */
	public static function slot_settings(string $title): array {
		return array('_title' => $title, 'content_width' => 'full');
	}

	/**
	 * Turn raw values into the settings the Elementor controls store: booleans as `yes` or '', links with `is_external`, repeater rows with an `_id`.
	 *
	 * @param array $properties Property map.
	 * @param array $values     Raw values keyed by property name.
	 * @return array
	 */
	private static function settings(array $properties, array $values): array {
		foreach ($values as $key => $value) $values[$key] = match ($properties[$key]['type']) {
			'boolean'  => $value ? 'yes' : '',
			'link'     => array('url' => $value['url'] ?? '', 'is_external' => empty($value['newTab']) ? '' : 'on', 'nofollow' => empty($value['nofollow']) ? '' : 'on', 'custom_attributes' => ''),
			'repeater' => array_map(static fn($row) => array('_id' => self::id()) + self::settings($properties[$key]['fields'], $row), (array) $value),
			default    => $value,
		};
		return $values;
	}

	/**
	 * Element id, as Elementor generates them.
	 *
	 * @return string
	 */
	private static function id(): string {
		return \Elementor\Utils::generate_random_string();
	}
}
