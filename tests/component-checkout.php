<?php
/**
 * checkout component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/checkout/component.json');

check('checkout gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('checkout') && '' === Renderer::render('checkout'));
check('checkout: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('checkout defaults: every property is normalized to its default', is_array($def) && array('orderReceived' => 'show') === without_entrance(Schema::normalize($def['properties'], array())));
