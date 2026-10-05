<?php
/**
 * Data table template.
 *
 * Rows come from the CSV of the `data` property (plain text, escaped here). The server prints a plain table;
 * the script adds the sort buttons and the search field when they are switched on.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$rows = Html::csv($props['data']);
if (!$rows) return;

$head = $props['header'] ? array_shift($rows) : array();
$cell = static fn(string $tag, array $row, string $scope = '') => '<tr>' . implode('', array_map(static fn($text) => "<$tag$scope>" . esc_html($text) . "</$tag>", $row)) . '</tr>';
?>
<div <?php echo Html::attrs($attrs, array('class' => $props['striped'] ? 'is-striped' : '', 'data-uniblocks-sortable' => $props['sortable'], 'data-uniblocks-search' => $props['searchable'] ? __('Search', 'uniblocks') : '', 'data-uniblocks-count' => __('%d rows', 'uniblocks'))); ?>>
	<div class="uniblocks-data-table__scroll">
		<table class="uniblocks-data-table__table">
			<?php echo '' === $props['caption'] ? '' : '<caption>' . esc_html($props['caption']) . '</caption>'; ?>
			<?php echo $head ? '<thead>' . $cell('th', $head, ' scope="col"') . '</thead>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every cell went through esc_html(). ?>
			<tbody><?php echo implode('', array_map(static fn($row) => $cell('td', $row), $rows)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every cell went through esc_html(). ?></tbody>
		</table>
	</div>
</div>
