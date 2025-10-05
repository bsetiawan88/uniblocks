<?php
/**
 * payment-icons component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/payment-icons/component.json');

check('payment-icons gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('payment-icons') && '' === Renderer::render('payment-icons'));
check('payment-icons: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('payment-icons defaults: every property is normalized to its default', is_array($def) && array('showTitles' => false, 'alignment' => 'start', 'size' => 24) === without_entrance(Schema::normalize($def['properties'], array())));
