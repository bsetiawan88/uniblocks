<?php
/**
 * Image carousel template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
if (!$props['images']) return;

$class = 'uniblocks-image-carousel__slide';
$slides = $props['lightbox'] ? Html::gallery($props['images'], wp_unique_id('uniblocks-image-carousel-'), $props['imageSize'], $class) : implode('', array_map(static fn($image) => Html::image($image, $props['imageSize'], $class), $props['images']));
if ('' === $slides) return;
$count = count($props['images']);
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-carousel', 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Image carousel', 'uniblocks'))); ?>>
	<div class="uniblocks-carousel__track uniblocks-image-carousel__track" tabindex="0"><?php echo $slides; ?></div>
<?php if ($props['arrows']) : ?>
	<button class="uniblocks-image-carousel__arrow uniblocks-image-carousel__arrow--prev" type="button" data-uniblocks-carousel="prev" aria-label="<?php esc_attr_e('Previous', 'uniblocks'); ?>">&lsaquo;</button>
	<button class="uniblocks-image-carousel__arrow uniblocks-image-carousel__arrow--next" type="button" data-uniblocks-carousel="next" aria-label="<?php esc_attr_e('Next', 'uniblocks'); ?>">&rsaquo;</button>
<?php endif; ?>
<?php if ($props['dots']) : ?>
	<div class="uniblocks-image-carousel__dots">
<?php for ($i = 0; $i < $count; $i++) : ?>
		<button type="button" data-uniblocks-carousel-dot="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(__('Slide %d', 'uniblocks'), $i + 1)); ?>"></button>
<?php endfor; ?>
	</div>
<?php endif; ?>
</div>
