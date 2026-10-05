<?php
/**
 * Before / after template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$before = Html::image($props['before'], 'large', 'uniblocks-before-after__before');
$after  = Html::image($props['after'], 'large', 'uniblocks-before-after__after');
if (!$before || !$after) return;

$label = static fn(string $text, string $side) => '' === $text ? '' : '<span class="uniblocks-before-after__label uniblocks-before-after__label--' . $side . '">' . esc_html($text) . '</span>';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-before-after--' . $props['orientation'])); ?>>
	<?php echo $before . $after . $label($props['beforeLabel'], 'before') . $label($props['afterLabel'], 'after'); ?>
	<span class="uniblocks-before-after__handle" aria-hidden="true"></span>
	<input class="uniblocks-before-after__range" type="range" min="0" max="100" step="1" value="<?php echo esc_attr($props['position'] ?? 50); ?>" aria-label="<?php echo esc_attr(trim($props['beforeLabel'] . ' / ' . $props['afterLabel'], ' /') ?: 'Before / after'); ?>">
</div>
