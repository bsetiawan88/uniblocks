<?php
/**
 * Popup template.
 *
 * The dialog stays in the page with its children (`$content`), shut until the dialog helper opens it; a builder preview shows it open and inline.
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

$open = preg_replace('/[^A-Za-z0-9_-]/', '', $props['openId']);
$id   = $open ?: wp_unique_id('uniblocks-popup-');
$auto = $preview || in_array($props['trigger'], array('button', 'link'), true) ? array() : array(
	'data-uniblocks-dialog-delay'  => 'delay' === $props['trigger'] ? (string) $props['delay'] : null,
	'data-uniblocks-dialog-scroll' => 'scroll' === $props['trigger'] ? (string) $props['scroll'] : null,
	'data-uniblocks-dialog-exit'   => 'exit' === $props['trigger'] ? true : null,
	'data-uniblocks-dialog-repeat' => 'days' === $props['repeat'] ? 'days:' . $props['days'] : $props['repeat'],
	'data-uniblocks-dialog-page'   => '' === $open ? true : null,
);
$dialog = Html::attrs('class="uniblocks-dialog uniblocks-popup__dialog"', array('id' => $id, 'aria-label' => $props['triggerLabel'], 'open' => $preview) + $auto);
?>
<div <?php echo Html::attrs($attrs, array('class' => $preview ? 'uniblocks-popup--preview' : '')); ?>>
<?php if ('button' === $props['trigger'] && '' !== $props['triggerLabel']) : ?>
	<button class="uniblocks-popup__trigger" type="button" aria-haspopup="dialog" data-uniblocks-dialog-open="<?php echo esc_attr($id); ?>"><?php echo Icons::svg($props['triggerIcon'], 'uniblocks-popup__icon'); ?><span><?php echo esc_html($props['triggerLabel']); ?></span></button>
<?php endif; ?>
	<dialog <?php echo $dialog; ?>>
		<button class="uniblocks-popup__close" type="button" data-uniblocks-dialog-close aria-label="<?php echo esc_attr($props['closeLabel']); ?>">&times;</button>
		<div class="uniblocks-popup__content"><?php echo $content; ?></div>
	</dialog>
</div>
