<?php
/**
 * Flip box template.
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

$tag   = tag_escape($props['titleTag']);
$media = Html::image(array('alt' => '') + $props['image'], 'medium', 'uniblocks-flip-box__image') ?: Icons::svg($props['icon'], 'uniblocks-flip-box__icon');
$link  = Html::link($props['link']);
$label = '' === $props['linkLabel'] ? $props['link']['url'] ?? '' : $props['linkLabel'];
?>
<div <?php echo Html::attrs($attrs, array('tabindex' => '0')); ?>>
	<div class="uniblocks-flip-box__inner">
		<div class="uniblocks-flip-box__side uniblocks-flip-box__front">
			<?php echo $media; ?>
			<<?php echo $tag; ?> class="uniblocks-flip-box__title"><?php echo esc_html($props['frontTitle']); ?></<?php echo $tag; ?>>
			<p class="uniblocks-flip-box__text"><?php echo esc_html($props['frontText']); ?></p>
		</div>
		<div class="uniblocks-flip-box__side uniblocks-flip-box__back">
			<<?php echo $tag; ?> class="uniblocks-flip-box__title"><?php echo esc_html($props['backTitle']); ?></<?php echo $tag; ?>>
			<p class="uniblocks-flip-box__text"><?php echo esc_html($props['backText']); ?></p>
<?php if ($link) : ?>
			<a class="uniblocks-flip-box__link"<?php echo $link; ?>><?php echo esc_html($label); ?></a>
<?php endif; ?>
		</div>
	</div>
</div>
