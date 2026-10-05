<?php
/**
 * Off-canvas template.
 *
 * The panel is a native dialog that stays in the page with its children (`$content`), shut until the dialog helper opens it; a builder preview shows it open and inline.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 * @var string $content   HTML of the children (the slot).
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

$preview = Engine::preview();
if ('' === trim($content) && !$preview) return;

$id = preg_replace('/[^A-Za-z0-9_-]/', '', $props['openId']) ?: wp_unique_id('uniblocks-off-canvas-');
?>
<div <?php echo Html::attrs($attrs, array('class' => $preview ? 'uniblocks-off-canvas--preview' : '')); ?>>
<?php if ('' !== $props['triggerLabel'] || $props['triggerIcon']) : ?>
	<button class="uniblocks-off-canvas__trigger" type="button" aria-haspopup="dialog" data-uniblocks-dialog-open="<?php echo esc_attr($id); ?>"><?php echo Icons::svg($props['triggerIcon'], 'uniblocks-off-canvas__icon'); ?><span><?php echo esc_html($props['triggerLabel']); ?></span></button>
<?php endif; ?>
	<dialog <?php echo Html::attrs('class="uniblocks-dialog uniblocks-dialog--side-' . esc_attr($props['side']) . ' uniblocks-off-canvas__dialog"', array('id' => $id, 'aria-label' => $props['triggerLabel'], 'open' => $preview)); ?>>
		<button class="uniblocks-off-canvas__close" type="button" data-uniblocks-dialog-close aria-label="<?php echo esc_attr($props['closeLabel']); ?>">&times;</button>
		<div class="uniblocks-off-canvas__content"><?php echo $content; ?></div>
	</dialog>
</div>
