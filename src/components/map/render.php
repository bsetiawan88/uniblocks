<?php
/**
 * Map template.
 *
 * A placeholder with the address and a button: the page prints no map frame,
 * so nothing is requested from Google until the visitor clicks and the script
 * puts the map in place. The link to Google Maps works without the script.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

if ('' === $props['address']) return;
// The button carries the encoded address only ([A-Za-z0-9._~%-]); the script builds the map address from it.
$query = rawurlencode($props['address']);
$name  = '' === $props['title'] ? $props['address'] : $props['title'];
$label = '' === $props['buttonLabel'] ? __('Show map', 'uniblocks') : $props['buttonLabel'];
?>
<div <?php echo Html::attrs($attrs, array()); ?>>
	<div class="uniblocks-map__frame">
		<div class="uniblocks-map__placeholder">
			<?php if ('' !== $props['title']) echo '<p class="uniblocks-map__title">' . esc_html($props['title']) . "</p>\n"; ?>
			<p class="uniblocks-map__address"><?php echo esc_html($props['address']); ?></p>
			<button <?php echo Html::attrs('class="uniblocks-map__load" type="button"', array('data-uniblocks-map' => $query, 'data-uniblocks-title' => $name, 'aria-label' => $label . ': ' . $name)); ?>><?php echo esc_html($label); ?></button>
		</div>
	</div>
	<a class="uniblocks-map__link" href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . $query); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Open in Google Maps', 'uniblocks')); ?></a>
</div>
