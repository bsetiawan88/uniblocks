<?php
/**
 * Nav bar template.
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

// The logo links to the home page. The links are a list of their own, so that the bar can wrap them below a tablet.
// A logo without alt text leaves the link nameless, so the link gets the name of the page it opens instead.
$brand = '';
if ('' !== $image = Html::image($props['logo'], 'large', 'uniblocks-navbar__logo')) $brand = '<a class="uniblocks-navbar__brand" href="' . esc_url(home_url('/')) . '"' . ('' === trim((string) ($props['logo']['alt'] ?? '')) ? ' aria-label="' . esc_attr(__('Home', 'uniblocks')) . '"' : '') . '>' . $image . '</a>';

// A link is current when its address is the one of this request: the permalink of the page being viewed, else the
// address of the request. Only the path and the query are compared, so the scheme, the host and a trailing slash do not
// matter; a fragment-only link (`#`) is never current. The path always starts with a slash, so the site root (`/`) is a
// real address and the empty string stays the one value no link has.
$address = static function ($url): string {
	$url = esc_url_raw($url);
	if ('' === $url || 0 === strpos($url, '#')) return '';
	$path  = '/' . trim((string) parse_url($url, PHP_URL_PATH), '/');
	$query = (string) parse_url($url, PHP_URL_QUERY);
	return $path . ('' === $query ? '' : '?' . $query);
};
// Only a bar that sets `linkActiveColor` marks a link, so a bar without one keeps the released markup. `get_permalink()`
// answers a singular request only: elsewhere it is the first post of the loop, so any other request compares its path.
$current = '';
if ('' !== $props['linkActiveColor']) $current = $address((is_singular() ? get_permalink() : '') ?: set_url_scheme('http://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '')));
$items   = '';
foreach ($props['links'] as $item) {
	if ('' === $item['label']) continue;
	$isCurrent = '' !== $current && '' !== ($url = $address($item['link']['url'])) && $url === $current;
	$items    .= '<li><a class="uniblocks-navbar__link' . ($isCurrent ? ' is-current' : '') . '"' . Html::link($item['link']) . ($isCurrent ? ' aria-current="page"' : '') . '>' . esc_html($item['label']) . '</a></li>';
}
$nav = '' === $items ? '' : '<nav class="uniblocks-navbar__nav" aria-label="' . esc_attr(__('Primary', 'uniblocks')) . '"><ul class="uniblocks-navbar__list" role="list">' . $items . '</ul></nav>';

// The call to action is the Button component's link inside its alignment box; its stylesheet, which this component requires, styles it.
// The plain icon follows the label, as the template's hero and call to action buttons do.
$button = '';
if ('' !== $props['buttonLabel']) {
	$class  = 'uniblocks-navbar__button uniblocks-button__link uniblocks-button__link--filled uniblocks-button__link--' . esc_attr($props['buttonSize']) . ('pill' === $props['shape'] ? ' uniblocks-button__link--pill' : '');
	$button = '<div class="uniblocks-button uniblocks-button--left"><a class="' . $class . '"' . Html::link($props['buttonLink']) . '><span class="uniblocks-button__label">' . esc_html($props['buttonLabel']) . '</span>' . Icons::svg($props['buttonIcon'], 'uniblocks-button__icon') . '</a></div>';
}

// A collapsing bar adds a toggle and a native dialog (the `dialog` helper, so no script of its own) holding the same links,
// their current state included, and the call to action; its stylesheet swaps the row for the toggle below the chosen
// breakpoint. A bar that never collapses, or has nothing to collapse, prints the released markup. Previews print it too.
$toggle = $dialog = '';
if ('none' !== $props['collapse'] && '' !== $items . $button) {
	$id     = wp_unique_id('uniblocks-navbar-menu-');
	$named  = '' !== $props['toggleLabel'];
	$toggle = '<button class="uniblocks-navbar__toggle" type="button" aria-haspopup="dialog"' . ($named ? '' : ' aria-label="' . esc_attr(__('Menu', 'uniblocks')) . '"') . ' data-uniblocks-dialog-open="' . esc_attr($id) . '">' . Icons::svg('menu', 'uniblocks-navbar__toggle-icon') . ($named ? '<span class="uniblocks-navbar__toggle-label">' . esc_html($props['toggleLabel']) . '</span>' : '') . '</button>';
	$dialog = '<dialog class="uniblocks-dialog uniblocks-dialog--side-right uniblocks-navbar__dialog" id="' . esc_attr($id) . '" aria-label="' . esc_attr($named ? $props['toggleLabel'] : __('Menu', 'uniblocks')) . '"><button class="uniblocks-navbar__close" type="button" data-uniblocks-dialog-close aria-label="' . esc_attr(__('Close', 'uniblocks')) . '">' . Icons::svg('x', 'uniblocks-navbar__close-icon') . '</button>' . ('' === $items ? '' : '<nav class="uniblocks-navbar__menu" aria-label="' . esc_attr(__('Primary', 'uniblocks')) . '"><ul class="uniblocks-navbar__list" role="list">' . $items . '</ul></nav>') . $button . '</dialog>';
}

$parts = array_filter(array($brand, $nav, $button, $toggle, $dialog), 'strlen');
if (!$parts) return;
// The vertical padding of a link needs its own class: the link is inline, so the padding only grows the line box once the
// modifier makes it an inline flex box, and without the padding the released markup stays as it is.
$root = 'uniblocks-navbar uniblocks-navbar--' . $props['shape'];
// A flush bar drops its padding and paints its background around its content (style.css), so the content sits on the column edge.
if ($props['flush']) $root .= ' uniblocks-navbar--flush';
if (null !== $props['linkPadding']) $root .= ' uniblocks-navbar--lpad';
// An inherited weight is what the theme gives the call to action, so only a chosen one adds its class.
if ('inherit' !== $props['buttonWeight']) $root .= ' uniblocks-navbar--bw-' . $props['buttonWeight'];
if ('' !== $toggle) $root .= ' uniblocks-navbar--collapse-' . $props['collapse'];
?>
<div <?php echo Html::attrs($attrs, array('class' => $root)); ?>>
<?php foreach ($parts as $part) : ?>
	<?php echo $part, "\n"; ?>
<?php endforeach; ?>
</div>
