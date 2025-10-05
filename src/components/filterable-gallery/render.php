<?php
/**
 * Filterable gallery template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$items = array_filter($props['items'], static fn($item) => Html::image($item['image'], 'thumbnail') && Html::media_url($item['image']));
if (!$items) return;

$group      = wp_unique_id('uniblocks-filterable-gallery-');
$categories = array_values(array_unique(array_filter(array_column($items, 'category'), 'strlen')));
?>
<div <?php echo $attrs; ?>>
<?php if ($categories) : ?>
	<div class="uniblocks-filterable-gallery__filters">
		<button class="uniblocks-filterable-gallery__filter" type="button" data-uniblocks-filter="" aria-pressed="true"><?php echo esc_html($props['allLabel']); ?></button>
<?php foreach ($categories as $category) : ?>
		<button class="uniblocks-filterable-gallery__filter" type="button" data-uniblocks-filter="<?php echo esc_attr($category); ?>" aria-pressed="false"><?php echo esc_html($category); ?></button>
<?php endforeach; ?>
	</div>
<?php endif; ?>
	<div class="uniblocks-filterable-gallery__grid">
<?php foreach ($items as $item) : ?>
		<a class="uniblocks-filterable-gallery__item" href="<?php echo Html::media_url($item['image']); ?>" data-uniblocks-lightbox="<?php echo esc_attr($group); ?>" data-uniblocks-group="<?php echo esc_attr($group); ?>" data-uniblocks-category="<?php echo esc_attr($item['category']); ?>" data-uniblocks-caption="<?php echo esc_attr($item['image']['alt']); ?>"><?php echo Html::image($item['image'], 'medium'); ?></a>
<?php endforeach; ?>
	</div>
</div>
