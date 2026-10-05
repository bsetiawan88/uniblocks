<?php
/**
 * Testimonial template.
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

$quote = wp_kses_post(wpautop($props['quote']));
if ('' === $quote) return;

// The stars are the Star rating component, which brings its own stylesheet; its star colour is a style property of this root.
// The photo is decorative next to the name: a media library image keeps the alt text of the library, any other gets an empty one.
$photo = Html::image(array('alt' => '') + $props['photo'], 'thumbnail', 'uniblocks-testimonial__photo');
$meta  = ('' === $props['author'] ? '' : '<span class="uniblocks-testimonial__name">' . esc_html($props['author']) . '</span>') . ('' === $props['role'] ? '' : '<span class="uniblocks-testimonial__role">' . esc_html($props['role']) . '</span>');
if ($meta) $meta = '<span class="uniblocks-testimonial__meta">' . $meta . '</span>';
$variant = 'plain' !== $props['variant'] ? ' uniblocks-testimonial--' . $props['variant'] : '';
$order   = 'plain' === $props['variant'] ? '' : ' uniblocks-testimonial--' . $props['order'];
$stars   = $props['rating'] > 0 ? Renderer::render('star-rating', array('rating' => $props['rating'], 'max' => 5, 'alignment' => $props['alignment'])) : '';
$author  = $photo || $meta ? "\t<figcaption class=\"uniblocks-testimonial__author\">" . $photo . $meta . "</figcaption>\n" : '';
// Quote first is the default: the stars, the quote and the author. Author first moves the author up and the stars down.
$authorFirst = 'author-first' === $props['order'];
?>
<figure <?php echo Html::attrs($attrs, array('class' => 'uniblocks-testimonial--' . $props['alignment'] . $variant . $order)); ?>>
<?php echo $authorFirst ? $author : $stars; ?>
	<blockquote class="uniblocks-testimonial__quote"><?php echo $quote; ?></blockquote>
<?php echo $authorFirst ? $stars : $author; ?>
</figure>
