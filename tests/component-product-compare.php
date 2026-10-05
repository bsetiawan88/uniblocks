<?php
/**
 * product-compare component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-compare/component.json');

check('product-compare gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-compare') && '' === Renderer::render('product-compare'));
check('product-compare: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-compare defaults: every property is normalized to its default', is_array($def) && array('products' => array(array('product' => 0), array('product' => 0)), 'showImage' => true, 'showPrice' => true, 'showRating' => true, 'showStock' => true, 'showSku' => false, 'showDimensions' => false, 'showWeight' => false, 'showAttributes' => true, 'showButton' => true) === without_entrance(Schema::normalize($def['properties'], array())));
