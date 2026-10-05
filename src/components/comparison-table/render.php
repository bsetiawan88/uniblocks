<?php
/**
 * Comparison table template: up to four plans in columns against a list of features.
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

// Plan N is the column of the Nth plan, and cell N of a feature belongs to it. A feature without a label is left out.
$plans    = array_slice($props['plans'], 0, 4);
$features = array_filter($props['features'], static fn($feature) => '' !== $feature['label']);
if (!$plans) return;

// A check and a cross are icons with a text only assistive technology reads; any other cell is its text.
$cell = static function (string $kind, string $text): string {
	if ('check' === $kind) return Icons::svg('check', 'uniblocks-comparison-table__mark') . '<span class="uniblocks-comparison-table__hidden">' . esc_html__('Included', 'uniblocks') . '</span>';
	if ('cross' === $kind) return Icons::svg('x', 'uniblocks-comparison-table__mark uniblocks-comparison-table__mark--no') . '<span class="uniblocks-comparison-table__hidden">' . esc_html__('Not included', 'uniblocks') . '</span>';
	return esc_html($text);
};
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
	<div class="uniblocks-comparison-table__scroll">
		<table class="uniblocks-comparison-table__table">
			<thead>
				<tr>
					<td></td>
					<?php foreach ($plans as $plan) : ?>
					<th scope="col" class="uniblocks-comparison-table__plan<?php echo $plan['highlighted'] ? ' uniblocks-comparison-table__plan--highlighted' : ''; ?>">
						<span class="uniblocks-comparison-table__name"><?php echo esc_html($plan['name']); ?></span>
						<?php if ('' !== $plan['price']) : ?><span class="uniblocks-comparison-table__price"><?php echo esc_html($plan['price']); ?></span><?php endif; ?>
					</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($features as $feature) : ?>
				<tr>
					<th scope="row" class="uniblocks-comparison-table__feature"><?php echo esc_html($feature['label']); ?></th>
					<?php foreach ($plans as $n => $plan) : ?>
					<td class="uniblocks-comparison-table__cell<?php echo $plan['highlighted'] ? ' uniblocks-comparison-table__cell--highlighted' : ''; ?>"><?php echo $cell($feature['cell' . ($n + 1)], $feature['text' . ($n + 1)]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?></td>
					<?php endforeach; ?>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
