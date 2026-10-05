<?php
/**
 * Image template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// The alt text is the component's own: left empty, a media library image keeps the alt text of the library.
$image = Html::image(array('alt' => $props['alt']) + $props['image'], 'large', 'uniblocks-image__img');
if (!$image) return;

$link = Html::link($props['link']);
?>
<?php // A height crops the image through its class (R35) and a frame colour adds the frame's (R41): unset, the released markup. ?>
<figure <?php echo Html::attrs($attrs, array('class' => trim(('none' === $props['alignment'] ? '' : 'uniblocks-image--' . $props['alignment']) . (null === $props['height'] ? '' : ' uniblocks-image--fit') . ('' === $props['frameColor'] ? '' : ' uniblocks-image--frame')))); ?>>
	<?php echo $link ? '<a class="uniblocks-image__link"' . $link . '>' . $image . '</a>' : $image, "\n"; ?>
<?php if ('' !== $props['caption']) : ?>
	<figcaption class="uniblocks-image__caption"><?php echo esc_html($props['caption']); ?></figcaption>
<?php endif; ?>
</figure>
