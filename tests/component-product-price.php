<?php
/**
 * product-price component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-price/component.json');

check('product-price gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-price') && '' === Renderer::render('product-price'));
check('product-price: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-price defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'alignment' => 'left', 'size' => NULL) === without_entrance(Schema::normalize($def['properties'], array())));
