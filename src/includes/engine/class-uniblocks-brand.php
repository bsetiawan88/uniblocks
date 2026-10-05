<?php
/**
 * Brand strings shared by the admin screen and the builder adapters.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * The plugin's visible name and the slug of the group it adds to a builder.
 *
 * The product name is the same in every locale, so it is not translated.
 */
final class Brand {

	/**
	 * Name the plugin shows in a builder's element panel and in wp-admin.
	 *
	 * @var string
	 */
	const NAME = 'Uniblocks';

	/**
	 * Short name of the wp-admin menu, the plugin header and the admin page title.
	 *
	 * @var string
	 */
	const SHORT = 'Block';

	/**
	 * Slug of the builder category holding the components.
	 *
	 * The widget, module and block category registrations depend on it; saved
	 * layouts depend on the separate `uniblocks-<name>` slugs instead.
	 *
	 * @var string
	 */
	const SLUG = 'uniblocks';

	/**
	 * The plugin's icon, a cube (Lucide "box"), as SVG markup: the admin menu and every builder's block, widget and module.
	 *
	 * @param string $color Stroke colour.
	 * @return string
	 */
	public static function icon(string $color = 'currentColor'): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" fill-opacity="0" stroke="' . $color . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>';
	}
}
