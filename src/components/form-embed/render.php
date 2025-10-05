<?php
/**
 * Form embed template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;

if (!defined('ABSPATH')) exit;

// Output is only the form plugin's own shortcode, and only for a plugin that is active and a form that exists (so a visitor never sees the plugin's "form not found" message). A builder preview shows a placeholder and loads no form scripts.
list($plugin, $id) = array_pad(explode(':', $props['form'], 2), 2, 0);
$id     = (int) $id;
$exists = match ($plugin) {
	'cf7'          => array('contact-form-7', class_exists('WPCF7', false) && 'wpcf7_contact_form' === get_post_type($id) && 'publish' === get_post_status($id)),
	'wpforms'      => array('wpforms', function_exists('wpforms') && 'wpforms' === get_post_type($id) && 'publish' === get_post_status($id)),
	'fluentform'   => array('fluentform', defined('FLUENTFORM') && (bool) $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare("SELECT id FROM {$GLOBALS['wpdb']->prefix}fluentform_forms WHERE id = %d", $id))),
	'gravityforms' => array('gravityform', class_exists('GFAPI', false) && GFAPI::form_id_exists($id)),
	default        => array('', false),
};
if (!$id || !$exists[1]) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Choose a form of an active form plugin to show it here.', 'uniblocks') . '</p>' : null;
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The chosen form shows here on the page.', 'uniblocks') . '</p>';
echo '<div ' . $attrs . '>' . do_shortcode(sprintf('[%s id="%d"]', $exists[0], $id)) . '</div>';
