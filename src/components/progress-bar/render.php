<?php
/**
 * Progress bar template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
if (!$props['items']) return;
?>
<div <?php echo Html::attrs($attrs, array('data-uniblocks-in-view' => '0.25')); ?>>
<?php foreach ($props['items'] as $item) : $percent = (int) round($item['percent']); ?>
	<div class="uniblocks-progress-bar__item">
		<div class="uniblocks-progress-bar__head"><span><?php echo esc_html($item['label']); ?></span><?php if ($props['showPercent']) echo '<span>' . $percent . '%</span>'; ?></div>
		<div class="uniblocks-progress-bar__track" role="progressbar" aria-label="<?php echo esc_attr($item['label']); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $percent; ?>"><span class="uniblocks-progress-bar__fill" style="--uniblocks-percent: <?php echo $percent; ?>%"></span></div>
	</div>
<?php endforeach; ?>
</div>
