<?php
/**
 * Image hotspots template.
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

$image = Html::image($props['image'], 'large', 'uniblocks-image-hotspots__image');
if (!$image) return;

$id = wp_unique_id('uniblocks-image-hotspots-');
?>
<div <?php echo $attrs; ?>>
	<?php echo $image; ?>
<?php foreach ($props['points'] as $index => $point) : $link = Html::link($point['link']); ?>
	<div class="uniblocks-image-hotspots__point" style="left:<?php echo esc_attr((float) $point['x']); ?>%;top:<?php echo esc_attr((float) $point['y']); ?>%">
		<button class="uniblocks-image-hotspots__button" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr("$id-$index"); ?>" aria-label="<?php echo esc_attr($point['title']); ?>"><?php echo Icons::svg($point['icon']) ?: '+'; ?></button>
		<div class="uniblocks-image-hotspots__popover" id="<?php echo esc_attr("$id-$index"); ?>" role="region" aria-label="<?php echo esc_attr($point['title']); ?>" hidden>
			<strong><?php echo esc_html($point['title']); ?></strong>
<?php if ('' !== $point['text']) : ?>
			<p><?php echo esc_html($point['text']); ?></p>
<?php endif; ?>
<?php if ($link && '' !== $point['linkLabel']) : ?>
			<a<?php echo $link; ?>><?php echo esc_html($point['linkLabel']); ?></a>
<?php endif; ?>
		</div>
	</div>
<?php endforeach; ?>
</div>
