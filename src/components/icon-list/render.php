<?php
/**
 * Icon list template.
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

// The list variant is the original output: a row is its icon and its text, inside a link when the row has one; a row without text is left out.
// A card variant prints the icon, a title (its own, else the text) and an optional description, which a link wraps as one row.
// The root names its role: a list without markers is otherwise not announced as a list by every screen reader.
$list = 'list' === $props['variant'];
$rows = array();
if ($list) {
	foreach ($props['items'] as $item) {
		if ('' === $item['text']) continue;
		$link   = Html::link($item['link']);
		$row    = Icons::svg($item['icon'], 'uniblocks-icon-list__icon') . '<span class="uniblocks-icon-list__text">' . esc_html($item['text']) . '</span>';
		$rows[] = $link ? '<a class="uniblocks-icon-list__link"' . $link . '>' . $row . '</a>' : $row;
	}
} else {
	$circle = in_array($props['variant'], array('cards', 'mini', 'compact', 'badge'), true);
	foreach ($props['items'] as $item) {
		$title = '' !== $item['title'] ? $item['title'] : $item['text'];
		$text  = wp_kses_post(wpautop($item['description']));
		if ('' === $title && '' === $text) continue;
		$row = Icons::svg($item['icon'], 'uniblocks-icon-list__icon' . ($circle ? ' uniblocks-icon-list__icon--circle' : ''));
		if ('' !== $title) $row .= '<span class="uniblocks-icon-list__title">' . esc_html($title) . '</span>';
		if ('' !== $text) $row .= '<div class="uniblocks-icon-list__description">' . $text . '</div>';
		$link   = Html::link($item['link']);
		$rows[] = $link ? '<a class="uniblocks-icon-list__link"' . $link . '>' . $row . '</a>' : $row;
	}
}
if (!$rows) return;
$class = $list
	? 'uniblocks-icon-list--' . $props['layout'] . ($props['divider'] ? ' uniblocks-icon-list--divider' : '')
	: 'uniblocks-icon-list--' . $props['variant'] . ' uniblocks-icon-list--cols-' . $props['columns'];
?>
<ul <?php echo Html::attrs($attrs, array('class' => $class, 'role' => 'list')); ?>>
<?php foreach ($rows as $row) : ?>
	<li class="uniblocks-icon-list__item"><?php echo $row; ?></li>
<?php endforeach; ?>
</ul>
