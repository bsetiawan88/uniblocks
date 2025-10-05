<?php
/**
 * product-title component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-title/component.json');

check('product-title gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-title') && '' === Renderer::render('product-title'));
check('product-title: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-title defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'tag' => 'h1', 'link' => false, 'alignment' => 'left', 'size' => NULL) === without_entrance(Schema::normalize($def['properties'], array())));
