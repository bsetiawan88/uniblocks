<?php
/**
 * Counter template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$sep = $props['separator'];
?>
<div <?php echo Html::attrs($attrs, array('data-uniblocks-in-view' => '0.5', 'data-uniblocks-start' => (string) $props['start'], 'data-uniblocks-end' => (string) $props['end'], 'data-uniblocks-duration' => (string) $props['duration'], 'data-uniblocks-separator' => $sep ? '1' : '')); ?>>
	<p class="uniblocks-counter__number"><?php echo esc_html($props['prefix']); ?><span class="uniblocks-counter__value"><?php echo esc_html($sep ? number_format_i18n($props['end']) : (string) $props['end']); ?></span><?php echo esc_html($props['suffix']); ?></p>
<?php if ('' !== $props['title']) : ?>
	<p class="uniblocks-counter__title"><?php echo esc_html($props['title']); ?></p>
<?php endif; ?>
</div>
