<?php
/**
 * Team member template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The photo is decorative next to the name: a media library image keeps the alt text of the library, any other gets an empty one.
$photo = Html::image(array('alt' => '') + $props['photo'], 'medium', 'uniblocks-team-member__photo');
$name  = esc_html($props['memberName']);
$role  = esc_html($props['role']);
$bio   = wp_kses_post(wpautop($props['bio']));
if (!$photo && '' === $name . $role . $bio) return;

// The links are the Social icons component, which brings its own stylesheet; without a shape its icons take the text colour of this root.
$tag   = tag_escape($props['nameTag']);
$links = Renderer::render('social-icons', array('items' => $props['socialLinks'], 'shape' => 'none', 'alignment' => $props['alignment']));
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-team-member--' . $props['alignment'])); ?>>
<?php if ($photo) : ?>
	<?php echo $photo, "\n"; ?>
<?php endif; ?>
<?php if ('' !== $name) : ?>
	<<?php echo $tag; ?> class="uniblocks-team-member__name"><?php echo $name; ?></<?php echo $tag; ?>>
<?php endif; ?>
<?php if ('' !== $role) : ?>
	<div class="uniblocks-team-member__role"><?php echo $role; ?></div>
<?php endif; ?>
<?php if ('' !== $bio) : ?>
	<div class="uniblocks-team-member__bio"><?php echo $bio; ?></div>
<?php endif; ?>
<?php echo $links; ?>
</div>
