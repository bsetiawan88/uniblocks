<?php
/**
 * Engine features shared by components: properties and markup that a definition opts into with `"features"`.
 *
 * The Registry merges the properties of a definition's features into its own, so each builder shows them as ordinary
 * controls (grouped by their `feature` marker); the Renderer asks this class for extra root attributes and for the
 * outer wrapper. Only data comes out of here: builder APIs are called by the adapters.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static feature helpers.
 */
class Features {

	/**
	 * Every feature name a definition may list in `features`.
	 *
	 * @var string[]
	 */
	const NAMES = array('link', 'entrance', 'tooltip', 'sticky', 'visibility');

	/**
	 * Features of a definition without a `features` key; `[]` turns all of them off.
	 *
	 * @var string[]
	 */
	const DEFAULT = array('entrance', 'sticky', 'visibility');

	/**
	 * Features with a shared helper (`Assets::HELPERS`): the helper loads only when a component prints the feature.
	 *
	 * @var string[]
	 */
	const HELPERS = array('link', 'tooltip', 'sticky', 'visibility');

	/**
	 * Properties each feature merges into a definition. The names are final: Beaver Builder stores them as `uniblocks_<name>`.
	 *
	 * @var array
	 */
	const PROPERTIES = array(
		'link' => array(
			'wrapperLink'      => array('type' => 'link', 'label' => 'Link the whole component'),
			'wrapperLinkLabel' => array('type' => 'text', 'label' => 'Link accessible name', 'help' => 'Describe where the link goes (for example "Read the pricing guide"). Without a name, screen readers only hear the address.', 'default' => ''),
		),
		'entrance' => array(
			'entrance'         => array('type' => 'select', 'label' => 'Entrance animation', 'options' => array('none' => 'None', 'fade' => 'Fade', 'fade-up' => 'Fade up', 'fade-down' => 'Fade down', 'zoom' => 'Zoom', 'slide-left' => 'Slide from left', 'slide-right' => 'Slide from right'), 'default' => 'none'),
			'entranceDelay'    => array('type' => 'number', 'label' => 'Entrance delay', 'unit' => 'ms', 'min' => 0, 'max' => 3000, 'step' => 100, 'default' => 0),
			'entranceDuration' => array('type' => 'number', 'label' => 'Entrance duration', 'unit' => 'ms', 'min' => 200, 'max' => 2000, 'step' => 100, 'default' => 600),
		),
		'tooltip' => array(
			'tooltipText'     => array('type' => 'text', 'label' => 'Tooltip text', 'help' => 'Shown when the component is hovered or focused with the keyboard; Escape hides it. Keep it short (200 characters at most).', 'default' => ''),
			'tooltipPosition' => array('type' => 'select', 'label' => 'Tooltip position', 'options' => array('top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left'), 'default' => 'top'),
		),
		'sticky' => array(
			'sticky'       => array('type' => 'select', 'label' => 'Sticky', 'help' => 'Sticks to the top or bottom edge while its parent scrolls and stops at the end of the parent. It has no effect when the parent is as tall as the component or clips its content (overflow hidden). Elementor Pro has its own Sticky control.', 'options' => array('none' => 'None', 'top' => 'Top', 'bottom' => 'Bottom'), 'default' => 'none'),
			'stickyOffset' => array('type' => 'number', 'label' => 'Sticky offset', 'unit' => 'px', 'min' => 0, 'max' => 300, 'step' => 10, 'default' => 0),
		),
		'visibility' => array(
			'visibility' => array('type' => 'select', 'label' => 'Visibility', 'help' => 'Hides the component on tablets (768 to 1024 px wide) or phones (up to 767 px); Elementor and Beaver Builder use their own breakpoints. It stays on the page and in its source.', 'options' => array('always' => 'Always', 'hide-tablet' => 'Hide on tablet', 'hide-mobile' => 'Hide on mobile', 'hide-tablet-mobile' => 'Hide on tablet and mobile'), 'default' => 'always'),
		),
	);

	/**
	 * Properties of the element that owns the component's space (`wrapper()`), which an adapter reads for the wrapper its builder owns.
	 *
	 * @var array
	 */
	const WRAPPER = self::PROPERTIES['sticky'] + self::PROPERTIES['visibility'];

	/**
	 * Classes each `visibility` value prints; `always` prints none.
	 *
	 * @var array
	 */
	const HIDE = array('hide-tablet' => 'uniblocks-hide-tablet', 'hide-mobile' => 'uniblocks-hide-mobile', 'hide-tablet-mobile' => 'uniblocks-hide-tablet uniblocks-hide-mobile');

	/**
	 * Features a builder does its own way, so their controls are left out there: Elementor and Beaver Builder have an entrance animation of their own.
	 *
	 * @var array
	 */
	const NATIVE = array(
		'elementor' => array('entrance'),
		'beaver'    => array('entrance'),
	);

	/**
	 * Tooltips printed so far, for unique ids.
	 *
	 * @var int
	 */
	private static int $tips = 0;

	/**
	 * Explain why the `features` of a definition are invalid.
	 *
	 * @param array $definition Decoded definition with a `properties` map.
	 * @return string Reason, or '' when valid.
	 */
	public static function error(array $definition): string {
		$names = $definition['features'] ?? array();
		if (!is_array($names) || !array_is_list($names) || array_diff($names, self::NAMES) !== array() || count($names) !== count(array_unique($names))) return 'features is not a list of feature names (' . implode(', ', self::NAMES) . ')';
		foreach (array_intersect_key(self::PROPERTIES, array_flip($definition['features'] ?? self::DEFAULT)) as $name => $props) foreach ($props as $key => $prop) if (isset($definition['properties'][$key])) return sprintf('property "%s" has the name that the feature "%s" uses', $key, $name);
		return '';
	}

	/**
	 * Add the properties of the definition's features, marked with their feature.
	 *
	 * @param array $definition Valid definition.
	 * @return array
	 */
	public static function merge(array $definition): array {
		foreach (($definition['features'] ?? self::DEFAULT) as $name) foreach (self::PROPERTIES[$name] ?? array() as $key => $prop) $definition['properties'][$key] = $prop + array('feature' => $name);
		return $definition;
	}

	/**
	 * Drop the feature properties a builder replaces with its own (`NATIVE`), so its controls never show them.
	 *
	 * @param array  $properties Property map of a definition.
	 * @param string $slug       Builder slug.
	 * @return array
	 */
	public static function for_builder(array $properties, string $slug): array {
		return array_filter($properties, static fn($prop) => !in_array($prop['feature'] ?? '', self::NATIVE[$slug] ?? array(), true));
	}

	/**
	 * Split a property map into what builders group separately: content, style (`cssVar`) and engine features (`feature`, never style).
	 *
	 * @param array $properties Property map of a definition.
	 * @return array[] `[content, style, effects]`.
	 */
	public static function groups(array $properties): array {
		$effects = array_filter($properties, static fn($prop) => isset($prop['feature']));
		$style   = array_filter(array_diff_key($properties, $effects), static fn($prop) => isset($prop['cssVar']));
		return array(array_diff_key($properties, $style, $effects), $style, $effects);
	}

	/**
	 * Extra attributes of the component root (name => value, as `Html::attrs()` takes them).
	 *
	 * An entrance animation prints classes, the in-view marker and its timing, and loads the `motion` and `in-view`
	 * helpers; none of it prints in a builder preview, so the component stays plainly visible there. Sticky prints on
	 * the root only when `$sticky` is set and no wrapper of `wrap()` exists (that one carries it, so it sticks inside the parent);
	 * the hide classes of `visibility` go with it, onto the element that owns the space.
	 *
	 * @param array     $props   Normalized props of a component.
	 * @param bool|null $preview Whether a builder preview renders; null asks the engine.
	 * @param bool      $sticky  Whether the root carries sticky and visibility; false when the builder has a wrapper of its own that does.
	 * @return array
	 */
	public static function attrs(array $props, ?bool $preview = null, bool $sticky = true): array {
		$attrs  = $sticky && !self::wraps($props) ? self::wrapper($props) : array();
		$effect = $props['entrance'] ?? 'none';
		if ('none' === $effect || ($preview ?? Engine::preview())) return $attrs;
		Assets::enqueue_helper('in-view');
		Assets::enqueue_helper('motion');
		return self::join($attrs, array('class' => "uniblocks-entrance uniblocks-entrance--$effect", 'data-uniblocks-in-view' => '0.2', 'style' => sprintf('--uniblocks-entrance-delay:%dms;--uniblocks-entrance-duration:%dms', $props['entranceDelay'] ?? 0, $props['entranceDuration'] ?? 600)));
	}

	/**
	 * Attributes of the element that owns the component's space, the root (`attrs()`), a wrapper of `wrap()` or the
	 * wrapper a builder owns (its adapter adds them): sticky, then the hide classes of `visibility`, so a hidden
	 * component takes no space.
	 *
	 * Both stay active in a builder preview. Values may be raw: only the `WRAPPER` properties are read, through the normalizer.
	 *
	 * @param array $props Props of a component, normalized or as a builder stores them.
	 * @return array `class` and `style` (the offset, when set) with sticky, `class` alone when only hidden, or empty.
	 */
	public static function wrapper(array $props): array {
		$own  = Schema::normalize(array_intersect_key(self::WRAPPER, $props), $props);
		$hide = array_filter(array('class' => self::hide($own['visibility'] ?? 'always')));
		if (!in_array($own['sticky'] ?? 'none', array('top', 'bottom'), true)) return $hide;
		Assets::enqueue_helper('sticky');
		return self::join(array('class' => 'uniblocks-sticky uniblocks-sticky--' . $own['sticky'], 'style' => empty($own['stickyOffset']) ? '' : sprintf('--uniblocks-sticky-offset:%dpx', $own['stickyOffset'])), $hide);
	}

	/**
	 * Hide classes of a `visibility` value, the one place they are made: the feature, a component property of the same
	 * values (`hero-header.secondaryVisibility`) and the adapters (through `wrapper()`) all ask here. The `visibility`
	 * helper hides them at the engine breakpoints, and loads once a class is printed.
	 *
	 * @param string $value A `visibility` option.
	 * @return string The classes, or '' for `always` and an unknown value.
	 */
	public static function hide(string $value): string {
		if (!isset(self::HIDE[$value])) return '';
		Assets::enqueue_helper('visibility');
		return self::HIDE[$value];
	}

	/**
	 * Whether `wrap()` puts a box around the component: a valid link or a tooltip text.
	 *
	 * @param array $props Normalized props of a component.
	 * @return bool
	 */
	public static function wraps(array $props): bool {
		return '' !== self::tip($props) || (is_array($props['wrapperLink'] ?? null) && '' !== Html::link($props['wrapperLink']));
	}

	/**
	 * Wrap the printed component: with a link set, it sits in a box with an overlay link over the whole of it; with a
	 * tooltip text, in a focusable box that shows the text on hover and focus. The tooltip box is the outer one.
	 *
	 * The overlay has an accessible name (the given one, else the host of the address) and no `href` in a builder
	 * preview, so a click there selects the element and never navigates. The outer box also carries sticky.
	 *
	 * @param string    $html    HTML the template printed.
	 * @param array     $props   Normalized props of a component.
	 * @param bool|null $preview Whether a builder preview renders; null asks the engine.
	 * @param bool      $sticky  Whether the outer box carries sticky; false when the builder has a wrapper of its own that does.
	 * @return string The HTML as is when it is empty or has neither a valid link nor a tooltip text.
	 */
	public static function wrap(string $html, array $props, ?bool $preview = null, bool $sticky = true): string {
		if ('' === trim($html) || !self::wraps($props)) return $html;
		$stick = $sticky ? self::wrapper($props) : array();
		$tip   = self::tip($props);
		if (is_array($link = $props['wrapperLink'] ?? null) && '' !== $href = Html::link($link)) {
			Assets::enqueue_helper('link');
			$label = ($props['wrapperLinkLabel'] ?? '') ?: (string) parse_url($link['url'], PHP_URL_HOST) ?: $link['url'];
			$html  = '<div ' . Html::attrs('class="uniblocks-linked"', '' === $tip ? $stick : array()) . '>' . $html . '<a class="uniblocks-linked__overlay"' . ($preview ?? Engine::preview() ? '' : $href) . ' aria-label="' . esc_attr($label) . '"></a></div>';
		}
		if ('' === $tip) return $html;
		Assets::enqueue_helper('tooltip');
		$id = 'uniblocks-tip-' . ++self::$tips;
		return '<div ' . Html::attrs('class="uniblocks-has-tip uniblocks-has-tip--' . ($props['tooltipPosition'] ?? 'top') . '"', $stick + array('tabindex' => '0', 'aria-describedby' => $id)) . '>' . $html . '<span class="uniblocks-tip" role="tooltip" id="' . $id . '">' . esc_html($tip) . '</span></div>';
	}

	/**
	 * Tooltip text of a component, cut to 200 characters.
	 *
	 * @param array $props Normalized props of a component.
	 * @return string
	 */
	private static function tip(array $props): string {
		return mb_substr(trim((string) ($props['tooltipText'] ?? '')), 0, 200);
	}

	/**
	 * Join two attribute arrays, `class` with a space and `style` with a semicolon.
	 *
	 * @param array $a First attributes.
	 * @param array $b Attributes added after them.
	 * @return array
	 */
	private static function join(array $a, array $b): array {
		foreach ($b as $name => $value) $a[$name] = isset($a[$name]) && '' !== $a[$name] ? $a[$name] . ('style' === $name ? ';' : ' ') . $value : $value;
		return $a;
	}
}
