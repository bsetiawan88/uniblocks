<?php
/**
 * Engine stage E3 tests: the `plugin` gate, the `product` type, Engine::preview(),
 * and the WooCommerce context wrapper `Product`.
 *
 * The WooCommerce stand-ins define the `WooCommerce` class, which cannot be
 * undefined: the cases that need it run after the ones that need it absent.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Product;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Schema;

$definitions = new ReflectionProperty(Registry::class, 'definitions');
$preview     = new ReflectionProperty(Product::class, 'preview');
$report      = static function (array $definition) use ($definitions): string {
	$dir = UNIBLOCKS_PATH . 'components/zz-e3-scratch/';
	mkdir($dir);
	file_put_contents($dir . 'render.php', '<?php');
	file_put_contents($dir . 'component.json', json_encode($definition + array('name' => 'zz-e3-scratch', 'properties' => array('a' => array('type' => 'text')))));
	$GLOBALS['uniblocks_calls'] = array();
	$loaded = Registry::load($dir . 'component.json');
	$wrong  = $GLOBALS['uniblocks_calls']['_doing_it_wrong'] ?? array();
	array_map('unlink', glob($dir . '*'));
	rmdir($dir);
	return null !== $loaded ? ($wrong ? '(loaded, yet reported)' : '') : (1 === count($wrong) ? $wrong[0][1] : '(skipped without exactly one report)');
};
$listed = static function (array $definition) use ($definitions): bool {
	$dir = UNIBLOCKS_PATH . 'components/zz-e3-scratch/';
	mkdir($dir);
	file_put_contents($dir . 'render.php', '<?php');
	file_put_contents($dir . 'component.json', json_encode($definition + array('name' => 'zz-e3-scratch', 'properties' => array('a' => array('type' => 'text')))));
	$definitions->setValue(null, null);
	$found = isset(Registry::all()['zz-e3-scratch']);
	array_map('unlink', glob($dir . '*'));
	rmdir($dir);
	$definitions->setValue(null, null);
	return $found;
};
$product = array('type' => 'product');

// Without WooCommerce.
check('e3 gate: the WooCommerce class is absent and every Product method answers at once', !Product::active() && null === Product::resolve(5) && null === Product::preview() && '' === Product::render(5, static fn() => print 'x') && array() === Product::options());
check('e3 gate: a plugin component is left out of Registry::all() without its plugin, a plain one is kept', !$listed(array('plugin' => 'woocommerce')) && $listed(array()));

// Registry.
check('e3 registry: the plugin key and the product type are supported', array('woocommerce' => 'WooCommerce') === Registry::PLUGINS && in_array('product', Registry::TYPES, true) && 16 === count(Registry::TYPES));
check('e3 registry: a woocommerce component with a product property loads, the default 0 included', '' === $report(array('plugin' => 'woocommerce', 'properties' => array('p' => $product))) && '' === $report(array('plugin' => 'woocommerce', 'properties' => array('p' => $product + array('default' => 0)))));
check('e3 registry: a plugin that is not in the map is reported', str_contains($report(array('plugin' => 'foo')), 'plugin is not one of: woocommerce') && str_contains($report(array('plugin' => array('woocommerce'))), 'plugin is not one of'));
check('e3 registry: a product property needs plugin woocommerce and no default but 0', str_contains($report(array('properties' => array('p' => $product))), 'does not require "woocommerce"') && str_contains($report(array('plugin' => 'woocommerce', 'properties' => array('p' => $product + array('default' => 12)))), 'default that is not 0') && str_contains($report(array('plugin' => 'woocommerce', 'properties' => array('p' => $product + array('cssVar' => '--uniblocks-x')))), 'not a color or a number'));

// Schema.
$id = static fn($raw) => Schema::normalize(array('p' => $product), array('p' => $raw))['p'];
check('e3 schema: a product is a positive whole number or 0', 12 === $id(12) && 12 === $id('12') && 0 === $id('12,') && 0 === $id(-3) && 0 === $id(0) && 0 === $id(true) && 0 === $id('<script>') && 0 === $id(null) && 0 === $id(array(12)) && 0 === $id(1.5) && 0 === Schema::normalize(array('p' => $product), array())['p']);

// Engine::preview() with the real adapters (Gutenberg is the one available in tests).
$_SERVER['REQUEST_URI'] = '/blog/hello/';
check('e3 preview: false on a normal request', !Engine::preview() && !Gutenberg::is_preview());
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/block-renderer/uniblocks/heading?context=edit';
check('e3 preview: false on a REST request that is not the editor render, or without the REST constant', !Engine::preview());
define('REST_REQUEST', true);
check('e3 preview: true on a block-renderer REST request of a user who can edit posts, false for a visitor', Engine::preview() && Gutenberg::is_preview() && !($GLOBALS['uniblocks_user_can'] = false) && !Engine::preview() && ($GLOBALS['uniblocks_user_can'] = true));
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/posts';
check('e3 preview: false on another REST route', !Engine::preview());

// With WooCommerce.
require __DIR__ . '/stand-ins/woocommerce.php';
$product_of = static fn(int $id, string $status = 'publish') => $GLOBALS['uniblocks_products'][$id] = new WC_Product($id, $status);
$GLOBALS['uniblocks_products'] = array();
$product_of(3);
$product_of(2);
$product_of(1, 'draft');
$context = static function () {
	$GLOBALS['post']    = (object) array('ID' => 99, 'post_type' => 'page');
	$GLOBALS['product'] = null;
	unset($GLOBALS['product']);
};
$state   = static fn() => array($GLOBALS['post']->ID ?? null, isset($GLOBALS['product']) ? $GLOBALS['product']->get_id() : null);
$title   = static fn(WC_Product $p) => print $p->get_name() . '/' . $GLOBALS['post']->ID . '/' . $GLOBALS['product']->get_id();

check('e3 gate: with the WooCommerce class loaded a plugin component is registered', Product::active() && $listed(array('plugin' => 'woocommerce')));
$_SERVER['REQUEST_URI'] = '/blog/hello/';
$GLOBALS['uniblocks_user_can'] = true;
check('e3 resolve: a picked published product wins, a draft is only offered in a preview, an unknown id falls through', 3 === Product::resolve(3)->get_id() && null === Product::resolve(1) && null === Product::resolve(404));
$context();
$GLOBALS['product'] = $GLOBALS['uniblocks_products'][2];
check('e3 resolve: 0 gives the product of the current context, then the current post when it is a product', 2 === Product::resolve(0)->get_id());
unset($GLOBALS['product']);
$GLOBALS['post'] = (object) array('ID' => 3, 'post_type' => 'product');
check('e3 resolve: the current post that is a product', 3 === Product::resolve(0)->get_id());
$context();
check('e3 resolve: a page without a product gives null on the front end', null === Product::resolve(0));

// Preview product.
$preview->setValue(null, false);
$GLOBALS['uniblocks_registered_scripts'] = array('wc-single-product', 'wc-cart-fragments');
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/block-renderer/x';
check('e3 preview product: the newest published product stands in, in a preview only', 3 === Product::preview()->get_id() && 3 === Product::resolve(0)->get_id());
check('e3 preview product: a draft is offered to a user who can read it, in a preview', 1 === Product::resolve(1)->get_id());
$preview->setValue(null, false);
add_filter('uniblocks_preview_product', static fn() => 2);
check('e3 preview product: the filter replaces it, a product id included', 2 === Product::preview()->get_id());
$preview->setValue(null, false);
$GLOBALS['uniblocks_hooks']['uniblocks_preview_product'] = array();
$saved = $GLOBALS['uniblocks_products'];
$GLOBALS['uniblocks_products'] = array();
check('e3 preview product: a store without products gives null and the placeholder', null === Product::preview() && null === Product::resolve(0) && str_contains(Product::render(0, $title), 'class="uniblocks-placeholder"'));
$GLOBALS['uniblocks_products'] = $saved;
$preview->setValue(null, false);

// Wrapper.
$context();
$GLOBALS['uniblocks_calls'] = array();
check('e3 render: the callback sees the picked product as the global post and product', 'Product 3/3/3' === Product::render(3, $title));
check('e3 render: both globals are restored after a normal run', array(99, null) === $state() && 2 === count($GLOBALS['uniblocks_calls']['setup_postdata']));
$GLOBALS['product'] = $GLOBALS['uniblocks_products'][2];
check('e3 render: a nested render restores the outer context, in the callback and after', 'Product 3/3/3|3' === Product::render(3, static function () {
	echo Product::render(3, static fn() => print 'Product 3/3/3') . '|';
	echo $GLOBALS['product']->get_id();
}) && array(99, 2) === $state());
check('e3 render: an exception in the callback still restores both globals and the output buffer level', (static function () use ($state) {
	$level = ob_get_level();
	try {
		Product::render(3, static function () {
			echo 'partial';
			throw new RuntimeException('boom');
		});
	} catch (RuntimeException $e) {
		return array(99, 2) === $state() && ob_get_level() === $level;
	}
	return false;
})());
unset($GLOBALS['post'], $GLOBALS['product']);
$GLOBALS['uniblocks_calls'] = array();
Product::render(3, $title);
check('e3 render: with no outer post the post is unset and wp_reset_postdata() runs', !isset($GLOBALS['post'], $GLOBALS['product']) && 1 === count($GLOBALS['uniblocks_calls']['wp_reset_postdata'] ?? array()));
$context();
$_SERVER['REQUEST_URI'] = '/blog/hello/';
check('e3 render: no product prints nothing on the front end', '' === Product::render(0, $title));
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/block-renderer/x';
check('e3 render: no product and no store product prints the placeholder in a preview', 'Product 3/3/3' === Product::render(0, $title));
$GLOBALS['uniblocks_calls'] = array();
Product::render(3, static fn() => null, array('wc-single-product', 'wc-cart-fragments', 'wc-missing'));
check('e3 render: only registered scripts are enqueued and wc-cart-fragments never', array(array('wc-single-product')) === ($GLOBALS['uniblocks_calls']['wp_enqueue_script'] ?? array()));

// Options.
$list = Product::options();
check('e3 options: the current product and the published products', array(0 => 'Current product', 3 => 'Product 3', 2 => 'Product 2') === $list);
unset($GLOBALS['post'], $GLOBALS['product']);
