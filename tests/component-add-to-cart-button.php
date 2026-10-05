<?php
/**
 * add-to-cart-button component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/add-to-cart-button/component.json');

check('add-to-cart-button gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('add-to-cart-button') && '' === Renderer::render('add-to-cart-button'));
check('add-to-cart-button: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('add-to-cart-button defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'showPrice' => false, 'quantity' => 1) === without_entrance(Schema::normalize($def['properties'], array())));
