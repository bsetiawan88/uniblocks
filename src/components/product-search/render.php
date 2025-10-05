<?php
/**
 * Product search template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// The form, its labels and its product-only query (post_type=product) are WooCommerce's own.
echo '<div ' . Html::attrs($attrs, array('class' => 'uniblocks-product-search--' . $props['alignment'])) . '>' . get_product_search_form(false) . '</div>';
