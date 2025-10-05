<?php
/**
 * Current post context.
 *
 * Resolves the post a component prints (the global post: the queried object or the item of a builder's loop) and sets WordPress's template-tag globals around it. No builder API is called here.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static current-post resolver and context wrapper.
 */
class Post {

	/**
	 * Request cache of the preview post: false until first read, then a post or null.
	 *
	 * @var \WP_Post|null|false
	 */
	private static $preview = false;

	/**
	 * The post of the current context, only when the user may read it.
	 *
	 * Front end: the global post, but not the first result of an archive outside a loop. Preview: the global post when it is a content type (not a builder template), else the preview post.
	 *
	 * @return \WP_Post|null
	 */
	public static function resolve(): ?\WP_Post {
		$post = get_post();
		// Preview global post: Gutenberg's block renderer sets up `post_id` after an edit_post check, Elementor's AJAX switch_to_post()s the edited post, Beaver's fl_action runs at `wp` on the post's shortlink; templates fail the test (elementor_library: exclude_from_search, wp_template: not public).
		if (Engine::preview()) return $post && isset(get_post_types(array('public' => true, 'exclude_from_search' => false))[$post->post_type]) ? $post : self::preview();
		// in_the_loop() reads the main query only: a custom loop's item (core Query Loop) is another WP_Post instance, so only the archive's own first result is dropped.
		if ($post && !is_singular() && !in_the_loop() && $post === ($GLOBALS['wp_query']->post ?? null)) return null;
		return $post && (is_post_publicly_viewable($post) || current_user_can('read_post', $post->ID)) ? $post : null;
	}

	/**
	 * The newest published post without a password, which stands in when a preview has no post; the filter `uniblocks_preview_post` may replace it (a post or its id).
	 *
	 * @return \WP_Post|null
	 */
	public static function preview(): ?\WP_Post {
		if (false === self::$preview) {
			$found = apply_filters('uniblocks_preview_post', get_posts(array('numberposts' => 1, 'has_password' => false))[0] ?? null);
			self::$preview = is_numeric($found) ? get_post((int) $found) : $found;
		}
		return self::$preview instanceof \WP_Post ? self::$preview : null;
	}

	/**
	 * Print a component for the current post.
	 *
	 * Without a post or output the front end prints nothing and a preview prints a placeholder, so the component stays visible in the editor.
	 *
	 * @param callable $print Prints the markup; receives the post.
	 * @return string
	 */
	public static function render(callable $print): string {
		$post = self::resolve();
		$html = $post ? self::with($post, $print) : '';
		return '' === $html && Engine::preview() ? '<p class="uniblocks-placeholder">' . esc_html($post ? __('The current post has nothing to show here.', 'uniblocks') : __('Add a published post to preview this component.', 'uniblocks')) . '</p>' : $html;
	}

	/**
	 * Run `$print` with the global post set to `$post` and restore it after, also when `$print` throws.
	 *
	 * The global post is left untouched when it already is `$post`, so a multi-page post keeps its page.
	 *
	 * @param \WP_Post $post  The post.
	 * @param callable $print Prints the markup; receives the post.
	 * @return string
	 */
	public static function with(\WP_Post $post, callable $print): string {
		$held  = $GLOBALS['post'] ?? null;
		$level = ob_get_level();
		ob_start();
		try {
			if ($held !== $post) {
				$GLOBALS['post'] = $post;
				setup_postdata($post);
			}
			$print($post);
			return (string) ob_get_clean();
		} finally {
			while (ob_get_level() > $level) ob_end_clean();
			if ($held !== $post) {
				if ($held) {
					$GLOBALS['post'] = $held;
					setup_postdata($held);
				} else {
					unset($GLOBALS['post']);
					wp_reset_postdata();
				}
			}
		}
	}
}
