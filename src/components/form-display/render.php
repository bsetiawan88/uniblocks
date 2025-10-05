<?php
/**
 * Form (display only) template: the look of a form, never a working one (R36).
 *
 * No `<form>` element, no action or method, no field name: nothing can be submitted, collected or sent. Inputs and text
 * areas are read-only and the select disabled, all out of the tab order; the button is `type="button"` without a handler,
 * and the component has no script.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$title  = esc_html($props['title']);
$fields = array_filter($props['fields'], static fn($field) => '' !== $field['label'] . $field['placeholder'] . $field['options']);
if ('' === $title && !$fields && '' === $props['buttonLabel']) return;
$tag = tag_escape($props['titleTag']);
?>
<div <?php echo Html::attrs($attrs, array('role' => 'group', 'aria-label' => $props['title'])); ?>>
<?php if ('' !== $title) : ?>
	<<?php echo $tag; ?> class="uniblocks-form-display__title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php foreach ($fields as $field) : ?>
	<label class="uniblocks-form-display__field">
		<span class="uniblocks-form-display__label"><?php echo esc_html($field['label']); ?></span>
<?php if ('select' === $field['type']) : ?>
		<select class="uniblocks-form-display__control" disabled tabindex="-1"><?php foreach (array_filter(array_map('trim', explode(',', $field['options'])), 'strlen') as $option) echo '<option>', esc_html($option), '</option>'; ?></select>
<?php elseif ('textarea' === $field['type']) : ?>
		<textarea class="uniblocks-form-display__control" placeholder="<?php echo esc_attr($field['placeholder']); ?>" readonly tabindex="-1"></textarea>
<?php else : ?>
		<input class="uniblocks-form-display__control" type="<?php echo esc_attr($field['type']); ?>" placeholder="<?php echo esc_attr($field['placeholder']); ?>" readonly tabindex="-1">
<?php endif; ?>
	</label>
<?php endforeach; ?>
<?php if ('' !== $props['buttonLabel']) : ?>
	<button class="uniblocks-form-display__button" type="button" tabindex="-1" aria-disabled="true"><?php echo esc_html($props['buttonLabel']), Icons::svg($props['buttonIcon'], 'uniblocks-form-display__icon'); ?></button>
<?php endif; ?>
</div>
