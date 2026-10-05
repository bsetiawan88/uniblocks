<?php
/**
 * Image gallery template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;

if (!defined('ABSPATH')) exit;
if (!$props['images']) return;

$class = 'uniblocks-image-gallery__item';
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-image-gallery--' . $props['layout'])); ?>>
<?php
if ($props['lightbox']) echo Html::gallery($props['images'], wp_unique_id('uniblocks-image-gallery-'), $props['imageSize'], $class);
else foreach ($props['images'] as $image) echo Html::image($image, $props['imageSize'], $class);
?>
</div>
