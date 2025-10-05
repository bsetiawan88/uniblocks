<?php
/**
 * category-grid component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/category-grid/component.json');

check('category-grid gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('category-grid') && '' === Renderer::render('category-grid'));
check('category-grid: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('category-grid defaults: every property is normalized to its default', is_array($def) && array('number' => 8, 'columns' => 4, 'parent' => 'top', 'hideEmpty' => true, 'orderBy' => 'name') === without_entrance(Schema::normalize($def['properties'], array())));
