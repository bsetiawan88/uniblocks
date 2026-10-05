<?php
/**
 * Canvas page template: the page content only, without the theme's header, footer and title.
 *
 * A layout with `"chrome": "none"` is created on it (Gutenberg and Beaver Builder pages and posts; Elementor uses its own canvas).
 * Core WordPress only: on a block theme a block template the plugin registers (WordPress 6.7+), on a classic theme a page
 * template whose file is the plugin's `src/templates/canvas.php`.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static canvas template.
 */
class Canvas {

	/**
	 * Template slug, the `_wp_page_template` value of a page on the canvas.
	 *
	 * @var string
	 */
	const SLUG = 'uniblocks-canvas';

	/**
	 * Block template markup: the post content in a `main`, nothing else. The content is full width without a layout of its own, so
	 * neither a layout section nor a builder's content (Beaver Builder rows) is held to the theme's content width.
	 *
	 * @var string
	 */
	const CONTENT = '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} --><main class="wp-block-group"><!-- wp:post-content {"align":"full","layout":{"type":"default"}} /--></main><!-- /wp:group -->';

	/**
	 * Whether the canvas exists: on a block theme, a WordPress that registers plugin block templates; on a classic theme, always.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		if (wp_is_block_theme()) return function_exists('register_block_template');
		return true;
	}

	/**
	 * Register the canvas template for pages and posts, on `init`: the block template on a block theme, the page template and its file
	 * on a classic theme.
	 *
	 * @return void
	 */
	public static function register(): void {
		if (!self::available()) return;
		if (wp_is_block_theme()) {
			register_block_template('uniblocks//' . self::SLUG, array('title' => __('Blank canvas', 'uniblocks'), 'description' => __('The page content only: no header, footer or title.', 'uniblocks'), 'post_types' => array('page', 'post'), 'content' => self::CONTENT));
			return;
		}
		foreach (array('theme_page_templates', 'theme_post_templates') as $hook) add_filter($hook, array(self::class, 'templates'));
		add_filter('template_include', array(self::class, 'template'));
	}

	/**
	 * Add the canvas to a classic theme's page and post templates (filters `theme_page_templates`, `theme_post_templates`).
	 *
	 * @param array $templates Template names by file or slug.
	 * @return array
	 */
	public static function templates(array $templates): array {
		return $templates + array(self::SLUG => __('Blank canvas', 'uniblocks'));
	}

	/**
	 * Load the plugin canvas file for a page on the canvas of a classic theme (filter `template_include`).
	 *
	 * @param string $template Template file WordPress chose.
	 * @return string
	 */
	public static function template(string $template): string {
		return is_page_template(self::SLUG) ? UNIBLOCKS_PATH . 'templates/canvas.php' : $template;
	}

	/**
	 * Put a post on the canvas when it exists.
	 *
	 * @param int $post_id Post.
	 * @return bool Whether the template was set.
	 */
	public static function apply(int $post_id): bool {
		if (!self::available()) return false;
		update_post_meta($post_id, '_wp_page_template', self::SLUG);
		return true;
	}
}
