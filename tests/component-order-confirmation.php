<?php
/**
 * order-confirmation component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/order-confirmation/component.json');

check('order-confirmation gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('order-confirmation') && '' === Renderer::render('order-confirmation'));
check('order-confirmation: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('order-confirmation defaults: every property is normalized to its default', is_array($def) && array('showDetails' => true) === without_entrance(Schema::normalize($def['properties'], array())));
