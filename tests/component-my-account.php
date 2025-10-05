<?php
/**
 * my-account component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/my-account/component.json');

check('my-account gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('my-account') && '' === Renderer::render('my-account'));
check('my-account: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('my-account defaults: every property is normalized to its default', is_array($def) && array('alignment' => 'left') === without_entrance(Schema::normalize($def['properties'], array())));
