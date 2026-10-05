<?php
/**
 * Logo grid template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;

// A logo is its image, inside a link when it has one. Its name is the alt text of the image: left empty, the image
// keeps its own alt text. While a logo has no image its name stands in as text; one without an image and a name is left out.
$logos = array();
foreach ($props['logos'] as $logo) {
	$name  = $logo['title'];
	$image = Html::image(array('alt' => '' === $name ? $logo['image']['alt'] : $name) + $logo['image'], 'medium', 'uniblocks-logo-grid__image') ?: ('' === $name ? '' : '<span class="uniblocks-logo-grid__name">' . esc_html($name) . '</span>');
	$link  = Html::link($logo['link']);
	if ($image) $logos[] = $link ? '<a class="uniblocks-logo-grid__link"' . $link . '>' . $image . '</a>' : $image;
}
if (!$logos) return;
?>
<div <?php echo Html::attrs($attrs, array('class' => $props['grayscale'] ? 'uniblocks-logo-grid--grayscale' : '')); ?>>
	<ul class="uniblocks-logo-grid__list" role="list">
<?php foreach ($logos as $logo) : ?>
		<li class="uniblocks-logo-grid__item"><?php echo $logo; ?></li>
<?php endforeach; ?>
	</ul>
</div>
