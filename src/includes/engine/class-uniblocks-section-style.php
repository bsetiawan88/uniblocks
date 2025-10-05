<?php
/**
 * Section style: the CSS of a section's gradient and overlay layer.
 *
 * A section background is layout data. Elementor and Beaver Builder hold most of it natively; Gutenberg holds
 * neither, so the engine derives a class from the design and prints the CSS itself. Pure data: core WordPress only.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static section style generator.
 */
class Section_Style {

	/**
	 * Prefix of the class a design derives.
	 *
	 * @var string
	 */
	const PREFIX = 'uniblocks-section-bg--';

	/**
	 * Background keys the engine renders; `color` and `image` stay with the builder.
	 *
	 * @var string[]
	 */
	const KEYS = array('gradient', 'overlay');

	/**
	 * Designs already printed in this request, keyed by the rule they printed.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Registry of the request, or null before the first read.
	 *
	 * @var array|null
	 */
	private static $registry = null;

	/**
	 * Hash of the rendered part of a design: 8 hex chars, stable for the same design whatever the key order.
	 *
	 * @param array $background Section background.
	 * @return string
	 */
	public static function hash(array $background): string {
		return substr(md5((string) wp_json_encode(self::design($background))), 0, 8);
	}

	/**
	 * Class of a design, or '' when the section has neither a gradient nor an overlay.
	 *
	 * @param array $background Section background.
	 * @return string
	 */
	public static function class_name(array $background): string {
		return self::design($background) ? self::PREFIX . self::hash($background) : '';
	}

	/**
	 * Rules of a design: the selector itself, then its `::before` overlay layer. Empty without a design.
	 *
	 * Only an overlay makes the stacking context (`position` and `isolation`) the layer needs: a gradient alone is just
	 * a `background-image` there, so a gradient-only section never traps the `z-index` of a sticky child.
	 *
	 * @param array  $background Section background.
	 * @param string $selector   Element the class sits on; '' for `.` + class_name().
	 * @return string
	 */
	public static function css(array $background, string $selector = ''): string {
		if (!$design = self::design($background)) return '';
		$selector = '' !== $selector ? $selector : '.' . self::PREFIX . self::hash($background);
		$overlay  = $design['overlay'] ?? array();
		$rules    = $overlay ? array('position:relative', 'isolation:isolate') : array();
		if (isset($design['gradient']) && ($gradient = self::gradient($design['gradient']))) $rules[] = 'background-image:' . $gradient;
		if (!$rules) return '';
		return $selector . '{' . implode(';', $rules) . '}' . ($overlay ? self::overlay($overlay, $selector . '::before') : '');
	}

	/**
	 * Size of an overlay image: `cover` when unset, so an overlay without one looks the same in every builder.
	 *
	 * @param array $overlay Overlay of a design.
	 * @return string
	 */
	public static function size(array $overlay): string {
		return in_array($overlay['size'] ?? '', array('cover', 'contain', 'auto'), true) ? $overlay['size'] : 'cover';
	}

	/**
	 * Repeat of an overlay image: `no-repeat` when unset, the same default as `size()`.
	 *
	 * @param array $overlay Overlay of a design.
	 * @return string
	 */
	public static function repeat(array $overlay): string {
		return in_array($overlay['repeat'] ?? '', array('no-repeat', 'repeat'), true) ? $overlay['repeat'] : 'no-repeat';
	}

	/**
	 * A design as a `<style>` element, printed once per request and rule. Empty without a design or without rules.
	 *
	 * The rule is the key, not the hash: the same design under two selectors is two rules, both needed (Beaver Builder
	 * derives its selector from the whole design, so two rows can share an overlay and still need their own rule).
	 *
	 * @param array  $background Section background.
	 * @param string $selector   Element the class sits on; '' for `.` + class_name().
	 * @return string
	 */
	public static function style_tag(array $background, string $selector = ''): string {
		if ('' === ($css = self::css($background, $selector)) || isset(self::$printed[$key = md5($css)])) return '';
		self::$printed[$key] = true;
		return '<style>' . $css . '</style>';
	}

	/**
	 * CSS of every design and every section responsive map (Responsive::section_css(), keyed by Responsive::hash()): the
	 * sections of every layout, and in the admin the edited post's own sections.
	 *
	 * @return array CSS keyed by hash.
	 */
	public static function registry(): array {
		if (null !== self::$registry) return self::$registry;
		self::$registry = array();
		foreach (Layouts::all() as $layout) foreach (self::designs($layout) as $design) self::$registry[self::hash($design)] = self::css($design);
		foreach (Layouts::all() as $layout) foreach (Layouts::sections($layout, false) as $section) if ($map = Responsive::section_map($section)) self::$registry[Responsive::hash($map)] = Responsive::section_css($map);
		return self::$registry += is_admin() ? self::blocks_css(self::post_blocks()) : array();
	}

	/**
	 * CSS of the section designs and section responsive maps that parsed blocks store, inner blocks included, keyed by hash:
	 * the edited post's part of registry(), and the CSS a section inserted in the editor brings along before it is saved.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array CSS keyed by hash.
	 */
	public static function blocks_css(array $blocks): array {
		$css = array();
		foreach (self::walk($blocks, array(self::class, 'of_attrs')) as $design) $css[self::hash($design)] = self::css($design);
		foreach (self::walk($blocks, static fn(array $attrs) => (array) ($attrs['metadata']['uniblocksBlockSection']['responsive'] ?? array())) as $map) $css[Responsive::hash($map)] = Responsive::section_css($map);
		return $css;
	}

	/**
	 * The design a block stores in `metadata.uniblocksBlockSection`, or [] when it has none.
	 *
	 * @param array $attrs Block attributes.
	 * @return array
	 */
	public static function of_attrs(array $attrs): array {
		$design = $attrs['metadata']['uniblocksBlockSection'] ?? array();
		return is_array($design) ? array_intersect_key($design, array('gradient' => 0, 'overlay' => 0)) : array();
	}

	/**
	 * Designs of a layout, the overlay image left as the plugin path the layout wrote.
	 *
	 * @param array $layout Valid layout.
	 * @return array
	 */
	private static function designs(array $layout): array {
		$designs = array();
		foreach ($layout['sections'] as $section) {
			$background = $section['background'] ?? array();
			if (!is_array($background) || !$design = self::design($background)) continue;
			$designs[] = $design;
		}
		return $designs;
	}

	/**
	 * Parsed blocks of the edited post.
	 *
	 * @return array
	 */
	private static function post_blocks(): array {
		$post = get_post();
		return parse_blocks((string) get_post_field('post_content', is_object($post) ? $post->ID : 0));
	}

	/**
	 * What $pick finds in the attributes of blocks, their inner blocks included; an empty find is skipped.
	 *
	 * @param array    $blocks Parsed blocks.
	 * @param callable $pick   Attributes => array.
	 * @return array
	 */
	private static function walk(array $blocks, callable $pick): array {
		$found = array();
		foreach ($blocks as $block) {
			if (!is_array($block)) continue;
			if ($one = $pick((array) ($block['attrs'] ?? array()))) $found[] = $one;
			if (!empty($block['innerBlocks'])) $found = array_merge($found, self::walk((array) $block['innerBlocks'], $pick));
		}
		return $found;
	}

	/**
	 * The rendered part of a background, gradient first and each object sorted by key so its hash does not depend on order.
	 *
	 * Every number here is canonical: `overlay.opacity` is a two-decimal string, so `json_encode()` writes it the
	 * same whatever `serialize_precision` the SAPI that wrote the page runs with and the hash stays stable.
	 * `number_format()` is used, never `sprintf()`: only it keeps the decimal point whatever `LC_NUMERIC` a plugin set.
	 *
	 * @param array $background Section background.
	 * @return array
	 */
	private static function design(array $background): array {
		$design = array();
		foreach (self::KEYS as $key) if (!empty($background[$key]) && is_array($background[$key])) $design[$key] = self::sorted($background[$key]);
		if (isset($design['overlay']['opacity']) && is_numeric($design['overlay']['opacity'])) $design['overlay']['opacity'] = self::number((float) $design['overlay']['opacity'], 2);
		return $design;
	}

	/**
	 * A number with a dot as its decimal separator, whatever `LC_NUMERIC` is set to (`sprintf('%f')` would print a comma).
	 *
	 * @param float $value    Number.
	 * @param int   $decimals Decimals.
	 * @return string
	 */
	private static function number(float $value, int $decimals): string {
		return number_format($value, $decimals, '.', '');
	}

	/**
	 * An object with its keys sorted; a list keeps its order.
	 *
	 * @param array $value Object or list.
	 * @return array
	 */
	private static function sorted(array $value): array {
		if (array_values($value) !== $value) ksort($value);
		foreach ($value as $key => $one) if (is_array($one)) $value[$key] = self::sorted($one);
		return $value;
	}

	/**
	 * A gradient as its CSS function, or '' when it has no valid colours.
	 *
	 * @param array $gradient Gradient of a design.
	 * @return string
	 */
	private static function gradient(array $gradient): string {
		$from = self::color($gradient['from'] ?? '');
		$to   = self::color($gradient['to'] ?? '');
		if ('' === $from || '' === $to) return '';
		if ('radial' === ($gradient['type'] ?? '')) return 'radial-gradient(circle at ' . self::at($gradient['position'] ?? '') . ",{$from},{$to})";
		$angle = isset($gradient['angle']) && is_numeric($gradient['angle']) ? max(0, min(360, (int) $gradient['angle'])) : 180;
		return "linear-gradient({$angle}deg,{$from},{$to})";
	}

	/**
	 * The overlay layer as its `::before` rule, and its `mobile` image, position and size (R41) below the engine's mobile
	 * breakpoint (`Layouts::BREAKPOINTS`); an overlay without `mobile` prints the released rule.
	 *
	 * @param array  $overlay  Overlay of a design.
	 * @param string $selector Selector of the layer.
	 * @return string
	 */
	private static function overlay(array $overlay, string $selector): string {
		$rules = array('content:""', 'position:absolute', 'inset:0', 'z-index:-1');
		if ($color = self::color($overlay['color'] ?? '')) $rules[] = 'background-color:' . $color;
		if ($image = self::image($overlay['image'] ?? '')) $rules[] = 'background-image:url("' . $image . '")';
		$rules[] = 'background-position:' . self::position($overlay);
		$rules[] = 'background-size:' . self::size($overlay);
		$rules[] = 'background-repeat:' . self::repeat($overlay);
		if (isset($overlay['opacity']) && is_numeric($overlay['opacity'])) $rules[] = 'opacity:' . self::opacity((float) $overlay['opacity']);
		$mobile = is_array($overlay['mobile'] ?? null) ? $overlay['mobile'] : array();
		$phone  = array_filter(array(($image = self::image($mobile['image'] ?? '')) ? 'background-image:url("' . $image . '")' : '', isset($mobile['position']) ? 'background-position:' . self::position(array('position' => $mobile['position'])) : '', isset($mobile['size']) ? 'background-size:' . self::size($mobile) : ''));
		return $selector . '{' . implode(';', $rules) . '}' . ($phone ? '@media (max-width:' . Layouts::BREAKPOINTS['mobile'] . 'px){' . $selector . '{' . implode(';', $phone) . '}}' : '');
	}

	/**
	 * Position of the layer: the words of `position`, with a non-zero `offset` as a `calc()` term.
	 *
	 * @param array $overlay Overlay of a design.
	 * @return string
	 */
	private static function position(array $overlay): string {
		$position = is_array($overlay['position'] ?? null) ? $overlay['position'] : array();
		$offset   = is_array($overlay['offset'] ?? null) ? $overlay['offset'] : array();
		$x        = in_array($position['x'] ?? '', array('left', 'right'), true) ? $position['x'] : 'center';
		$y        = in_array($position['y'] ?? '', array('top', 'bottom'), true) ? $position['y'] : 'center';
		$dx       = (int) ($offset['x'] ?? 0);
		$dy       = (int) ($offset['y'] ?? 0);
		$percent  = array('left' => '0%', 'center' => '50%', 'right' => '100%', 'top' => '0%', 'bottom' => '100%');
		return self::calc($percent[$x], $dx) . ' ' . (0 === $dy ? $y : self::calc($percent[$y], $dy));
	}

	/**
	 * A position word plus its px offset, if any.
	 *
	 * @param string $base Position word.
	 * @param int    $px   Offset, signed.
	 * @return string
	 */
	private static function calc(string $base, int $px): string {
		return 0 === $px ? $base : sprintf('calc(%s + %dpx)', $base, $px);
	}

	/**
	 * A colour, only as `#rrggbb`; '' otherwise.
	 *
	 * @param mixed $color Colour.
	 * @return string
	 */
	private static function color($color): string {
		return is_string($color) && preg_match(Layouts::COLOR, $color) ? $color : '';
	}

	/**
	 * URL of an overlay image, plugin paths included; '' without one.
	 *
	 * @param mixed $image Image value: `{id, url}` or a plugin path.
	 * @return string
	 */
	private static function image($image): string {
		$url = is_array($image) ? (string) ($image['url'] ?? '') : (is_string($image) ? $image : '');
		if ('' === $url) return '';
		if (preg_match(Layouts::ASSET, $url)) $url = UNIBLOCKS_URL . $url;
		return str_replace('"', '%22', (string) esc_url_raw($url));
	}

	/**
	 * A gradient position, only as words; `center center` otherwise.
	 *
	 * @param mixed $position Position.
	 * @return string
	 */
	private static function at($position): string {
		return is_string($position) && preg_match('/^[a-z]+(?: [a-z]+)?$/i', $position) ? $position : 'center center';
	}

	/**
	 * An opacity from 0 to 1 with up to two decimals.
	 *
	 * @param float $value Opacity.
	 * @return string
	 */
	private static function opacity(float $value): string {
		return rtrim(rtrim(self::number(max(0.0, min(1.0, $value)), 2), '0'), '.') ?: '0';
	}
}
