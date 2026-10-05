<?php
/**
 * Call to action template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The button is the Button component, which brings its own stylesheet; its colours are style properties of this root.
// The icon is decorative above the title; alone it is not a call to action.
$title  = esc_html($props['title']);
$text   = wp_kses_post(wpautop($props['text']));
$button = Renderer::render('button', array('label' => $props['buttonLabel'], 'link' => $props['buttonLink'], 'alignment' => $props['alignment'], 'shape' => $props['buttonShape'], 'icon' => $props['buttonIcon'], 'iconPosition' => 'after', 'size' => $props['buttonSize'], 'iconStyle' => $props['buttonIconStyle']));
if ('' === $title . $text . $button) return;

// The background image covers the panel behind its content; it is decorative, so a URL gets an empty alt text and a media library image keeps its own.
$image = Html::image(array('alt' => '') + $props['image'], 'full', 'uniblocks-call-to-action__image');
$icon  = Icons::svg($props['icon'], 'uniblocks-call-to-action__icon');
$tag   = tag_escape($props['titleTag']);
// The default padding and the covering fit are the base rules of the stylesheet, so their classes would add nothing.
$class = 'uniblocks-call-to-action--' . $props['alignment'];
if ('default' !== $props['padding']) $class .= ' uniblocks-call-to-action--padding-' . $props['padding'];
if ('cover' !== $props['backgroundFit']) $class .= ' uniblocks-call-to-action--fit-' . $props['backgroundFit'];
if (null !== $props['titleSize']) $class .= ' uniblocks-call-to-action--has-title-size';
// R35: a split layout and a title weight each need their class; the split layout wraps the title and text beside the button.
if ('inherit' !== $props['titleWeight']) $class .= ' uniblocks-call-to-action--tw-' . $props['titleWeight'];
$split = 'split' === $props['layout'];
if ($split) $class .= ' uniblocks-call-to-action--split';
?>
<div <?php echo Html::attrs($attrs, array('class' => $class)); ?>>
<?php if ($image) : ?>
	<?php echo $image, "\n"; ?>
<?php endif; ?>
<?php if ($split) : ?>
	<div class="uniblocks-call-to-action__body">
<?php endif; ?>
<?php if ($icon) : ?>
	<?php echo $icon, "\n"; ?>
<?php endif; ?>
<?php if ('' !== $title) : ?>
	<<?php echo $tag; ?> class="uniblocks-call-to-action__title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $text) : ?>
	<div class="uniblocks-call-to-action__text"><?php echo $text; ?></div>
<?php endif; ?>
<?php if ($split) : ?>
	</div>
<?php endif; ?>
<?php echo $button; ?>
</div>
