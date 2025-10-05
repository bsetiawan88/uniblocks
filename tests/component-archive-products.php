<?php
/**
 * archive-products component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/archive-products/component.json');

check('archive-products gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('archive-products') && '' === Renderer::render('archive-products'));
check('archive-products: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('archive-products defaults: every property is normalized to its default', is_array($def) && array('columns' => 4, 'showResultCount' => false, 'showSorting' => false, 'showPagination' => true) === without_entrance(Schema::normalize($def['properties'], array())));
