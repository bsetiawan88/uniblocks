<?php
/**
 * Star rating template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// The stars show the rating rounded to a half; the number and the accessible name keep one decimal.
// A half star is an empty star under the filled left half of one.
$max    = (int) $props['max'];
$rating = round(min($props['rating'], $max), 1);
$count  = (int) min($props['count'], 1e12);
$half   = round($rating * 2) / 2;
$number = number_format_i18n($rating, (int) (floor($rating) != $rating));
// Filled shapes (not the stroke icon set), so a full star is solid in the star colour and an empty one a muted solid star.
$svg    = fn(string $d, string $class): string => '<svg xmlns="http://www.w3.org/2000/svg" class="uniblocks-icon uniblocks-star-rating__star' . $class . '" viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true"><path d="' . $d . '"/></svg>';
$shape  = 'M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z';
$empty  = $svg($shape, '');
$stars  = '';
for ($i = 1; $i <= $max; $i++) $stars .= match (true) {
	$half >= $i       => $svg($shape, ' uniblocks-star-rating__star--full'),
	$half >= $i - 0.5 => '<span class="uniblocks-star-rating__half">' . $empty . $svg('M12 18.338a2.1 2.1 0 0 0-.987.244L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.12 2.12 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.12 2.12 0 0 0 1.597-1.16l2.309-4.679A.53.53 0 0 1 12 2z', ' uniblocks-star-rating__star--full') . '</span>',
	default           => $empty,
};

// The root is one image to assistive technology, so its name carries everything the stars, the number and the count show.
/* translators: 1: rating, 2: highest possible rating. */
$name = sprintf(__('Rated %1$s out of %2$s', 'uniblocks'), $number, $max);
/* translators: %s: number of reviews. */
if ($count) $name .= ', ' . sprintf(_n('%s review', '%s reviews', $count, 'uniblocks'), number_format_i18n($count));
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-star-rating--' . $props['alignment'], 'role' => 'img', 'aria-label' => $name)); ?>>
	<span class="uniblocks-star-rating__stars" aria-hidden="true"><?php echo $stars; ?></span>
<?php if ($props['showLabel']) : ?>
	<span class="uniblocks-star-rating__label"><?php echo esc_html($number . '/' . $max); ?></span>
<?php endif; ?>
<?php if ($count) : ?>
	<span class="uniblocks-star-rating__count">(<?php echo esc_html(number_format_i18n($count)); ?>)</span>
<?php endif; ?>
</div>
