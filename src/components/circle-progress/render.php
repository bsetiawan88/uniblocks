<?php
/**
 * Circle progress template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$percent = (int) round($props['percent']);
$text    = '' === $props['text'] ? $percent . '%' : $props['text'];
?>
<div <?php echo Html::attrs($attrs, array('data-uniblocks-in-view' => '0.25', 'role' => 'progressbar', 'aria-label' => $text, 'aria-valuemin' => '0', 'aria-valuemax' => '100', 'aria-valuenow' => (string) $percent)); ?>>
	<svg class="uniblocks-circle-progress__svg" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
		<circle class="uniblocks-circle-progress__track" cx="50" cy="50" r="44" />
		<circle class="uniblocks-circle-progress__ring" cx="50" cy="50" r="44" pathLength="100" style="--uniblocks-percent: <?php echo $percent; ?>" />
	</svg>
	<span class="uniblocks-circle-progress__text" aria-hidden="true"><?php echo esc_html($text); ?></span>
</div>
