<?php
/**
 * account-link component tests: the WooCommerce gate and the normalized defaults.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def = Registry::load(UNIBLOCKS_PATH . 'components/account-link/component.json');

check('account-link gate: without WooCommerce the component is not registered and prints nothing', !class_exists('WooCommerce', false) && null === Registry::get('account-link') && '' === Renderer::render('account-link'));
check('account-link: the definition needs WooCommerce and is built for the three builders', is_array($def) && 'woocommerce' === $def['plugin'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('account-link defaults: every property is normalized to its default', is_array($def) && array('icon' => 'circle-user', 'labelIn' => 'My account', 'labelOut' => 'Log in', 'showLogout' => false, 'logoutLabel' => 'Log out') === without_entrance(Schema::normalize($def['properties'], array())));
