<?php
/**
 * Shortcode / HTML template.
 *
 * The content is sanitized HTML (the Schema normalizer). Shortcodes run only
 * when the editor switches them on, on the already sanitized markup.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$html = $props['runShortcodes'] ? do_shortcode($props['content']) : $props['content'];
if ('' === trim($html)) return;
?>
<div <?php echo Html::attrs($attrs, array()); ?>><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized by the Schema normalizer, shortcodes by their own output. ?></div>
