<?php
/**
 * brand-showcase component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/brand-showcase/component.json');

check('brand-showcase gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('brand-showcase') && '' === Renderer::render('brand-showcase'));
check('brand-showcase: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('brand-showcase defaults: every property is normalized to its default', is_array($def) && array('layout' => 'logos', 'number' => 12, 'columns' => 4, 'hideEmpty' => true, 'orderBy' => 'name', 'showTopLinks' => true) === without_entrance(Schema::normalize($def['properties'], array())));
