<?php
/**
 * Share buttons template.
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

// What is shared: the permalink of the current post, or the address of the request where there is none, and the title of the post.
// A button is a plain link to the share page of its network: no script and no request to the network until it is followed.
$url   = rawurlencode(esc_url_raw(get_permalink() ?: set_url_scheme('http://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''))));
$title = rawurlencode(html_entity_decode(wp_strip_all_tags(get_the_title()), ENT_QUOTES, 'UTF-8'));
/* translators: %s: name of a social network. */
$on       = __('Share on %s', 'uniblocks');
$networks = array(
	'showFacebook' => array('facebook', 'brand-facebook', 'Facebook', sprintf($on, 'Facebook'), 'https://www.facebook.com/sharer/sharer.php?u=' . $url),
	'showX'        => array('x', 'brand-x', 'X', sprintf($on, 'X'), 'https://x.com/intent/post?url=' . $url . '&text=' . $title),
	'showWhatsapp' => array('whatsapp', 'brand-whatsapp', 'WhatsApp', sprintf($on, 'WhatsApp'), 'https://wa.me/?text=' . ('' === $title ? '' : $title . '%20') . $url),
	'showEmail'    => array('email', 'mail', __('Email', 'uniblocks'), __('Share by email', 'uniblocks'), 'mailto:?subject=' . $title . '&body=' . $url),
);

// The root names its role: a list without markers is otherwise not announced as a list by every screen reader.
$rows = array();
foreach ($networks as $key => list($slug, $icon, $name, $label, $href)) {
	if ($props[$key]) $rows[] = '<li class="uniblocks-share-buttons__item uniblocks-share-buttons__item--' . $slug . '"><a class="uniblocks-share-buttons__link" href="' . esc_url($href) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($label) . '">' . Icons::svg($icon, 'uniblocks-share-buttons__icon') . ($props['showLabels'] ? '<span class="uniblocks-share-buttons__label">' . esc_html($name) . '</span>' : '') . '</a></li>';
}
if (!$rows) return;
?>
<ul <?php echo Html::attrs($attrs, array('class' => 'uniblocks-share-buttons--' . $props['shape'] . ' uniblocks-share-buttons--' . $props['alignment'], 'role' => 'list')); ?>>
	<?php echo implode("\n\t", $rows), "\n"; ?>
</ul>
