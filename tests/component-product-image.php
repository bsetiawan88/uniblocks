<?php
/**
 * product-image component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-image/component.json');

check('product-image gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-image') && '' === Renderer::render('product-image'));
check('product-image: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-image defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'size' => 'woocommerce_single', 'badge' => true, 'link' => false) === without_entrance(Schema::normalize($def['properties'], array())));
