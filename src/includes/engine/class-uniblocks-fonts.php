<?php
/**
 * Layout fonts: font families bundled with the plugin that a layout asks for, loaded only on the pages created from it.
 *
 * A layout may set `"fonts": {"heading"?: "<family>", "body"?: "<family>"}` with families of FAMILIES (files in
 * `assets/fonts/<family>/`: `font.css` with the `@font-face` rules, the woff2 files and the license; a SYSTEM family has none). An inserted layout keeps
 * them in the post meta META of its page when it has none (apply()); that page, and only that page, loads the family stylesheets from the
 * plugin (no third-party request) and sets the body font on its `body` and the heading font on its headings
 * (BODY_CLASS), and in the block editor on `.editor-styles-wrapper`. A layout's block pattern shows its fonts in the block
 * previews of the editor (pattern_class()). Core WordPress only.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static layout fonts.
 */
class Fonts {

	/**
	 * Families: folder => CSS font family list; a SYSTEM family is a stack of the visitor's own fonts.
	 *
	 * @var array
	 */
	const FAMILIES = array(
		'hanken-grotesk'    => '"Hanken Grotesk", sans-serif',
		'plus-jakarta-sans' => '"Plus Jakarta Sans", sans-serif',
		'georgia'           => 'Georgia, "Times New Roman", serif',
		'system-ui'         => 'Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
		'dm-sans'           => '"DM Sans", sans-serif',
		'playfair-display'  => '"Playfair Display", serif',
	);

	/**
	 * Families of FAMILIES without files: system font stacks, nothing is downloaded for them (R34).
	 *
	 * @var string[]
	 */
	const SYSTEM = array('georgia', 'system-ui');

	/**
	 * Roles a layout may give a family.
	 *
	 * @var string[]
	 */
	const ROLES = array('heading', 'body');

	/**
	 * Post meta of a page's fonts: role => family.
	 *
	 * @var string
	 */
	const META = '_uniblocks_fonts';

	/**
	 * Body class of a page with fonts, the scope of their rules.
	 *
	 * @var string
	 */
	const BODY_CLASS = 'uniblocks-fonts';

	/**
	 * Root of a block preview of the block editor (the inserter, the pattern picker): its iframe's `html` element.
	 *
	 * @var string
	 */
	const PREVIEW = '.block-editor-block-preview__content-iframe';

	/**
	 * Explain why a layout's `fonts` are invalid.
	 *
	 * @param mixed $fonts Value of `fonts`.
	 * @return string Plain text, or '' when they are valid.
	 */
	public static function error($fonts): string {
		if (!is_array($fonts) || !$fonts || array_values($fonts) === $fonts) return 'fonts must be an object such as {"heading": "hanken-grotesk", "body": "plus-jakarta-sans"}';
		foreach ($fonts as $role => $family) {
			if (!in_array($role, self::ROLES, true)) return sprintf('fonts has no role %s: it may set "%s"', json_encode($role), implode('", "', self::ROLES));
			if (!is_string($family) || !isset(self::FAMILIES[$family])) return sprintf('the font %s is not one of "%s"', json_encode($family), implode('", "', array_keys(self::FAMILIES)));
		}
		return '';
	}

	/**
	 * Keep a layout's fonts on the page created from it, or inserted into it, when the page has no fonts yet.
	 *
	 * @param int   $post_id Post.
	 * @param array $fonts   Valid `fonts` of the layout; [] keeps nothing.
	 * @return void
	 */
	public static function apply(int $post_id, array $fonts): void {
		if ($fonts && !self::of($post_id)) update_post_meta($post_id, self::META, $fonts);
	}

	/**
	 * Fonts of a post, when valid.
	 *
	 * @param int $post_id Post; 0 for none.
	 * @return array role => family, or [].
	 */
	public static function of(int $post_id): array {
		$fonts = $post_id ? get_post_meta($post_id, self::META, true) : '';
		return '' === self::error($fonts) ? $fonts : array();
	}

	/**
	 * Post the request shows: the edited post in the admin, the queried one of a single view.
	 *
	 * @return int Post, or 0.
	 */
	private static function post(): int {
		if (is_admin()) return (int) (get_post()->ID ?? 0);
		return is_singular() ? (int) get_queried_object_id() : 0;
	}

	/**
	 * Class of the sections of a layout's block pattern, the scope of its fonts in a pattern preview.
	 *
	 * @param string $layout Layout name.
	 * @return string
	 */
	public static function pattern_class(string $layout): string {
		return self::BODY_CLASS . '--' . $layout;
	}

	/**
	 * Load the fonts of the post, on `enqueue_block_assets`; in the block editor also those of every layout for the previews of its
	 * block pattern (PREVIEW, scoped by pattern_class()), so a pattern shows its fonts before it is inserted.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		self::load(self::of(self::post()), is_admin() ? '.editor-styles-wrapper' : 'body.' . self::BODY_CLASS);
		if (is_admin()) foreach (Layouts::all() as $name => $layout) self::load($layout['fonts'] ?? array(), self::PREVIEW . ' .' . self::pattern_class($name));
	}

	/**
	 * Load the stylesheet of each family (a SYSTEM family registers a handle without a file) and the rules that use them.
	 *
	 * @param array  $fonts Valid fonts; [] loads nothing.
	 * @param string $scope Selector the rules apply to.
	 * @return void
	 */
	public static function load(array $fonts, string $scope): void {
		foreach (array_unique($fonts) as $family) {
			wp_register_style($handle = 'uniblocks-font-' . $family, in_array($family, self::SYSTEM, true) ? false : UNIBLOCKS_URL . "assets/fonts/{$family}/font.css", array(), UNIBLOCKS_VERSION);
			wp_enqueue_style($handle);
		}
		if ($fonts) wp_add_inline_style($handle, self::css($fonts, $scope));
	}

	/**
	 * Add BODY_CLASS on a page with fonts, on `body_class`.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class(array $classes): array {
		if (self::of(self::post())) $classes[] = self::BODY_CLASS;
		return $classes;
	}

	/**
	 * Rules of the fonts: the body font on the scope (form controls inherit it), the heading font on its headings.
	 *
	 * @param array  $fonts Valid fonts.
	 * @param string $scope Selector of the page.
	 * @return string
	 */
	public static function css(array $fonts, string $scope): string {
		$css = isset($fonts['body']) ? "{$scope}{font-family:" . self::FAMILIES[$fonts['body']] . "}{$scope} :is(button,input,select,textarea){font-family:inherit}" : '';
		return $css . (isset($fonts['heading']) ? "{$scope} :is(h1,h2,h3,h4,h5,h6){font-family:" . self::FAMILIES[$fonts['heading']] . '}' : '');
	}
}
