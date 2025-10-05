<?php
/**
 * External form template (R43): one shortcode of an installed form plugin, run only when its tag is registered.
 *
 * The value must be a single shortcode `[tag attributes]` with no bracket, `<` or `>` inside; anything else prints nothing
 * (a note in a builder preview, and to editors on the page when it is empty, written without brackets: Beaver Builder and the_content run do_shortcode() on the output again). The form plugin owns submission, storage, email and spam protection.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;

if (!defined('ABSPATH')) exit;

if (!preg_match('/^\[([\w-]+)(?:\s[^\[\]<>]*)?\]$/', trim($props['shortcode']), $code) || !shortcode_exists($code[1])) return ($note = Engine::preview() ? __('Enter one shortcode of an active form plugin, such as Contact Form 7, WPForms, Fluent Forms or Forminator.', 'uniblocks') : ('' === trim($props['shortcode']) && current_user_can('edit_posts') ? __('Add a form shortcode in this block', 'uniblocks') : '')) ? print '<p class="uniblocks-placeholder">' . esc_html($note) . '</p>' : null;
echo '<div ' . $attrs . '>' . do_shortcode($code[0]) . '</div>';
