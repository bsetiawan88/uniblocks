<?php
/**
 * Section style: a section's gradient and overlay design derives a stable class and the CSS a builder cannot store.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Section_Style;

$bg = array('gradient' => array('type' => 'linear', 'from' => '#ffffff', 'to' => '#fcfcfc', 'angle' => 180), 'overlay' => array('image' => array('id' => 7, 'url' => 'https://x.test/overlay.png'), 'opacity' => 0.94, 'position' => array('x' => 'center', 'y' => 'bottom'), 'offset' => array('x' => -323, 'y' => 0), 'size' => 'cover', 'repeat' => 'no-repeat'));
check('section style: the class is stable for the same design', Section_Style::class_name($bg) === Section_Style::class_name(array_reverse($bg, true)) && str_starts_with(Section_Style::class_name($bg), 'uniblocks-section-bg--'));
check('section style: the hash does not depend on serialize_precision', (static function (): bool {
	$background = array('overlay' => array('color' => '#ffffff', 'opacity' => 0.94));
	$hash       = Section_Style::hash($background);
	$old        = ini_set('serialize_precision', '17');
	$wide       = Section_Style::hash($background);
	if (false !== $old) ini_set('serialize_precision', $old);
	return $hash === $wide;
})());
check('section style: the hash does not depend on LC_NUMERIC', (static function (): bool {
	$background = array('overlay' => array('color' => '#ffffff', 'opacity' => 0.94));
	$hash       = Section_Style::hash($background);
	$old        = setlocale(LC_NUMERIC, '0');
	$comma      = false !== setlocale(LC_NUMERIC, 'de_DE.UTF-8', 'de_DE', 'fr_FR.UTF-8');
	$again      = $comma ? Section_Style::hash($background) : $hash;
	$css        = $comma ? Section_Style::css($background) : '';
	setlocale(LC_NUMERIC, false !== $old ? $old : 'C');
	return $hash === $again && (!$comma || str_contains($css, 'opacity:0.94'));
})());
check('section style: a design without gradient or overlay has no class', '' === Section_Style::class_name(array('color' => '#ffffff')));
check('section style: the gradient is a linear-gradient with the angle', str_contains(Section_Style::css($bg), 'linear-gradient(180deg,#ffffff,#fcfcfc)'));
check('section style: a gradient alone is no stacking context, so it cannot trap a sticky child', !str_contains($gradient_only = Section_Style::css(array('gradient' => $bg['gradient'])), 'isolation') && str_contains($gradient_only, 'background-image:linear-gradient(') && !str_contains($gradient_only, 'position:'));
check('section style: the overlay paints in a ::before above the base and below the content', str_contains($css = Section_Style::css($bg), '::before{') && str_contains($css, 'z-index:-1') && str_contains($css, 'isolation:isolate') && str_contains($css, 'opacity:0.94'));
check('section style: position and offset become a calc', str_contains($css, 'background-position:calc(50% + -323px) bottom'));
check('section style: the selector argument is used as given', str_contains(Section_Style::css($bg, '.x .fl-row-content-wrap'), '.x .fl-row-content-wrap::before'));
check('section style: style_tag deduplicates the same rule, prints the same design under another selector, and is empty without a design', '' === Section_Style::style_tag(array()) && 1 === substr_count(Section_Style::style_tag($bg) . Section_Style::style_tag($bg), '<style>') && 1 === substr_count(Section_Style::style_tag(array('overlay' => array('color' => '#010203')), '.one') . Section_Style::style_tag(array('overlay' => array('color' => '#010203')), '.two'), '.two{'));
check('section style: an overlay without size or repeat is cover and no-repeat, the values when given', str_contains(Section_Style::css(array('overlay' => array('image' => array('id' => 7, 'url' => 'https://x.test/overlay.png')))), 'background-size:cover;background-repeat:no-repeat') && str_contains(Section_Style::css(array('overlay' => array('image' => array('id' => 7, 'url' => 'https://x.test/overlay.png'), 'size' => 'contain', 'repeat' => 'repeat'))), 'background-size:contain;background-repeat:repeat'));
check('section style: the registry is a hash-to-CSS map', is_array(Section_Style::registry()) && array() === array_filter(Section_Style::registry(), static fn($css, $hash) => !is_string($css) || !preg_match('/^[0-9a-f]{8}$/', $hash), ARRAY_FILTER_USE_BOTH));
check('section style: a block without the metadata has no design', array() === Section_Style::of_attrs(array('className' => 'x')) && array('gradient' => $bg['gradient']) === Section_Style::of_attrs(array('metadata' => array('uniblocksBlockSection' => array('gradient' => $bg['gradient'])))));
