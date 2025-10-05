<?php
/**
 * Login form template.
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

// Authentication is core's (wp_login_form posts to wp-login.php); the redirect never leaves the site. A builder preview always shows the form, inert.
$root = Html::attrs($attrs, array('class' => Engine::preview() ? 'is-preview' : ''));
if (is_user_logged_in() && !Engine::preview()) return print '<div ' . $root . '>' . ('' === $props['loggedInText'] ? '' : '<p class="uniblocks-login-form__text">' . esc_html($props['loggedInText']) . '</p>') . '<a class="uniblocks-login-form__logout" href="' . esc_url(wp_logout_url(home_url('/'))) . '">' . esc_html__('Log out', 'uniblocks') . '</a></div>';
$redirect = wp_validate_redirect(esc_url_raw($props['redirect']['url'] ?? ''), '') ?: home_url(add_query_arg(array()));
echo '<div ' . $root . '>' . wp_login_form(array('echo' => false, 'redirect' => $redirect, 'remember' => $props['showRemember'], 'form_id' => wp_unique_id('uniblocks-login-form-')));
if ($props['showLostPassword']) echo '<a class="uniblocks-login-form__lost" href="' . esc_url(wp_lostpassword_url($redirect)) . '">' . esc_html__('Lost your password?', 'uniblocks') . '</a>';
echo '</div>';
