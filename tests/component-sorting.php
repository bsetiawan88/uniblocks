<?php
/**
 * sorting component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/sorting/component.json');

check('sorting gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('sorting') && '' === Renderer::render('sorting'));
check('sorting: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('sorting defaults: every property is normalized to its default', is_array($def) && array('alignment' => 'end') === without_entrance(Schema::normalize($def['properties'], array())));
