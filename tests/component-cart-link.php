<?php
/**
 * cart-link component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/cart-link/component.json');

check('cart-link gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('cart-link') && '' === Renderer::render('cart-link'));
check('cart-link: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('cart-link defaults: every property is normalized to its default', is_array($def) && array('icon' => 'shopping-cart', 'label' => 'Cart', 'showCount' => true, 'showSubtotal' => false) === without_entrance(Schema::normalize($def['properties'], array())));
