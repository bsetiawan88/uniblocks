<?php
/**
 * Hero header template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Features;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The background is an image that covers the box, under an overlay the stylesheet draws: a media library image keeps the alt text of the library, any other gets an empty one.
// The buttons are the Button group component, which brings its own stylesheet: the first is filled and the second an outline; their colours are style properties of this root.
// The group takes its weight, padding, border and hover styling from the hero too, so a hero can reach every value the group exposes; unset values stay unset and add nothing.
$image    = Html::image(array('alt' => '') + $props['image'], 'full', 'uniblocks-hero-header__image');
$eyebrow  = esc_html($props['eyebrow']);
$title    = esc_html($props['title']);
$subtitle = wp_kses_post(wpautop($props['subtitle']));
$group    = array('buttons' => array(array('label' => $props['primaryLabel'], 'link' => $props['primaryLink'], 'variant' => 'filled', 'icon' => $props['buttonIcon'], 'iconPosition' => $props['iconPosition']), array('label' => $props['secondaryLabel'], 'link' => $props['secondaryLink'], 'variant' => 'outline', 'icon' => $props['buttonIcon'], 'iconPosition' => $props['iconPosition'])), 'alignment' => $props['alignment'], 'shape' => $props['buttonShape'], 'size' => $props['buttonSize'], 'iconStyle' => $props['buttonIconStyle'], 'weight' => $props['buttonWeight'], 'paddingY' => $props['buttonPaddingY'], 'paddingX' => $props['buttonPaddingX'], 'borderWidth' => $props['buttonBorderWidth'], 'borderColor' => $props['buttonBorderColor'], 'borderOpacity' => $props['buttonBorderOpacity'], 'hoverBackgroundColor' => $props['buttonHoverBackgroundColor'], 'hoverTextColor' => $props['buttonHoverTextColor'], 'hoverIconColor' => $props['buttonHoverIconColor']);
// The gap of the group is unset unless the hero sets one, but 0 is a real choice that removes the gap.
if (null !== $props['buttonsGap']) $group['gap'] = $props['buttonsGap'];
$buttons = Renderer::render('button-group', $group);
// A hidden second button carries the hide classes on its own link, the outline one, so the first button keeps its place.
if ('' !== $props['secondaryLabel'] && '' !== $hide = Features::hide($props['secondaryVisibility'])) $buttons = str_replace('uniblocks-button-group__button--outline', 'uniblocks-button-group__button--outline ' . $hide, $buttons);
$content = '' !== $eyebrow . $title . $subtitle . $buttons;
if (!$image && !$content) return;

$tag = tag_escape($props['titleTag']);
// An inherited weight, line height and subtitle type, the default padding and the box are the base rules of the stylesheet, so their classes would add nothing.
$class = 'uniblocks-hero-header--' . $props['alignment'];
if ('inherit' !== $props['titleWeight']) $class .= ' uniblocks-hero-header--tw-' . $props['titleWeight'];
if ('inherit' !== $props['titleLineHeight']) $class .= ' uniblocks-hero-header--lh-' . str_replace('.', '', $props['titleLineHeight']);
if ('inherit' !== $props['subtitleWeight']) $class .= ' uniblocks-hero-header--sw-' . $props['subtitleWeight'];
if ('inherit' !== $props['subtitleLineHeight']) $class .= ' uniblocks-hero-header--slh-' . str_replace('.', '', $props['subtitleLineHeight']);
// The subtitle gap needs its class: a declaration with a 0 fallback would replace the margin the theme gives the paragraph.
if (null !== $props['subtitleGap']) $class .= ' uniblocks-hero-header--sgap';
// The icon position is the markup of the buttons; the class only marks the non-default choice for a theme.
if ('after' === $props['iconPosition']) $class .= ' uniblocks-hero-header--icon-after';
if ('none' === $props['padding']) $class .= ' uniblocks-hero-header--padding-none';
if ('none' === $props['surface']) $class .= ' uniblocks-hero-header--plain';
?>
<div <?php echo Html::attrs($attrs, array('class' => $class)); ?>>
<?php if ($image) : ?>
	<?php echo $image, "\n"; ?>
<?php endif; ?>
<?php if ($content) : ?>
	<div class="uniblocks-hero-header__content">
<?php if ('' !== $eyebrow) : ?>
		<div class="uniblocks-hero-header__eyebrow"><?php echo $eyebrow; ?></div>
<?php endif; ?>
<?php if ('' !== $title) : ?>
		<<?php echo $tag; ?> class="uniblocks-hero-header__title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $subtitle) : ?>
		<div class="uniblocks-hero-header__subtitle"><?php echo $subtitle; ?></div>
<?php endif; ?>
<?php echo $buttons; ?>
	</div>
<?php endif; ?>
</div>
