<?php
/**
 * Video playlist template.
 *
 * Every video is a button of the list with a <template> of its poster and play button (inert: nothing is requested);
 * the script puts the template of the chosen video in the player area, and a click on its play button loads the player.
 * The poster is of the media library, or the title on a plate: no image of YouTube or Vimeo.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

// Per video: name, duration and play button (kind "file" or "embed", with the address the script loads); a video without a player is dropped, and a list without one prints nothing (a note in a builder preview).
$videos = array();
foreach ($props['items'] as $item) {
	$name = '' === $item['title'] ? __('Video', 'uniblocks') : $item['title'];
	$file = 'hosted' === $item['source'];
	$src  = $file ? Html::media_url($item['file']) : Html::video_src(Html::video($item['externalUrl']));
	if ('' === $src) continue;
	$poster   = Html::image(array('alt' => '') + $item['poster'], 'large', 'uniblocks-video-playlist__poster');
	$play     = '<button ' . Html::attrs('class="uniblocks-video-playlist__play" type="button"', array('data-uniblocks-kind' => $file ? 'file' : 'embed', 'data-uniblocks-src' => $src, 'data-uniblocks-title' => $name, 'aria-label' => sprintf(__('Play: %s', 'uniblocks'), $name))) . '>' . ($poster ?: '<span class="uniblocks-video-playlist__plate">' . esc_html($name) . '</span>') . Icons::svg('play', 'uniblocks-video-playlist__icon') . '</button>';
	$videos[] = array($name, $item['duration'], $play);
}
if (!$videos) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Add a video file or a YouTube or Vimeo URL to a video of the list.', 'uniblocks') . '</p>' : null;
?>
<div <?php echo $attrs; ?>>
	<div class="uniblocks-video-playlist__stage"><?php echo $videos[0][2]; ?></div>
	<ul class="uniblocks-video-playlist__list">
<?php foreach ($videos as $index => [$name, $duration, $play]) : ?>
		<li><button <?php echo Html::attrs('class="uniblocks-video-playlist__item" type="button"', array('aria-current' => $index ? '' : 'true')); ?>><span class="uniblocks-video-playlist__name"><?php echo esc_html($name); ?></span><?php if ('' !== $duration) echo '<span class="uniblocks-video-playlist__duration">' . esc_html($duration) . '</span>'; ?></button><template><?php echo $play; ?></template></li>
<?php endforeach; ?>
	</ul>
</div>
