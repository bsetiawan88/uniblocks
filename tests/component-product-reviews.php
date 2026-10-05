<?php
/**
 * product-reviews component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-reviews/component.json');

check('product-reviews gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-reviews') && '' === Renderer::render('product-reviews'));
check('product-reviews: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-reviews defaults: every property is normalized to its default', is_array($def) && array('product' => 0, 'showForm' => true) === without_entrance(Schema::normalize($def['properties'], array())));
