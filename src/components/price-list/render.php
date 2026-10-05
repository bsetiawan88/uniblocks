<?php
/**
 * Price list template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// An item is its name and its price on one line, over its description, next to its thumbnail when it has one.
// The price is text as written, currency included. An item without a name, a price and a description is left out.
// The thumbnail is decorative next to the name: a media library image keeps the alt text of the library, any other gets an empty one.
$part = static fn(string $tag, string $name, string $text) => '' === $text ? '' : '<' . $tag . ' class="uniblocks-price-list__' . $name . '">' . esc_html($text) . '</' . $tag . '>';
$rows = array();
foreach ($props['items'] as $item) {
	$head = $part('span', 'name', $item['title']) . $part('span', 'price', $item['price']);
	$body = ('' === $head ? '' : '<div class="uniblocks-price-list__head">' . $head . '</div>') . $part('div', 'summary', $item['summary']);
	if ('' !== $body) $rows[] = '<li class="uniblocks-price-list__item">' . Html::image(array('alt' => '') + $item['image'], 'thumbnail', 'uniblocks-price-list__thumb') . '<div class="uniblocks-price-list__body">' . $body . '</div></li>';
}
if (!$rows) return;

$tag = tag_escape($props['titleTag']);
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
<?php if ('' !== $props['title']) : ?>
	<<?php echo $tag; ?> class="uniblocks-price-list__title"><?php echo esc_html($props['title']); ?></<?php echo $tag; ?>>
<?php endif; ?>
	<ul class="uniblocks-price-list__items" role="list">
		<?php echo implode("\n\t\t", $rows), "\n"; ?>
	</ul>
</div>
