<?php
/**
 * TEST-ONLY stand-ins for the few WooCommerce symbols `Product` calls.
 *
 * Loaded by `tests/engine-e3.php` alone, never by the plugin: loading it
 * defines the `WooCommerce` class, which is what the gate looks for. Products
 * come from `$GLOBALS['uniblocks_products']`, newest first, keyed by id.
 *
 * @package Uniblocks
 */

class WooCommerce {}

/**
 * A product: an id, a status and a name.
 */
class WC_Product {
	public function __construct(private int $id, private string $status = 'publish', private string $name = '') {}
	public function get_id() {
		return $this->id;
	}
	public function get_status() {
		return $this->status;
	}
	public function get_name() {
		return $this->name ?: "Product $this->id";
	}
}

function wc_get_product($id = false) {
	$id = is_object($id) ? $id->ID : $id;
	return $GLOBALS['uniblocks_products'][$id] ?? false;
}

function wc_get_products($args = array()) {
	return array_slice(array_values(array_filter($GLOBALS['uniblocks_products'], static fn($product) => ($args['status'] ?? $product->get_status()) === $product->get_status())), 0, $args['limit'] ?? -1);
}

function get_the_ID() {
	return $GLOBALS['post']->ID ?? false;
}
