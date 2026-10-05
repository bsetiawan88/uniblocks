<?php
/**
 * Tooltip template.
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

$trigger = Icons::svg($props['icon']) . esc_html($props['text']);
if ('' === $trigger || '' === $props['tip']) return;

$id = wp_unique_id('uniblocks-tooltip-');
?>
<span <?php echo Html::attrs($attrs, array('class' => 'uniblocks-tooltip--' . $props['position'] . ' uniblocks-tooltip--' . $props['trigger'])); ?>>
	<span class="uniblocks-tooltip__anchor">
		<button class="uniblocks-tooltip__trigger" type="button" aria-describedby="<?php echo esc_attr($id); ?>"><?php echo $trigger; ?></button>
		<span class="uniblocks-tooltip__tip" role="tooltip" id="<?php echo esc_attr($id); ?>"><?php echo esc_html($props['tip']); ?></span>
	</span>
</span>
