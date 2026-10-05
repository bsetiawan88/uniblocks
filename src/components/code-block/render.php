<?php
/**
 * Code block template.
 *
 * The code is plain text (the Schema `plain` mode) printed through esc_html(), so no tag in it runs.
 * The copy button is hidden until the script shows it, because it needs the clipboard.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

if ('' === trim($props['code'])) return;

$code  = $props['lineNumbers'] ? '<span class="uniblocks-code-block__line">' . implode('</span><span class="uniblocks-code-block__line">', array_map('esc_html', preg_split('/(?<=\n)/', $props['code']))) . '</span>' : esc_html($props['code']);
$title = trim($props['fileName'] . ' ' . $props['language']);
?>
<div <?php echo Html::attrs($attrs, array('class' => $props['lineNumbers'] ? 'has-lines' : '', 'data-uniblocks-copied' => $props['copiedLabel'])); ?>>
	<div class="uniblocks-code-block__bar">
		<span class="uniblocks-code-block__title"><?php echo esc_html($props['fileName']); ?></span>
		<span class="uniblocks-code-block__language"><?php echo esc_html($props['language']); ?></span>
		<button class="uniblocks-code-block__copy" type="button" hidden><?php echo esc_html($props['copyLabel']); ?></button>
	</div>
	<pre class="uniblocks-code-block__pre" tabindex="0"<?php echo '' === $title ? '' : ' aria-label="' . esc_attr($title) . '"'; ?>><code><?php echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every line went through esc_html(). ?></code></pre>
	<span class="uniblocks-code-block__status" role="status"></span>
</div>
