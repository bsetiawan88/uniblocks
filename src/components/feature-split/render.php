<?php
/**
 * Feature split template.
 *
 * The image sits in its own column, before the slot's children in the source: below a tablet both share one column
 * and the image stays first. The alternative text property replaces the one stored with the image.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 * @var string $content   HTML of the children (the slot).
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// An image needs an address; the alt property is its alternative text, empty when the image is decorative.
$image = Html::image(array('alt' => $props['alt']) + $props['image'], 'full', 'uniblocks-feature-split__image');
if ('' === $image && '' === trim($content)) return;

$classes = array('uniblocks-feature-split--' . $props['imagePosition']);
if ('soft' === $props['panel']) $classes[] = 'uniblocks-feature-split--panel-soft';
if ('none' !== $props['padding']) $classes[] = 'uniblocks-feature-split--padding-' . $props['padding'];
if ('contain' === $props['imageFit']) $classes[] = 'uniblocks-feature-split--fit-contain';
if ('start' === $props['alignItems']) $classes[] = 'uniblocks-feature-split--align-start';
if ('' === $image) $classes[] = 'uniblocks-feature-split--no-media';
?>
<div <?php echo Html::attrs($attrs, array('class' => implode(' ', $classes))); ?>>
<?php if ('' !== $image) : ?>
	<div class="uniblocks-feature-split__media"><?php echo $image; ?></div>
<?php endif; ?>
	<div class="uniblocks-feature-split__content"><?php echo $content; ?></div>
</div>
