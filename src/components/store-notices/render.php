<?php
/**
 * Store notices template.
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

// Session notices exist only after an action (and printing them clears them), so a preview shows a sample and never touches the session; without notices nothing is printed, as WooCommerce always prints its empty wrapper.
if (!Engine::preview() && !wc_get_notices()) return;
ob_start();
if (!Engine::preview()) woocommerce_output_all_notices();
$html = ob_get_clean();
if (Engine::preview()) $html = '<div class="woocommerce-message" role="status">' . esc_html__('Sample notice: "Product" has been added to your cart.', 'uniblocks') . '</div>';
echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce uniblocks-store-notices--' . $props['alignment'])) . '>' . $html . '</div>';
