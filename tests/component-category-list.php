<?php
/**
 * category-list component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/category-list/component.json');

check('category-list gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('category-list') && '' === Renderer::render('category-list'));
check('category-list: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('category-list defaults: every property is normalized to its default', is_array($def) && array('showCount' => true, 'hierarchical' => true, 'hideEmpty' => true, 'maxDepth' => 0, 'orderBy' => 'name') === without_entrance(Schema::normalize($def['properties'], array())));
