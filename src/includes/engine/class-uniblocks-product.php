<?php
/**
 * WooCommerce product context.
 *
 * The only file of the engine that calls WooCommerce, and only after the
 * gate (`class_exists('WooCommerce', false)`) confirmed it is loaded: every
 * method answers null, '' or an empty list without it. WooCommerce's
 * business logic is never repeated here: templates call its own functions.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static product resolver and context wrapper.
 */
class Product {

	/**
	 * Scripts the wrapper never enqueues: it adds an AJAX request and a session cookie to every page view.
	 *
	 * @var string[]
	 */
	const NEVER = array('wc-cart-fragments');

	/**
	 * Request cache of the preview product: false until first read, then a product or null.
	 *
	 * @var \WC_Product|null|false
	 */
	private static $preview = false;

	/**
	 * Whether WooCommerce is loaded.
	 *
	 * @return bool
	 */
	public static function active(): bool {
		return class_exists('WooCommerce', false);
	}

	/**
	 * Resolve the product of a component, in this order: the picked product (published, or any status the user may read in a preview), the product of the current context, the current post when it is a product, the preview product (preview only).
	 *
	 * @param int $id Picked product id, 0 for the current product.
	 * @return \WC_Product|null
	 */
	public static function resolve(int $id): ?\WC_Product {
		if (!self::active()) return null;
		$picked = $id > 0 ? wc_get_product($id) : null;
		if ($picked && ('publish' === $picked->get_status() || (Engine::preview() && current_user_can('read_post', $picked->get_id())))) return $picked;
		if (($GLOBALS['product'] ?? null) instanceof \WC_Product) return $GLOBALS['product'];
		$post = $GLOBALS['post'] ?? null;
		if ($post && 'product' === ($post->post_type ?? '') && ($current = wc_get_product($post->ID))) return $current;
		return Engine::preview() ? self::preview() : null;
	}

	/**
	 * The newest published product, which stands in when a preview has no product; the filter `uniblocks_preview_product` may replace it (a product or its id).
	 *
	 * @return \WC_Product|null
	 */
	public static function preview(): ?\WC_Product {
		if (!self::active()) return null;
		if (false === self::$preview) {
			$found = apply_filters('uniblocks_preview_product', wc_get_products(array('limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects'))[0] ?? null);
			self::$preview = is_numeric($found) ? wc_get_product((int) $found) : $found;
		}
		return self::$preview instanceof \WC_Product ? self::$preview : null;
	}

	/**
	 * Print a component for a product with WooCommerce's context set around it.
	 *
	 * Sets the global post (through `Post::with()`) and product, runs `$print` and restores both, also
	 * when `$print` throws, so a nested call leaves the outer context as it was.
	 * Without a product the front end prints nothing and a preview prints a placeholder.
	 *
	 * @param int      $id      Picked product id, 0 for the current product.
	 * @param callable $print   Prints the markup; receives the product.
	 * @param string[] $scripts Handles to enqueue when WooCommerce registered them.
	 * @return string
	 */
	public static function render(int $id, callable $print, array $scripts = array()): string {
		if (!self::active()) return '';
		if (!($product = self::resolve($id))) return Engine::preview() ? '<p class="uniblocks-placeholder">' . esc_html__('Choose a product, or add one to the store, to preview this component.', 'uniblocks') . '</p>' : '';
		self::scripts($scripts);
		$held = $GLOBALS['product'] ?? null;
		try {
			return Post::with(get_post($product->get_id()), static function () use ($product, $print) {
				$GLOBALS['product'] = $product;
				$print($product);
			});
		} finally {
			if (null === $held) unset($GLOBALS['product']);
			else $GLOBALS['product'] = $held;
		}
	}

	/**
	 * Enqueue WooCommerce scripts for a component, also on block themes, and never the ones in `NEVER`.
	 *
	 * @param string[] $handles Handles to enqueue when WooCommerce registered them.
	 */
	public static function scripts(array $handles): void {
		// A block theme renders content before wp_enqueue_scripts, where WooCommerce registers its scripts and styles: run that registration once, earlier.
		if ($handles && class_exists('WC_Frontend_Scripts', false) && !wp_script_is('wc-single-product', 'registered')) \WC_Frontend_Scripts::load_scripts();
		$enqueue = static function () use ($handles) {
			foreach (array_diff($handles, self::NEVER) as $handle) if (wp_script_is($handle, 'registered')) wp_enqueue_script($handle);
		};
		$enqueue();
		// WooCommerce dequeues wc-single-product on block-theme product pages at wp_enqueue_scripts 20 (BlockTemplatesController::dequeue_legacy_scripts), which runs after a block template rendered: enqueue again after it.
		if ($handles) add_action('wp_enqueue_scripts', $enqueue, 21);
	}

	/**
	 * Enqueue the PhotoSwipe skin and print its markup once per request in wp_footer (WooCommerce prints it only on a product page).
	 */
	public static function photoswipe(): void {
		if (wp_style_is('photoswipe-default-skin', 'registered')) wp_enqueue_style('photoswipe-default-skin');
		if (did_action('uniblocks_photoswipe')) return;
		do_action('uniblocks_photoswipe');
		add_action('wp_footer', static fn() => wc_get_template('single-product/photoswipe.php'), 20);
	}

	/**
	 * Make WooCommerce record the products a visitor views, for Recently viewed.
	 *
	 * WooCommerce's own wc_track_product_view() (template_redirect 20) only runs while a Recently viewed widget is active in a sidebar and then writes its own session cookie `woocommerce_recently_viewed` (product ids); a filter on `sidebars_widgets` names one for that call only, and nothing is tracked here. On by default only when the `recently-viewed` component is registered; `uniblocks_track_recently_viewed` overrides.
	 */
	public static function track_views(): void {
		if (!self::active() || !is_singular('product') || !apply_filters('uniblocks_track_recently_viewed', null !== Registry::get('recently-viewed'))) return;
		$names = static fn(array $sidebars) => $sidebars + array('uniblocks-views' => array('woocommerce_recently_viewed_products-0'));
		add_filter('sidebars_widgets', $names);
		add_action('template_redirect', static fn() => remove_filter('sidebars_widgets', $names), 21);
	}

	/**
	 * Options of a product picker that has no search (Elementor, Beaver Builder): the current product and the newest 500 published products (a site with more is not covered; there is no AJAX search).
	 *
	 * @return array Name by id; 0 is the current product. Empty without WooCommerce.
	 */
	public static function options(): array {
		static $list;
		if (!self::active()) return array();
		$list ??= array(0 => __('Current product', 'uniblocks')) + array_column(array_map(static fn($product) => array($product->get_id(), $product->get_name()), wc_get_products(array('limit' => 500, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects'))), 1, 0);
		return $list;
	}
}
