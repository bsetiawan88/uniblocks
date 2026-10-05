<?php
/**
 * related-products component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/related-products/component.json');

check('related-products gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('related-products') && '' === Renderer::render('related-products'));
check('related-products: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('related-products defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'count' => 4, 'columns' => 4, 'orderBy' => 'rand') === without_entrance(Schema::normalize($def['properties'], array())));
