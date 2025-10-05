<?php
/**
 * recently-viewed component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/recently-viewed/component.json');

check('recently-viewed gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('recently-viewed') && '' === Renderer::render('recently-viewed'));
check('recently-viewed: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('recently-viewed defaults: every property is normalized to its default', is_array($def) && array('number' => 4) === without_entrance(Schema::normalize($def['properties'], array())));
