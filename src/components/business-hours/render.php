<?php
/**
 * Business hours template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// A row is a day and its hours: the opening and the closing time, or the text of a closed day when it has neither.
// Every row names its day in a data attribute and the script marks the rows of today: the day is the visitor's,
// read in the browser, as a cached page would keep the day it was built on. Without the script the list reads the same.
$days = $component['properties']['hours']['fields']['day']['options'];
$rows = array();
foreach ($props['hours'] as $row) {
	$time   = implode(' &ndash; ', array_filter(array(esc_html($row['opens']), esc_html($row['closes'])), 'strlen'));
	$rows[] = '<li class="uniblocks-business-hours__row' . ('' === $time ? ' uniblocks-business-hours__row--closed' : '') . '" data-uniblocks-day="' . esc_attr($row['day']) . '"><span class="uniblocks-business-hours__day">' . esc_html($days[$row['day']]) . '</span> <span class="uniblocks-business-hours__time">' . ('' === $time ? esc_html($props['closedLabel']) : $time) . '</span></li>';
}
if (!$rows) return;
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
	<ul class="uniblocks-business-hours__list" role="list">
		<?php echo implode("\n\t\t", $rows), "\n"; ?>
	</ul>
</div>
