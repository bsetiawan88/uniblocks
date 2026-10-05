<?php
/**
 * product-filters component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-filters/component.json');

check('product-filters gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-filters') && '' === Renderer::render('product-filters'));
check('product-filters: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-filters defaults: every property is normalized to its default', is_array($def) && array('filters' => array(array('type' => 'price', 'title' => 'Price', 'attribute' => '', 'queryType' => 'and', 'display' => 'list'), array('type' => 'active', 'title' => 'Active filters', 'attribute' => '', 'queryType' => 'and', 'display' => 'list'), array('type' => 'category', 'title' => 'Categories', 'attribute' => '', 'queryType' => 'and', 'display' => 'list'))) === without_entrance(Schema::normalize($def['properties'], array())));
