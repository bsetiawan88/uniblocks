<?php
/**
 * Slider template.
 *
 * Each slide has one background image (the first loads eagerly, the rest lazily) and a Button component.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;
if (!$props['slides']) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-carousel', 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Slider', 'uniblocks'))); ?>>
	<div class="uniblocks-carousel__track uniblocks-slider__track" tabindex="0">
<?php foreach ($props['slides'] as $i => $slide) : $image = Html::image(array('alt' => '') + $slide['image'], 'full', 'uniblocks-slider__image'); ?>
		<div class="uniblocks-slider__slide" role="group" aria-roledescription="slide">
<?php if ($image) echo "\t\t\t", $i ? $image : str_replace(' loading="lazy"', ' loading="eager"', $image), "\n"; ?>
			<div class="uniblocks-slider__content">
<?php if ('' !== $slide['heading']) : ?>
				<h2 class="uniblocks-slider__heading"><?php echo esc_html($slide['heading']); ?></h2>
<?php endif; ?>
<?php if ('' !== $slide['text']) : ?>
				<p class="uniblocks-slider__text"><?php echo esc_html($slide['text']); ?></p>
<?php endif; ?>
				<?php echo Renderer::render('button', array('label' => $slide['buttonLabel'], 'link' => $slide['link'])); ?>
			</div>
		</div>
<?php endforeach; ?>
	</div>
<?php if ($props['arrows']) : ?>
	<button class="uniblocks-slider__arrow uniblocks-slider__arrow--prev" type="button" data-uniblocks-carousel="prev" aria-label="<?php esc_attr_e('Previous', 'uniblocks'); ?>">&lsaquo;</button>
	<button class="uniblocks-slider__arrow uniblocks-slider__arrow--next" type="button" data-uniblocks-carousel="next" aria-label="<?php esc_attr_e('Next', 'uniblocks'); ?>">&rsaquo;</button>
<?php endif; ?>
<?php if ($props['dots']) : ?>
	<div class="uniblocks-slider__dots">
<?php foreach (array_keys($props['slides']) as $i) : ?>
		<button type="button" data-uniblocks-carousel-dot="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(__('Slide %d', 'uniblocks'), $i + 1)); ?>"></button>
<?php endforeach; ?>
	</div>
<?php endif; ?>
</div>
