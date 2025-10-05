<?php
/**
 * Timeline template.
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

// An item is a marker on the line and, beside it, its date, its title and its text; the marker holds the icon of the
// item, or is a plain dot, and is decorative. The date is text as written. An item without a date, a title and a text is left out.
$tag  = tag_escape($props['titleTag']);
$rows = array();
foreach ($props['items'] as $item) {
	$text = wp_kses_post(wpautop($item['text']));
	$body = ('' === $item['date'] ? '' : '<div class="uniblocks-timeline__date">' . esc_html($item['date']) . '</div>') . ('' === $item['title'] ? '' : '<' . $tag . ' class="uniblocks-timeline__title">' . esc_html($item['title']) . '</' . $tag . '>') . ('' === $text ? '' : '<div class="uniblocks-timeline__text">' . $text . '</div>');
	if ('' !== $body) $rows[] = '<li class="uniblocks-timeline__item"><span class="uniblocks-timeline__marker" aria-hidden="true">' . Icons::svg($item['icon']) . '</span><div class="uniblocks-timeline__content">' . $body . '</div></li>';
}
if (!$rows) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-timeline--' . $props['layout'])); ?>>
	<ol class="uniblocks-timeline__list" role="list">
		<?php echo implode("\n\t\t", $rows), "\n"; ?>
	</ol>
</div>
