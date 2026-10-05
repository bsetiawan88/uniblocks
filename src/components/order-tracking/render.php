<?php
/**
 * Order tracking template.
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

// WooCommerce's nonced form checks the order number against the billing email before it shows an order. The shortcode prints nothing without WC()->cart (WC_Shortcode_Order_Tracking::output()), which a REST preview lacks: a preview prints WooCommerce's empty form template (it reads the global post), as no order is requested there.
$form = Engine::preview() && null === WC()->cart ? (get_post() ? '<div class="woocommerce">' . wc_get_template_html('order/form-tracking.php') . '</div>' : '<p class="uniblocks-placeholder">' . esc_html__('The order tracking form shows here.', 'uniblocks') . '</p>') : do_shortcode('[woocommerce_order_tracking]');
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce uniblocks-order-tracking--' . $props['alignment'])) . '>' . $form . '</div>';
