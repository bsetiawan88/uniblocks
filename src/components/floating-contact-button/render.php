<?php
/**
 * Floating contact button template.
 *
 * A toggle button and a list of plain links (`tel:`, `mailto:`, wa.me, t.me or a URL): nothing is loaded from them.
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

// Link and default label of each channel; the value is cut down to the characters its address accepts, so no other part is printed.
$links = array();
foreach ($props['channels'] as $channel) {
	$value = trim($channel['value']);
	$name  = array('phone' => __('Phone', 'uniblocks'), 'email' => __('Email', 'uniblocks'), 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'link' => __('Link', 'uniblocks'))[$channel['type']] ?? '';
	$href  = match ($channel['type']) {
		'phone'    => ($tel = preg_replace('/[^\d+]/', '', $value)) ? "tel:$tel" : '',
		'email'    => is_email($value) ? 'mailto:' . $value : '',
		'whatsapp' => ($tel = preg_replace('/\D/', '', $value)) ? "https://wa.me/$tel" : '',
		'telegram' => ($user = preg_replace('/[^\w]/', '', ltrim($value, '@'))) ? "https://t.me/$user" : '',
		default    => esc_url($value, array('http', 'https', 'mailto', 'tel')),
	};
	if ('' !== $href) $links[] = array(Icons::svg(array('phone' => 'phone', 'email' => 'mail', 'whatsapp' => 'brand-whatsapp', 'telegram' => 'brand-telegram')[$channel['type']] ?? 'send', 'uniblocks-floating-contact-button__icon'), $href, '' === $channel['label'] ? $name : $channel['label']);
}
if (!$links) return;

$id = wp_unique_id('uniblocks-floating-contact-button-');
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-floating-contact-button--' . $props['position'])); ?>>
	<ul class="uniblocks-floating-contact-button__list" id="<?php echo esc_attr($id); ?>" hidden>
<?php foreach ($links as [$icon, $href, $label]) : ?>
		<li><a class="uniblocks-floating-contact-button__link" href="<?php echo esc_url($href, array('http', 'https', 'mailto', 'tel')); ?>"><?php echo $icon . esc_html($label); ?></a></li>
<?php endforeach; ?>
	</ul>
	<button class="uniblocks-floating-contact-button__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($id); ?>" aria-label="<?php echo esc_attr($props['label'] ?: __('Contact us', 'uniblocks')); ?>"><?php echo Icons::svg($props['icon']); ?></button>
</div>
