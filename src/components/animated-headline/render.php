<?php
/**
 * Animated headline template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$words = array_values(array_filter(array_column($props['words'], 'word'), 'strlen'));
if (!$words && '' === $props['before'] . $props['after']) return;
$tag = tag_escape($props['tag']);
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-animated-headline--' . $props['effect'], 'data-uniblocks-in-view' => '0.5')); ?>>
	<<?php echo $tag; ?> class="uniblocks-animated-headline__title">
		<span class="uniblocks-animated-headline__sr"><?php echo esc_html(trim("{$props['before']} " . ($words[0] ?? '') . " {$props['after']}")); ?></span>
		<span aria-hidden="true"><?php echo esc_html($props['before']); ?>
<?php if ($words) : ?>
		<span class="uniblocks-animated-headline__words"><?php foreach ($words as $index => $word) echo '<span class="uniblocks-animated-headline__word' . ($index ? '' : ' is-active') . '">' . esc_html($word) . '</span>'; ?></span>
<?php endif; ?>
		<?php echo esc_html($props['after']); ?></span>
	</<?php echo $tag; ?>>
</div>
