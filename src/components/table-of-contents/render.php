<?php
/**
 * Table of contents template.
 *
 * Prints the frame only: the script lists the headings of the page and shows the component when there are any.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

$title = '' === $props['title'] ? '' : esc_html($props['title']);
$tag   = $props['collapsible'] ? 'summary' : 'p';
$min   = min((int) $props['minLevel'], (int) $props['maxLevel']);
$max   = max((int) $props['minLevel'], (int) $props['maxLevel']);
?>
<nav <?php echo Html::attrs($attrs, array('class' => 'uniblocks-table-of-contents--' . $props['listStyle'], 'aria-label' => $props['title'] ?: __('Table of contents', 'uniblocks'), 'hidden' => true, 'data-uniblocks-levels' => "$min-$max", 'data-uniblocks-container' => $props['container'])); ?>>
<?php if ($props['collapsible']) echo "\t<details open>\n"; ?>
<?php if ('' !== $title) echo "\t\t<$tag class=\"uniblocks-table-of-contents__title\">$title</$tag>\n"; ?>
		<ol class="uniblocks-table-of-contents__list"></ol>
<?php if ($props['collapsible']) echo "\t</details>\n"; ?>
</nav>
