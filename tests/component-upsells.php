<?php
/**
 * upsells component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/upsells/component.json');

check('upsells gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('upsells') && '' === Renderer::render('upsells'));
check('upsells: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('upsells defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'count' => 4, 'columns' => 4, 'orderBy' => 'rand') === without_entrance(Schema::normalize($def['properties'], array())));
