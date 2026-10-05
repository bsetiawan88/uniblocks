<?php
/**
 * Account link template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

// The label follows the visitor's login, so a page cache must skip logged-in visitors; the log out link carries WooCommerce's nonce. A preview shows the logged-in variant.
$in = Engine::preview() || is_user_logged_in();
$label = $in ? $props['labelIn'] : $props['labelOut'];
echo '<div ' . Html::attrs($attrs, array()) . '><a class="uniblocks-account-link__link" href="' . esc_url(wc_get_page_permalink('myaccount')) . '">' . Icons::svg($props['icon'], 'uniblocks-account-link__icon');
if ('' !== $label) echo '<span class="uniblocks-account-link__label">' . esc_html($label) . '</span>';
echo '</a>';
if ($in && $props['showLogout']) echo '<a class="uniblocks-account-link__logout" href="' . esc_url(wc_logout_url()) . '">' . esc_html($props['logoutLabel']) . '</a>';
echo '</div>';
