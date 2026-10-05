<?php
/**
 * Wave 3 WooCommerce components with the WooCommerce stand-ins loaded: registered, and an empty or placeholder output without a product.
 *
 * Runs after `engine-e3.php` (name order), which loads the stand-ins.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Product;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

require_once __DIR__ . '/stand-ins/woocommerce.php';

$bound = explode(' ', 'product-title product-price product-rating stock-status short-description product-meta product-image product-gallery product-description product-attributes product-tabs add-to-cart-button add-to-cart-form featured-product related-products');
$all   = array_merge($bound, explode(' ', 'upsells product-grid product-carousel products-in-tabs category-grid category-list featured-category product-search store-notices cart-link'));
$wave4 = explode(' ', 'product-reviews product-card product-page product-compare archive-products result-count sorting catalog-pagination product-filters mini-cart cart checkout order-confirmation my-account account-link order-tracking cross-sells brand-showcase reviews-showcase recently-viewed payment-icons');
$reset = static function (string $uri) {
	(new ReflectionProperty(Registry::class, 'definitions'))->setValue(null, null);
	(new ReflectionProperty(Product::class, 'preview'))->setValue(null, false);
	$_SERVER['REQUEST_URI'] = $uri;
	$GLOBALS['post'] = (object) array('ID' => 99, 'post_type' => 'page');
	unset($GLOBALS['product']);
};
$saved                            = $GLOBALS['uniblocks_products'] ?? array();
$GLOBALS['uniblocks_products'] = array();
$GLOBALS['uniblocks_user_can'] = true;

$reset('/blog/hello/');
check('wave 3 gate: with WooCommerce loaded all 25 components are registered', array() === array_filter($all, static fn($name) => !Registry::get($name)));
check('wave 3 front end: a product component without a product prints nothing', array() === array_filter(array_slice($bound, 0, 15), static fn($name) => '' !== Renderer::render($name)));
$reset('/wp-json/wp/v2/block-renderer/x');
check('wave 3 preview: a product component without any product prints the placeholder', array() === array_filter($bound, static fn($name) => false === strpos(Renderer::render($name), 'uniblocks-placeholder')));
check('wave 4 gate: with WooCommerce loaded all 21 components of Wave 4 batches are registered', array() === array_filter($wave4, static fn($name) => !Registry::get($name)));

$reset('/blog/hello/');
$GLOBALS['uniblocks_products'] = $saved;
unset($GLOBALS['post']);
