<?php
/**
 * Layout REST routes: the layouts a builder can write, and one of them as a fragment of that builder, for the in-editor
 * layout libraries ("Import template": the Gutenberg sidebar and the Elementor top bar dialog).
 *
 * @package Uniblocks
 */

namespace Uniblocks\Api;

use Uniblocks\Adapters\Elementor_Layout;
use Uniblocks\Engine\Canvas;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Fonts;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Section_Style;

if (!defined('ABSPATH')) exit;

/**
 * Static layout REST controller.
 */
class Layout_Rest {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	const NS = 'uniblocks/v1';

	/**
	 * Hook the routes.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action('rest_api_init', array(__CLASS__, 'routes'));
	}

	/**
	 * `GET /layouts?builder=` (a user who can edit posts) and `GET /layouts/<name>?builder=&post=` (a user who can edit that
	 * post). The builder must be one of the active adapters (Engine::active_adapters()), the name goes through sanitize_key();
	 * any other check is the engine's own (Layouts::resolve()).
	 *
	 * @return void
	 */
	public static function routes(): void {
		$builder = array('builder' => array('type' => 'string', 'required' => true, 'enum' => Engine::active_adapters()));
		register_rest_route(self::NS, '/layouts', array('methods' => 'GET', 'callback' => array(__CLASS__, 'index'), 'permission_callback' => static fn() => current_user_can('edit_posts'), 'args' => $builder));
		register_rest_route(self::NS, '/layouts/(?P<name>[\w-]+)', array('methods' => 'GET', 'callback' => array(__CLASS__, 'show'), 'permission_callback' => static fn($request) => current_user_can('edit_post', (int) $request['post']), 'args' => $builder + array('name' => array('type' => 'string', 'sanitize_callback' => 'sanitize_key'), 'post' => array('type' => 'integer', 'required' => true, 'minimum' => 1))));
	}

	/**
	 * The layouts the builder can write (Layouts::library()), as a list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array[] ['name', 'title', 'category', 'thumbnail'].
	 */
	public static function index($request): array {
		$library = Layouts::library($request['builder']);
		return array_map(static fn($name, $entry) => array('name' => $name) + $entry, array_keys($library), $library);
	}

	/**
	 * A layout (Layouts::resolve(), its attachments imported) as the builder's fragment (Adapter::fragment(), nothing saved);
	 * its fonts go on the post when it has none yet (Fonts::apply()). A whole-page layout (`chrome` `none`) brings the page
	 * settings that drop the theme's header, footer and title, for the editor to set (`page`): Gutenberg the canvas template
	 * (Canvas::SLUG), Elementor its canvas (Elementor_Layout::CANVAS). Gutenberg gets the serialized blocks, the CSS of their
	 * section designs and responsive maps (Section_Style::blocks_css()), which the canvas only holds for saved posts, and the
	 * other builders that own the post (`owners`: their editor hides the blocks and their page replaces them); Elementor gets its
	 * elements and '' (its native settings hold those designs, and its editor prints their CSS live).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error ['name', 'title', 'fragment', 'css', 'page', 'owners'], or the error of Layouts::resolve().
	 */
	public static function show($request) {
		$slug   = $request['builder'];
		$post   = (int) $request['post'];
		$layout = Layouts::resolve($request['name'], $slug);
		if (is_wp_error($layout)) return $layout;
		$fragment = Engine::adapter($slug)::fragment(Layouts::sections($layout));
		Fonts::apply($post, $layout['fonts'] ?? array());
		$blocks = 'gutenberg' === $slug;
		$page   = 'none' === ($layout['chrome'] ?? 'theme') ? ($blocks ? array('template' => Canvas::SLUG) : Elementor_Layout::CANVAS) : (object) array();
		$owners = $blocks ? array_values(array_filter(Engine::active_adapters(), static fn($other) => $other !== $slug && Engine::adapter($other)::owns($post))) : array();
		return array('name' => $request['name'], 'title' => $layout['title'], 'fragment' => $blocks ? serialize_blocks($fragment) : $fragment, 'css' => $blocks ? implode('', Section_Style::blocks_css($fragment)) : '', 'page' => $page, 'owners' => $owners);
	}
}
