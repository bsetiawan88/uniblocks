<?php
/**
 * Alert template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

$title = esc_html($props['title']);
$text  = wp_kses_post(wpautop($props['text']));
if ('' === $title && '' === $text) return;

// Without an icon of its own the box shows the icon of its variant. The box is part of the page from the start, so it is a note, not a live alert.
// The dismiss button needs the script: without it the box stays.
$icon = $props['icon'] ?: array('info' => 'info', 'success' => 'circle-check', 'warning' => 'triangle-exclamation-point', 'danger' => 'octagon-exclamation-point')[$props['variant']];
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-alert--' . $props['variant'], 'role' => 'note')); ?>>
<?php if ($props['showIcon']) : ?>
	<?php echo Icons::svg($icon, 'uniblocks-alert__icon'), "\n"; ?>
<?php endif; ?>
	<div class="uniblocks-alert__body">
<?php if ('' !== $title) : ?>
		<div class="uniblocks-alert__title"><?php echo $title; ?></div>
<?php endif; ?>
<?php if ('' !== $text) : ?>
		<div class="uniblocks-alert__text"><?php echo $text; ?></div>
<?php endif; ?>
	</div>
<?php if ($props['dismissible']) : ?>
	<button class="uniblocks-alert__dismiss" type="button" aria-label="<?php echo esc_attr(__('Dismiss', 'uniblocks')); ?>"><?php echo Icons::svg('x'); ?></button>
<?php endif; ?>
</div>
