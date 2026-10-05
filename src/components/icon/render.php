<?php
/**
 * Icon template.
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

$svg = Icons::svg($props['icon'], 'uniblocks-icon__svg');
if (!$svg) return;

// A link needs an accessible name: without a label it is the name of the icon, made readable. Without a link and a label the icon is decorative.
$link  = Html::link($props['link']);
$label = '' === $props['label'] && $link ? ucfirst(str_replace('-', ' ', preg_replace('/^brand-/', '', $props['icon']))) : $props['label'];
$name  = '' === $label ? '' : ' aria-label="' . esc_attr($label) . '"';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-icon--' . $props['alignment'] . ' uniblocks-icon--' . $props['view'] . ' uniblocks-icon--' . $props['shape'])); ?>>
	<?php echo $link ? '<a class="uniblocks-icon__link"' . $link . $name . '>' . $svg . '</a>' : '<span class="uniblocks-icon__frame"' . ($name ? ' role="img"' . $name : '') . '>' . $svg . '</span>', "\n"; ?>
</div>
