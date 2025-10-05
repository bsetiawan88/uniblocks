<?php
/**
 * product-carousel component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/product-carousel/component.json');

check('product-carousel gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('product-carousel') && '' === Renderer::render('product-carousel'));
check('product-carousel: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('product-carousel defaults: every property is normalized to its default', is_array($def) && array('preset' => 'all', 'category' => '', 'tag' => '', 'limit' => 8, 'orderBy' => 'date', 'order' => 'DESC', 'arrows' => true, 'autoplay' => 0, 'perView' => 4, 'gap' => NULL) === without_entrance(Schema::normalize($def['properties'], array())));
