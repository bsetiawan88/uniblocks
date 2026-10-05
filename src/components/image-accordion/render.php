<?php
/**
 * Image accordion template.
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
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-image-accordion--' . $props['direction'] . ' uniblocks-image-accordion--' . $props['trigger'])); ?>>
<?php foreach ($props['items'] as $index => $item) : $link = Html::link($item['link']); ?>
	<div class="uniblocks-image-accordion__item<?php echo $index ? '' : ' is-open'; ?>">
		<?php echo Html::image($item['image'], 'large', 'uniblocks-image-accordion__image'); ?>
		<button class="uniblocks-image-accordion__button" type="button" aria-expanded="<?php echo $index ? 'false' : 'true'; ?>"><span class="uniblocks-image-accordion__title"><?php echo esc_html($item['title']); ?></span></button>
		<div class="uniblocks-image-accordion__body">
<?php if ('' !== $item['text']) : ?>
			<p><?php echo esc_html($item['text']); ?></p>
<?php endif; ?>
<?php if ($link && '' !== $item['linkLabel']) : ?>
			<a class="uniblocks-image-accordion__link"<?php echo $link; ?>><?php echo esc_html($item['linkLabel']); ?></a>
<?php endif; ?>
		</div>
	</div>
<?php endforeach; ?>
</div>
