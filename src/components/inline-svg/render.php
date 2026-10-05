<?php
/**
 * Inline SVG template.
 *
 * The markup was rebuilt from an allowlist by the Schema `svg` mode, so it is printed as it is.
 * A title makes the image readable by screen readers; without one it is hidden from them.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

if ('' === $props['svg']) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-inline-svg--' . $props['alignment']) + ('' === $props['title'] ? array('aria-hidden' => 'true') : array('role' => 'img', 'aria-label' => $props['title']))); ?>><?php echo $props['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rebuilt from an allowlist by the Schema svg mode. ?></div>
