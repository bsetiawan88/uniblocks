<?php
/**
 * Review box template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// A criterion is its label, its score out of five and a bar filled up to that score; the bar is decorative, as the
// score is written next to it, and its fill is the width of a shape, not a style. A criterion without a label is left out.
$number   = static fn($value) => number_format_i18n($value, (int) (floor($value) != $value));
$criteria = array();
foreach ($props['criteria'] as $row) {
	$score = round($row['score'], 1);
	if ('' !== $row['label']) $criteria[] = '<li class="uniblocks-review-box__criterion"><span class="uniblocks-review-box__label">' . esc_html($row['label']) . '</span><span class="uniblocks-review-box__value">' . esc_html($number($score) . '/5') . '</span><svg class="uniblocks-review-box__bar" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true"><rect width="' . round($score * 20) . '" height="1"/></svg></li>';
}

// The overall rating is the Star rating component, which brings its own stylesheet; a rating of zero is no rating.
$name    = esc_html($props['itemName']);
$rating  = round($props['rating'], 1);
$stars   = $rating > 0 ? Renderer::render('star-rating', array('rating' => $rating, 'max' => 5, 'showLabel' => true)) : '';
$summary = wp_kses_post(wpautop($props['summary']));
if (!$criteria && '' === $name . $stars . $summary) return;

// Structured data: a schema.org Review, printed only when there is an item and a rating. Its values are plain text, and
// the encoding writes every "<", ">" and "&" as a JSON escape, so no text can close the script element.
$plain = static fn(string $html) => trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8'));
$data  = '' === $name || !$stars ? '' : wp_json_encode(array_filter(array(
	'@context'     => 'https://schema.org',
	'@type'        => 'Review',
	'itemReviewed' => array('@type' => $props['itemType'], 'name' => $plain($props['itemName'])),
	'reviewRating' => array('@type' => 'Rating', 'ratingValue' => $rating, 'bestRating' => 5, 'worstRating' => 0),
	'author'       => '' === $props['author'] ? '' : array('@type' => 'Person', 'name' => $plain($props['author'])),
	'reviewBody'   => $plain($props['summary']),
)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);

/* translators: %s: name of the author of the review. */
$author = '' === $props['author'] ? '' : esc_html(sprintf(__('Reviewed by %s', 'uniblocks'), $props['author']));
$tag    = tag_escape($props['titleTag']);
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
<?php if ('' !== $name . $stars) : ?>
	<div class="uniblocks-review-box__header">
<?php if ('' !== $name) : ?>
		<<?php echo $tag; ?> class="uniblocks-review-box__title"><?php echo $name; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php echo $stars; ?>
	</div>
<?php endif; ?>
<?php if ($criteria) : ?>
	<ul class="uniblocks-review-box__criteria" role="list">
		<?php echo implode("\n\t\t", $criteria), "\n"; ?>
	</ul>
<?php endif; ?>
<?php if ('' !== $summary) : ?>
	<div class="uniblocks-review-box__summary"><?php echo $summary; ?></div>
<?php endif; ?>
<?php if ('' !== $author) : ?>
	<div class="uniblocks-review-box__author"><?php echo $author; ?></div>
<?php endif; ?>
<?php if ($data) : ?>
	<script type="application/ld+json"><?php echo $data; ?></script>
<?php endif; ?>
</div>
