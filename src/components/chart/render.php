<?php
/**
 * Chart template.
 *
 * Label and value pairs come from the CSV of the `data` property (plain text); rows whose value is not a number are
 * dropped, the first one is the header when its value is text, and a negative value counts as 0. The SVG is drawn here
 * without a library and hidden from screen readers, which read the visually hidden table instead.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$rows  = Html::csv($props['data']);
$head  = $rows && isset($rows[0][1]) && !is_numeric($rows[0][1]) ? array_shift($rows) : array();
$rows  = array_values(array_filter($rows, static fn($row) => isset($row[1]) && is_numeric($row[1]) && is_finite($row[1] + 0)));
$total = array_sum(array_map(static fn($row) => max(0, $row[1] + 0), $rows));
if (!$rows || $total <= 0 && 'pie' === $props['chartType']) return;

$count = count($rows);
$max   = max(array_map(static fn($row) => max(0, $row[1] + 0), $rows)) ?: 1;
$f     = static fn($n) => round($n, 2);
$svg   = '';
if ('pie' === $props['chartType']) {
	$angle = -M_PI / 2;
	foreach ($rows as $i => $row) {
		$share = max(0, $row[1] + 0) / $total;
		if ($share <= 0) continue;
		$end = $angle + $share * 2 * M_PI;
		$d   = $share >= 1 ? 'M100 20a80 80 0 1 1 0 160a80 80 0 1 1 0-160z' : sprintf('M100 100L%s %sA80 80 0 %d 1 %s %sZ', $f(100 + 80 * cos($angle)), $f(100 + 80 * sin($angle)), $share > 0.5 ? 1 : 0, $f(100 + 80 * cos($end)), $f(100 + 80 * sin($end)));
		$svg  .= '<path class="uniblocks-chart__s' . $i % 6 . '" d="' . $d . '"/>';
		$angle = $end;
	}
	$box = '0 0 200 200';
} else {
	$step = 360 / $count;
	$y    = static fn($row) => $f(200 - 180 * max(0, $row[1] + 0) / $max);
	$svg  = '<path class="uniblocks-chart__axis" d="M30 20V200H390"/>';
	if ('line' === $props['chartType']) $svg .= '<polyline class="uniblocks-chart__line" points="' . implode(' ', array_map(static fn($row, $i) => $f(30 + $step * ($i + 0.5)) . ',' . $y($row), $rows, array_keys($rows))) . '"/>';
	foreach ($rows as $i => $row) {
		$x    = 30 + $step * ($i + 0.5);
		$svg .= 'line' === $props['chartType'] ? '<circle class="uniblocks-chart__s0" cx="' . $f($x) . '" cy="' . $y($row) . '" r="4"/>' : '<rect class="uniblocks-chart__s0" x="' . $f($x - $step * 0.35) . '" y="' . $y($row) . '" width="' . $f($step * 0.7) . '" height="' . $f(200 - $y($row)) . '"/>';
		$svg .= '<text class="uniblocks-chart__label" x="' . $f($x) . '" y="216" text-anchor="middle">' . esc_html(mb_strimwidth($row[0], 0, max(3, (int) ($step / 6)), '…')) . '</text>';
	}
	$box = '0 0 400 224';
}
?>
<figure <?php echo Html::attrs($attrs, array('class' => 'uniblocks-chart--' . $props['chartType'])); ?>>
	<?php echo '' === $props['title'] ? '' : '<figcaption class="uniblocks-chart__title">' . esc_html($props['title']) . '</figcaption>'; ?>
	<svg class="uniblocks-chart__svg" viewBox="<?php echo esc_attr($box); ?>" aria-hidden="true" focusable="false"><?php echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numbers are rounded, labels went through esc_html(). ?></svg>
	<table class="uniblocks-chart__table">
		<?php echo '' === $props['title'] ? '' : '<caption>' . esc_html($props['title']) . '</caption>'; ?>
		<?php echo $head ? '<thead><tr><th scope="col">' . esc_html($head[0]) . '</th><th scope="col">' . esc_html($head[1]) . '</th></tr></thead>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here. ?>
		<tbody><?php foreach ($rows as $row) echo '<tr><th scope="row">' . esc_html($row[0]) . '</th><td>' . esc_html($row[1]) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here. ?></tbody>
	</table>
</figure>
