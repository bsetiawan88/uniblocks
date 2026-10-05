<?php
/**
 * product-search component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-search/component.json');

check('product-search gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-search') && '' === Renderer::render('product-search'));
check('product-search: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-search defaults: every property is normalized to its default', is_array($def) && array('alignment' => 'left', 'width' => 100) === without_entrance(Schema::normalize($def['properties'], array())));
