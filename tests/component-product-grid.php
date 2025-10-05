<?php
/**
 * product-grid component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-grid/component.json');

check('product-grid gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-grid') && '' === Renderer::render('product-grid'));
check('product-grid: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-grid defaults: every property is normalized to its default', is_array($def) && array('preset' => 'all', 'category' => '', 'tag' => '', 'limit' => 8, 'columns' => 4, 'orderBy' => 'date', 'order' => 'DESC', 'paginate' => false) === without_entrance(Schema::normalize($def['properties'], array())));
