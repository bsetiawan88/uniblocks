<?php
/**
 * Video popup template.
 *
 * Without a video it is a plate of the poster and title, with no play button and no player.
 * The trigger shows the poster of the media library, or the title on a plate, never an image of YouTube or Vimeo.
 * The player sits in a <template> (inert: nothing is requested) and the lightbox helper clones it into its dialog on click.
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

$id    = wp_unique_id('uniblocks-video-popup-');
$name  = '' === $props['title'] ? __('Video', 'uniblocks') : $props['title'];
$label = '' === $props['buttonLabel'] ? __('Play video', 'uniblocks') : $props['buttonLabel'];
if ('hosted' === $props['source']) {
	$src    = Html::media_url($props['file']);
	$player = '' === $src ? '' : '<video class="uniblocks-video-popup__player" controls autoplay playsinline src="' . $src . '"></video>';
} else {
	$src    = Html::video_src(Html::video($props['externalUrl']));
	$player = '' === $src ? '' : '<iframe ' . Html::attrs('class="uniblocks-video-popup__player"', array('src' => $src, 'title' => $name, 'allow' => 'autoplay; encrypted-media; picture-in-picture', 'allowfullscreen' => true, 'referrerpolicy' => 'strict-origin-when-cross-origin')) . '></iframe>';
}
$poster = Html::image(array('alt' => '') + $props['poster'], 'large', 'uniblocks-video-popup__poster');
$plate  = '<span class="uniblocks-video-popup__plate">' . esc_html($name) . '</span>';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-video-popup--' . $props['ratio'])); ?>>
<?php if ('' === $player) : ?>
	<div class="uniblocks-video-popup__trigger"><?php echo $poster . $plate; ?></div>
<?php else : ?>
	<a <?php echo Html::attrs('class="uniblocks-video-popup__trigger" role="button" aria-haspopup="dialog"', array('href' => "#$id", 'aria-label' => "$label: $name", 'data-uniblocks-lightbox' => $id, 'data-uniblocks-lightbox-template' => "$id-player")); ?>>
		<?php echo $poster ?: $plate; ?>
		<?php echo Icons::svg('play', 'uniblocks-video-popup__icon'); ?>
	</a>
	<template id="<?php echo esc_attr("$id-player"); ?>"><div class="uniblocks-video-popup__stage"><?php echo $player; ?></div></template>
<?php endif; ?>
</div>
