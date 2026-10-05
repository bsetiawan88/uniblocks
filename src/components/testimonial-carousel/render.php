<?php
/**
 * Testimonial carousel template.
 *
 * Each slide is the Testimonial component, which brings its own stylesheet.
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

$slides = array_filter(array_map(static fn($item) => Renderer::render('testimonial', $item + array('variant' => $props['variant'], 'order' => $props['order'], 'alignment' => 'center')), $props['items']));
if (!$slides) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-carousel', 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Testimonials', 'uniblocks'))); ?>>
	<div class="uniblocks-carousel__track uniblocks-testimonial-carousel__track" tabindex="0"><?php echo implode('', $slides); ?></div>
<?php if ($props['arrows']) : ?>
	<button class="uniblocks-testimonial-carousel__arrow uniblocks-testimonial-carousel__arrow--prev" type="button" data-uniblocks-carousel="prev" aria-label="<?php esc_attr_e('Previous', 'uniblocks'); ?>">&lsaquo;</button>
	<button class="uniblocks-testimonial-carousel__arrow uniblocks-testimonial-carousel__arrow--next" type="button" data-uniblocks-carousel="next" aria-label="<?php esc_attr_e('Next', 'uniblocks'); ?>">&rsaquo;</button>
<?php endif; ?>
<?php if ($props['dots']) : ?>
	<div class="uniblocks-testimonial-carousel__dots">
<?php foreach (array_keys(array_values($slides)) as $i) : ?>
		<button type="button" data-uniblocks-carousel-dot="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(__('Slide %d', 'uniblocks'), $i + 1)); ?>"></button>
<?php endforeach; ?>
	</div>
<?php endif; ?>
</div>
