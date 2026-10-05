<?php
/**
 * cross-sells component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/cross-sells/component.json');

check('cross-sells gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('cross-sells') && '' === Renderer::render('cross-sells'));
check('cross-sells: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('cross-sells defaults: every property is normalized to its default', is_array($def) && array('limit' => 2, 'columns' => 2, 'orderBy' => 'rand', 'order' => 'DESC') === without_entrance(Schema::normalize($def['properties'], array())));
