<?php
/**
 * featured-category component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/featured-category/component.json');

check('featured-category gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('featured-category') && '' === Renderer::render('featured-category'));
check('featured-category: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('featured-category defaults: every property is normalized to its default', is_array($def) && array('category' => '', 'size' => 'woocommerce_single', 'showDescription' => true, 'button' => 'Shop now', 'overlayColor' => '', 'height' => 360) === without_entrance(Schema::normalize($def['properties'], array())));
