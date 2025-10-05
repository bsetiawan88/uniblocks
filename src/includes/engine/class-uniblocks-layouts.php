<?php
/**
 * Page layouts: ready-made sections of components, shipped as JSON in `layouts/`.
 *
 * Data only: it loads, validates and normalizes a layout. Each builder
 * adapter writes the result in its own storage.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static layout catalog.
 */
class Layouts {
	use Layout_Catalog, Layout_Columns, Layout_Values;

	/**
	 * Property types a layout may not set: they name site objects, or need a builder-specific value. A component's own
	 * `color` property (not a feature's) is the exception: a layout sets it as a hex color with six digits (COLOR).
	 * A `gallery` is a list of layout images (Layout_Values::gallery_error()).
	 *
	 * @var string[]
	 */
	const BANNED = array('media', 'product', 'pick', 'color', 'code');

	/**
	 * A plugin image a layout may use: a file under `assets/layouts/` (an item's `image` value, a section's background image).
	 * An asset of the remote pack is the other accepted form, checked at runtime by asset_url().
	 *
	 * @var string
	 */
	const ASSET = '#^assets/layouts/[a-z0-9_-]+(?:/[a-z0-9_-]+)*\.(?:svg|png|jpe?g|webp|gif)$#i';

	/**
	 * A section background color or an item color value: hex with six digits.
	 *
	 * @var string
	 */
	const COLOR = '/^#[0-9a-f]{6}$/i';

	/**
	 * Section widths: `full` (the default, as layouts rendered before widths existed) spans the page (full bleed), `boxed` keeps the section
	 * in the content width, `wide` spans the page with its content centered in its own size (WIDE px unless its width object sets one).
	 *
	 * @var string[]
	 */
	const WIDTHS = array('boxed', 'full', 'wide');

	/**
	 * Content width of a `wide` section, in px.
	 *
	 * @var int
	 */
	const WIDE = 1220;

	/**
	 * Content widths a section's width object may set, in px.
	 *
	 * @var int[]
	 */
	const WIDE_SIZES = array(1180, 1220, 1280, 1440);

	/**
	 * Side padding of a `wide` section's content, in px: its content box is exactly its size wide (WIDE) from a viewport of
	 * size + 2 × SIDE (1260 px) up, and SIDE from the screen edge below, in every builder (theme root padding never shrinks it).
	 * A width object sets its own side from SIDES.
	 *
	 * @var int
	 */
	const SIDE = 20;

	/**
	 * Side paddings a section's width object may set, in px (17 and 24 for hand-authored layouts, R41).
	 *
	 * @var int[]
	 */
	const SIDES = array(17, 20, 24, 30, 40);

	/**
	 * Theme chrome of a page created from a layout (`"chrome"`): `theme` (the default) keeps the theme's header, footer and
	 * title, `none` creates the page without them (each adapter's canvas).
	 *
	 * @var string[]
	 */
	const CHROMES = array('theme', 'none');

	/**
	 * Breakpoints of a responsive value, as the `max-width` in px of the media queries the engine prints (Gutenberg), widest first.
	 *
	 * @var int[]
	 */
	const BREAKPOINTS = array('tablet' => 1024, 'mobile' => 767);

	/**
	 * Keys of a responsive value `{"base"?, "tablet"?, "mobile"?}`.
	 *
	 * @var array
	 */
	const STEPS = array('base' => 0, 'tablet' => 0, 'mobile' => 0);

	/**
	 * Property types whose value is an object or a list by nature, so it is never read as a responsive value.
	 *
	 * @var string[]
	 */
	const OBJECTS = array('repeater', 'gallery', 'link', 'image', 'media', 'product', 'pick');

	/**
	 * Top and bottom padding a section may set, in px.
	 *
	 * @var int[]
	 */
	const PADDING = array(0, 16, 20, 24, 30, 40, 50, 60, 70, 80, 100, 120, 160, 180);

	/**
	 * Keys a section may set besides its columns.
	 *
	 * @var string[]
	 */
	const SECTION_KEYS = array('background', 'width', 'padding', 'gap', 'stack', 'minHeight', 'verticalAlign', 'flush');

	/**
	 * Values of a section's `stack`: its columns side by side (`row`, the default) or one below the other (`stack`).
	 *
	 * @var string[]
	 */
	const STACKS = array('row', 'stack');

	/**
	 * Values of a section's `verticalAlign`: where its content sits in its min height and its columns beside each other (`top`, the default).
	 *
	 * @var string[]
	 */
	const VERTICAL_ALIGNS = array('top', 'center', 'bottom');

	/**
	 * Largest `minHeight` of a section, in px (a whole number from 0).
	 *
	 * @var int
	 */
	const MIN_HEIGHT = 2000;

	/**
	 * Widths a column object `{"width": %, "items": [...]}` may set, in percent of the row (Layout_Columns).
	 *
	 * @var int[]
	 */
	const COLUMN_WIDTHS = array(20, 25, 30, 33, 40, 50, 60, 67, 70, 75, 80);

	/**
	 * Most columns of a section (and of a row a reader reads back as one): the most core/columns offers in its editor.
	 *
	 * @var int
	 */
	const MAX_COLUMNS = 6;

	/**
	 * Post types a query component of a layout may show (`postType`): those of every site, so a layout shows the site's own posts.
	 *
	 * @var string[]
	 */
	const QUERY_POST_TYPES = array('post', 'page');

	/**
	 * Taxonomies a query component of a layout may name (a `pick` of `taxonomies`, '' its default): those of every site.
	 *
	 * @var string[]
	 */
	const QUERY_TAXONOMIES = array('category', 'post_tag');

	/**
	 * Most sections in one layout.
	 *
	 * @var int
	 */
	const MAX_SECTIONS = 60;

	/**
	 * Most children of a slot item.
	 *
	 * @var int
	 */
	const MAX_CHILDREN = 12;

	/**
	 * Most images of a gallery value in a layout: each is imported once on a site (a pack asset is a request of up to 8 MB).
	 *
	 * @var int
	 */
	const MAX_GALLERY = 24;

	/**
	 * Layouts keyed by name, or null before the first read.
	 *
	 * @var array|null
	 */
	private static $layouts = null;

	/**
	 * Retrieve every valid layout.
	 *
	 * @return array Layouts keyed by name, each with `components` (the names it uses).
	 */
	public static function all(): array {
		if (null !== self::$layouts) return self::$layouts;
		self::$layouts = array();
		foreach (glob(UNIBLOCKS_PATH . 'layouts/*.json') ?: array() as $file) {
			$name   = basename($file, '.json');
			$layout = json_decode((string) file_get_contents($file), true);
			$error  = self::error($layout, $name);
			if ($error) _doing_it_wrong(__CLASS__ . '::all', sprintf('Layout "%s": %s.', $name, $error), UNIBLOCKS_VERSION);
			else self::$layouts[$name] = $layout + array('components' => self::names($layout));
		}
		return self::$layouts;
	}

	/**
	 * Retrieve the layouts a builder can write: every component is writable for it.
	 *
	 * @param string $slug Builder slug.
	 * @return array Layouts keyed by name.
	 */
	public static function for_builder(string $slug): array {
		$writable = self::writable($slug);
		return array_filter(self::all(), static fn($layout) => !array_diff_key(array_flip($layout['components']), $writable));
	}

	/**
	 * Resolved width of a section: its type and, for a `wide` one, the content size and side padding in px. The single
	 * source the three adapters read, so their writers cannot drift.
	 *
	 * The string form (`"full"`, `"boxed"`, `"wide"`) and an object without `size` / `side` keep today's WIDE and SIDE.
	 *
	 * @param array $section Section with its optional `width`: a string or `["type" => "wide", "size"? => px, "side"? => px]`.
	 * @return array ['type' => 'boxed|full|wide', 'size' => int, 'side' => int].
	 */
	public static function width(array $section): array {
		$width = $section['width'] ?? 'full';
		$wide  = is_array($width) ? $width : array('type' => $width);
		return array('type' => (string) ($wide['type'] ?? 'full'), 'size' => (int) ($wide['size'] ?? self::WIDE), 'side' => (int) ($wide['side'] ?? self::SIDE));
	}

	/**
	 * Default base URL of the remote pack; empty, so no site requests it unless the filter
	 * `uniblocks_catalog_base` sets one (the templates bucket, version folder included); '' disables the pack.
	 */
	const CATALOG_BASE = '';

	/**
	 * Base URL of the remote pack ending in a slash; '' when the site disables it.
	 *
	 * @return string
	 */
	public static function catalog_base(): string {
		$base = trim((string) apply_filters('uniblocks_catalog_base', self::CATALOG_BASE));
		return '' === $base ? '' : rtrim($base, '/') . '/';
	}

	/**
	 * Hosts a pack asset may come from: the host of the catalog base, then the hosts of the filter `uniblocks_asset_hosts`,
	 * in lower case and without empties.
	 *
	 * @return string[]
	 */
	public static function asset_hosts(): array {
		$base  = parse_url(self::catalog_base(), PHP_URL_HOST);
		$hosts = array_merge($base ? array($base) : array(), (array) apply_filters('uniblocks_asset_hosts', array()));
		return array_values(array_unique(array_filter(array_map(static fn($host): string => is_string($host) ? strtolower(trim($host)) : '', $hosts))));
	}

	/**
	 * Whether a URL is an asset of the remote pack: `https://<asset host><base path>assets/<2 hex>/<40 hex>.<ext>`, an image
	 * under the path of the catalog base, with no port, login, query or fragment. False without an https catalog base.
	 *
	 * @param string $url URL of a layout image.
	 * @return bool
	 */
	public static function asset_url(string $url): bool {
		$base = parse_url(self::catalog_base());
		$part = is_array($base) && 'https' === strtolower($base['scheme'] ?? '') ? parse_url($url) : false;
		return is_array($part) && 'https' === strtolower($part['scheme'] ?? '') && in_array(strtolower($part['host'] ?? ''), self::asset_hosts(), true) && !array_intersect_key($part, array('port' => 0, 'user' => 0, 'pass' => 0, 'query' => 0, 'fragment' => 0)) && 1 === preg_match('#^' . preg_quote(rtrim($base['path'] ?? '', '/') . '/', '#') . 'assets/[0-9a-f]{2}/[0-9a-f]{40}\.(?:svg|png|jpe?g|webp|gif)$#', $part['path'] ?? '');
	}

	/**
	 * Components a builder can write: enabled for it; slot components only while
	 * the filter `uniblocks_layout_slots` (true, builder slug) says the builder can store child elements.
	 *
	 * @param string $slug Builder slug.
	 * @return array Definitions keyed by component name.
	 */
	public static function writable(string $slug): array {
		$writable = Registry::for_builder($slug);
		return apply_filters('uniblocks_layout_slots', true, $slug) ? $writable : array_filter($writable, static fn($definition) => empty($definition['slot']));
	}

	/**
	 * Sections of a layout or page with each item's values normalized; only the keys an item sets are kept.
	 * A page's `id` of a section or item and its `raw` sections and items are carried through untouched. A column object
	 * `{"width"?, "items"}` becomes its plain list of items, its width kept in the section's `widths` (Layout_Columns).
	 * A layout image without an id (a plugin image whose URL is an `assets/layouts/` path, a section background image, or an
	 * asset of the remote pack, asset_url()) becomes its media library attachment through Attachments::asset(). A section overlay
	 * image KEEPS the path or URL the layout wrote: its design hash is derived from it, so the same design gets one class in a
	 * page and in a block pattern.
	 *
	 * @param array $layout Layout from all() or for_builder(), or `['sections' => …]` of a page checked by page_error().
	 * @param bool  $import Import an image not in the media library yet (a pack asset is requested then); false keeps its plugin URL or pack URL with id 0 (block patterns).
	 * @return array [ ['id'?, 'width'? => 'boxed|full|wide' or ['type' => 'wide', 'size' => px, 'side' => px], 'padding'? => ['top'?, 'bottom'?], 'gap'? => ['row'?, 'column'?], 'stack'? => 'row|stack', 'minHeight'? => px, 'verticalAlign'? => 'top|center|bottom', 'responsive'? => options(), 'background'? => ['color'?, 'image'? => ['id', 'url'], 'overlay'? => ['image'? => 'assets/layouts/…' or a pack URL]], 'columns' => [ [ item() ] ], 'widths'? => [column index => % (COLUMN_WIDTHS), only the columns that set one] ] | ['raw' => …] ]
	 */
	public static function sections(array $layout, bool $import = true): array {
		$background = static fn(array $bg) => isset($bg['image']) ? array('image' => Attachments::asset($bg['image'], $import)) + $bg : $bg;
		return array_map(static fn($section) => isset($section['raw']) ? $section : self::options($section) +(isset($section['background']) ? array('background' => $background($section['background'])) : array()) + self::columns($section['columns'], $import), $layout['sections']);
	}

	/**
	 * A section's options with their responsive values split out: `width.side`, `padding`, `gap`, `stack` and `minHeight` keep the base values the
	 * adapters read (a stack without a base is `row`, a min height without one is left out), and `responsive` keeps the breakpoints beside them, keyed by option (`side`, `padding`, `gap`, `stack`, `min`).
	 *
	 * @param array $section Section of a valid layout or page.
	 * @return array The section's `id`, `width`, `padding`, `gap`, `stack`, `minHeight`, `verticalAlign`, `flush` and `responsive` (only when a breakpoint is set).
	 */
	private static function options(array $section): array {
		$options    = array_intersect_key($section, array('id' => 0, 'width' => 0, 'padding' => 0, 'gap' => 0, 'stack' => 0, 'minHeight' => 0, 'verticalAlign' => 0, 'flush' => 0));
		$responsive = array();
		foreach (array('padding', 'gap') as $key) if (isset($section[$key])) {
			[$options[$key], $steps] = self::sides($section[$key]);
			if ($steps) $responsive[$key] = $steps;
		}
		if (isset($section['width']['side'])) {
			[$options['width']['side'], $steps] = self::split($section['width']['side']);
			if ($steps) $responsive['side'] = $steps;
		}
		if (isset($section['stack'])) {
			[$options['stack'], $steps] = self::split($section['stack'], 'row');
			if ($steps) $responsive['stack'] = $steps;
		}
		if (isset($section['minHeight'])) {
			[$options['minHeight'], $steps] = self::split($section['minHeight']);
			if (null === $options['minHeight']) unset($options['minHeight']);
			if ($steps) $responsive['min'] = $steps;
		}
		return $options + ($responsive ? array('responsive' => $responsive) : array());
	}

	/**
	 * Base values of a group of sides (`padding`, `gap`) and their breakpoints, keyed by breakpoint, then side.
	 *
	 * @param array $group Sides, each a number or a responsive value.
	 * @return array [base sides, breakpoint => [side => px]].
	 */
	private static function sides(array $group): array {
		$base  = array();
		$steps = array();
		foreach ($group as $side => $value) {
			[$one, $map] = self::split($value);
			if (null !== $one) $base[$side] = $one;
			foreach ($map as $breakpoint => $px) $steps[$breakpoint][$side] = $px;
		}
		return array($base, $steps);
	}

	/**
	 * Base value and breakpoints of one section side, width side or stack; a plain value has none.
	 *
	 * @param mixed $value   Value or `{"base"?, "tablet"?, "mobile"?}`.
	 * @param mixed $default Base when the object sets none, the value a breakpoint is compared with first.
	 * @return array [base, breakpoint => value].
	 */
	private static function split($value, $default = null): array {
		return is_array($value) ? array($value['base'] ?? $default, Schema::breakpoints($value, static fn($one) => $one ?? $default)) : array($value, array());
	}

	/**
	 * One normalized item: its values normalized (only the keys it sets), and a slot item's children likewise.
	 *
	 * @param array $item   Valid item, or `raw`.
	 * @param bool  $import Import a plugin image not in the media library yet.
	 * @return array ['id'?, 'component', 'values', 'responsive'? => ['prop' => ['tablet'?, 'mobile'?]], 'children'? => [ ['component', 'values'] ]] or ['raw' => …].
	 */
	private static function item(array $item, bool $import): array {
		if (isset($item['raw'])) return $item;
		$props  = Registry::get($item['component'])['properties'];
		$values = $item['values'];
		$steps  = array();
		foreach ($values as $key => $value) if (is_array($value) && 'number' === ($props[$key]['type'] ?? null)) {
			$steps[$key]  = Schema::responsive($props[$key], $value);
			$values[$key] = $value['base'] ?? null;
		}
		$responsive = array_filter($steps);
		return array_intersect_key($item, array('id' => 0)) + array('component' => $item['component'], 'values' => array_intersect_key(Schema::normalize($props, self::assets($props, $values, $import)), $item['values'])) + ($responsive ? array('responsive' => $responsive) : array()) + (isset($item['children']) ? array('children' => array_map(static fn($child) => self::item($child, $import), $item['children'])) : array());
	}

	/**
	 * Explain why a layout is invalid.
	 *
	 * @param mixed  $layout Decoded layout file.
	 * @param string $name   File name without extension.
	 * @return string Plain text, or '' when the layout is valid.
	 */
	public static function error($layout, string $name): string {
		if (!is_array($layout) || ($layout['name'] ?? null) !== $name || !preg_match(Registry::NAME, $name)) return 'the name must match the file name';
		if (!is_string($layout['title'] ?? null) || '' === $layout['title']) return 'a title is required';
		if (array_key_exists('chrome', $layout) && !in_array($layout['chrome'], self::CHROMES, true)) return sprintf('the chrome %s is not one of "%s"', json_encode($layout['chrome']), implode('", "', self::CHROMES));
		if (array_key_exists('fonts', $layout) && ($error = Fonts::error($layout['fonts']))) return $error;
		if (!is_array($layout['sections'] ?? null) || !$layout['sections'] || count($layout['sections']) > self::MAX_SECTIONS) return 'sections must hold 1 to ' . self::MAX_SECTIONS . ' sections';
		foreach ($layout['sections'] as $section) if ($error = self::section_error($section)) return $error;
		return '';
	}

	/**
	 * Explain why the sections of a page cannot be written in a builder.
	 *
	 * Unlike a shipped layout a page may set every property type and style (`cssVar`) value, any query value of its site,
	 * hold any number of sections, and keep `raw` sections and items. Ids must name an element of the stored page
	 * of the same kind, each once: a section id a stored section, an item id a stored item of the same component,
	 * a raw id a stored raw element of the same level.
	 *
	 * @param array  $sections Sections of the page.
	 * @param string $slug     Builder slug.
	 * @param array  $stored   Sections of the stored page, as the adapter's read() gives them; [] for a new page.
	 * @return string Plain text, or '' when the sections are valid.
	 */
	public static function page_error(array $sections, string $slug, array $stored = array()): string {
		$known = self::ids($stored);
		$seen  = array();
		$ref   = static function ($id, string $kind) use ($known, &$seen): string {
			if (str_starts_with($kind, 'raw') && !is_string($id)) return sprintf('a %s must be {"raw": {"id": "<stored id>"}}', $kind);
			if (null === $id) return '';
			if (!is_string($id) || ($known[$id] ?? '') !== $kind) return sprintf('%s is not the id of a stored %s', json_encode($id), $kind);
			if (isset($seen[$id])) return sprintf('id "%s" is used more than once', $id);
			$seen[$id] = true;
			return '';
		};
		if (array_values($sections) !== $sections) return 'sections must be a list';
		foreach ($sections as $section) if ($error = self::section_error($section, $slug, $ref)) return $error;
		return '';
	}

	/**
	 * Explain why one section cannot be written.
	 *
	 * @param mixed         $section Section: `columns`, and on a page `id`, or `raw`.
	 * @param string        $slug    Builder slug of a page.
	 * @param \Closure|null $ref     Id check of a page (id, kind) => error; null for a shipped layout.
	 * @return string Plain text, or '' when the section is valid.
	 */
	private static function section_error($section, string $slug = '', ?\Closure $ref = null): string {
		if (!is_array($section)) return 'a section must be an object';
		if ($ref && isset($section['raw'])) return $ref($section['raw']['id'] ?? null, 'raw section');
		if ($ref && ($error = $ref($section['id'] ?? null, 'section'))) return $error;
		if ($error = self::options_error($section)) return $error;
		if (!is_array($section['columns'] ?? null) || !$section['columns'] || count($section['columns']) > self::MAX_COLUMNS) return 'a section needs 1 to ' . self::MAX_COLUMNS . ' columns';
		return self::cells_error($section['columns'], $slug, $ref);
	}

	/**
	 * Explain why one item cannot be written. A shipped layout sets no BANNED type and no style (`cssVar`) number unless
	 * the property lists `presets` and the value is one of them; a component's own color property only as a hex color with
	 * six digits or as empty (its default). Every row of a repeater property is checked by the same rules. A slot component
	 * needs `children`, 1 to MAX_CHILDREN items checked by the same rules, each neither a slot nor a query component and
	 * without an id; no other component may set `children`.
	 *
	 * @param mixed  $item  Item: `component` and `values`, and `children` for a slot component.
	 * @param bool   $page  Whether the item is on a page: any property of the builder, writable components only.
	 * @param string $slug  Builder slug of a page.
	 * @param bool   $child Whether the item is a child of a slot item.
	 * @return string Plain text, or '' when the item is valid.
	 */
	private static function item_error($item, bool $page = false, string $slug = '', bool $child = false): string {
		$definition = is_string($item['component'] ?? null) ? Registry::get($item['component']) : null;
		if (!$definition) return 'unknown component ' . json_encode($item['component'] ?? null);
		$name = $definition['name'];
		$slot = !empty($definition['slot']);
		if ($child && ($slot || !empty($definition['query']) || isset($item['id']))) return sprintf('"%s" cannot be a child of a slot component: a child is a component without an id that is neither a slot nor a query component', $name);
		if ($page && !isset(self::writable($slug)[$name])) return sprintf('"%s" is not enabled for %s', $name, $slug);
		if (!is_array($item['values'] ?? null)) return sprintf('"%s" needs a values object', $name);
		if (!$slot && array_key_exists('children', $item)) return sprintf('"%s" is not a slot component: it cannot have children', $name);
		if ($slot && (!is_array($item['children'] ?? null) || !$item['children'] || array_values($item['children']) !== $item['children'] || count($item['children']) > self::MAX_CHILDREN)) return sprintf('"%s" needs "children": a list of 1 to %d items', $name, self::MAX_CHILDREN);
		$properties = $page ? Features::for_builder($definition['properties'], $slug) : $definition['properties'];
		if ($error = self::fields_error($properties, $item['values'], $page, $name)) return $error;
		foreach ($slot ? $item['children'] : array() as $one) if ($error = self::item_error($one, $page, $slug, true)) return $error;
		return '';
	}

	/**
	 * Explain why a section value that may be responsive is invalid: one value, or `{"base"?, "tablet"?, "mobile"?}` with at
	 * least one of them, each value accepted by $ok.
	 *
	 * @param mixed    $value Section side or width side.
	 * @param string   $label Which value, for the message.
	 * @param callable $ok    Accepts one value (bool).
	 * @param string   $hint  What a value may be, for the message.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function steps_error($value, string $label, callable $ok, string $hint): string {
		if (is_array($value) && (!$value || array_diff_key($value, self::STEPS))) return sprintf('%s needs {"base"?, "tablet"?, "mobile"?} with at least one of base, tablet or mobile', $label);
		foreach (is_array($value) ? $value : array($value) as $one) if (!$ok($one)) return sprintf('%s %s is not %s', $label, json_encode($one), $hint);
		return '';
	}

	/**
	 * Explain why the options of a section are invalid: no key but `id`, `columns` and SECTION_KEYS; those only on a new
	 * section (a stored one keeps its own, and the `responsive` map a reader gives it is read-only); `width` one of WIDTHS or a wide object from WIDE_SIZES and SIDES;
	 * `padding` `{"top"?: px, "bottom"?: px}` from PADDING; `gap` `{"row"?: px, "column"?: px}` from 0 to 200; `stack` one of STACKS; `minHeight` a whole px from 0 to MIN_HEIGHT; `verticalAlign` one of VERTICAL_ALIGNS (no breakpoints); `flush` a boolean.
	 *
	 * @param array $section Section.
	 * @return string Plain text, or '' when they are valid.
	 */
	private static function options_error(array $section): string {
		if (isset($section['id']) && array_key_exists('responsive', $section)) return 'a stored section keeps its own responsive values: leave "responsive" out (it is read-only)';
		if ($unknown = array_diff_key($section, array_flip(array('id', 'columns', ...self::SECTION_KEYS)))) return sprintf('a section has no option %s: it may set %s', json_encode((string) key($unknown)), '"' . implode('", "', self::SECTION_KEYS) . '"');
		foreach (self::SECTION_KEYS as $key) if (isset($section['id']) && array_key_exists($key, $section)) return sprintf('a stored section keeps its own %1$s: set "%1$s" only on a new section', $key);
		if (array_key_exists('width', $section) && ($error = self::width_error($section['width']))) return $error;
		if (array_key_exists('padding', $section) && ($error = self::padding_error($section['padding']))) return $error;
		if (array_key_exists('gap', $section) && ($error = self::gap_error($section['gap']))) return $error;
		if (array_key_exists('stack', $section) && ($error = self::steps_error($section['stack'], 'the section stack', static fn($one) => in_array($one, self::STACKS, true), 'one of "' . implode('", "', self::STACKS) . '"'))) return $error;
		if (array_key_exists('minHeight', $section) && ($error = self::steps_error($section['minHeight'], 'the section min height', static fn($one) => is_int($one) && $one >= 0 && $one <= self::MIN_HEIGHT, 'a whole number of px from 0 to ' . self::MIN_HEIGHT))) return $error;
		if (array_key_exists('verticalAlign', $section) && !in_array($section['verticalAlign'], self::VERTICAL_ALIGNS, true)) return sprintf('the section vertical alignment %s is not one of "%s"', json_encode($section['verticalAlign']), implode('", "', self::VERTICAL_ALIGNS));
		if (array_key_exists('flush', $section) && !is_bool($section['flush'])) return 'the section flush is true or false';
		return array_key_exists('background', $section) ? self::background_error($section['background']) : '';
	}

	/**
	 * Explain why a section width is invalid: one of WIDTHS, or an object of a `wide` section `{"type": "wide", "size"?: px,
	 * "side"?: px}` whose size is one of WIDE_SIZES and side one of SIDES, the type required and no other key.
	 *
	 * @param mixed $width Width of a section.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function width_error($width): string {
		if (is_string($width)) return in_array($width, self::WIDTHS, true) ? '' : sprintf('the section width %s is not one of "%s"', json_encode($width), implode('", "', self::WIDTHS));
		if (!is_array($width) || !$width || !isset($width['type'])) return sprintf('a section width is one of "%s" or {"type": "wide", "size"?: px, "side"?: px}', implode('", "', self::WIDTHS));
		if ($unknown = array_diff_key($width, array('type' => 0, 'size' => 0, 'side' => 0))) return sprintf('a section width has no option %s: it may set "type", "size" and "side"', json_encode((string) key($unknown)));
		if ('wide' !== $width['type']) return sprintf('the section width type %s is not "wide"', json_encode($width['type']));
		if (array_key_exists('size', $width) && !in_array($width['size'], self::WIDE_SIZES, true)) return sprintf('the section width size %s is not one of %s (px)', json_encode($width['size']), implode(', ', self::WIDE_SIZES));
		if (array_key_exists('side', $width) && ($error = self::steps_error($width['side'], 'the section width side', static fn($px) => in_array($px, self::SIDES, true), 'one of ' . implode(', ', self::SIDES) . ' (px)'))) return $error;
		return '';
	}

	/**
	 * Explain why a section padding is invalid: `{"top"?: px, "bottom"?: px}`, at least one, each one of PADDING.
	 *
	 * @param mixed $padding Padding of a section.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function padding_error($padding): string {
		if (!is_array($padding) || !$padding || array_diff_key($padding, array('top' => 0, 'bottom' => 0))) return 'a section padding is an object of "top" and/or "bottom"';
		foreach ($padding as $side => $px) if ($error = self::steps_error($px, "the $side padding", static fn($one) => in_array($one, self::PADDING, true), 'one of ' . implode(', ', self::PADDING) . ' (px)')) return $error;
		return '';
	}

	/**
	 * Explain why a section gap is invalid: `{"row"?: px, "column"?: px}`, at least one, each a whole number of px from 0 to 200.
	 *
	 * @param mixed $gap Gap of a section.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function gap_error($gap): string {
		if (!is_array($gap) || !$gap || array_diff_key($gap, array('row' => 0, 'column' => 0))) return 'a section gap is an object of "row" and/or "column"';
		foreach ($gap as $side => $px) if ($error = self::steps_error($px, "the $side gap", static fn($one) => is_int($one) && $one >= 0 && $one <= 200, 'a whole number of px from 0 to 200')) return $error;
		return '';
	}

	/**
	 * Explain why a section background is invalid: `{"color"?, "image"?, "gradient"?, "overlay"?}`, at least one of them.
	 * A section has one base layer: `image` and `gradient` cannot be set together.
	 *
	 * @param mixed $background Background of a section.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function background_error($background): string {
		if (!is_array($background) || !$background || array_diff_key($background, array('color' => 0, 'image' => 0, 'gradient' => 0, 'overlay' => 0))) return 'a section background is an object of "color", "image", "gradient" and/or "overlay"';
		if (isset($background['color']) && !(is_string($background['color']) && preg_match(self::COLOR, $background['color']))) return sprintf('the background color %s is not a hex color such as "#f4f7fb"', json_encode($background['color']));
		if (isset($background['image']) && isset($background['gradient'])) return 'a section background has one base layer: "image" and "gradient" cannot be set together';
		if (array_key_exists('image', $background) && ($error = self::asset_error($background['image']))) return $error;
		if (array_key_exists('gradient', $background) && ($error = self::gradient_error($background['gradient']))) return $error;
		return array_key_exists('overlay', $background) ? self::overlay_error($background['overlay']) : '';
	}

	/**
	 * Explain why a background gradient is invalid: `{"type"?: "linear|radial", "from": "#rrggbb", "to": "#rrggbb", "angle"?: 0–360,
	 * "position"?: "center center"}`, both colours required.
	 *
	 * @param mixed $gradient Gradient of a background.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function gradient_error($gradient): string {
		if (!is_array($gradient) || !$gradient || array_diff_key($gradient, array('type' => 0, 'from' => 0, 'to' => 0, 'angle' => 0, 'position' => 0))) return 'a background gradient is an object of "type", "from", "to", "angle" and/or "position"';
		if (array_key_exists('type', $gradient) && !in_array($gradient['type'], array('linear', 'radial'), true)) return sprintf('the background gradient type %s is not one of "linear", "radial"', json_encode($gradient['type']));
		foreach (array('from', 'to') as $end) if (!(is_string($gradient[$end] ?? null) && preg_match(self::COLOR, $gradient[$end]))) return sprintf('the background gradient %s %s is not a hex color such as "#f4f7fb"', $end, json_encode($gradient[$end] ?? null));
		if (array_key_exists('angle', $gradient) && (!is_int($gradient['angle']) || $gradient['angle'] < 0 || $gradient['angle'] > 360)) return sprintf('the background gradient angle %s is not a whole number of degrees from 0 to 360', json_encode($gradient['angle']));
		if (array_key_exists('position', $gradient) && !(is_string($gradient['position']) && preg_match('/^[a-z]+(?: [a-z]+)?$/i', $gradient['position']))) return sprintf('the background gradient position %s is not a position such as "center center"', json_encode($gradient['position']));
		return '';
	}

	/**
	 * Explain why a background overlay is invalid: `{"image"?, "color"?, "opacity"? 0–1, "position"? {x, y}, "offset"? {x, y},
	 * "size"? "cover|contain|auto", "repeat"? "no-repeat|repeat", "mobile"? {"image"?, "position"?, "size"?}}`, at least one of image
	 * and colour; `mobile` (R41) replaces those three on phones and needs at least one of them.
	 *
	 * @param mixed $overlay Overlay of a background.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function overlay_error($overlay): string {
		if (!is_array($overlay) || !$overlay || array_diff_key($overlay, array('image' => 0, 'color' => 0, 'opacity' => 0, 'position' => 0, 'offset' => 0, 'size' => 0, 'repeat' => 0, 'mobile' => 0))) return 'a background overlay is an object of "image", "color", "opacity", "position", "offset", "size", "repeat" and/or "mobile"';
		if (array_key_exists('mobile', $overlay) && (!is_array($overlay['mobile']) || !$overlay['mobile'] || array_diff_key($overlay['mobile'], array('image' => 0, 'position' => 0, 'size' => 0)) || ($error = self::overlay_error(array('color' => '#000000') + $overlay['mobile'])))) return 'the mobile background overlay is an object of "image", "position" and/or "size"' . (isset($error) ? ': ' . $error : '');
		if (!isset($overlay['image']) && !isset($overlay['color'])) return 'a background overlay needs an "image" or a "color"';
		if (array_key_exists('image', $overlay) && ($error = self::asset_error($overlay['image']))) return 'the background overlay image is invalid: ' . $error;
		if (isset($overlay['color']) && !(is_string($overlay['color']) && preg_match(self::COLOR, $overlay['color']))) return sprintf('the background overlay color %s is not a hex color such as "#ffffff"', json_encode($overlay['color']));
		if (array_key_exists('opacity', $overlay) && !((is_int($overlay['opacity']) || is_float($overlay['opacity'])) && $overlay['opacity'] >= 0 && $overlay['opacity'] <= 1)) return sprintf('the background overlay opacity %s is not a number from 0 to 1', json_encode($overlay['opacity']));
		if (array_key_exists('position', $overlay) && ($error = self::overlay_position_error($overlay['position']))) return $error;
		if (array_key_exists('offset', $overlay) && ($error = self::overlay_offset_error($overlay['offset']))) return $error;
		if (array_key_exists('size', $overlay) && !in_array($overlay['size'], array('cover', 'contain', 'auto'), true)) return sprintf('the background overlay size %s is not one of "cover", "contain", "auto"', json_encode($overlay['size']));
		if (array_key_exists('repeat', $overlay) && !in_array($overlay['repeat'], array('no-repeat', 'repeat'), true)) return sprintf('the background overlay repeat %s is not one of "no-repeat", "repeat"', json_encode($overlay['repeat']));
		return '';
	}

	/**
	 * Explain why an overlay position is invalid: `{"x"?: "left|center|right", "y"?: "top|center|bottom"}`, at least one.
	 *
	 * @param mixed $position Position of a background overlay.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function overlay_position_error($position): string {
		if (!is_array($position) || !$position || array_diff_key($position, array('x' => 0, 'y' => 0))) return 'a background overlay position is an object of "x" and/or "y"';
		if (array_key_exists('x', $position) && !in_array($position['x'], array('left', 'center', 'right'), true)) return sprintf('the background overlay position x %s is not one of "left", "center", "right"', json_encode($position['x']));
		if (array_key_exists('y', $position) && !in_array($position['y'], array('top', 'center', 'bottom'), true)) return sprintf('the background overlay position y %s is not one of "top", "center", "bottom"', json_encode($position['y']));
		return '';
	}

	/**
	 * Explain why an overlay offset is invalid: `{"x"?: px, "y"?: px}`, at least one, each a whole number from −2000 to 2000.
	 *
	 * @param mixed $offset Offset of a background overlay.
	 * @return string Plain text, or '' when it is valid.
	 */
	private static function overlay_offset_error($offset): string {
		if (!is_array($offset) || !$offset || array_diff_key($offset, array('x' => 0, 'y' => 0))) return 'a background overlay offset is an object of "x" and/or "y"';
		foreach ($offset as $side => $px) if (!is_int($px) || $px < -2000 || $px > 2000) return sprintf('the background overlay offset %s %s is not a whole number of px from -2000 to 2000', $side, json_encode($px));
		return '';
	}
}
