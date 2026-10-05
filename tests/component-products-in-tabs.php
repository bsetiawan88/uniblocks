<?php
/**
 * products-in-tabs component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/products-in-tabs/component.json');

check('products-in-tabs gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('products-in-tabs') && '' === Renderer::render('products-in-tabs'));
check('products-in-tabs: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('products-in-tabs defaults: every property is normalized to its default', is_array($def) && array('items' => array(array('title' => 'New arrivals', 'preset' => 'all', 'category' => ''), array('title' => 'Best sellers', 'preset' => 'best_selling', 'category' => ''), array('title' => 'On sale', 'preset' => 'on_sale', 'category' => '')), 'limit' => 4, 'columns' => 4, 'orderBy' => 'date') === without_entrance(Schema::normalize($def['properties'], array())));
