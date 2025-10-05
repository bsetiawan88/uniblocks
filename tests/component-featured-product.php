<?php
/**
 * featured-product component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/featured-product/component.json');

check('featured-product gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('featured-product') && '' === Renderer::render('featured-product'));
check('featured-product: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('featured-product defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'layout' => 'left', 'size' => 'woocommerce_single', 'showDescription' => true, 'button' => true, 'overlayColor' => '') === without_entrance(Schema::normalize($def['properties'], array())));
