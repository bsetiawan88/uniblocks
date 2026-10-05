<?php
/**
 * Payment icons template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// Gateways are site settings, not visitor data. An icon prints only when every <img> is on this site's host (relative included); a gateway with another or no icon prints its title.
$host  = wp_parse_url(home_url(), PHP_URL_HOST);
$items = '';
foreach (WC()->payment_gateways()->payment_gateways() as $gateway) {
	if ('yes' !== $gateway->enabled) continue;
	$icon = (string) $gateway->get_icon();
	$own  = preg_match_all('/<img[^>]+src=["\']([^"\']+)/i', $icon, $found) && !array_filter($found[1], static fn($src) => ($src_host = wp_parse_url($src, PHP_URL_HOST)) && $src_host !== $host);
	$title = esc_html(wp_strip_all_tags($gateway->get_title()));
	$items .= '<li class="uniblocks-payment-icons__item">' . ($own ? wp_kses_post($icon) . ($props['showTitles'] ? '<span class="uniblocks-payment-icons__title">' . $title . '</span>' : '') : '<span class="uniblocks-payment-icons__title">' . $title . '</span>') . '</li>';
}
if ('' !== $items) echo '<ul ' . Html::attrs($attrs, array('class' => 'uniblocks-payment-icons--' . $props['alignment'])) . '>' . $items . '</ul>';
