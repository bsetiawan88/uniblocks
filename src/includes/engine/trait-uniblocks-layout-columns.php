<?php
/**
 * Columns of a layout section: a column is a list of items, or `{"width"?: %, "items": [...]}` whose width is one of
 * Layouts::COLUMN_WIDTHS. The walks over the items of every column (names(), ids()) read both forms. Beside its items a
 * column may hold a nested row, `{"row": {"columns": [...], "gap"?: {"row"?: px, "column"?: px}, "mobile"?: "row|stack"}}`: columns of
 * the same forms and rules that hold items only (one level deep), a gap of one value per side, and `mobile` `row` to keep its
 * columns side by side on phones (`stack`, every builder's default, when unset).
 *
 * Data only, used by Layouts: Layouts::sections() gives each section its plain columns and, when a column sets a width,
 * `widths` keyed by column index, which the adapters write; a nested row gets the same (`['row' => ['gap'?, 'mobile'?, 'columns', 'widths'?]]`).
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Column methods of Layouts.
 */
trait Layout_Columns {

	/**
	 * Width of every column of a section in percent, in column order: its width, or an equal share of what the columns that
	 * set one leave. [] when no column sets a width, so a writer keeps its equal columns exactly as before widths existed.
	 *
	 * @param array $section Section from sections(), with its optional `widths`.
	 * @return float[]
	 */
	public static function column_sizes(array $section): array {
		$widths = $section['widths'] ?? array();
		if (!$widths) return array();
		$count = count($section['columns']);
		$rest  = $count > count($widths) ? round((100 - array_sum($widths)) / ($count - count($widths)), 2) : 0;
		return array_map(static fn($index) => (float) ($section['widths'][$index] ?? $rest), range(0, $count - 1));
	}

	/**
	 * Items of a column of either form.
	 *
	 * @param mixed $column A list of items or `{"width"?, "items"}`.
	 * @return array
	 */
	private static function column_items($column): array {
		return array_values((array) $column) === (array) $column ? (array) $column : (array) ($column['items'] ?? array());
	}

	/**
	 * Normalized columns of a section or nested row: each column its normalized items (a nested row its gap and its own
	 * normalized columns), and `widths` (index => %) of the columns that set one.
	 *
	 * @param array $columns Columns of a valid section.
	 * @param bool  $import  Import a plugin image not in the media library yet.
	 * @return array ['columns' => [[item() or ['row' => ['gap'?, 'mobile'?, 'columns', 'widths'?]]]], 'widths'? => [index => %]].
	 */
	private static function columns(array $columns, bool $import): array {
		$widths = array_filter(array_map(static fn($column) => array_values($column) === $column ? null : $column['width'] ?? null, $columns), static fn($width) => null !== $width);
		return array('columns' => array_map(static fn($column) => array_map(static fn($item) => isset($item['row']) ? array('row' => array_intersect_key($item['row'], array('gap' => 0, 'mobile' => 0)) + self::columns($item['row']['columns'], $import)) : self::item($item, $import), self::column_items($column)), $columns)) + ($widths ? array('widths' => $widths) : array());
	}

	/**
	 * Explain why the columns of a section are invalid: each a non-empty list of items, or an object of `items` (a non-empty
	 * list) and an optional `width` from COLUMN_WIDTHS; the widths add up to at most 100, less when a column sets none.
	 *
	 * @param array $columns Columns of a section.
	 * @return string Plain text, or '' when their form is valid (the items are checked by section_error()).
	 */
	private static function columns_error(array $columns): string {
		$widths = array();
		foreach ($columns as $column) {
			if (!is_array($column) || !$column) return 'a column needs at least one item';
			if (array_values($column) === $column) continue;
			if ($unknown = array_diff_key($column, array('width' => 0, 'items' => 0))) return sprintf('a column has no option %s: it is a list of items or {"width"?: %%, "items": [...]}', json_encode((string) key($unknown)));
			if (!is_array($column['items'] ?? null) || !$column['items'] || array_values($column['items']) !== $column['items']) return 'a column object needs "items": a list of at least one item';
			if (array_key_exists('width', $column) && !in_array($column['width'], self::COLUMN_WIDTHS, true)) return sprintf('the column width %s is not one of %s (%%)', json_encode($column['width']), implode(', ', self::COLUMN_WIDTHS));
			if (isset($column['width'])) $widths[] = $column['width'];
		}
		$sum = array_sum($widths);
		return $sum > 100 || ($widths && $sum >= 100 && count($widths) < count($columns)) ? sprintf('the column widths of a section add up to %d: at most 100, and less than 100 when a column sets none', $sum) : '';
	}

	/**
	 * Explain why the columns of a section or nested row cannot be written: their form (columns_error()), then each entry: a
	 * nested row (row_error(); not inside a nested row), a raw item of a page, or an item (item_error() and, on a page, its id).
	 *
	 * @param array         $columns Columns.
	 * @param string        $slug    Builder slug of a page.
	 * @param \Closure|null $ref     Id check of a page (id, kind) => error; null for a shipped layout.
	 * @param bool          $nested  Whether the columns are a nested row's.
	 * @return string Plain text, or '' when they are valid.
	 */
	private static function cells_error(array $columns, string $slug, ?\Closure $ref, bool $nested = false): string {
		if ($error = self::columns_error($columns)) return $error;
		foreach ($columns as $column) foreach (self::column_items($column) as $item) {
			if (is_array($item) && array_key_exists('row', $item)) $error = $nested ? 'a nested row holds items, not another row' : self::row_error($item, $slug, $ref);
			elseif ($ref && isset($item['raw'])) $error = $ref($item['raw']['id'] ?? null, 'raw item');
			else $error = self::item_error($item, (bool) $ref, $slug) ?: ($ref ? $ref($item['id'] ?? null, $item['component'] . ' item') : '');
			if ($error) return $error;
		}
		return '';
	}

	/**
	 * Explain why a nested row cannot be written: `{"row": {"columns": [...], "gap"?: {"row"?: px, "column"?: px}, "mobile"?: "row|stack"}}`
	 * and no other key, 1 to MAX_COLUMNS columns in a list, a gap as a section gap without breakpoints, `mobile` one of STACKS, its columns
	 * as a section's holding items only.
	 *
	 * @param array         $entry Column entry with `row`.
	 * @param string        $slug  Builder slug of a page.
	 * @param \Closure|null $ref   Id check of a page.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function row_error(array $entry, string $slug, ?\Closure $ref): string {
		$row = $entry['row'];
		if (1 !== count($entry) || !is_array($row) || array_diff_key($row, array('columns' => 0, 'gap' => 0, 'mobile' => 0))) return 'a nested row is {"row": {"columns": [...], "gap"?: {"row"?: px, "column"?: px}, "mobile"?: "row|stack"}}';
		if (array_key_exists('mobile', $row) && !in_array($row['mobile'], self::STACKS, true)) return 'a nested row\'s mobile is one of "' . implode('", "', self::STACKS) . '"';
		if (!is_array($row['columns'] ?? null) || !$row['columns'] || array_values($row['columns']) !== $row['columns'] || count($row['columns']) > self::MAX_COLUMNS) return 'a nested row needs 1 to ' . self::MAX_COLUMNS . ' columns';
		if (array_key_exists('gap', $row) && ($error = self::gap_error($row['gap']) ?: (array_filter($row['gap'], 'is_array') ? 'a nested row gap is a whole number of px per side, without breakpoints' : ''))) return $error;
		return self::cells_error($row['columns'], $slug, $ref, true);
	}

	/**
	 * Kind of every id of a stored page: `section`, `raw section`, `raw item` or `<component> item`.
	 *
	 * @param array $sections Sections from an adapter's read().
	 * @return array Kind keyed by id.
	 */
	private static function ids(array $sections): array {
		$ids = array();
		foreach ($sections as $section) {
			$ids[$section['raw']['id'] ?? $section['id'] ?? ''] = isset($section['raw']) ? 'raw section' : 'section';
			foreach ($section['columns'] ?? array() as $column) foreach (self::column_items($column) as $item) $ids[$item['raw']['id'] ?? $item['id'] ?? ''] = isset($item['raw']) ? 'raw item' : "{$item['component']} item";
		}
		unset($ids['']);
		return $ids;
	}

	/**
	 * Names of the components a layout uses, those of its nested rows included.
	 *
	 * @param array $layout Valid layout.
	 * @return string[]
	 */
	private static function names(array $layout): array {
		$names = array();
		$walk  = static function (array $columns) use (&$walk, &$names): void {
			foreach ($columns as $column) foreach (self::column_items($column) as $item) {
				if (isset($item['row'])) $walk($item['row']['columns']);
				else array_push($names, $item['component'], ...array_column($item['children'] ?? array(), 'component'));
			}
		};
		foreach ($layout['sections'] as $section) $walk($section['columns']);
		return array_values(array_unique($names));
	}
}
