<?php
/**
 * Responsive rules: a responsive map derives a stable class and the media queries Gutenberg cannot store.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Responsive;
use Uniblocks\Engine\Section_Style;

require_once __DIR__ . '/stand-ins/blocks.php';

$loaded = class_exists(Responsive::class);
$map    = array('titleSize' => array('tablet' => 52, 'mobile' => 40));
$hash   = substr(md5(json_encode(array('titleSize' => array('mobile' => 40, 'tablet' => 52)))), 0, 8);
$class  = 'uniblocks-hero-header--r' . $hash;
$var    = '--uniblocks-hero-header-title-size';

check('responsive engine: the breakpoints are tablet 1024 then mobile 767', defined(Layouts::class . '::BREAKPOINTS') && array('tablet' => 1024, 'mobile' => 767) === constant(Layouts::class . '::BREAKPOINTS'));
check('responsive engine: the hash is 8 hex chars of the map with its keys sorted, whatever their order', $loaded && $hash === Responsive::hash($map) && $hash === Responsive::hash(array('titleSize' => array('mobile' => 40, 'tablet' => 52))));
check('responsive engine: the class is uniblocks-<name>--r<hash>, empty without a map', $loaded && $class === Responsive::class_name('hero-header', $map) && '' === Responsive::class_name('hero-header', array()));
check('responsive engine: a component map is one !important rule per breakpoint, tablet first, scoped by its class', $loaded && "@media (max-width:1024px){.$class{{$var}:52px!important}}@media (max-width:767px){.$class{{$var}:40px!important}}" === Responsive::component_css('hero-header', $map));
check('responsive engine: a breakpoint missing from the map prints no media query', $loaded && "@media (max-width:767px){.uniblocks-hero-header--r" . Responsive::hash(array('titleSize' => array('mobile' => 40))) . "{{$var}:40px!important}}" === Responsive::component_css('hero-header', array('titleSize' => array('mobile' => 40))));
check('responsive engine: an unknown property, a non-style or non-number property and a non-numeric value print nothing', $loaded && '' === Responsive::component_css('hero-header', array('nope' => array('mobile' => 4), 'titleTag' => array('mobile' => 'h1'), 'titleSize' => array('mobile' => 'x;}'))) && '' === Responsive::component_css('hero-header', array()) && '' === Responsive::component_css('no-such-component', $map));
$section  = array('padding' => array('mobile' => array('top' => 60, 'bottom' => 40)), 'gap' => array('tablet' => array('row' => 32), 'mobile' => array('row' => 24, 'column' => 16)), 'side' => array('mobile' => 16));
$selector = '.uniblocks-section--r' . ($loaded ? Responsive::hash($section) : '');
check('responsive engine: a section map writes padding, the side padding, the single-column row gap and the columns gaps, all !important', $loaded && "@media (max-width:1024px){{$selector}>*+*{margin-block-start:32px!important}{$selector}>.wp-block-columns{row-gap:32px!important}}@media (max-width:767px){{$selector}{padding-top:60px!important;padding-right:16px!important;padding-bottom:40px!important;padding-left:16px!important}{$selector}>*+*{margin-block-start:24px!important}{$selector}>.wp-block-columns{row-gap:24px!important;column-gap:16px!important}}" === Responsive::section_css($section));
check('responsive engine: an empty section map prints nothing', $loaded && '' === Responsive::section_css(array()));
$stack    = array('stack' => array('base' => 'stack', 'tablet' => 'row', 'mobile' => 'stack'));
$s_select = '.uniblocks-section--r' . Responsive::hash($stack) . '>.wp-block-columns';
check('responsive engine: a section stack turns the columns block into a column where it stacks and back into a row, a base stack without a media query', "{$s_select}{flex-direction:column!important}@media (max-width:1024px){{$s_select}{flex-direction:row!important}}@media (max-width:767px){{$s_select}{flex-direction:column!important}}" === Responsive::section_css($stack));
check('responsive engine: section_map() is the responsive map with a stacked base as stack.base, a row base adding nothing', method_exists(Responsive::class, 'section_map') && array('gap' => array('mobile' => array('row' => 8)), 'stack' => array('base' => 'stack', 'mobile' => 'row')) === Responsive::section_map(array('stack' => 'stack', 'responsive' => array('gap' => array('mobile' => array('row' => 8)), 'stack' => array('mobile' => 'row')))) && array('stack' => array('tablet' => 'stack')) === Responsive::section_map(array('stack' => 'row', 'responsive' => array('stack' => array('tablet' => 'stack')))) && array() === Responsive::section_map(array('padding' => array('top' => 40))));
$k5 = array('min' => array('tablet' => 901), 'align' => array('base' => 'center'));
$k5s = '.uniblocks-section--r' . Responsive::hash($k5);
check('responsive engine: a section min height per breakpoint and a centred or bottom alignment (a column of full-width children, the columns beside each other likewise); a top alignment adds nothing', "{$k5s}{display:flex!important;flex-direction:column!important;justify-content:center!important}{$k5s}>*{width:100%!important}{$k5s}>.wp-block-columns{align-items:center!important}@media (max-width:1024px){{$k5s}{min-height:901px!important}}" === Responsive::section_css($k5) && array('align' => array('base' => 'bottom')) === Responsive::section_map(array('verticalAlign' => 'bottom')) && array() === Responsive::section_map(array('verticalAlign' => 'top', 'minHeight' => 600)));
$unique = $loaded ? Responsive::component_css('hero-header', array('titleSize' => array('tablet' => 41))) : '';
check('responsive engine: style_tag() prints a rule set once per request, nothing for no CSS', $loaded && '<style>' . $unique . '</style>' === Responsive::style_tag($unique) && '' === Responsive::style_tag($unique) && '' === Responsive::style_tag(''));

// The editor registry carries the responsive rules of the edited post's sections, keyed by their own hash.
$saved = array($GLOBALS['uniblocks_post_content'] ?? null, $GLOBALS['uniblocks_is_admin']);
$reset = static function (): void {
	$property = new ReflectionProperty(Section_Style::class, 'registry');
	$property->setValue(null, null);
};
$reset();
$GLOBALS['uniblocks_is_admin']      = true;
$GLOBALS['uniblocks_post_content'] = '<!-- wp:group {"metadata":{"uniblocksBlockSection":{"responsive":' . json_encode($section) . '}}} --><div class="wp-block-group"><!-- wp:uniblocks/heading /--></div><!-- /wp:group -->';
$registry = Section_Style::registry();
check('responsive engine: the editor registry carries the responsive rules of the post sections under their hash', $loaded && (Responsive::section_css($section) === ($registry[Responsive::hash($section)] ?? null)));
$reset();
[$GLOBALS['uniblocks_post_content'], $GLOBALS['uniblocks_is_admin']] = $saved;
if (null === $saved[0]) unset($GLOBALS['uniblocks_post_content']);
