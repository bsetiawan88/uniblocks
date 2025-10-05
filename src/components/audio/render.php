<?php
/**
 * Audio template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$src = Html::media_url($props['file']);
if ('' === $src) return;

// The cover is decorative next to the title: a media library image keeps the alt text of the library, any other gets an empty one.
$cover = Html::image(array('alt' => '') + $props['cover'], 'medium', 'uniblocks-audio__cover');
$title = $props['title'];
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
<?php if ($cover) : ?>
	<?php echo $cover, "\n"; ?>
<?php endif; ?>
	<div class="uniblocks-audio__body">
<?php if ('' !== $title) : ?>
		<p class="uniblocks-audio__title"><?php echo esc_html($title); ?></p>
<?php endif; ?>
		<audio <?php echo Html::attrs('class="uniblocks-audio__player" controls preload="none" src="' . $src . '"', array('aria-label' => $title)); ?>></audio>
	</div>
</div>
