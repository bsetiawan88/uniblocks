<?php
/**
 * Info box template.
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

// The image is decorative next to the title: a media library image keeps the alt text of the library, any other gets an empty one.
$icon  = 'uniblocks-info-box__icon' . ('circle' === $props['iconShape'] ? ' uniblocks-info-box__icon--circle' : '');
$media = match ($props['media']) {
	'icon'  => Icons::svg($props['icon'], $icon),
	'image' => Html::image(array('alt' => '') + $props['image'], 'medium', 'uniblocks-info-box__image'),
	default => '',
};
$variant = 'plain' !== $props['variant'] ? ' uniblocks-info-box--' . $props['variant'] : '';
// The title modifiers keep two of the component's own classes so they beat the variant rules; the colour needs its class, as the title belongs to the theme when the component sets none.
$titleClass = '';
if ('inherit' !== $props['titleWeight']) $titleClass .= ' uniblocks-info-box--tw-' . $props['titleWeight'];
if ('inherit' !== $props['titleLineHeight']) $titleClass .= ' uniblocks-info-box--tlh-' . str_replace('.', '', $props['titleLineHeight']);
if ('' !== $props['titleColor']) $titleClass .= ' uniblocks-info-box--title-custom';
// An image height crops the image through its class (R35); unset, the released markup.
if ('image' === $props['media'] && null !== $props['imageHeight']) $titleClass .= ' uniblocks-info-box--fit';
// Only the text's first paragraph on phones (R41); unset, the released markup.
if ('first' === $props['textMobile']) $titleClass .= ' uniblocks-info-box--text-first';
$title = esc_html($props['title']);
$text  = wp_kses_post(wpautop($props['text']));
if (!$media && '' === $title && '' === $text) return;

// Without a label the title is the link; with one, a separate link follows the text.
$tag   = tag_escape($props['titleTag']);
$link  = Html::link($props['link']);
$label = esc_html($props['linkLabel']);
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-info-box--' . $props['alignment'] . $variant . $titleClass)); ?>>
<?php if ($media) : ?>
	<div class="uniblocks-info-box__media"><?php echo $media; ?></div>
<?php endif; ?>
<?php if ('' !== $title) : ?>
	<<?php echo $tag; ?> class="uniblocks-info-box__title"><?php echo $link && '' === $label ? '<a' . $link . '>' . $title . '</a>' : $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $text) : ?>
	<div class="uniblocks-info-box__text"><?php echo $text; ?></div>
<?php endif; ?>
<?php if ($link && '' !== $label) : ?>
	<a class="uniblocks-info-box__link"<?php echo $link; ?>><?php echo $label; ?></a>
<?php endif; ?>
</div>
