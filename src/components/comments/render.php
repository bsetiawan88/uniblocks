<?php
/**
 * Comments template.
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

// Only the comments of the queried, published post (never of a password-protected one) come from the theme's template; there is no comment flow in a builder.
if (Engine::preview()) return print '<p class="uniblocks-placeholder">' . esc_html__('The comments of the post show here on its page.', 'uniblocks') . '</p>';
if (!is_singular() || !is_post_publicly_viewable(get_queried_object()) || post_password_required()) return;
// Without avatars WordPress prints none and requests nothing from Gravatar; the form is only hidden, as the theme prints it.
$avatars = static fn() => '0';
if (!$props['showAvatars']) add_filter('pre_option_show_avatars', $avatars);
// A block theme has no comments.php: WordPress then falls back to its theme-compat file and its deprecation notice, which core's Comments block silences the same way.
add_filter('deprecated_file_trigger_error', '__return_false');
ob_start();
try {
	comments_template();
} finally {
	$html = ob_get_clean();
	remove_filter('pre_option_show_avatars', $avatars);
	remove_filter('deprecated_file_trigger_error', '__return_false');
}
if ('' !== trim($html)) echo '<div ' . Html::attrs($attrs, array('class' => $props['showForm'] ? '' : 'uniblocks-comments--no-form')) . '>' . $html . '</div>';
