<?php
/**
 * Countdown template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// Unit seconds, label and visibility; a hidden unit hands its time to the next smaller one, as the script does.
$units  = array(86400 => array($props['labelDays'], $props['showDays']), 3600 => array($props['labelHours'], $props['showHours']), 60 => array($props['labelMinutes'], $props['showMinutes']), 1 => array($props['labelSeconds'], $props['showSeconds']));
$fixed  = 'fixed' === $props['mode'];
$end    = $fixed && '' !== $props['date'] ? date_create_immutable($props['date'], wp_timezone()) : false;
$left   = $fixed ? ($end ? max(0, $end->getTimestamp() - time()) : 0) : (int) ($props['days'] * 86400 + $props['hours'] * 3600 + $props['minutes'] * 60);
$ended  = $left <= 0;
$hide   = 'hide' === $props['expiry'];
$extra  = array('class' => $ended ? 'is-expired' : '', 'hidden' => $ended && $hide, 'data-uniblocks-expiry' => $props['expiry'], 'data-uniblocks-end' => $end ? $end->format('c') : '', 'data-uniblocks-duration' => $fixed ? '' : (string) $left);
?>
<div <?php echo Html::attrs($attrs, $extra); ?>>
	<div class="uniblocks-countdown__units" aria-live="off">
<?php foreach ($units as $size => list($label, $show)) : if ($show) { $value = intdiv($left, $size); $left -= $value * $size; ?>
		<div class="uniblocks-countdown__unit" data-uniblocks-unit="<?php echo $size; ?>"><span class="uniblocks-countdown__number"><?php echo sprintf('%02d', $value); ?></span><span class="uniblocks-countdown__label"><?php echo esc_html($label); ?></span></div>
<?php } endforeach; ?>
	</div>
	<span class="uniblocks-countdown__summary" role="status" aria-live="polite"></span>
<?php if (!$hide && '' !== $props['message']) : ?>
	<p class="uniblocks-countdown__message"<?php if (!$ended) echo ' hidden'; ?>><?php echo esc_html($props['message']); ?></p>
<?php endif; ?>
</div>
