<?php
/**
 * Text template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// Markup without text and without a media element (an empty paragraph, a lone non-breaking space) shows nothing.
$content = wp_kses_post(wpautop($props['content']));
$text    = trim(str_replace("\xC2\xA0", '', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
if ('' === $text && !preg_match('/<(img|iframe|video|audio|svg|hr)\b/i', $content)) return;

$classes = array(
	'uniblocks-text-editor--' . $props['alignment'],
	'1' === $props['columns'] ? '' : 'uniblocks-text-editor--columns-' . $props['columns'],
	$props['dropCap'] ? 'uniblocks-text-editor--drop-cap' : '',
	'inherit' === $props['lineHeight'] ? '' : 'uniblocks-text-editor--lh-' . str_replace('.', '', $props['lineHeight']),
	'inherit' === $props['weight'] ? '' : 'uniblocks-text-editor--w-' . $props['weight'],
	// A paragraph gap needs its class: the paragraphs belong to the theme, so the rule may only set their margin when the component asks for one.
	null === $props['paragraphGap'] ? '' : 'uniblocks-text-editor--gap',
	// The same for a link colour: unset, the links keep the theme's colour.
	'' === $props['linkColor'] ? '' : 'uniblocks-text-editor--link',
);
?>
<div <?php echo Html::attrs($attrs, array('class' => implode(' ', array_filter($classes)))); ?>>
<?php echo $content; ?>
</div>
