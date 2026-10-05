<?php
/**
 * product-description component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-description/component.json');

check('product-description gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-description') && '' === Renderer::render('product-description'));
check('product-description: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-description defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'heading' => false) === without_entrance(Schema::normalize($def['properties'], array())));
