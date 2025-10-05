<?php
/**
 * order-tracking component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/order-tracking/component.json');

check('order-tracking gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('order-tracking') && '' === Renderer::render('order-tracking'));
check('order-tracking: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('order-tracking defaults: every property is normalized to its default', is_array($def) && array('alignment' => 'left') === without_entrance(Schema::normalize($def['properties'], array())));
