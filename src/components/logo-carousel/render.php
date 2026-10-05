<?php
/**
 * Logo carousel template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// A logo is its image (its name is the alt text), inside a link when it has one; while it has no image its name stands in as text.
$logos = array();
foreach ($props['logos'] as $logo) {
	$name  = $logo['title'];
	$image = Html::image(array('alt' => '' === $name ? $logo['image']['alt'] : $name) + $logo['image'], 'medium', 'uniblocks-logo-carousel__image') ?: ('' === $name ? '' : '<span class="uniblocks-logo-carousel__name">' . esc_html($name) . '</span>');
	$link  = Html::link($logo['link']);
	if ($image) $logos[] = $link ? '<a class="uniblocks-logo-carousel__link"' . $link . '>' . $image . '</a>' : $image;
}
if (!$logos) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-carousel' . ($props['grayscale'] ? ' uniblocks-logo-carousel--grayscale' : ''), 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Logo carousel', 'uniblocks'))); ?>>
	<div class="uniblocks-carousel__track uniblocks-logo-carousel__track" tabindex="0">
<?php foreach ($logos as $logo) : ?>
		<div class="uniblocks-logo-carousel__slide"><?php echo $logo; ?></div>
<?php endforeach; ?>
	</div>
<?php if ($props['arrows']) : ?>
	<button class="uniblocks-logo-carousel__arrow uniblocks-logo-carousel__arrow--prev" type="button" data-uniblocks-carousel="prev" aria-label="<?php esc_attr_e('Previous', 'uniblocks'); ?>">&lsaquo;</button>
	<button class="uniblocks-logo-carousel__arrow uniblocks-logo-carousel__arrow--next" type="button" data-uniblocks-carousel="next" aria-label="<?php esc_attr_e('Next', 'uniblocks'); ?>">&rsaquo;</button>
<?php endif; ?>
<?php if ($props['dots']) : ?>
	<div class="uniblocks-logo-carousel__dots">
<?php foreach (array_keys($logos) as $i) : ?>
		<button type="button" data-uniblocks-carousel-dot="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(__('Slide %d', 'uniblocks'), $i + 1)); ?>"></button>
<?php endforeach; ?>
	</div>
<?php endif; ?>
</div>
