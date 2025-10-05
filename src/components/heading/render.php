<?php
/**
 * Heading template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$text = $props['text'];
if ('' === $text) return;

// The first occurrence of the highlight is cut out of the raw text and every piece is escaped on its own, so it cannot carry markup.
$mark  = $props['highlight'];
$at    = '' === $mark ? false : strpos($text, $mark);
$title = false === $at ? esc_html($text) : esc_html(substr($text, 0, $at)) . '<span class="uniblocks-heading__highlight">' . esc_html($mark) . '</span>' . esc_html(substr($text, $at + strlen($mark)));
$tag     = tag_escape($props['tag']);
$link    = Html::link($props['link']);
$weight  = 'inherit' === $props['weight'] ? '' : ' uniblocks-heading--w-' . $props['weight'];
$leading = 'inherit' === $props['lineHeight'] ? '' : ' uniblocks-heading--lh-' . str_replace('.', '', $props['lineHeight']);
// The bottom margin needs its class: a declaration with a 0 fallback would replace the margin the theme gives the title's tag.
$margin  = null === $props['marginBottom'] ? '' : ' uniblocks-heading--mb';
// R35: the eyebrow style and the tight tracking each need their class, as R49's italic highlight, so a heading that sets none keeps its markup.
$margin .= ('plain' === $props['eyebrowStyle'] ? '' : ' uniblocks-heading--eyebrow-' . $props['eyebrowStyle']) . ('tight' === $props['tracking'] ? ' uniblocks-heading--tight' : '') . ('italic' === $props['highlightStyle'] ? ' uniblocks-heading--hl-italic' : '');
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-heading--' . $props['alignment'] . $weight . $leading . $margin)); ?>>
<?php if ('' !== $props['eyebrow']) : ?>
	<p class="uniblocks-heading__eyebrow"><?php echo esc_html($props['eyebrow']); ?></p>
<?php endif; ?>
	<<?php echo $tag; ?> class="uniblocks-heading__title"><?php echo $link ? '<a class="uniblocks-heading__link"' . $link . '>' . $title . '</a>' : '<span class="uniblocks-heading__text">' . $title . '</span>'; ?></<?php echo $tag; ?>>
<?php if ($props['separator']) : ?>
	<span class="uniblocks-heading__separator" aria-hidden="true"></span>
<?php endif; ?>
<?php if ('' !== $props['subheading']) : ?>
	<p class="uniblocks-heading__sub"><?php echo esc_html($props['subheading']); ?></p>
<?php endif; ?>
</div>
