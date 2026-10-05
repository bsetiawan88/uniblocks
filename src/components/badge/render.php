<?php
/**
 * Badge template.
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
if ('' === $props['label']) return;

// The root is a row a layout can place like any block; the badge is the body inside it, a link when its link has a URL.
$link = Html::link($props['link']);
$tag  = $link ? 'a' : 'span';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-badge--' . $props['variant'] . ' uniblocks-badge--' . $props['shape'] . ' uniblocks-badge--' . $props['size'] . ' uniblocks-badge--' . $props['alignment'])); ?>>
	<<?php echo $tag; ?> class="uniblocks-badge__body"<?php echo $link; ?>><?php echo Icons::svg($props['icon'], 'uniblocks-badge__icon'); ?><span class="uniblocks-badge__label"><?php echo esc_html($props['label']); ?></span></<?php echo $tag; ?>>
</div>
