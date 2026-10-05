<?php
/**
 * Icon library checks: the generated icon file against the curated lists, the
 * markup `Icons::svg()` produces and the choices of an icon picker.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

(static function () {
	$data     = json_decode((string) file_get_contents(UNIBLOCKS_PATH . 'assets/icons/icons.json'), true);
	$stroke   = is_array($data['stroke'] ?? null) ? $data['stroke'] : array();
	$fill     = is_array($data['fill'] ?? null) ? $data['fill'] : array();
	$material = is_array($data['material'] ?? null) ? $data['material'] : array();
	$all      = $stroke + $fill + $material;
	$read     = static fn($file) => array_values(array_filter(array_map(static fn($line) => trim(preg_replace('/#.*/', '', $line)), file($file))));
	$listed   = $read(__DIR__ . '/../tools/icons.txt');
	$marks    = array_map(static fn($line) => trim(explode('=', $line, 2)[0]), $read(__DIR__ . '/../tools/icons-material.txt'));
	$listed   = array_merge($listed, $marks);
	$sorted   = $listed;
	sort($sorted, SORT_STRING);
	$shape  = '<(path|circle|ellipse|line|polygon|polyline|rect)( (d|cx|cy|r|rx|ry|x|y|x1|y1|x2|y2|width|height|points)="[A-Za-z\d\s.,+-]+"| fill="(none|currentColor)")+\/>';
	$common = ' viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" ';
	$arrow  = Icons::svg('arrow-right');
	$brand  = Icons::svg('brand-facebook');

	check('icons: file decodes into exactly the fill, stroke and material groups', array('fill', 'stroke', 'material') === array_keys((array) $data) && $stroke && $fill && $material);
	check('icons: 250 to 320 interface icons', count($stroke) >= 250 && count($stroke) <= 320);
	check('icons: 30 to 40 brand icons', count($fill) >= 30 && count($fill) <= 40);
	check('icons: six material icons', 6 === count($material));
	check('icons: list has no duplicates', count($listed) === count(array_unique($listed)));
	check('icons: every listed name is in the file', array() === array_diff($listed, array_keys($all)));
	check('icons: every name in the file is listed', array() === array_diff(array_keys($all), $listed));
	check('icons: brand names are the fill group', array() === preg_grep('/^brand-/', array_keys($fill), PREG_GREP_INVERT) && array() === preg_grep('/^brand-/', array_keys($stroke)));
	check('icons: material names are the material group', array() === preg_grep('/^material-/', array_keys($stroke + $fill)) && array() === preg_grep('/^material-/', array_keys($material), PREG_GREP_INVERT));
	check('icons: file keys are sorted', array_keys($stroke) === array_values(array_intersect($sorted, array_keys($stroke))) && array_keys($fill) === array_values(array_intersect($sorted, array_keys($fill))) && array_keys($material) === array_values(array_intersect($sorted, array_keys($material))));
	check('icons: no script, event attribute, href, style or nested svg', array() === preg_grep('/<script|\bon\w+\s*=|href|style|<svg/i', $all));
	check('icons: markup is only plain shapes with plain attributes', array() === preg_grep('/^(' . $shape . ')+$/', $all, PREG_GREP_INVERT));

	check('icons: names() is the sorted list', $sorted === Icons::names());
	check('icons: has() knows listed names only', Icons::has('arrow-right') && Icons::has('brand-facebook') && Icons::has('material-bolt') && !Icons::has('no-such-icon') && !Icons::has(''));
	check('icons: stroke icon markup', '<svg class="uniblocks-icon"' . $common . 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $stroke['arrow-right'] . '</svg>' === $arrow);
	check('icons: brand icon markup', '<svg class="uniblocks-icon"' . $common . 'fill="currentColor">' . $fill['brand-facebook'] . '</svg>' === $brand && false === strpos($brand, 'stroke'));
	check('icons: material icon markup', '<svg class="uniblocks-icon" viewBox="0 -960 960 960" width="1em" height="1em" aria-hidden="true" fill="currentColor">' . $material['material-bolt'] . '</svg>' === Icons::svg('material-bolt'));
	$bolt = Icons::svg('material-bolt');
	check('icons: a material icon uses the material viewBox and fill, without stroke', false !== strpos($bolt, 'viewBox="0 -960 960 960"') && false !== strpos($bolt, 'fill="currentColor"') && false === strpos($bolt, 'stroke-width'));
	check('icons: one svg element per icon', 1 === substr_count($arrow, '<svg') && 1 === substr_count($brand, '<svg') && 1 === substr_count($bolt, '<svg'));
	check('icons: extra class is appended', 0 === strpos(Icons::svg('check', 'uniblocks-button__icon'), '<svg class="uniblocks-icon uniblocks-button__icon" '));
	check('icons: hostile extra class is escaped', 0 === strpos(Icons::svg('check', '"><script>alert(1)</script>'), '<svg class="uniblocks-icon &quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" viewBox='));
	$options = Icons::options();
	check('icons: options() is an empty choice followed by every name, in order', array_merge(array(''), $sorted) === array_map('strval', array_keys($options)) && 'None' === $options['']);
	check('icons: option labels are the names with spaces and a capital first letter', 'Arrow right' === $options['arrow-right'] && 'Brand facebook' === $options['brand-facebook'] && 'Material bolt' === $options['material-bolt'] && 'Star' === $options['star'] && array() === preg_grep('/^[A-Z0-9][a-z0-9 ]*$/', $options, PREG_GREP_INVERT));
	check('icons: unknown name returns an empty string', '' === Icons::svg('no-such-icon') && '' === Icons::svg('') && '' === Icons::svg('../icons', 'x'));
})();
