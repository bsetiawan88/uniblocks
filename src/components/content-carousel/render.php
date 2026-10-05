<?php
/**
 * Content carousel template.
 *
 * Each direct child of the slot is one slide. The dots are counted from the slides in the browser (script.js): the children's HTML is never parsed here.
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

if (!defined('ABSPATH')) exit;

$preview = Engine::preview();
if ('' === trim($content) && !$preview) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-carousel' . ($preview ? ' uniblocks-content-carousel--preview' : ''), 'data-uniblocks-in-view' => '0.25', 'data-uniblocks-autoplay' => $props['autoplay'] > 0 ? (string) $props['autoplay'] : '', 'role' => 'region', 'aria-roledescription' => 'carousel', 'aria-label' => __('Content carousel', 'uniblocks'))); ?>>
	<div class="uniblocks-carousel__track uniblocks-content-carousel__track" tabindex="0"><?php echo $content; ?></div>
<?php if ($props['arrows']) : ?>
	<button class="uniblocks-content-carousel__arrow uniblocks-content-carousel__arrow--prev" type="button" data-uniblocks-carousel="prev" aria-label="<?php esc_attr_e('Previous', 'uniblocks'); ?>">&lsaquo;</button>
	<button class="uniblocks-content-carousel__arrow uniblocks-content-carousel__arrow--next" type="button" data-uniblocks-carousel="next" aria-label="<?php esc_attr_e('Next', 'uniblocks'); ?>">&rsaquo;</button>
<?php endif; ?>
<?php if ($props['dots']) : ?>
	<div class="uniblocks-content-carousel__dots" data-uniblocks-label="<?php echo esc_attr(__('Slide %d', 'uniblocks')); ?>"></div>
<?php endif; ?>
</div>
