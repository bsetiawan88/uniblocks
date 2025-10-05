<?php
/**
 * product-tabs component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-tabs/component.json');

check('product-tabs gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-tabs') && '' === Renderer::render('product-tabs'));
check('product-tabs: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-tabs defaults: every property is normalized to its default', is_array($def) && array('product' => 0) === without_entrance(Schema::normalize($def['properties'], array())));
