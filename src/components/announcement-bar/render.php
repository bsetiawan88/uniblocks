<?php
/**
 * Announcement bar template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The button is the Button component, which brings its own stylesheet; its colours are style properties of this root.
$text = wp_kses_post($props['text']);
if ('' === trim(wp_strip_all_tags($text))) return;

$button = Renderer::render('button', array('label' => $props['buttonLabel'], 'link' => $props['buttonLink'], 'size' => 'small'));
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-announcement-bar--' . $props['position'] . ($props['sticky'] ? ' is-sticky' : ''), 'data-uniblocks-key' => $props['dismissible'] ? substr(md5($text), 0, 12) : '')); ?>>
	<div class="uniblocks-announcement-bar__text"><?php echo $text; ?></div>
<?php echo $button; ?>
<?php if ($props['dismissible']) : ?>
	<button class="uniblocks-announcement-bar__close" type="button" aria-label="<?php echo esc_attr($props['dismissLabel'] ?: __('Close', 'uniblocks')); ?>">&times;</button>
<?php endif; ?>
</div>
