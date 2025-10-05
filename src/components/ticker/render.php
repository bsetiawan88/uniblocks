<?php
/**
 * Ticker template.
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

// The text mode prints the text of every item, as it always did; the image mode prints its image once (an item without
// one is left out), with an empty alt because the item's text does not describe the image. The link wraps whichever shows.
$image = 'image' === $props['media'];
$list  = static function (bool $copy) use ($props, $image) {
	echo '<ul class="uniblocks-ticker__list"' . ($copy ? ' aria-hidden="true" inert' : '') . '>';
	foreach ($props['items'] as $item) {
		$tag = esc_html($item['text']);
		if ($image) {
			$tag = Html::image(array('alt' => '') + $item['image'], 'medium', 'uniblocks-ticker__image');
			if ('' === $tag) continue;
		}
		$link = Html::link($item['link']);
		echo '<li class="uniblocks-ticker__item">' . ($link ? '<a' . $link . '>' . $tag . '</a>' : $tag) . '</li>';
	}
	echo '</ul>';
};
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-ticker--' . $props['direction'] . ($props['pauseOnHover'] ? ' uniblocks-ticker--pause' : '') . ($props['fade'] ? '' : ' uniblocks-ticker--no-fade'))); ?>>
<?php if ('' !== $props['label']) : ?>
	<span class="uniblocks-ticker__label"><?php echo esc_html($props['label']); ?></span>
<?php endif; ?>
	<div class="uniblocks-ticker__viewport"><div class="uniblocks-ticker__track"><?php $list(false); $list(true); ?></div></div>
</div>
