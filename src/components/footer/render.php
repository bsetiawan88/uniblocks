<?php
/**
 * Footer template.
 *
 * The newsletter block is visual only: an email field and a button of type `button` outside any form, so nothing is sent
 * anywhere. A real signup needs a form plugin (Form embed component) in its place.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Features;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Renderer;

if (!defined('ABSPATH')) exit;

// The logo is decorative next to the brand name: a media library image keeps the alt text of the library, any other gets an empty one.
// A link column is its title and the links that have a label; a link without a URL has no href, as in the other components.
$logo    = Html::image(array('alt' => '') + $props['logo'], 'medium', 'uniblocks-footer__logo');
$brand   = esc_html($props['brand']);
$text    = esc_html($props['text']);
$columns = array();
foreach (array('first', 'second') as $key) {
	$title = esc_html($props[$key . 'Title']);
	$links = array_filter($props[$key . 'Links'], static fn($link) => '' !== $link['label']);
	if ('' !== $title || $links) $columns[] = array($title, $links);
}
$news   = array_map('esc_html', array($props['newsletterTitle'], $props['newsletterText'], $props['placeholder'], $props['buttonLabel']));
$social = Renderer::render('social-icons', array('items' => $props['social'], 'shape' => 'none'));
$legal  = esc_html($props['copyright']);
if (!$logo && '' === $brand . $text . $news[0] . $news[1] . $news[3] . $social . $legal && !$columns) return;

// The weight is a modifier of the root, not a style property: its default `inherit` must add nothing to the root of the classic variant.
$weight  = in_array($props['headingWeight'], array('500', '600', '700'), true) ? ' uniblocks-footer--hw-' . $props['headingWeight'] : '';
$variant = 'columns' === $props['variant'];
$hide    = Features::hide($props['newsletterVisibility']);

// The columns variant spreads the brand, the two link groups side by side and the newsletter with the copyright over three equal columns.
if ($variant) : ?>
<footer <?php echo Html::attrs($attrs, array('class' => 'uniblocks-footer--columns' . $weight)); ?>>
	<div class="uniblocks-footer__main">
<?php if ($logo || '' !== $brand . $text || '' !== $social) : ?>
		<div class="uniblocks-footer__about">
<?php if ($logo || '' !== $brand) : ?>
			<div class="uniblocks-footer__brand"><?php echo $logo, '' === $brand ? '' : '<span class="uniblocks-footer__name">' . $brand . '</span>'; ?></div>
<?php endif; ?>
<?php if ('' !== $text) : ?>
			<p class="uniblocks-footer__text"><?php echo $text; ?></p>
<?php endif; ?>
<?php if ('' !== $social) : ?>
			<div class="uniblocks-footer__social"><?php echo $social; ?></div>
<?php endif; ?>
		</div>
<?php endif; ?>
<?php if ($columns) : ?>
		<div class="uniblocks-footer__menu">
<?php foreach ($columns as [$title, $links]) : ?>
			<div class="uniblocks-footer__group">
<?php if ('' !== $title) : ?>
				<h2 class="uniblocks-footer__heading"><?php echo $title; ?></h2>
<?php endif; ?>
<?php if ($links) : ?>
				<ul class="uniblocks-footer__links" role="list">
<?php foreach ($links as $link) : ?>
					<li class="uniblocks-footer__item"><a class="uniblocks-footer__link"<?php echo Html::link($link['link']); ?>><?php echo esc_html($link['label']); ?></a></li>
<?php endforeach; ?>
				</ul>
<?php endif; ?>
			</div>
<?php endforeach; ?>
		</div>
<?php endif; ?>
<?php if ('' !== $news[0] . $news[1] . $news[3] . $legal) : ?>
		<div class="uniblocks-footer__newsletter<?php echo '' === $hide ? '' : ' ' . $hide; ?>">
<?php if ('' !== $news[0]) : ?>
			<h2 class="uniblocks-footer__heading"><?php echo $news[0]; ?></h2>
<?php endif; ?>
<?php if ('' !== $news[1]) : ?>
			<p class="uniblocks-footer__text"><?php echo $news[1]; ?></p>
<?php endif; ?>
			<div class="uniblocks-footer__field"><input class="uniblocks-footer__input" type="email" placeholder="<?php echo $news[2]; ?>" aria-label="<?php echo '' === $news[2] ? esc_attr(__('Email address', 'uniblocks')) : $news[2]; ?>"><?php if ('' !== $news[3]) : ?><button class="uniblocks-footer__button" type="button"><?php echo $news[3]; ?></button><?php endif; ?></div>
		</div>
<?php endif; ?>
<?php if ('' !== $legal) : ?>
		<p class="uniblocks-footer__copyright"><?php echo $legal; ?></p>
<?php endif; ?>
	</div>
</footer>
<?php
	return;
endif;
?>
<footer <?php echo Html::attrs($attrs, array('class' => $weight)); ?>>
	<div class="uniblocks-footer__main">
		<div class="uniblocks-footer__about">
<?php if ($logo || '' !== $brand) : ?>
			<div class="uniblocks-footer__brand"><?php echo $logo, '' === $brand ? '' : '<span class="uniblocks-footer__name">' . $brand . '</span>'; ?></div>
<?php endif; ?>
<?php if ('' !== $text) : ?>
			<p class="uniblocks-footer__text"><?php echo $text; ?></p>
<?php endif; ?>
		</div>
<?php foreach ($columns as [$title, $links]) : ?>
		<div class="uniblocks-footer__column">
<?php if ('' !== $title) : ?>
			<h2 class="uniblocks-footer__heading"><?php echo $title; ?></h2>
<?php endif; ?>
<?php if ($links) : ?>
			<ul class="uniblocks-footer__links" role="list">
<?php foreach ($links as $link) : ?>
				<li class="uniblocks-footer__item"><a class="uniblocks-footer__link"<?php echo Html::link($link['link']); ?>><?php echo esc_html($link['label']); ?></a></li>
<?php endforeach; ?>
			</ul>
<?php endif; ?>
		</div>
<?php endforeach; ?>
<?php if ('' !== $news[0] . $news[1] . $news[3]) : ?>
		<div class="uniblocks-footer__newsletter<?php echo '' === $hide ? '' : ' ' . $hide; ?>">
<?php if ('' !== $news[0]) : ?>
			<h2 class="uniblocks-footer__heading"><?php echo $news[0]; ?></h2>
<?php endif; ?>
<?php if ('' !== $news[1]) : ?>
			<p class="uniblocks-footer__text"><?php echo $news[1]; ?></p>
<?php endif; ?>
			<div class="uniblocks-footer__field"><input class="uniblocks-footer__input" type="email" placeholder="<?php echo $news[2]; ?>" aria-label="<?php echo '' === $news[2] ? esc_attr(__('Email address', 'uniblocks')) : $news[2]; ?>"><?php if ('' !== $news[3]) : ?><button class="uniblocks-footer__button" type="button"><?php echo $news[3]; ?></button><?php endif; ?></div>
		</div>
<?php endif; ?>
	</div>
<?php if ('' !== $social . $legal) : ?>
	<div class="uniblocks-footer__bottom">
<?php echo $social; ?>
<?php if ('' !== $legal) : ?>
		<p class="uniblocks-footer__copyright"><?php echo $legal; ?></p>
<?php endif; ?>
	</div>
<?php endif; ?>
</footer>
