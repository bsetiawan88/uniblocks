<?php
/**
 * Modal template.
 *
 * The trigger is a lightbox link to a template next to it; the lightbox helper shows a copy of that template in its native dialog.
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

$content = wp_kses_post(wpautop($props['content']));
$image   = Html::image($props['image'], 'large', 'uniblocks-modal__image');
if ('' === $props['triggerLabel'] || ('' === $props['title'] && '' === $content && !$image)) return;

$id = wp_unique_id('uniblocks-modal-');
?>
<div <?php echo $attrs; ?>>
	<a class="uniblocks-modal__trigger" href="#<?php echo esc_attr($id); ?>" role="button" aria-haspopup="dialog" data-uniblocks-lightbox="<?php echo esc_attr($id); ?>" data-uniblocks-lightbox-template="<?php echo esc_attr("$id-content"); ?>"><?php echo Icons::svg($props['icon'], 'uniblocks-modal__icon'); ?><span><?php echo esc_html($props['triggerLabel']); ?></span></a>
	<template id="<?php echo esc_attr("$id-content"); ?>">
		<div class="uniblocks-modal__content">
<?php echo $image; ?>
<?php if ('' !== $props['title']) : ?>
			<h2 class="uniblocks-modal__title"><?php echo esc_html($props['title']); ?></h2>
<?php endif; ?>
			<?php echo $content; ?>
		</div>
	</template>
</div>
