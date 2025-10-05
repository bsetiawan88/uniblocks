<?php
/**
 * Video template.
 *
 * A video file is a native player. A YouTube or Vimeo video is a poster with
 * a play button: the page names no outside address, so nothing is requested
 * from either host until the visitor clicks and the script loads the player.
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

$title = $props['title'];
$inner = '';
if ('hosted' === $props['source']) {
	$src    = Html::media_url($props['file']);
	$poster = Html::media_url($props['poster']);
	if ('' !== $src) $inner = '<video ' . Html::attrs('class="uniblocks-video__player" controls preload="none" playsinline src="' . $src . '"' . ('' === $poster ? '' : ' poster="' . $poster . '"'), array('aria-label' => $title)) . '></video>';
} else {
	// The button carries "<provider>:<video id>" and the name of the player; the poster inside it is decorative.
	$name = '' === $title ? __('Video', 'uniblocks') : $title;
	if ($video = Html::video($props['externalUrl'])) $inner = '<button ' . Html::attrs('class="uniblocks-video__play" type="button"', array('data-uniblocks-video' => $video, 'data-uniblocks-title' => $name, 'aria-label' => sprintf(__('Play: %s', 'uniblocks'), $name))) . '>' . Html::image(array('alt' => '') + $props['poster'], 'large', 'uniblocks-video__poster') . Icons::svg('play', 'uniblocks-video__icon') . '</button>';
}
if ('' === $inner) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-video--' . $props['ratio'])); ?>>
	<div class="uniblocks-video__frame"><?php echo $inner; ?></div>
</div>
