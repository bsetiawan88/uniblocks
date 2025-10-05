<?php
/**
 * product-meta component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-meta/component.json');

check('product-meta gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-meta') && '' === Renderer::render('product-meta'));
check('product-meta: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-meta defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'layout' => 'stacked') === without_entrance(Schema::normalize($def['properties'], array())));
