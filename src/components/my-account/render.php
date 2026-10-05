<?php
/**
 * My account template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// Account data depends on the visitor and prints only on the page set as My account in WooCommerce (is_account_page()): elsewhere no cache headers are sent. A preview never shows the editor's own account.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The account area shows here on the page set as My account in the WooCommerce settings.', 'uniblocks') . '</p>';
if (is_account_page()) echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-my-account--' . $props['alignment'])) . '>' . do_shortcode('[woocommerce_my_account]') . '</div>';
