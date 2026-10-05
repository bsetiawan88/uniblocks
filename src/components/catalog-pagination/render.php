<?php
/**
 * Catalog Pagination template.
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

// Only on product archives; a preview prints WooCommerce's markup for sample loop props (40 products, 12 per page) and resets them.
$preview = Engine::preview();
if (!$preview && !(is_shop() || is_product_taxonomy())) return;
$preview ? wc_setup_loop(array('is_paginated' => true, 'total' => 40, 'per_page' => 12, 'current_page' => 1, 'total_pages' => 4)) : wc_setup_loop();
ob_start();
woocommerce_pagination();
$html = trim(ob_get_clean());
if ($preview) wc_reset_loop();
if ('' !== $html) echo '<div ' . Html::attrs($attrs, array('class' => 'woocommerce uniblocks-catalog-pagination--' . $props['alignment'])) . '>' . $html . '</div>';
