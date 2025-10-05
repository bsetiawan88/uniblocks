<?php
/**
 * Blockquote template.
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

$quote = wp_kses_post(wpautop($props['quote']));
if ('' === $quote) return;

// The footer names the author and the title of the source. The link goes on the title, or on the author when there is no title; its URL is also the `cite` of the quote.
$link   = Html::link($props['link']);
$linked = static fn(string $text) => $link ? '<a' . $link . '>' . $text . '</a>' : $text;
$author = esc_html($props['author']);
$source = esc_html($props['citation']);
$footer = implode(', ', array_filter(array(
	'' === $author ? '' : '<span class="uniblocks-blockquote__author">' . ('' === $source ? $linked($author) : $author) . '</span>',
	'' === $source ? '' : '<cite class="uniblocks-blockquote__cite">' . $linked($source) . '</cite>',
)));
?>
<blockquote <?php echo Html::attrs($attrs, array('class' => 'uniblocks-blockquote--' . $props['variant'] . ' uniblocks-blockquote--' . $props['alignment'], 'cite' => $props['link']['url'])); ?>>
<?php if ('icon' === $props['variant']) : ?>
	<?php echo Icons::svg('quote', 'uniblocks-blockquote__icon'), "\n"; ?>
<?php endif; ?>
	<div class="uniblocks-blockquote__text"><?php echo $quote; ?></div>
<?php if ($footer) : ?>
	<footer class="uniblocks-blockquote__footer"><?php echo $footer; ?></footer>
<?php endif; ?>
</blockquote>
