<?php
/**
 * Social icons template.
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

// A row is its icon inside a link; a row without an icon is left out. A row without a URL stays, as a link
// without `href`, so the component shows in an editor before the URLs are filled in; it is an image to
// assistive technology, as an element without a role may not carry a name.
// The label is the accessible name; left empty, it is read from the icon name: "brand-x" gives "X".
// The root names its role: a list without markers is otherwise not announced as a list by every screen reader.
$rows = array();
foreach ($props['items'] as $item) {
	if ('' === $item['icon']) continue;
	$label  = '' === $item['label'] ? ucfirst(str_replace('-', ' ', preg_replace('/^brand-/', '', $item['icon']))) : $item['label'];
	$rows[] = '<a class="uniblocks-social-icons__link"' . (Html::link($item['link']) ?: ' role="img"') . ' aria-label="' . esc_attr($label) . '">' . Icons::svg($item['icon'], 'uniblocks-social-icons__icon') . '</a>';
}
if (!$rows) return;
?>
<ul <?php echo Html::attrs($attrs, array('class' => 'uniblocks-social-icons--' . $props['shape'] . ' uniblocks-social-icons--' . $props['alignment'], 'role' => 'list')); ?>>
<?php foreach ($rows as $row) : ?>
	<li class="uniblocks-social-icons__item"><?php echo $row; ?></li>
<?php endforeach; ?>
</ul>
