<?php
/**
 * Show more template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$content = wp_kses_post(wpautop($props['content']));
if ('' === $content) return;

$id = wp_unique_id('uniblocks-show-more-');
?>
<div <?php echo Html::attrs($attrs, array('data-uniblocks-more' => $props['moreLabel'], 'data-uniblocks-less' => $props['lessLabel'])); ?>>
	<div class="uniblocks-show-more__content" id="<?php echo esc_attr($id); ?>"><?php echo $content; ?></div>
	<button class="uniblocks-show-more__button" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($id); ?>" hidden><?php echo esc_html($props['moreLabel']); ?></button>
</div>
